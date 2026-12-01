-- Interface settings: welcome title/animation, suggested prompts, theme colors
INSERT OR IGNORE INTO app_settings (setting_key, setting_value) VALUES
    ('welcome_title', ''),
    ('welcome_animation', '1'),
    ('suggestions_enabled', '1'),
    ('suggestions_json', ''),
    ('theme_preset', 'default'),
    ('theme_accent', '#2684FF'),
    ('theme_accent_hover', '#1A73E8');
