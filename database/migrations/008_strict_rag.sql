-- Strict RAG mode: answer only from retrieved knowledge base excerpts
INSERT OR IGNORE INTO app_settings (setting_key, setting_value) VALUES
    ('rag_strict', '0');
