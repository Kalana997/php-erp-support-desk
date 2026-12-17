import argparse
import json
import sqlite3
from contextlib import closing
from pathlib import Path
from uuid import uuid4

ROOT = Path(__file__).resolve().parents[1]
SCHEMA = """
CREATE TABLE IF NOT EXISTS imported_orders (
    name TEXT PRIMARY KEY,
    status TEXT NOT NULL
);
CREATE TABLE IF NOT EXISTS integration_runs (
    id TEXT PRIMARY KEY,
    outcome TEXT NOT NULL,
    imported_count INTEGER NOT NULL,
    reason TEXT,
    finished_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);
"""


def replay(connection, payload_path):
    run_id = str(uuid4())
    try:
        payload = json.loads(payload_path.read_text(encoding="utf-8"))
        rows = payload.get("data") if isinstance(payload, dict) else None
        if not isinstance(rows, list):
            raise ValueError("Expected a list in data.")
        with connection:
            seen = set()
            for index, row in enumerate(rows, start=1):
                if not isinstance(row, dict) or any(
                    not isinstance(row.get(field), str) or not row[field].strip()
                    for field in ("name", "status")
                ):
                    raise ValueError(f"Row {index} requires name and status.")
                name = row["name"].strip()
                if name in seen:
                    raise ValueError(f"Row {index} duplicates an order in this batch.")
                seen.add(name)
                connection.execute(
                    """INSERT INTO imported_orders(name, status) VALUES (?, ?)
                       ON CONFLICT(name) DO UPDATE SET status = excluded.status""",
                    (name, row["status"].strip()),
                )
            connection.execute(
                "INSERT INTO integration_runs(id,outcome,imported_count) VALUES (?, 'succeeded', ?)",
                (run_id, len(rows)),
            )
        return {"run_id": run_id, "outcome": "succeeded", "rows": len(rows)}
    except (OSError, ValueError, sqlite3.Error) as error:
        reason = str(error) if isinstance(error, ValueError) else type(error).__name__
        with connection:
            connection.execute(
                "INSERT INTO integration_runs(id,outcome,imported_count,reason) VALUES (?, 'failed', 0, ?)",
                (run_id, reason),
            )
        return {"run_id": run_id, "outcome": "failed", "rows": 0, "reason": reason}


def main():
    parser = argparse.ArgumentParser(description="Replay a synthetic Frappe-style purchase order response.")
    parser.add_argument("fixture", type=Path)
    parser.add_argument("--database", type=Path, default=ROOT / "var" / "integration.sqlite")
    args = parser.parse_args()
    args.database.parent.mkdir(parents=True, exist_ok=True)
    with closing(sqlite3.connect(args.database)) as connection:
        connection.executescript(SCHEMA)
        result = replay(connection, args.fixture)
    print(json.dumps(result))
    return 0 if result["outcome"] == "succeeded" else 1


if __name__ == "__main__":
    raise SystemExit(main())
