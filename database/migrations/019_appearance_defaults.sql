-- Default appearance applied to guests and new users
INSERT OR IGNORE INTO app_settings (setting_key, setting_value) VALUES
    ('default_theme', 'dark'),
    ('default_language', 'en'),
    ('default_font', 'Inter');
