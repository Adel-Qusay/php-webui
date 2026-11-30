-- Allow any provider for embeddings/OCR and a configurable OCR model
INSERT OR IGNORE INTO app_settings (setting_key, setting_value) VALUES
    ('ocr_model', '');
