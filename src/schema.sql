CREATE TABLE IF NOT EXISTS users (
    id INTEGER PRIMARY KEY,
    email TEXT NOT NULL UNIQUE,
    password_hash TEXT NOT NULL,
    role TEXT NOT NULL CHECK(role IN ('agent','reporter'))
);
CREATE TABLE IF NOT EXISTS tickets (
    id INTEGER PRIMARY KEY,
    title TEXT NOT NULL,
    module TEXT NOT NULL,
    priority TEXT NOT NULL,
    status TEXT NOT NULL CHECK(status IN ('Open','Investigating','Waiting','Resolved')),
    reporter_id INTEGER NOT NULL REFERENCES users(id),
    due_at INTEGER NOT NULL,
    created_at INTEGER NOT NULL
);
CREATE INDEX IF NOT EXISTS ticket_reporter_status ON tickets(reporter_id,status);
CREATE INDEX IF NOT EXISTS ticket_queue_due ON tickets(status,due_at);
CREATE TABLE IF NOT EXISTS events (
    id INTEGER PRIMARY KEY,
    ticket_id INTEGER NOT NULL REFERENCES tickets(id),
    actor_id INTEGER NOT NULL REFERENCES users(id),
    type TEXT NOT NULL,
    note TEXT NOT NULL,
    created_at INTEGER NOT NULL
);
CREATE INDEX IF NOT EXISTS ticket_timeline ON events(ticket_id,id);
