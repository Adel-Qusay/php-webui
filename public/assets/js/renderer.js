(() => {
    'use strict';

    const SAFE_COLORS = new Set([
        'red', 'blue', 'green', 'yellow', 'orange', 'purple', 'pink',
        'gray', 'grey', 'white', 'black', 'cyan', 'magenta', 'teal',
        'navy', 'gold', 'silver', 'lime', 'olive', 'maroon', 'aqua',
    ]);

    const LANG_ALIASES = {
        'c++': 'cpp',
        'c#': 'csharp',
        'cs': 'csharp',
        'js': 'javascript',
        'ts': 'typescript',
        'py': 'python',
        'sh': 'bash',
        'ps1': 'powershell',
        'yml': 'yaml',
        'md': 'markdown',
    };

    function escapeHtml(str) {
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function normalizeLang(lang) {
        const clean = String(lang || '').trim().toLowerCase();
        if (!clean) return '';
        if (LANG_ALIASES[clean]) return LANG_ALIASES[clean];
        return clean.replace(/[^a-z0-9_-]/g, '');
    }

    function sanitizeUrl(raw, allowMailto) {
        const txt = String(raw || '')
            .replace(/&amp;/g, '&')
            .replace(/&#039;/g, "'")
            .replace(/&quot;/g, '"')
            .trim();
        if (!txt || /[\x00-\x1F\x7F\s]/.test(txt)) return null;
        try {
            const parsed = new URL(txt);
            const allowed = allowMailto ? ['http:', 'https:', 'mailto:'] : ['http:', 'https:'];
            if (!allowed.includes(parsed.protocol)) return null;
            return parsed.href;
        } catch {
            return null;
        }
    }

    function sanitizeColor(val) {
        const c = String(val || '').trim().toLowerCase();
        if (/^#(?:[0-9a-f]{3}|[0-9a-f]{6})$/.test(c)) return c;
        return SAFE_COLORS.has(c) ? c : null;
    }

    function sanitizeSize(val) {
        const s = String(val || '').trim().toLowerCase();
        if (s.endsWith('px')) {
            const n = parseInt(s.slice(0, -2), 10);
            return n >= 10 && n <= 32 ? `${n}px` : null;
        }
        const n = parseInt(s, 10);
        if (n >= 1 && n <= 7) {
            const map = { 1: '0.75rem', 2: '0.875rem', 3: '1rem', 4: '1.125rem', 5: '1.25rem', 6: '1.5rem', 7: '1.75rem' };
            return map[n];
        }
        return n >= 10 && n <= 32 ? `${n}px` : null;
    }

    function renderStreaming(raw) {
        const placeholders = [];
        const addPh = (html) => {
            const token = `\x1APH${placeholders.length}\x1A`;
            placeholders.push(html);
            return token;
        };

        let text = String(raw || '').replace(/\r\n?/g, '\n').replace(/\x1A/g, '');

        // Handle fenced code blocks (including an unclosed block still streaming!)
        text = text.replace(/^[ \t]*(`{3,}|~{3,})([^\n]*)(?:\n|(?![\s\S]))([\s\S]*?)(?:^[ \t]*\1[ \t]*$|(?![\s\S]))/gm, (_, fence, langRaw, code) => {
            const lang = normalizeLang(langRaw);
            const label = lang || 'code';
            const cls = lang ? `language-${lang}` : 'ec-code-auto';
            const html = `<div class="ec-code-block" dir="ltr">`
                + `<div class="ec-code-header"><span class="ec-code-lang">${escapeHtml(label)}</span>`
                + `<button type="button" class="ec-copy-code-btn" data-copy-code="1"><i class="bi bi-clipboard"></i> <span data-copy-label>Copy</span></button></div>`
                + `<pre><code class="${escapeHtml(cls)}">${escapeHtml(code.replace(/\n$/, ''))}</code></pre></div>`;
            return `\n${addPh(html)}\n`;
        });

        // BBCode [code] blocks
        text = text.replace(/\[code(?:=([a-zA-Z0-9_+#.-]{1,32}))?\]([\s\S]*?)\[\/code\]/gi, (_, langRaw, code) => {
            const lang = normalizeLang(langRaw || '');
            const label = lang || 'code';
            const cls = lang ? `language-${lang}` : 'ec-code-auto';
            const html = `<div class="ec-code-block" dir="ltr">`
                + `<div class="ec-code-header"><span class="ec-code-lang">${escapeHtml(label)}</span>`
                + `<button type="button" class="ec-copy-code-btn" data-copy-code="1"><i class="bi bi-clipboard"></i> <span data-copy-label>Copy</span></button></div>`
                + `<pre><code class="${escapeHtml(cls)}">${escapeHtml(code.replace(/^\n+|\n+$/g, ''))}</code></pre></div>`;
            return `\n${addPh(html)}\n`;
        });

        // Inline code
        text = text.replace(/`([^`\n]+)`/g, (_, code) => addPh(`<code class="ec-inline-code" dir="ltr">${escapeHtml(code)}</code>`));

        // Escape all remaining HTML
        text = escapeHtml(text);

        // BBCode safe pass (innermost-first so nested tags resolve properly)
        const noInner = '(?!\\[(?:b|i|u|s|center|quote|color|size|url|img)(?:=|\\]))';
        const reSimple = new RegExp(`\\[(b|i|u|s|center)\\]((?:${noInner}[\\s\\S])*?)\\[\\/\\1\\]`, 'gi');
        const reQuote = new RegExp(`\\[quote(?:=([^\\[\\]]{1,80}))?\\]((?:${noInner}[\\s\\S])*?)\\[\\/quote\\]`, 'gi');
        const reColor = new RegExp(`\\[color=([^\\[\\]\\s]{1,32})\\]((?:${noInner}[\\s\\S])*?)\\[\\/color\\]`, 'gi');
        const reSize = new RegExp(`\\[size=([0-9]{1,2}(?:px)?)\\]((?:${noInner}[\\s\\S])*?)\\[\\/size\\]`, 'gi');
        const reUrlLbl = new RegExp(`\\[url=([^\\[\\]]+)\\]((?:${noInner}[\\s\\S])*?)\\[\\/url\\]`, 'gi');

        for (let depth = 0; depth < 8; depth++) {
            const prev = text;
            text = text
                .replace(reSimple, (_, tag, inner) => {
                    const t = tag.toLowerCase();
                    if (t === 'b') return addPh(`<strong>${inner}</strong>`);
                    if (t === 'i') return addPh(`<em>${inner}</em>`);
                    if (t === 'u') return addPh(`<u>${inner}</u>`);
                    if (t === 's') return addPh(`<del>${inner}</del>`);
                    return addPh(`<div class="text-center">${inner}</div>`);
                })
                .replace(reQuote, (_, author, inner) => {
                    const hdr = author ? `<div class="ec-quote-author">${author.trim()}</div>` : '';
                    return addPh(`<blockquote class="ec-quote">${hdr}${inner.trim().replace(/\n/g, '<br>')}</blockquote>`);
                })
                .replace(reColor, (_, col, inner) => {
                    const c = sanitizeColor(col);
                    return c ? addPh(`<span style="color:${c}">${inner}</span>`) : inner;
                })
                .replace(reSize, (_, sz, inner) => {
                    const s = sanitizeSize(sz);
                    return s ? addPh(`<span style="font-size:${s}">${inner}</span>`) : inner;
                })
                .replace(reUrlLbl, (_, url, inner) => {
                    const safe = sanitizeUrl(url, true);
                    return safe ? addPh(`<a href="${escapeHtml(safe)}" target="_blank" rel="noopener noreferrer nofollow">${inner}</a>`) : inner;
                })
                .replace(/\[url\]([^\[\]\s]+)\[\/url\]/gi, (_, url) => {
                    const safe = sanitizeUrl(url, true);
                    return safe ? addPh(`<a href="${escapeHtml(safe)}" target="_blank" rel="noopener noreferrer nofollow">${escapeHtml(safe)}</a>`) : url;
                })
                .replace(/\[img\]([^\[\]\s]+)\[\/img\]/gi, (_, url) => {
                    const safe = sanitizeUrl(url, false);
                    return safe ? addPh(`<img src="${escapeHtml(safe)}" alt="Image" loading="lazy" class="ec-img">`) : url;
                });
            if (text === prev) break;
        }

        const inlineMd = (s) => s
            .replace(/!\[([^\]]*)\]\(([^)\s]+)\)/g, (m, alt, url) => {
                const safe = sanitizeUrl(url, false);
                return safe ? addPh(`<img src="${escapeHtml(safe)}" alt="${alt}" loading="lazy" class="ec-img">`) : m;
            })
            .replace(/\[([^\]]+)\]\(([^)\s]+)\)/g, (_, label, url) => {
                const safe = sanitizeUrl(url, true);
                return safe ? addPh(`<a href="${escapeHtml(safe)}" target="_blank" rel="noopener noreferrer nofollow">${label}</a>`) : label;
            })
            .replace(/\*\*\*(.+?)\*\*\*/gs, '<strong><em>$1</em></strong>')
            .replace(/\*\*(.+?)\*\*/gs, '<strong>$1</strong>')
            .replace(/__(.+?)__/gs, '<strong>$1</strong>')
            .replace(/~~(.+?)~~/gs, '<del>$1</del>')
            .replace(/(?<!\*)\*(?!\s)(.+?)(?<!\s)\*(?!\*)/gs, '<em>$1</em>');

        const lines = text.split('\n');
        const out = [];
        let i = 0;

        while (i < lines.length) {
            const line = lines[i];
            const trimmed = line.trim();

            if (!trimmed) {
                i++;
                continue;
            }
            if (/^\x1APH\d+\x1A$/.test(trimmed)) {
                out.push(trimmed);
                i++;
                continue;
            }
            if (/^(?:---+|___+|\*\*\*+)$/.test(trimmed)) {
                out.push('<hr class="ec-hr">');
                i++;
                continue;
            }
            const hm = trimmed.match(/^(#{1,6})\s+(.+?)\s*#*$/);
            if (hm) {
                const lvl = hm[1].length;
                out.push(`<h${lvl} class="ec-h${lvl}">${inlineMd(hm[2])}</h${lvl}>`);
                i++;
                continue;
            }
            if (/^&gt;\s?/.test(trimmed)) {
                const q = [];
                while (i < lines.length && /^&gt;\s?(.*)$/.test(lines[i].trim())) {
                    q.push(inlineMd(lines[i].trim().replace(/^&gt;\s?/, '')));
                    i++;
                }
                out.push(`<blockquote class="ec-quote">${q.join('<br>')}</blockquote>`);
                continue;
            }
            if (/^[ \t]*(?:[-*+]|\d+\.)\s+/.test(line)) {
                const ordered = /^[ \t]*\d+\.\s+/.test(line);
                const tag = ordered ? 'ol' : 'ul';
                const items = [];
                while (i < lines.length) {
                    const lm = lines[i].match(/^[ \t]*(?:([-*+])|(\d+)\.)\s+(.*)$/);
                    if (!lm || (Boolean(lm[2]) !== ordered && items.length > 0)) break;
                    items.push(`<li>${inlineMd(lm[3])}</li>`);
                    i++;
                }
                out.push(`<${tag} class="ec-list">${items.join('')}</${tag}>`);
                continue;
            }

            const p = [];
            while (i < lines.length) {
                const cur = lines[i];
                const curT = cur.trim();
                if (!curT || /^\x1APH\d+\x1A$/.test(curT) || /^(?:---+|___+|\*\*\*+)$/.test(curT) || /^(#{1,6})\s+/.test(curT) || /^&gt;\s?/.test(curT) || /^[ \t]*(?:[-*+]|\d+\.)\s+/.test(cur)) {
                    break;
                }
                p.push(inlineMd(cur));
                i++;
            }
            if (p.length) {
                out.push(`<p>${p.join('<br>')}</p>`);
            }
        }

        let html = out.join('\n');
        for (let pass = 0; pass < 16; pass++) {
            if (!html.includes('\x1APH')) break;
            const next = html.replace(/\x1APH(\d+)\x1A/g, (_, idx) => placeholders[Number(idx)] ?? '');
            if (next === html) break;
            html = next;
        }
        return html;
    }

    const PREVIEWABLE_LANGS = new Set(['html', 'svg', 'xml', 'xhtml']);

    let previewOverlay = null;

    function buildPreviewDocument(code, lang) {
        const csp = "default-src 'none'; img-src data: https:; style-src 'unsafe-inline' https:; font-src data: https:; media-src data: https:;";
        const body = lang === 'svg' ? `<div class="ec-svg-stage">${code}</div>` : code;
        return '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8">'
            + '<meta name="viewport" content="width=device-width, initial-scale=1">'
            + `<meta http-equiv="Content-Security-Policy" content="${csp}">`
            + '<style>html,body{margin:0;min-height:100%;background:#fff;color:#111;font-family:system-ui,-apple-system,"Segoe UI",sans-serif}'
            + '.ec-svg-stage{display:flex;align-items:center;justify-content:center;min-height:100vh;padding:24px;box-sizing:border-box}</style>'
            + '</head><body>' + body + '</body></html>';
    }

    function ensurePreviewOverlay() {
        if (previewOverlay || typeof document === 'undefined') {
            return previewOverlay;
        }
        previewOverlay = document.createElement('div');
        previewOverlay.className = 'ec-preview-overlay d-none';
        previewOverlay.innerHTML = '<div class="ec-preview-dialog" role="dialog" aria-modal="true">'
            + '<div class="ec-preview-header"><span class="ec-preview-title"></span>'
            + '<button type="button" class="ec-icon-btn ec-preview-close" aria-label="Close"><i class="bi bi-x-lg"></i></button></div>'
            + '<div class="ec-preview-frame-wrap"></div></div>';
        document.body.appendChild(previewOverlay);
        previewOverlay.addEventListener('click', (event) => {
            if (event.target === previewOverlay) {
                closeHtmlPreview();
            }
        });
        previewOverlay.querySelector('.ec-preview-close')?.addEventListener('click', () => closeHtmlPreview());
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && previewOverlay && !previewOverlay.classList.contains('d-none')) {
                closeHtmlPreview();
            }
        });
        return previewOverlay;
    }

    function openHtmlPreview(code, lang) {
        const overlay = ensurePreviewOverlay();
        if (!overlay) return;
        const wrap = overlay.querySelector('.ec-preview-frame-wrap');
        const title = overlay.querySelector('.ec-preview-title');
        if (!wrap || !title) return;

        wrap.innerHTML = '';
        const iframe = document.createElement('iframe');
        iframe.className = 'ec-preview-frame';
        iframe.setAttribute('sandbox', 'allow-forms allow-modals allow-popups');
        iframe.setAttribute('referrerpolicy', 'no-referrer');
        iframe.setAttribute('title', `${String(lang).toUpperCase()} preview`);
        iframe.srcdoc = buildPreviewDocument(String(code || ''), String(lang || '').toLowerCase());
        wrap.appendChild(iframe);

        title.textContent = `${String(lang).toUpperCase()} preview`;
        overlay.classList.remove('d-none');
        overlay.querySelector('.ec-preview-close')?.focus();
    }

    function closeHtmlPreview() {
        if (!previewOverlay) return;
        previewOverlay.classList.add('d-none');
        const wrap = previewOverlay.querySelector('.ec-preview-frame-wrap');
        if (wrap) wrap.innerHTML = '';
    }

    function enhanceCodeBlocks(container, copyLabel, copiedLabel, previewLabel) {
        if (!container) return;
        const blocks = container.querySelectorAll('pre code');
        blocks.forEach((codeEl) => {
            if (typeof hljs !== 'undefined' && !codeEl.dataset.highlighted) {
                try {
                    const langMatch = Array.from(codeEl.classList).find((c) => c.startsWith('language-'));
                    const langName = langMatch ? langMatch.slice(9) : '';
                    const isSupported = langName && typeof hljs.getLanguage === 'function' && Boolean(hljs.getLanguage(langName));

                    if (codeEl.classList.contains('ec-code-auto') || !isSupported) {
                        const text = codeEl.textContent || '';
                        const auto = hljs.highlightAuto(text);
                        codeEl.innerHTML = auto.value;
                        codeEl.classList.add('hljs');
                        if (auto.language && !langName) {
                            const langSpan = codeEl.closest('.ec-code-block')?.querySelector('.ec-code-lang');
                            if (langSpan) langSpan.textContent = auto.language;
                        }
                    } else {
                        hljs.highlightElement(codeEl);
                    }
                    codeEl.dataset.highlighted = '1';
                } catch {
                    // ignore highlight errors
                }
            }

            const langMatch = Array.from(codeEl.classList).find((c) => c.startsWith('language-'));
            const previewLang = langMatch ? langMatch.slice(9).toLowerCase() : '';
            const blockEl = codeEl.closest('.ec-code-block');
            const headerEl = blockEl?.querySelector('.ec-code-header');
            if (
                blockEl
                && headerEl
                && PREVIEWABLE_LANGS.has(previewLang)
                && !headerEl.querySelector('[data-preview-code]')
            ) {
                const previewBtn = document.createElement('button');
                previewBtn.type = 'button';
                previewBtn.className = 'ec-copy-code-btn';
                previewBtn.dataset.previewCode = '1';
                previewBtn.title = previewLabel || 'Preview';
                const icon = document.createElement('i');
                icon.className = 'bi bi-eye';
                const label = document.createElement('span');
                label.textContent = previewLabel || 'Preview';
                previewBtn.append(icon, label);
                previewBtn.addEventListener('click', () => {
                    openHtmlPreview(codeEl.textContent || '', previewLang);
                });
                headerEl.insertBefore(previewBtn, headerEl.querySelector('[data-copy-code]'));
            }
        });

        container.querySelectorAll('[data-copy-code]').forEach((btn) => {
            const lbl = btn.querySelector('[data-copy-label]');
            if (lbl && copyLabel && lbl.textContent === 'Copy') {
                lbl.textContent = copyLabel;
            }
            if (btn.dataset.boundCopy) return;
            btn.dataset.boundCopy = '1';
            btn.addEventListener('click', async () => {
                const code = btn.closest('.ec-code-block')?.querySelector('pre code')?.textContent || '';
                try {
                    await navigator.clipboard.writeText(code);
                    if (lbl) {
                        lbl.textContent = copiedLabel || 'Copied';
                        setTimeout(() => { lbl.textContent = copyLabel || 'Copy'; }, 1500);
                    }
                } catch {
                    // ignore clipboard rejection
                }
            });
        });
    }

    window.phpWebUIRenderer = {
        renderStreaming,
        enhanceCodeBlocks,
        escapeHtml,
        openHtmlPreview,
    };
})();
