-- Performance indexes for growing knowledge bases and user lists
CREATE INDEX IF NOT EXISTS idx_users_role_active ON users(role, is_active);
CREATE INDEX IF NOT EXISTS idx_users_name ON users(name);
CREATE INDEX IF NOT EXISTS idx_messages_created ON messages(created_at);
CREATE INDEX IF NOT EXISTS idx_message_sources_chunk ON message_sources(chunk_id);
CREATE INDEX IF NOT EXISTS idx_kb_documents_status ON kb_documents(status);
CREATE INDEX IF NOT EXISTS idx_kb_chunks_doc_order ON kb_chunks(document_id, id);
CREATE INDEX IF NOT EXISTS idx_kb_chunks_kb_doc ON kb_chunks(kb_id, document_id);
CREATE INDEX IF NOT EXISTS idx_conversations_user_pin_created ON conversations(user_id, is_pinned, created_at DESC);
