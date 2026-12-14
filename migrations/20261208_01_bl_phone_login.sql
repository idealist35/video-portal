ALTER TABLE users ADD COLUMN source TEXT;
ALTER TABLE users ADD COLUMN subscription_status TEXT;
ALTER TABLE users ADD COLUMN subscription_plan TEXT;
ALTER TABLE users ADD COLUMN subscription_started_at TEXT;

CREATE TABLE IF NOT EXISTS bl_login_misses (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    device_id  TEXT NOT NULL,
    msisdn     TEXT NOT NULL,
    created_at TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE UNIQUE INDEX IF NOT EXISTS idx_bl_login_misses_device ON bl_login_misses(device_id, msisdn);

CREATE TABLE IF NOT EXISTS bl_login_blocks (
    device_id  TEXT PRIMARY KEY,
    ref        TEXT UNIQUE NOT NULL,
    created_at TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE IF NOT EXISTS bl_otp_sends (
    msisdn  TEXT PRIMARY KEY,
    reqid   TEXT NOT NULL,
    sent_at INTEGER NOT NULL,
    click   TEXT NOT NULL DEFAULT ''
);
