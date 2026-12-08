-- Every handout of a playable media URL, and the basis for the per-account cap.
--
-- Nothing recorded playback before this: the `views` table is written by one
-- legacy route only, so a script pulling the whole catalogue left no trace at
-- all. Without rows here there is nothing to rate limit on and nothing to alert
-- on either.
CREATE TABLE IF NOT EXISTS media_access (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id       INTEGER,
    ip            TEXT,
    episode_slug  TEXT NOT NULL,
    delivery      TEXT NOT NULL,
    user_agent    TEXT,
    requested_at  TEXT NOT NULL DEFAULT (datetime('now')),
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- The cap counts distinct episodes for one identity inside a time window, so
-- both lookups are (identity, time). Two indexes because a signed-out visitor
-- watching a demo episode has no user_id and is counted by address instead.
CREATE INDEX IF NOT EXISTS idx_media_access_user_time
ON media_access(user_id, requested_at);

CREATE INDEX IF NOT EXISTS idx_media_access_ip_time
ON media_access(ip, requested_at);
