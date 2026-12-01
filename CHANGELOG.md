# Changelog

All notable changes to this project are documented in this file.
The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and the project adheres to [Semantic Versioning](https://semver.org/).

## [Unreleased]

### Fixed

- Streaming Markdown code blocks were truncated to their first line and the closing fence rendered as a stray empty block; fenced blocks now render fully while streaming and stay in sync with the server-rendered HTML.
- A pending animation frame could overwrite the final server-rendered message after a stream finished, leaving code blocks unhighlighted until the conversation was reopened.
- SSE endpoints now keep a guard output buffer and flush explicitly, removing the recurring `Response::write(): bool given` errors in the log.
- Errors returned by streaming endpoints (CSRF, guest quota) now use their real HTTP status codes instead of `200`.

### Planned

- Password change / reset and optional TOTP two-factor authentication.
- Enforced token quotas per user and per organization.
- PHPUnit test suite, PHPStan static analysis, and broader CI coverage.
- Docker image and deployment recipe.
- Self-hosted frontend assets with Subresource Integrity.

## [1.0.0] - 2026-11-30

### Added

- Configurable SSRF allowlist (`SSRF_ALLOWED_HOSTS`) so local and private AI endpoints (Ollama, LM Studio, llama.cpp, vLLM) can be connected explicitly while keeping private-IP blocking for everything else.
- Sandboxed HTML/SVG/XML preview for code blocks (isolated iframe, scripts disabled).
- Optional guest access: account-less chats with an admin-configurable daily message limit, captured per session and per IP, with ephemeral conversations that are never stored.
- Knowledge bases (RAG): shared and personal bases, pluggable OCR (DeepSeek, Gemini, OpenAI-compatible vision), embeddings from Gemini or any OpenAI-compatible `/embeddings` endpoint, hybrid FTS5 + vector retrieval, cited sources under answers, and a strict mode that answers only from retrieved excerpts.
- Self-hosted AI chat UI on FlightPHP 3 and SQLite, with SSE streaming.
- Provider drivers for OpenAI, Google Gemini, Anthropic Claude, Groq, xAI Grok, OpenRouter, and custom OpenAI-compatible APIs.
- Five configurable modes (Fast, Build, Auto, Expert, Heavy) with per-mode provider, model, temperature, and system prompt.
- Markdown/BBCode rendering with syntax highlighting, tables, and task lists.
- Image, PDF, and text attachments with a per-user file library.
- Private (non-persisted) chats, conversation search, rename, delete, and export.
- Admin panel: branding, providers, modes, users, maintenance mode, statistics, and external REST API.
- Security layer: CSRF protection, hardened sessions, encrypted provider keys, SSRF guard, rate limiting, and security headers.
- English, Arabic (RTL), and French interfaces with dark, light, and system themes.

[Unreleased]: https://github.com/Adel-Qusay/php-webui/compare/v1.0.0...HEAD
[1.0.0]: https://github.com/Adel-Qusay/php-webui/releases/tag/v1.0.0
