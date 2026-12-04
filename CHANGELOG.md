# Changelog

All notable changes to this project are documented in this file.
The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and the project adheres to [Semantic Versioning](https://semver.org/).

## [Unreleased]

### Added

- Admin announcements with audience targeting (everyone, registered users, or guests), optional scheduling, type, and dismissibility. Each announcement shows once as a popup and remains available in a notification bell, with per-viewer read tracking.
- Settings reorganized into five functional sections (Appearance & customization, Account, Artificial intelligence, Access & security, System management) with section titles and descriptions, functional cards, collapsible advanced options, consistent save buttons, and permission-based visibility. Legacy setting links still resolve to the right section.
- Admins can delete users (with confirmation, self-delete and last-admin protection, and cleanup of owned files and personal knowledge bases while shared knowledge bases stay available), and rename any knowledge base they can write to from the knowledge panel.
- Per-user daily token limit is now enforced before chat, edit, and regenerate requests (including private chats), backed by a `token_usage` ledger; today's usage appears in Account statistics.
- Announcement deletion is confirmed with a dialog, refreshes both the admin list and the notification bell, and returns a proper 404 for missing records.
- Settings modal is responsive between tablet and desktop widths (navigation moves to the top below 992px) and advanced blocks are collapsible for providers, modes, embeddings/OCR, branding, and system settings, preventing horizontal overflow of cards and action buttons.
- Admin-defined appearance defaults (theme, language, font) are applied to guests, the sign-in/setup page, and every newly created account; existing users keep their own preferences.
- Optional read-only **Qdrant** integration for large external vector collections: configurable URL/key/timeout/collection, bge-m3 embeddings through Ollama or any `/embed`-compatible endpoint, auto-discovered payload fields, dense + full-text RRF, optional payload text index, and external citations stored separately from local chunks. The collection appears as an optional read-only knowledge base; uploads stay local-only.
- Sign-out now uses a red danger style, and the notification bell stays hidden entirely when there are no active announcements.

### Planned

- Password change / reset and optional TOTP two-factor authentication.
- Organization-level token quotas.
- Background/queued indexing for very large knowledge documents.
- PHPUnit test suite, PHPStan static analysis, and broader CI coverage.
- Docker image and deployment recipe.
- Self-hosted frontend assets with Subresource Integrity.

## [1.0.0] - 2026-12-01

### Added

#### Chat platform

- Self-hosted AI chat UI on FlightPHP 3 and SQLite, with SSE streaming, stop, regenerate, and edit-message actions.
- Provider drivers for OpenAI, Google Gemini, Anthropic Claude, Groq, xAI Grok, OpenRouter, and custom OpenAI-compatible APIs.
- Local LLM support (Ollama, LM Studio, llama.cpp, vLLM) through an explicit `SSRF_ALLOWED_HOSTS` allowlist while keeping private-IP blocking for everything else.
- Five configurable modes (Fast, Build, Auto, Expert, Heavy) with per-mode provider, model, temperature, and system prompt.
- Markdown/BBCode rendering with syntax highlighting, tables, task lists, and one-click copy.
- Sandboxed HTML/SVG/XML preview for code blocks inside an isolated iframe (scripts and same-origin access disabled).
- Image, PDF, and text attachments with a per-user file library.
- Private (non-persisted) chats, conversation search, rename, delete, and export to Markdown/JSON.
- Guest access: account-less chats with an admin-configurable daily message limit, counted per session and per IP, with ephemeral conversations that are never stored, plus a language switcher on the guest page.
- Pinned/bookmarked conversations, ordered first in the sidebar.
- Customizable welcome screen: editable hero title, fade/slide animation, up to six suggested prompts with icons and visibility toggles, and template color presets with a custom accent color — all configurable per language (English, Arabic, French).
- English, Arabic (RTL), and French interfaces with dark, light, and system themes.

#### Knowledge base and RAG

- Shared (admin-managed) and personal knowledge bases with upload, indexing status, reindex, and delete.
- DeepSeek OCR for PDF, Word, PowerPoint, and image files (page-by-page text), Gemini vision for PDFs and images, and any OpenAI-compatible vision model for images.
- Embeddings via Google Gemini (`batchEmbedContents`) or any OpenAI-compatible `/embeddings` endpoint (OpenAI, OpenRouter, Ollama, LM Studio, vLLM), with automatic or fixed dimensions.
- Hybrid retrieval: SQLite FTS5 (BM25) plus exact cosine similarity over `float32` vectors, merged with reciprocal rank fusion and capped by a token budget.
- Page-level citations shown as a numbered **Sources** list under every assistant answer, with document name, page, snippet, and file link.
- Knowledge document content preview: inspect the stored pages/chunks (with search and pagination) before relying on a document.
- Strict mode: answers only from retrieved excerpts, refuses when nothing relevant is found (without calling the model), and flags answers that cite no source.
- Dedicated **Embeddings & OCR** admin settings tab for providers, models, dimensions, OCR mode, and retrieval limits.
- Background indexing queue with `bin/kb-worker.php` (cron or manual), retries, and an admin "process queue" button, so large PDFs never block web requests.
- Server-side pagination/search for knowledge-base documents, plus performance indexes and a short-lived statistics cache.

#### Administration and security

- Admin panel: branding (logo/favicon/footer), providers and encrypted keys, model/mode mapping, user management, maintenance mode, statistics, and external REST API with a rotatable bearer token.
- Provider capabilities (chat / embeddings / OCR) so embedding and OCR providers never appear in the chat model list.
- Reorganized settings tabs: Appearance, Account, AI Providers, Modes, Embeddings & OCR, Interface, Users, Platform, API & Security, Statistics.
- Statistics now include RAG metrics: knowledge bases, documents, indexed pages, chunks, embedding coverage, grounded answers, citations, storage, failed documents, and top cited documents.
- Sidebar conversations are grouped by creation date (Pinned / Today / Yesterday / Previous 7 / 30 days / Older) with a load-more control.
- Responsive tables with search and pagination for knowledge documents, the file library, and users (server-side pagination for large user lists).
- Knowledge base permissions: shared bases writable by admins, personal bases isolated per user, and no knowledge access for guests.
- Security layer: PDO prepared statements, CSRF protection, hardened sessions, encrypted provider keys (Sodium/AES-256-GCM), SSRF guard with DNS pinning, rate limiting, and CSP/security headers.
- Prompt-injection guardrails for retrieved documents and user content.

### Changed

- RAG tuning (providers, models, dimensions, strict mode, limits) lives in **Settings → Embeddings & OCR** instead of the Knowledge dialog.
- OCR and embedding providers are no longer limited to DeepSeek/Gemini; any configured provider with a key can be selected.
- Embedding/OCR provider labels no longer mention specific vendors; supported examples moved to the help text.
- The chat model selector now lists only providers marked with the **chat** capability.
- Knowledge uploads and reindex requests now enqueue a background job (`queued`) instead of OCR/embedding inside the HTTP request.

### Fixed

- RAG source lists now include only the excerpts actually cited in the answer (matching `[n]`), instead of every retrieved chunk; uncited retrievals are labelled “Retrieved sources”. Existing messages are filtered on load and their citation numbers backfilled.
- Users table: pagination arrows now use icons, the role selector follows the dark/light theme, and the search placeholder is the generic “Search”.
- Streaming Markdown code blocks were truncated to their first line and the closing fence rendered as a stray empty block; fenced blocks now render fully while streaming and match the server-rendered HTML.
- A pending animation frame could overwrite the final server-rendered message after a stream finished, leaving code blocks unhighlighted until the conversation was reopened.
- SSE endpoints now keep a guard output buffer and flush explicitly, removing the recurring `Response::write(): bool given` log errors.
- Errors returned by streaming endpoints (CSRF, guest quota) now use their real HTTP status codes instead of `200`.

### Documentation

- README highlights the built-in RAG stack (hybrid search, OCR, citations, strict mode) with a dedicated feature section and badge.
- Documented guest access, local LLM setup, provider-agnostic OCR/embeddings, and the updated configuration reference.

[Unreleased]: https://github.com/Adel-Qusay/php-webui/compare/v1.0.0...HEAD
[1.0.0]: https://github.com/Adel-Qusay/php-webui/releases/tag/v1.0.0
