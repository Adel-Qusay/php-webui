INSERT OR IGNORE INTO app_settings (setting_key, setting_value) VALUES
    ('favicon_stored_name', ''),
    ('favicon_mime_type', ''),
    ('maintenance_mode', '0'),
    ('maintenance_message', '');

ALTER TABLE messages ADD COLUMN duration_ms INTEGER NOT NULL DEFAULT 0;
