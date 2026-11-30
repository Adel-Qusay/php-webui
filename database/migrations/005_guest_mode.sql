-- Guest (account-less) chat support
INSERT OR IGNORE INTO app_settings (setting_key, setting_value) VALUES
    ('guest_chat_enabled', '0'),
    ('guest_daily_messages', '10'),
    ('guest_mode_key', 'fast');

CREATE TABLE IF NOT EXISTS guest_usage (
    guest_key TEXT NOT NULL,
    day TEXT NOT NULL,
    messages INTEGER NOT NULL DEFAULT 0,
    tokens INTEGER NOT NULL DEFAULT 0,
    updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (guest_key, day)
);

CREATE INDEX IF NOT EXISTS idx_guest_usage_day ON guest_usage (day);
