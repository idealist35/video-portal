-- One row per browser that has signed in, and the basis for the device cap.
--
-- Keyed on a long-lived device cookie rather than the PHP session id: the
-- session cookie has lifetime 0, so it dies with the browser and a returning
-- visitor is re-authenticated from remember_token with a brand new session id.
-- Counting those would have let one person evict themselves simply by closing
-- the browser a few times.
--
-- Eviction marks revoked_at rather than deleting, so the evicted browser can be
-- told it is signed out on its next request instead of silently re-registering
-- and pushing somebody else off in turn.
CREATE TABLE IF NOT EXISTS user_devices (
    id           INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id      INTEGER NOT NULL,
    device_id    TEXT NOT NULL,
    ip           TEXT,
    user_agent   TEXT,
    created_at   TEXT NOT NULL DEFAULT (datetime('now')),
    last_seen_at TEXT NOT NULL DEFAULT (datetime('now')),
    revoked_at   TEXT,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

CREATE UNIQUE INDEX IF NOT EXISTS idx_user_devices_unique
ON user_devices(user_id, device_id);

CREATE INDEX IF NOT EXISTS idx_user_devices_user_seen
ON user_devices(user_id, last_seen_at);
