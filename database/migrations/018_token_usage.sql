-- Daily token usage ledger (includes private/ephemeral chats that are not persisted)
CREATE TABLE IF NOT EXISTS token_usage (
    user_id INTEGER NOT NULL,
    day TEXT NOT NULL,
    tokens INTEGER NOT NULL DEFAULT 0,
    updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, day),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE INDEX IF NOT EXISTS idx_token_usage_day ON token_usage (day);

-- Seed today's usage from persisted assistant messages so the limit applies immediately.
INSERT OR IGNORE INTO token_usage (user_id, day, tokens)
SELECT c.user_id, date('now'), COALESCE(SUM(m.tokens_used), 0)
FROM messages m
JOIN conversations c ON c.id = m.conversation_id
WHERE m.role = 'assistant' AND date(m.created_at) = date('now')
GROUP BY c.user_id;
