# Incident walkthrough

## Reproduce

Sign in as a reporter and submit an Inventory incident with a short title, High priority and steps to reproduce. Capture the ticket ID. Sign in as an agent in a separate browser session and locate the ticket in the queue. Compare the detail screen with /index.php/api/ticket?ticket=ID.

## Diagnose

Inspect the HTTP status first. A 401 indicates that the session is missing. A 404 can indicate that the ticket is outside the current user's scope. Reproduce the result with the seeded roles before changing a query.

Use read-only SQL to compare state with the investigation timeline. Replace the parameter with the selected ticket ID in your database client.

```sql
SELECT id, status, priority, reporter_id, due_at
FROM tickets
WHERE id = :ticket_id;

SELECT type, actor_id, created_at
FROM events
WHERE ticket_id = :ticket_id
ORDER BY id;
```

## Resolve and verify

Move the ticket to Investigating. Add the reproduced behavior and evidence without including credentials or private customer data. Move it to Resolved after repeating the original check. Verify the reporter sees the updated state and timeline. Verify a different reporter cannot open the same request. When revising workflow logic, run the regression check before committing.
## Replay a background integration failure

The Python exercise feeds synthetic Frappe-style Purchase Order responses into a local SQLite store. Frappe list responses place document rows under the JSON key data. This fixture exercises diagnosis and recovery without connecting to an ERP server. [Frappe list response documentation](https://docs.frappe.io/framework/user/en/guides/integration/rest_api/listing_documents)

```powershell
python scripts/replay_orders.py fixtures/purchase-orders-invalid.json
python scripts/replay_orders.py fixtures/purchase-orders.json
python scripts/replay_orders.py fixtures/purchase-orders.json
```

The first replay reports a failed run and rolls back the entire batch. The corrected replay imports two orders. The third run updates the existing order IDs and retains two records. Each run writes a JSON summary and a durable job result. Inspect var/integration.sqlite with these read-only queries.

```sql
SELECT outcome, imported_count, reason, finished_at
FROM integration_runs
ORDER BY rowid DESC;

SELECT name, status FROM imported_orders ORDER BY name;
```
