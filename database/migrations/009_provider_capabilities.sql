-- Provider capabilities: chat, embedding, ocr
ALTER TABLE providers ADD COLUMN capabilities TEXT NOT NULL DEFAULT 'chat';

UPDATE providers
SET capabilities = 'chat,embedding'
WHERE id = (
    SELECT CAST(setting_value AS INTEGER) FROM app_settings WHERE setting_key = 'embedding_provider_id'
)
AND instr(',' || capabilities || ',', ',embedding,') = 0;

UPDATE providers
SET capabilities = 'chat,ocr'
WHERE id = (
    SELECT CAST(setting_value AS INTEGER) FROM app_settings WHERE setting_key = 'ocr_provider_id'
)
AND instr(',' || capabilities || ',', ',ocr,') = 0;
