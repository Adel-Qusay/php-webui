<div align="center">

# PHP WebUI

**A fast, lightweight, and beautifully simple self-hosted AI chat platform. Built for speed, designed for clarity, and made to give you full control over your AI experience.**

**Built-in RAG:** index your own documents, retrieve with hybrid keyword + semantic search, cite sources, and enforce strict answer grounding.

PHP + FlightPHP + SQLite + Bootstrap 5 + Vanilla JavaScript — no Node build step, no heavy frontend framework, no external database server.

[![PHP](https://img.shields.io/badge/PHP-8.1%2B-777BB4?logo=php&logoColor=white)](https://www.php.net/)
[![FlightPHP](https://img.shields.io/badge/FlightPHP-3.x-8B5CF6)](https://flightphp.com/)
[![SQLite](https://img.shields.io/badge/SQLite-3-003B57?logo=sqlite&logoColor=white)](https://sqlite.org/)
[![RAG](https://img.shields.io/badge/RAG-hybrid%20search-0EA5E9)](#knowledge-base-rag)
[![License](https://img.shields.io/badge/License-MIT-22C55E)](LICENSE)

</div>

---

## Table of Contents

- [Overview](#overview)
- [Who is it for?](#who-is-it-for)
- [Screenshots](#screenshots)
- [Features](#features)
- [Tech Stack](#tech-stack)
- [Requirements](#requirements)
- [Quick Start](#quick-start)
- [First-Run Setup](#first-run-setup)
- [Guest Access](#guest-access)
- [Knowledge Base (RAG)](#knowledge-base-rag)
- [Configuration](#configuration)
- [Production Deployment](#production-deployment)
- [External REST API](#external-rest-api)
- [Local LLMs (Ollama, LM Studio)](#local-llms-ollama-lm-studio)
- [Project Structure](#project-structure)
- [Security](#security)
- [Roadmap](#roadmap)
- [Contributing](#contributing)
- [License](#license)
- [نبذة بالعربية](#نبذة-بالعربية)
- [Credits](#credits)

---

## Overview

PHP WebUI is a **single-tenant, self-hosted AI chat platform** that you can install on an ordinary PHP host in minutes. It connects to the AI providers you already pay for — OpenAI, Google Gemini, Anthropic Claude, Groq, xAI, OpenRouter, or any OpenAI-compatible endpoint — and gives your team one clean interface, one account system, and one place to manage API keys, models, and guardrails.

Everything is stored locally in a single SQLite file. There is no telemetry, no third-party analytics, and no SaaS dependency: your conversations, uploads, and provider keys never leave your server.

It also ships with a complete, self-hosted **RAG stack**: document knowledge bases, OCR for scanned PDFs and images, pluggable embeddings (including local models), hybrid retrieval with page-level citations, and an optional strict mode that answers only from your sources.

### Who is it for?

PHP WebUI is designed for **small companies and organizations** that want AI chat under their own control without the cost and complexity of an enterprise platform:

- **Small businesses and startups** (2–50 people) that need a shared AI workspace without per-seat SaaS fees.
- **Non-profits, NGOs, and community organizations** that must keep sensitive data on their own infrastructure.
- **Clinics, law firms, and professional offices** that want an internal assistant with a controlled system prompt and no data leaving the building.
- **Schools, training centers, and research groups** that need several accounts on one budget-friendly server and want answers grounded in their curricula, textbooks, and past exams.
- **Agencies and IT providers** that deploy and maintain a chat tool for multiple small clients.

It fits neatly on a modest VPS (1 vCPU / 1 GB RAM is enough for a small team), behind a single domain, with an administrator who configures providers and modes once.

> **Not** a multi-tenant SaaS platform, and not a replacement for a full enterprise AI gateway. It is intentionally small, readable, and easy to audit and modify.

---

## Screenshots

| Home — dark theme | Home — light theme |
|---|---|
| ![Home screen in dark theme](docs/screenshots/dark-home.png) | ![Home screen in light theme](docs/screenshots/light-home.png) |

| Streaming answer with Markdown and code | Completed answer with token and speed stats |
|---|---|
| ![Chat request with a streamed answer and syntax-highlighted code](docs/screenshots/chat-start.png) | ![Completed chat answer with usage statistics](docs/screenshots/chat-end.png) |

<p align="center">
  <img src="docs/screenshots/settings.png" alt="Settings modal with appearance, branding, and provider options" width="760">
</p>

---

## Features

### Chat experience

- **Real-time streaming** responses over Server-Sent Events (SSE) with stop, regenerate, and edit-message actions.
- **Rich rendering**: Markdown, nested BBCode, pipe tables, task lists, and syntax-highlighted code blocks with one-click copy.
- **Sandboxed HTML preview**: render `html`, `svg`, and `xml` code blocks inside an isolated iframe (no scripts, no same-origin access).
- **Multimodal input**: attach images (vision models), PDFs, and text/CSV/JSON documents, with a per-user file library.
- **Private mode**: keep a conversation ephemeral so it is never written to the database.
- **Searchable history** grouped by creation date (Today, Yesterday, Previous 7/30 days, Older) with **load more**, rename, delete, export to Markdown or JSON, and **pin/bookmark** conversations to keep them on top.
- **Responsive UI** with Dark / Light / System themes, selectable fonts, and full **RTL** support.
- **Customizable welcome screen per language**: edit the hero title and up to six suggested prompts (text + Bootstrap icon + on/off) separately for English, Arabic, and French, animate it, and choose template colors with a custom accent.

### Knowledge base & RAG

- **Shared and personal knowledge bases** with document upload, indexing status, reindex, and delete.
- **OCR for any document**: DeepSeek native OCR (PDF, Word, PowerPoint, images), Gemini vision, or any OpenAI-compatible vision model.
- **Pluggable embeddings**: Gemini `batchEmbedContents` or any OpenAI-compatible `/embeddings` endpoint (OpenAI, OpenRouter, Ollama, LM Studio, vLLM).
- **Hybrid retrieval**: SQLite FTS5 (BM25) + exact cosine similarity over `float32` vectors, merged with reciprocal rank fusion and capped by a token budget.
- **Grounded answers**: every RAG reply shows a numbered **Sources** list containing only the excerpts actually cited (`[n]`), with document name, page, snippet, and a file link; uncited retrievals are hidden (or labelled “Retrieved sources” when the model cites nothing).
- **Content preview**: inspect the extracted text/chunks that were actually stored for any knowledge document before relying on it.
- **Strict mode**: answer only from retrieved excerpts, refuse when nothing relevant is found, and flag uncited answers.

### AI engine

- **7 provider drivers**: OpenAI, Google Gemini, Anthropic Claude, Groq, xAI Grok, OpenRouter, and any custom OpenAI-compatible API.
- **Local LLMs**: run Ollama, LM Studio, llama.cpp or vLLM and connect through the OpenAI-compatible driver (with an explicit endpoint allowlist).
- **5 configurable modes** — `Fast`, `Build`, `Auto`, `Expert`, `Heavy` — each mapped to a provider, model, temperature, and system prompt.
- **Per-chat overrides**: users can pick a different active provider/model for a single conversation.
- **Global system prompt** guardrails applied before modes and API calls (caller-supplied system messages are ignored).
- **Token and speed accounting** per message, plus usage statistics in the admin panel — including RAG metrics: knowledge bases, documents, indexed pages, chunks, embedding coverage, grounded answers, citations, and storage size.

### Administration

- Branding: site name, logo, favicon, footer text.
- Provider management: endpoints, encrypted keys, model lists, timeouts, connection tests, and **per-provider capabilities** so embedding/OCR providers never appear in the chat model list.
- Mode management: map each mode to a provider/model and edit its prompt and temperature.
- User management with server-side search, pagination, role/status editing, and safe user deletion (cleans up owned uploads and personal knowledge bases while keeping shared knowledge bases available).
- Maintenance mode with a custom message.
- Registration toggle and platform-wide settings.
- Optional guest access: visitors can chat without an account under a daily message quota, and guest conversations are never stored.
- Per-user daily token limit enforced before every chat/edit/regenerate request (including private chats), backed by a daily usage ledger; today's usage is shown in Account statistics.
- Knowledge bases: shared (admin-managed) and personal, with rename, pluggable OCR (DeepSeek, Gemini, OpenAI-compatible vision), embeddings (Gemini or any OpenAI-compatible `/embeddings`, including local servers), and an optional **read-only Qdrant** collection for large external vector indexes.
- Settings organized into five sections: **Appearance & customization**, **Account**, **Artificial intelligence** (providers, modes, embeddings & OCR), **Access & security** (users, external API, guardrails), and **System management** (statistics, maintenance, registration, guests, quotas, announcements). Each section starts with a title and short description and groups related options into cards, with advanced options collapsed by default. Admins can also set default theme, language, and font for guests and new accounts.
- External REST API toggle with a rotatable bearer token.
- Admin announcements: broadcast a message to everyone, registered users only, or guests only; it appears once as a popup and stays in the notification bell. Optional schedule, type, and dismissibility, with per-viewer read tracking and admin delete from the list.

### Security

- PDO prepared statements everywhere (no string-concatenated SQL).
- CSRF tokens on every state-changing request.
- `HttpOnly`, `SameSite=Lax` session cookies; session ID regenerated on login.
- Provider API keys encrypted at rest (Sodium `secretbox` with AES-256-GCM fallback).
- SSRF guard for provider endpoints (scheme validation, private-IP blocking, DNS pinning).
- Fixed-window rate limiting for auth, chat, and the external API.
- Security headers: CSP, `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`, `Permissions-Policy`.
- Output escaping in PHP templates plus a server-side and client-side sanitizing renderer.

---

## Tech Stack

| Layer | Technology |
|---|---|
| Language | PHP 8.1+ |
| Framework | FlightPHP 3.x |
| Database | SQLite 3 (PDO, WAL mode) |
| RAG retrieval | SQLite FTS5 (BM25) + exact cosine over float32 embeddings, RRF hybrid |
| OCR / embeddings | DeepSeek OCR, Gemini vision/embeddings, any OpenAI-compatible endpoint |
| Frontend | Bootstrap 5.3, Bootstrap Icons, AlertifyJS, Highlight.js |
| JavaScript | Vanilla ES2020+ modules (no bundler) |
| Styling | Hand-written CSS with custom properties |
| Web server | Apache (`.htaccess`) or Nginx (`nginx.conf.example`) |
| Dependencies | Composer (PSR-4 autoloading) |

---

## Requirements

- **PHP 8.1 or newer** with: `pdo_sqlite`, `sqlite3`, `curl`, `openssl`, `mbstring`, `fileinfo`, `json`
  (`sodium` strongly recommended for API-key encryption)
- **Composer 2**
- Apache with `mod_rewrite`, Nginx with PHP-FPM, or the PHP built-in server for local testing
- Write access to `storage/` for the web-server user

Check your PHP setup:

```bash
php -v
php -m | findstr /i "pdo_sqlite curl openssl mbstring fileinfo sodium"   # Windows
php -m | grep -Ei "pdo_sqlite|curl|openssl|mbstring|fileinfo|sodium"     # Linux/macOS
```

---

## Quick Start

### 1. Get the code

```bash
git clone https://github.com/Adel-Qusay/php-webui.git
cd php-webui
```

### 2. Install dependencies

```bash
composer install --no-dev --optimize-autoloader
```

### 3. Configure the environment

```bash
cp .env.example .env      # Windows: copy .env.example .env
```

Edit `.env` if needed. The defaults work out of the box; the database file and encryption key are created automatically on first run.

### 4. Run locally

```bash
php -S 127.0.0.1:8000 -t public router.php
```

Open <http://127.0.0.1:8000>. The included `router.php` serves assets directly and forwards clean routes such as `/api/chat/stream` to the front controller.

> The document root **must** be `public/`. If you serve the project root directly, `.env`, `storage/`, and the SQLite database can be exposed. Ready-made configs are provided in [`.htaccess`](.htaccess) and [`nginx.conf.example`](nginx.conf.example).

### 5. First-run setup

1. The first account you create becomes the **administrator**.
2. Open **Settings → AI Providers** and paste your provider API key.
3. Enable the provider, then map **Settings → Modes** to the models you want.
4. Consider turning registration off (`ALLOW_REGISTRATION=false` or the admin toggle) once your team is created.

---

## Guest Access

Guest access lets visitors try the assistant without an account. It is **off by default**, and it stays disabled while maintenance mode is active or before the first administrator account exists.

Enable it in **Settings → Platform & API → Guest mode**:

- turn the toggle on;
- set the daily message limit (default `10`);
- pick the mode (provider/model mapping) guests are allowed to use.

Behaviour:

- Guest chats are fully ephemeral: no conversation, message, or upload rows are written to the database.
- The quota is counted per browser session **and** per client IP, and resets at 00:00 UTC.
- Guests cannot upload files, export chats, use the library, change settings, or call the external REST API.
- The limit and mode can also be seeded through `.env` (`GUEST_*`), but values saved in the admin panel take precedence.

> Behind a reverse proxy, make sure `REMOTE_ADDR` carries the real client IP; otherwise every guest shares one IP-based quota.

---

## Knowledge Base (RAG)

PHP WebUI can answer from your own documents instead of relying only on the model's training data.

### How it works

1. Upload PDF, Word/PowerPoint, image, or text files to a knowledge base.
2. PDFs, Office files, and images are sent to the configured **OCR provider**; plain text is read directly.
3. Documents are split into overlapping chunks and embedded with the configured **embedding model**.
4. On each question, chunks are retrieved with hybrid search (SQLite FTS5 + cosine similarity, merged with reciprocal rank fusion) and injected into the model context.
5. Answers show their sources (document + page) under the reply.

### Setup

1. **Embeddings** — configure any provider with an API key under *Settings → Embeddings & OCR*:
   - **Gemini** uses `batchEmbedContents` (for example `gemini-embedding-001`).
   - Any **OpenAI-compatible** provider uses `/embeddings` (OpenAI `text-embedding-3-small`, OpenRouter, Ollama, LM Studio, vLLM...).
   - Pick the model and, optionally, the output dimensions ("Auto" keeps the provider default).
2. **OCR** — in the same tab, choose a provider and model:
   - **DeepSeek** (endpoint `https://api.deepseek.com`) uses its native OCR API and supports PDF, Word, PowerPoint, and images.
   - **Gemini** uses vision and accepts PDFs or images.
   - Any **OpenAI-compatible vision** model (OpenAI, OpenRouter, Ollama/LM Studio with a vision model) reads **images only**.
   - Local servers must be allowlisted in `SSRF_ALLOWED_HOSTS`.
3. Open **Knowledge** in the sidebar, create a base (admins can mark it shared), upload documents, and wait for the status to become **Ready**.
4. Select one or more bases from the book icon in the composer before sending a message.

### Cost and limits

- DeepSeek OCR is billed at **$0.225 per 1,000 pages**; text files are free. Gemini and OpenAI-compatible vision models are billed by their providers.
- Embeddings cost a fraction of a cent per document (Gemini's free tier may cover it).
- Default limits: 200 pages per document, 25 MB per file, 6 retrieved chunks, and 3,000 context tokens — all configurable in *Knowledge settings*.
- Indexing runs in the background through `bin/kb-worker.php` (queue + retries). Run it from cron every minute, or click the play button in the Knowledge dialog to process one queued document manually:
  ```bash
  * * * * * php /path/to/php-webui/bin/kb-worker.php --once
  ```
  Allow 25 MB uploads (`upload_max_filesize`, `post_max_size`).

> Documents are sent to the OCR provider you configure, and chunk text to the embedding provider. With local Ollama/LM Studio servers both can stay on-premises (OCR then supports images only). If that is not acceptable, keep the knowledge base disabled.

> Retrieved text is treated as untrusted data and wrapped in delimiters, but prompt injection can never be fully eliminated. Only index documents you trust.

### Strict mode

Enable **Strict knowledge mode** in *Settings → Embeddings & OCR* to keep answers inside the knowledge base:

- the model is instructed to answer **only** from the retrieved excerpts and to cite `[n]` for every claim;
- when no relevant excerpt is retrieved, the assistant replies **“Not found in the knowledge base.”** without calling the model (no tokens spent);
- answers that do not cite any source are marked with a visible warning.

Strict mode is enforced through the prompt and retrieval guards. For high-stakes material (exams, regulations), review answers or add an external verification step; no LLM can guarantee perfect containment.

### External vector search (Qdrant)

You can attach a **read-only** Qdrant collection as an optional knowledge base. The application never writes to Qdrant; it only embeds the query and reads results.

1. Run Qdrant locally (for example on `http://127.0.0.1:6333`) and prepare a collection (the example uses `edupedia_model_1` with **1024** dimensions and `Cosine` distance).
2. Run the same embedding model used to build the collection. For `bge-m3`, Ollama works well:
   ```bash
   ollama pull bge-m3
   ```
   Use `http://127.0.0.1:11434/api/embed` as the embedding endpoint.
3. Allow local hosts in `.env`:
   ```
   SSRF_ALLOWED_HOSTS=127.0.0.1:11434,127.0.0.1:6333
   ```
4. Open **Settings → Artificial intelligence → Qdrant**, enable it, fill the URL, collection, embedding endpoint/model/dimension, then press **Test connection**.
5. The collection appears in the knowledge panel as an external, read-only base. Select it in the chat to include its results.

Expected payload fields (auto-discovered): `text`, `source`, `page`. Results are fused with local FTS5 retrieval using reciprocal rank fusion, so local and external bases can be used together. When Qdrant is unreachable, the app logs the error and continues with local results.

---

## Configuration

All settings live in `.env`:

| Variable | Default | Description |
|---|---|---|
| `APP_NAME` | `PHP WebUI` | Fallback application name (the admin **Platform Name** overrides it in the UI). |
| `APP_ENV` | `production` | `production` or `local`. |
| `APP_DEBUG` | `false` | Never enable in production. |
| `APP_URL` | `http://localhost` | Public base URL (optional, kept for reverse-proxy setups). |
| `APP_KEY` | *(empty)* | Optional 32+ char secret. If empty, a key is generated in `storage/app.key`. |
| `ALLOW_REGISTRATION` | `true` | Allow self-service sign-ups after the admin exists. |
| `GUEST_CHAT_ENABLED` | `false` | Environment fallback for guest access; the admin panel toggle wins. |
| `GUEST_DAILY_MESSAGES` | `10` | Default daily message limit for guests. |
| `GUEST_MODE_KEY` | `fast` | Mode used for guest chats (provider/model mapping). |
| `RAG_ENABLED` | `true` | Environment fallback for the knowledge base; the admin toggle wins. |
| `RAG_TOP_K` | `6` | Chunks retrieved per question. |
| `RAG_MAX_CONTEXT_TOKENS` | `3000` | Token budget for injected knowledge. |
| `RAG_MAX_PAGES` | `200` | Maximum pages per indexed document. |
| `DB_PATH` | `storage/database/php-webui.sqlite` | SQLite file path (relative to the project root or absolute). |
| `MAX_UPLOAD_BYTES` | `5242880` | Maximum upload size (5 MB). |
| `RATE_LIMIT_CHAT_PER_MIN` | `30` | Chat requests allowed per minute per IP. |
| `RATE_LIMIT_AUTH_PER_MIN` | `10` | Login/registration attempts per minute per IP. |
| `RATE_LIMIT_API_PER_MIN` | `60` | External API requests per minute per IP. |
| `SSRF_ALLOWED_HOSTS` | *(empty)* | Comma-separated `host` or `host:port` allowed to resolve to private addresses. Only needed for local LLM servers. |

Platform settings (site name, logo, registration toggle, maintenance mode, external API, provider keys) are stored in the database and managed from the admin panel.

---

## Production Deployment

### Nginx

An example virtual host is provided in [`nginx.conf.example`](nginx.conf.example). The essentials:

```nginx
root /var/www/php-webui/public;
index index.php;

location / {
    try_files $uri $uri/ /index.php?$query_string;
}

location ~ \.php$ {
    include snippets/fastcgi-php.conf;
    fastcgi_pass php_upstream;
}

location ~ ^/(app|config|database|routes|storage|templates|vendor)/ { deny all; }
location ~ /\. { deny all; }
```

### Apache

Point `DocumentRoot` to `public/` and make sure `mod_rewrite` and `AllowOverride All` are enabled. The included [`public/.htaccess`](public/.htaccess) handles routing, and the root [`.htaccess`](.htaccess) blocks internal directories.

### Permissions

```bash
chown -R www-data:www-data storage
chmod -R 750 storage
```

`storage/database/`, `storage/uploads/`, `storage/logs/`, and `storage/app.key` must be writable by PHP but **never** publicly served.

### Hardening checklist

- [ ] Serve over HTTPS only and keep the document root on `public/`.
- [ ] Set `APP_ENV=production` and `APP_DEBUG=false`.
- [ ] Keep `storage/app.key` backed up and out of version control (it decrypts provider keys).
- [ ] Back up `storage/database/php-webui.sqlite` regularly (stop writes or use `sqlite3 .backup`).
- [ ] Disable registration after creating your team.
- [ ] Restrict admin accounts and rotate provider keys periodically.
- [ ] Add fail2ban or a reverse-proxy rate limit in front of `/api/auth/*`.

---

## External REST API

Enable the API in **Settings → Platform & API**, generate a bearer token, then call the OpenAI-compatible endpoint:

```bash
curl -X POST https://chat.example.com/api/v1/chat/completions \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "model": "gpt-4o-mini",
    "mode": "fast",
    "messages": [
      { "role": "user", "content": "Summarize our refund policy in two lines." }
    ]
  }'
```

Request fields:

| Field | Required | Notes |
|---|---|---|
| `messages` | one of | Array of `{role, content}`. The `system` role is ignored on purpose. |
| `prompt` | one of | Shorthand for a single user message. |
| `model` | no | Model override; falls back to the selected mode/provider default. |
| `mode` | no | One of `fast`, `build`, `auto`, `expert`, `heavy`. |
| `provider_id` | no | Force a specific configured provider. |

The response follows the OpenAI `chat.completion` shape (`choices[0].message.content`, `usage.total_tokens`).

---

## Local LLMs (Ollama, LM Studio)

PHP WebUI can talk to any server that exposes an OpenAI-compatible API, including models running on your own machine or LAN. Local endpoints are blocked by the default SSRF protection, so the host must be explicitly allowlisted.

1. Add the endpoint to `.env` (comma-separated, `host` or `host:port`):

   ```env
   # Tighter: allow only this host and port
   SSRF_ALLOWED_HOSTS=127.0.0.1:11434
   # Multiple servers
   # SSRF_ALLOWED_HOSTS=127.0.0.1:11434,192.168.1.50,ollama.internal
   ```

2. Restart PHP / PHP-FPM so the new value is loaded.

3. In **Settings → AI Providers → Add Custom Provider**, choose the driver `Custom OpenAI-Compatible API` and enter the base endpoint. `/chat/completions` is appended automatically.

4. Set the default model to the local model ID (for example `llama3.1:8b`).

| Server | Base endpoint | Notes |
|---|---|---|
| Ollama | `http://127.0.0.1:11434/v1` | Set `OLLAMA_HOST=0.0.0.0` when PHP runs in another container or VM |
| LM Studio | `http://127.0.0.1:1234/v1` | Enable “Serve on Local Network” if the server is remote |
| llama.cpp (`llama-server`) | `http://127.0.0.1:8080/v1` | |
| vLLM | `http://127.0.0.1:8000/v1` | |

**Security note:** entries in `SSRF_ALLOWED_HOSTS` bypass the private-IP protection for those hosts only. List only servers you control, prefer `host:port` over a bare host, and keep the list empty on public deployments that do not use a local model.

Driver behaviour: the API key is optional (a `Bearer` header is still sent, which local servers ignore), streaming works over SSE, and images are forwarded as data URLs when the model supports vision. PDF files are not forwarded through the OpenAI-compatible driver, and token counts are estimated when the server does not return `usage`.

---

## Project Structure

```text
php-webui/
├── app/
│   ├── Controllers/        Auth, Chat, Settings, Upload, Api
│   ├── Models/             User, Conversation, Message, Provider, Settings, AppSettings, Attachment
│   ├── Services/
│   │   ├── AI/             ProviderManager + OpenAI/Gemini/Claude adapters
│   │   ├── Security/       Session, Crypto, RateLimiter, SsrfGuard, GuestQuota, InputValidator
│   │   ├── Rag/            DeepSeek OCR, Gemini embeddings, chunking, hybrid retrieval
│   │   └── ContentRenderer/Server-side Markdown/BBCode renderer
│   ├── Middleware/         AuthMiddleware (session, CSRF, roles, rate limits)
│   └── Helpers/            Database, Env, Response, Logger, I18n
├── config/app.php          Central configuration
├── database/migrations/    SQL migrations (auto-applied)
├── public/                 Document root (index.php, assets/)
├── routes/web.php          Route definitions
├── templates/              PHP templates (layout, auth, settings, components)
├── storage/                SQLite DB, uploads, knowledge docs, logs, app.key (not public)
├── docs/screenshots/       Place screenshots for the README here
├── bin/kb-worker.php        Background knowledge indexing worker (cron)
├── router.php              Router for PHP's built-in development server
├── nginx.conf.example
├── .htaccess
├── composer.json
└── README.md
```

Data flow: `public/index.php` → FlightPHP router → controller → model/service → SQLite, with templates rendering the shell and JSON/SSE endpoints driving the UI.

---

## Security

Please **do not** open public issues for security problems — see [SECURITY.md](SECURITY.md) for the private reporting process.

Operational notes:

- Provider API keys are encrypted with a key in `storage/app.key`. Losing that file means re-entering every provider key; leaking it means rotating them.
- Uploads are validated by MIME type and extension, but they are still user content: keep `storage/uploads/` outside the document root.
- The external API token is stored as a SHA-256 hash and shown only once at generation time.
- HTML/SVG preview runs inside a sandboxed iframe without `allow-same-origin` or `allow-scripts`; the page CSP blocks inline scripts too, so a preview cannot reach the app, its cookies, or local storage.

---

## Roadmap

Planned and welcome contributions:

- Password change and reset flows, plus optional TOTP two-factor authentication.
- Enforced per-user / per-organization token quotas (currently tracked, not enforced).
- Automated tests (PHPUnit) and CI (PHPStan, PHP-CS-Fixer).
- Docker image and a one-command deployment recipe.
- Self-hosted frontend assets (removing the CDN dependency) with Subresource Integrity.
- Conversation pagination and context-window management for long chats.

---

## Contributing

Contributions are welcome. Please read [CONTRIBUTING.md](CONTRIBUTING.md) first, keep the stack lightweight (no npm, no heavy frameworks), and open a pull request against `main`.

```bash
composer install
php -l app/Controllers/ChatController.php   # syntax check any file you touch
```

---

## License

Released under the [MIT License](LICENSE).

---

## نبذة بالعربية

**PHP WebUI** واجهة محادثة ذكاء اصطناعي خفيفة تُثبَّت على استضافة PHP عادية، وتوجَّه أساسًا إلى **الشركات الصغيرة والمنظمات** التي تريد استخدام الذكاء الاصطناعي مع الحفاظ على بياناتها داخل خوادمها. تعمل مع OpenAI وGemini وClaude وGroq وxAI وOpenRouter وأي واجهة متوافقة مع OpenAI، وتدعم البث المباشر للردود، والمرفقات (صور وPDF)، والوضع الخاص، ووضع لوحة تحكم لإدارة المزوّدين والنماذج والمستخدمين. وتتضمّن **قاعدة معرفة RAG** متكاملة: رفع المستندات، وOCR للملفات الممسوحة، وبحث هجين بالكلمات والمتجهات، واستشهادات بالمصادر، ووضعًا صارمًا يجيب من قاعدة المعرفة فقط. كما تدعم تثبيت المحادثات، وعرض قائمة مصادر مرقّمة أسفل الإجابات، ومعاينة النص المستخرج من كل مستند. كل البيانات تُخزَّن محليًا في ملف SQLite واحد، دون أي تتبّع أو خدمة سحابية خارجية.

---

## Credits

**PHP WebUI** — Developed by [AQ](https://github.com/Adel-Qusay).
