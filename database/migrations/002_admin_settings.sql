CREATE TABLE IF NOT EXISTS app_settings (
    setting_key TEXT PRIMARY KEY,
    setting_value TEXT NOT NULL DEFAULT '',
    updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

INSERT OR IGNORE INTO app_settings (setting_key, setting_value) VALUES
    ('site_name', 'PHP WebUI'),
    ('logo_stored_name', ''),
    ('logo_mime_type', ''),
    ('global_system_prompt', ''),
    ('footer_text', ''),
    ('show_token_counter', '1'),
    ('external_api_enabled', '0'),
    ('external_api_key_hash', ''),
    ('external_api_key_prefix', '');
