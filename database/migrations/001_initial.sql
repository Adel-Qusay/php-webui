CREATE TABLE IF NOT EXISTS users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    email TEXT NOT NULL UNIQUE,
    password_hash TEXT NOT NULL,
    role TEXT NOT NULL DEFAULT 'user' CHECK (role IN ('admin', 'user')),
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX IF NOT EXISTS idx_users_email ON users (email);

CREATE TABLE IF NOT EXISTS providers (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    slug TEXT NOT NULL UNIQUE,
    name TEXT NOT NULL,
    driver TEXT NOT NULL,
    api_endpoint TEXT NOT NULL,
    api_key_encrypted TEXT NOT NULL DEFAULT '',
    default_model TEXT NOT NULL DEFAULT '',
    timeout_seconds INTEGER NOT NULL DEFAULT 60,
    is_active INTEGER NOT NULL DEFAULT 0,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX IF NOT EXISTS idx_providers_active ON providers (is_active);

CREATE TABLE IF NOT EXISTS models (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    provider_id INTEGER NOT NULL,
    model_id TEXT NOT NULL,
    display_name TEXT NOT NULL,
    is_active INTEGER NOT NULL DEFAULT 1,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (provider_id, model_id),
    FOREIGN KEY (provider_id) REFERENCES providers(id) ON DELETE CASCADE
);

CREATE INDEX IF NOT EXISTS idx_models_provider ON models (provider_id, is_active);

CREATE TABLE IF NOT EXISTS modes (
    mode_key TEXT PRIMARY KEY CHECK (mode_key IN ('fast', 'build', 'auto', 'expert', 'heavy')),
    label TEXT NOT NULL,
    provider_id INTEGER NULL,
    model_name TEXT NOT NULL DEFAULT '',
    temperature REAL NOT NULL DEFAULT 0.7,
    system_prompt TEXT NOT NULL DEFAULT '',
    sort_order INTEGER NOT NULL DEFAULT 0,
    updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (provider_id) REFERENCES providers(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS conversations (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL,
    title TEXT NOT NULL DEFAULT 'New Chat',
    mode_key TEXT NOT NULL DEFAULT 'fast',
    provider_id INTEGER NULL,
    model_name TEXT NOT NULL DEFAULT '',
    is_private INTEGER NOT NULL DEFAULT 0,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (provider_id) REFERENCES providers(id) ON DELETE SET NULL
);

CREATE INDEX IF NOT EXISTS idx_conversations_user_updated ON conversations (user_id, updated_at DESC);

CREATE TABLE IF NOT EXISTS messages (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    conversation_id INTEGER NOT NULL,
    role TEXT NOT NULL CHECK (role IN ('user', 'assistant', 'system')),
    content TEXT NOT NULL,
    attachments_json TEXT NOT NULL DEFAULT '[]',
    provider_id INTEGER NULL,
    model_name TEXT NOT NULL DEFAULT '',
    mode_key TEXT NOT NULL DEFAULT 'fast',
    tokens_used INTEGER NOT NULL DEFAULT 0,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (conversation_id) REFERENCES conversations(id) ON DELETE CASCADE,
    FOREIGN KEY (provider_id) REFERENCES providers(id) ON DELETE SET NULL
);

CREATE INDEX IF NOT EXISTS idx_messages_conv_created ON messages (conversation_id, id ASC);

CREATE TABLE IF NOT EXISTS user_settings (
    user_id INTEGER PRIMARY KEY,
    theme TEXT NOT NULL DEFAULT 'dark' CHECK (theme IN ('dark', 'light', 'system')),
    language TEXT NOT NULL DEFAULT 'en' CHECK (language IN ('ar', 'en', 'fr')),
    font TEXT NOT NULL DEFAULT 'Inter',
    sidebar_open INTEGER NOT NULL DEFAULT 1,
    active_mode TEXT NOT NULL DEFAULT 'fast',
    updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS attachments (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL,
    conversation_id INTEGER NULL,
    original_name TEXT NOT NULL,
    stored_name TEXT NOT NULL UNIQUE,
    mime_type TEXT NOT NULL,
    size_bytes INTEGER NOT NULL,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (conversation_id) REFERENCES conversations(id) ON DELETE CASCADE
);

CREATE INDEX IF NOT EXISTS idx_attachments_user ON attachments (user_id, created_at DESC);

CREATE TABLE IF NOT EXISTS rate_limits (
    rate_key TEXT PRIMARY KEY,
    window_start INTEGER NOT NULL,
    request_count INTEGER NOT NULL DEFAULT 0
);

-- Seed default modes (configurable by admin to link to specific providers & models)
INSERT OR IGNORE INTO modes (mode_key, label, provider_id, model_name, temperature, system_prompt, sort_order) VALUES
    ('fast', 'Fast', NULL, '', 0.6, 'You are a helpful, concise, accurate AI assistant. Provide clear, direct answers and well-formatted code when relevant.', 1),
    ('build', 'Build', NULL, '', 0.3, 'You are an expert software engineer. Write clean, modular, secure, production-ready code with clear explanations.', 2),
    ('auto', 'Auto', NULL, '', 0.7, 'You are a helpful AI assistant. Adapt depth and structure automatically to the user request.', 3),
    ('expert', 'Expert', NULL, '', 0.4, 'You are a senior domain specialist. Provide thorough, rigorous technical reasoning, edge-case analysis, and best practices.', 4),
    ('heavy', 'Heavy', NULL, '', 0.5, 'You are an advanced analytical assistant. Break down complex problems step by step and deliver comprehensive, well-structured responses.', 5);

-- Seed provider templates (inactive until admin enters a real API key)
INSERT OR IGNORE INTO providers (slug, name, driver, api_endpoint, api_key_encrypted, default_model, timeout_seconds, is_active) VALUES
    ('openai', 'OpenAI', 'openai', 'https://api.openai.com/v1/chat/completions', '', 'gpt-4o-mini', 60, 0),
    ('gemini', 'Google Gemini', 'gemini', 'https://generativelanguage.googleapis.com/v1beta', '', 'gemini-2.5-flash', 60, 0),
    ('claude', 'Anthropic Claude', 'claude', 'https://api.anthropic.com/v1/messages', '', 'claude-sonnet-4-20250514', 60, 0),
    ('groq', 'Groq', 'groq', 'https://api.groq.com/openai/v1/chat/completions', '', 'llama-3.3-70b-versatile', 60, 0),
    ('grok', 'xAI Grok', 'grok', 'https://api.x.ai/v1/chat/completions', '', 'grok-3-mini', 60, 0),
    ('openrouter', 'OpenRouter', 'openrouter', 'https://openrouter.ai/api/v1/chat/completions', '', 'openai/gpt-4o-mini', 60, 0);

INSERT OR IGNORE INTO models (provider_id, model_id, display_name, is_active)
SELECT id, 'gpt-4o-mini', 'GPT-4o Mini', 1 FROM providers WHERE slug = 'openai'
UNION ALL
SELECT id, 'gpt-4o', 'GPT-4o', 1 FROM providers WHERE slug = 'openai'
UNION ALL
SELECT id, 'gemini-2.5-flash', 'Gemini 2.5 Flash', 1 FROM providers WHERE slug = 'gemini'
UNION ALL
SELECT id, 'gemini-2.5-pro', 'Gemini 2.5 Pro', 1 FROM providers WHERE slug = 'gemini'
UNION ALL
SELECT id, 'claude-sonnet-4-20250514', 'Claude Sonnet 4', 1 FROM providers WHERE slug = 'claude'
UNION ALL
SELECT id, 'claude-3-5-haiku-latest', 'Claude 3.5 Haiku', 1 FROM providers WHERE slug = 'claude'
UNION ALL
SELECT id, 'llama-3.3-70b-versatile', 'Llama 3.3 70B Versatile', 1 FROM providers WHERE slug = 'groq'
UNION ALL
SELECT id, 'grok-3-mini', 'Grok 3 Mini', 1 FROM providers WHERE slug = 'grok'
UNION ALL
SELECT id, 'grok-3', 'Grok 3', 1 FROM providers WHERE slug = 'grok'
UNION ALL
SELECT id, 'openai/gpt-4o-mini', 'GPT-4o Mini (OpenRouter)', 1 FROM providers WHERE slug = 'openrouter';
