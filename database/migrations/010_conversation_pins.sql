-- Pinned / bookmarked conversations
ALTER TABLE conversations ADD COLUMN is_pinned INTEGER NOT NULL DEFAULT 0;
CREATE INDEX IF NOT EXISTS idx_conversations_user_pinned ON conversations (user_id, is_pinned DESC, updated_at DESC);
