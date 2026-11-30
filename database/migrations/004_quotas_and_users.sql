INSERT OR IGNORE INTO app_settings (setting_key, setting_value) VALUES
    ('allow_registration', '1'),
    ('daily_token_limit', '0');

ALTER TABLE users ADD COLUMN is_active INTEGER NOT NULL DEFAULT 1;
