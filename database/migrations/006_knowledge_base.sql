-- Retrieval-Augmented Generation (knowledge bases)
INSERT OR IGNORE INTO app_settings (setting_key, setting_value) VALUES
    ('rag_enabled', '1'),
    ('rag_top_k', '6'),
    ('rag_max_context_tokens', '3000'),
    ('rag_max_pages', '200'),
    ('embedding_provider_id', ''),
    ('embedding_model', 'gemini-embedding-001'),
    ('embedding_dim', '1536'),
    ('ocr_provider_id', ''),
    ('ocr_purpose', 'text_recognition');

CREATE TABLE IF NOT EXISTS knowledge_bases (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NULL,
    name TEXT NOT NULL,
    is_shared INTEGER NOT NULL DEFAULT 0,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE INDEX IF NOT EXISTS idx_knowledge_bases_owner ON knowledge_bases (user_id, is_shared);

CREATE TABLE IF NOT EXISTS kb_documents (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    kb_id INTEGER NOT NULL,
    user_id INTEGER NOT NULL,
    original_name TEXT NOT NULL,
    stored_name TEXT NOT NULL,
    mime_type TEXT NOT NULL,
    size_bytes INTEGER NOT NULL DEFAULT 0,
    pages INTEGER NOT NULL DEFAULT 0,
    status TEXT NOT NULL DEFAULT 'pending',
    ocr_purpose TEXT NOT NULL DEFAULT 'text_recognition',
    chunks_count INTEGER NOT NULL DEFAULT 0,
    error TEXT NOT NULL DEFAULT '',
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    indexed_at TEXT NULL,
    FOREIGN KEY (kb_id) REFERENCES knowledge_bases(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE INDEX IF NOT EXISTS idx_kb_documents_kb ON kb_documents (kb_id, status);
CREATE INDEX IF NOT EXISTS idx_kb_documents_user ON kb_documents (user_id, created_at DESC);

CREATE TABLE IF NOT EXISTS kb_chunks (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    document_id INTEGER NOT NULL,
    kb_id INTEGER NOT NULL,
    page INTEGER NOT NULL DEFAULT 0,
    chunk_index INTEGER NOT NULL DEFAULT 0,
    content TEXT NOT NULL,
    tokens INTEGER NOT NULL DEFAULT 0,
    embedding BLOB NULL,
    embedding_model TEXT NOT NULL DEFAULT '',
    embedding_dim INTEGER NOT NULL DEFAULT 0,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (document_id) REFERENCES kb_documents(id) ON DELETE CASCADE,
    FOREIGN KEY (kb_id) REFERENCES knowledge_bases(id) ON DELETE CASCADE
);

CREATE INDEX IF NOT EXISTS idx_kb_chunks_doc ON kb_chunks (document_id, chunk_index);
CREATE INDEX IF NOT EXISTS idx_kb_chunks_kb ON kb_chunks (kb_id);

CREATE VIRTUAL TABLE IF NOT EXISTS kb_fts USING fts5(
    content,
    content='kb_chunks',
    content_rowid='id',
    tokenize='unicode61 remove_diacritics 2'
);

CREATE TRIGGER IF NOT EXISTS kb_chunks_ai AFTER INSERT ON kb_chunks BEGIN
    INSERT INTO kb_fts (rowid, content) VALUES (new.id, new.content);
END;

CREATE TRIGGER IF NOT EXISTS kb_chunks_ad AFTER DELETE ON kb_chunks BEGIN
    INSERT INTO kb_fts (kb_fts, rowid, content) VALUES ('delete', old.id, old.content);
END;

CREATE TRIGGER IF NOT EXISTS kb_chunks_au AFTER UPDATE ON kb_chunks BEGIN
    INSERT INTO kb_fts (kb_fts, rowid, content) VALUES ('delete', old.id, old.content);
    INSERT INTO kb_fts (rowid, content) VALUES (new.id, new.content);
END;

INSERT INTO kb_fts (kb_fts) VALUES ('rebuild');

CREATE TABLE IF NOT EXISTS conversation_kb (
    conversation_id INTEGER NOT NULL,
    kb_id INTEGER NOT NULL,
    PRIMARY KEY (conversation_id, kb_id),
    FOREIGN KEY (conversation_id) REFERENCES conversations(id) ON DELETE CASCADE,
    FOREIGN KEY (kb_id) REFERENCES knowledge_bases(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS message_sources (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    message_id INTEGER NOT NULL,
    chunk_id INTEGER NOT NULL,
    score REAL NOT NULL DEFAULT 0,
    FOREIGN KEY (message_id) REFERENCES messages(id) ON DELETE CASCADE,
    FOREIGN KEY (chunk_id) REFERENCES kb_chunks(id) ON DELETE CASCADE
);

CREATE INDEX IF NOT EXISTS idx_message_sources_msg ON message_sources (message_id);
