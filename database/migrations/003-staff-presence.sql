-- Session-specific presence; browser heartbeats expire after 90 seconds.
CREATE TABLE IF NOT EXISTS user_presence (
 session_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
 user_id INT UNSIGNED NOT NULL,
 auth_fingerprint CHAR(64) NOT NULL,
 last_seen BIGINT UNSIGNED NOT NULL,
 FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
 INDEX(user_id,last_seen)
) ENGINE=InnoDB;
-- Removed staff with historical references remain available to audit joins.
CREATE TABLE IF NOT EXISTS retired_users (
 user_id INT UNSIGNED PRIMARY KEY,
 deleted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;
