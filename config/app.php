<?php

declare(strict_types=1);

use App\Helpers\Env;

$rootPath = dirname(__DIR__);
$dbRelative = (string) Env::get('DB_PATH', 'storage/database/php-webui.sqlite');
$dbPath = str_starts_with($dbRelative, '/') || preg_match('/^[A-Za-z]:[\\\\\\/]/', $dbRelative)
    ? $dbRelative
    : $rootPath . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $dbRelative);

return [
    'app_name' => (string) Env::get('APP_NAME', 'PHP WebUI'),
    'env' => (string) Env::get('APP_ENV', 'production'),
    'debug' => Env::bool('APP_DEBUG', false),
    'allow_registration' => Env::bool('ALLOW_REGISTRATION', true),
    'root_path' => $rootPath,
    'storage_path' => $rootPath . DIRECTORY_SEPARATOR . 'storage',
    'uploads_path' => $rootPath . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'uploads',
    'knowledge_path' => $rootPath . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'knowledge',
    'logs_path' => $rootPath . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'logs',
    'templates_path' => $rootPath . DIRECTORY_SEPARATOR . 'templates',
    'migrations_path' => $rootPath . DIRECTORY_SEPARATOR . 'database' . DIRECTORY_SEPARATOR . 'migrations',
    'db_path' => $dbPath,
    'max_upload_bytes' => Env::int('MAX_UPLOAD_BYTES', 5 * 1024 * 1024),
    'max_message_chars' => 32000,
    'max_title_chars' => 160,
    'ssrf_allowed_hosts' => array_values(array_filter(array_map(
        static fn (string $value): string => trim($value),
        explode(',', (string) Env::get('SSRF_ALLOWED_HOSTS', ''))
    ), static fn (string $value): bool => $value !== '')),
    'rate_limits' => [
        'chat' => Env::int('RATE_LIMIT_CHAT_PER_MIN', 30),
        'auth' => Env::int('RATE_LIMIT_AUTH_PER_MIN', 10),
        'api' => Env::int('RATE_LIMIT_API_PER_MIN', 60),
    ],
    'guest' => [
        'enabled' => Env::bool('GUEST_CHAT_ENABLED', false),
        'daily_messages' => Env::int('GUEST_DAILY_MESSAGES', 10),
        'mode_key' => (string) Env::get('GUEST_MODE_KEY', 'fast'),
    ],
    'rag' => [
        'enabled' => Env::bool('RAG_ENABLED', true),
        'top_k' => Env::int('RAG_TOP_K', 6),
        'max_context_tokens' => Env::int('RAG_MAX_CONTEXT_TOKENS', 3000),
        'max_pages' => Env::int('RAG_MAX_PAGES', 200),
        'chunk_chars' => 1200,
        'chunk_overlap' => 200,
    ],
    'allowed_knowledge_mimes' => [
        'application/pdf' => 'pdf',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
        'application/vnd.openxmlformats-officedocument.presentationml.presentation' => 'pptx',
        'text/plain' => 'txt',
        'text/markdown' => 'md',
        'text/csv' => 'csv',
        'application/json' => 'json',
        'image/png' => 'png',
        'image/jpeg' => 'jpg',
        'image/webp' => 'webp',
    ],
    'themes' => ['dark', 'light', 'system'],
    'languages' => ['ar', 'en', 'fr'],
    'fonts' => [
        'Inter' => "'Inter', sans-serif",
        'Roboto' => "'Roboto', sans-serif",
        'Cairo' => "'Cairo', sans-serif",
        'Tajawal' => "'Tajawal', sans-serif",
        'Noto Sans Arabic' => "'Noto Sans Arabic', sans-serif",
        'IBM Plex Sans Arabic' => "'IBM Plex Sans Arabic', sans-serif",
    ],
    'allowed_upload_mimes' => [
        'text/plain' => 'txt',
        'text/markdown' => 'md',
        'text/csv' => 'csv',
        'application/json' => 'json',
        'application/pdf' => 'pdf',
        'image/png' => 'png',
        'image/jpeg' => 'jpg',
        'image/webp' => 'webp',
    ],
    'modes' => ['fast', 'build', 'auto', 'expert', 'heavy'],
    'drivers' => [
        'openai' => 'OpenAI',
        'gemini' => 'Google Gemini',
        'claude' => 'Anthropic Claude',
        'groq' => 'Groq',
        'grok' => 'xAI Grok',
        'openrouter' => 'OpenRouter',
        'openai_compatible' => 'Custom OpenAI-Compatible API',
    ],
];
