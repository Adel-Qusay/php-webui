-- External vector search (Qdrant) and external citation storage
ALTER TABLE knowledge_bases ADD COLUMN vector_backend TEXT NOT NULL DEFAULT 'local';
ALTER TABLE knowledge_bases ADD COLUMN vector_collection TEXT NOT NULL DEFAULT '';

CREATE INDEX IF NOT EXISTS idx_knowledge_bases_backend ON knowledge_bases (vector_backend);

CREATE TABLE IF NOT EXISTS message_external_sources (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    message_id INTEGER NOT NULL,
    source_ref TEXT NOT NULL DEFAULT '',
    name TEXT NOT NULL DEFAULT '',
    page INTEGER NOT NULL DEFAULT 0,
    snippet TEXT NOT NULL DEFAULT '',
    score REAL NOT NULL DEFAULT 0,
    ref_number INTEGER NOT NULL DEFAULT 0,
    cited INTEGER NOT NULL DEFAULT 0,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (message_id) REFERENCES messages(id) ON DELETE CASCADE
);

CREATE INDEX IF NOT EXISTS idx_message_external_sources_message
    ON message_external_sources (message_id);

INSERT OR IGNORE INTO app_settings (setting_key, setting_value) VALUES
    ('qdrant_enabled', '0'),
    ('qdrant_url', 'http://127.0.0.1:6333'),
    ('qdrant_api_key_enc', ''),
    ('qdrant_timeout', '60'),
    ('qdrant_collection', ''),
    ('qdrant_embed_url', 'http://127.0.0.1:11434/api/embed'),
    ('qdrant_embed_model', 'bge-m3'),
    ('qdrant_embed_dim', '1024'),
    ('qdrant_embed_batch', '16'),
    ('qdrant_embed_api_key_enc', ''),
    ('qdrant_text_index', '1'),
    ('qdrant_payload_map', '{}');
