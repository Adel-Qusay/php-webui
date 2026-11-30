<?php

declare(strict_types=1);

namespace App\Services\ContentRenderer;

final class ContentRenderer
{
    private const SAFE_COLORS = [
        'red', 'blue', 'green', 'yellow', 'orange', 'purple', 'pink',
        'gray', 'grey', 'white', 'black', 'cyan', 'magenta', 'teal',
        'navy', 'gold', 'silver', 'lime', 'olive', 'maroon', 'aqua',
    ];

    private const PLACEHOLDER_PREFIX = "\x1A";

    /** @var array<string, string> */
    private array $placeholders = [];

    private int $placeholderSeq = 0;

    public function render(string $raw): string
    {
        $this->placeholders = [];
        $this->placeholderSeq = 0;

        $text = str_replace(["\r\n", "\r"], "\n", $raw);
        $text = str_replace(self::PLACEHOLDER_PREFIX, '', $text);

        // 1. Extract Markdown fenced code blocks (``` or ~~~) BEFORE escaping.
        //    The trailing (?![\s\S]) alternative treats an unterminated fence at
        //    the end of the text as a code block (mirrors the streaming renderer).
        $text = (string) preg_replace_callback(
            '/^[ \t]*(`{3,}|~{3,})([^\n]*)(?:\n|(?![\s\S]))([\s\S]*?)(?:^[ \t]*\1[ \t]*$|(?![\s\S]))/m',
            function (array $m): string {
                $lang = trim($m[2]);
                return $this->storeCodeBlock($m[3], $lang);
            },
            $text
        );

        // 2. Extract BBCode [code] and [code=lang] blocks BEFORE escaping
        $text = (string) preg_replace_callback(
            '/\[code(?:=([a-zA-Z0-9_+#.-]{1,32}))?\]([\s\S]*?)\[\/code\]/i',
            function (array $m): string {
                $lang = trim($m[1] ?? '');
                $code = ltrim($m[2], "\n");
                $code = rtrim($code, "\n");
                return $this->storeCodeBlock($code, $lang);
            },
            $text
        );

        // 3. Extract inline code `...` BEFORE escaping
        $text = (string) preg_replace_callback(
            '/`([^`\n]+)`/',
            function (array $m): string {
                $escaped = $this->esc($m[1]);
                return $this->addPlaceholder('<code class="ec-inline-code" dir="ltr">' . $escaped . '</code>');
            },
            $text
        );

        // 4. Escape ALL remaining HTML so raw HTML/JS can never execute
        $text = $this->esc($text);

        // 5. Parse BBCode safely on escaped text
        $text = $this->parseBBCode($text);

        // 6. Parse Markdown blocks & inline formatting
        $html = $this->parseMarkdownBlocks($text);

        // 7. Restore placeholders (recursive in case inline code was inside BBCode/Markdown)
        $html = $this->restorePlaceholders($html);

        return $html;
    }

    private function storeCodeBlock(string $code, string $lang): string
    {
        $cleanLang = $this->normalizeLang($lang);
        $label = $cleanLang !== '' ? $cleanLang : 'code';
        $codeClass = $cleanLang !== '' ? 'language-' . $cleanLang : 'ec-code-auto';
        $escapedCode = $this->esc(rtrim($code, "\n"));

        $block = '<div class="ec-code-block" dir="ltr">'
            . '<div class="ec-code-header">'
            . '<span class="ec-code-lang">' . $this->esc($label) . '</span>'
            . '<button type="button" class="ec-copy-code-btn" data-copy-code="1" aria-label="Copy code">'
            . '<i class="bi bi-clipboard"></i> <span data-copy-label>Copy</span>'
            . '</button>'
            . '</div>'
            . '<pre><code class="' . $this->esc($codeClass) . '">' . $escapedCode . '</code></pre>'
            . '</div>';

        return "\n" . $this->addPlaceholder($block) . "\n";
    }

    private function addPlaceholder(string $html): string
    {
        $token = self::PLACEHOLDER_PREFIX . 'PH' . ($this->placeholderSeq++) . self::PLACEHOLDER_PREFIX;
        $this->placeholders[$token] = $html;
        return $token;
    }

    private function restorePlaceholders(string $html): string
    {
        if ($this->placeholders === []) {
            return $html;
        }
        for ($i = 0; $i < 16; $i++) {
            if (!str_contains($html, self::PLACEHOLDER_PREFIX)) {
                break;
            }
            $next = strtr($html, $this->placeholders);
            if ($next === $html) {
                break;
            }
            $html = $next;
        }
        return $html;
    }

    private function parseBBCode(string $text): string
    {
        // Process [list] blocks first (supports nested lists up to 5 passes)
        for ($pass = 0; $pass < 5; $pass++) {
            $prev = $text;
            $text = (string) preg_replace_callback(
                '/\[list(?:=(1|a|i))?\]((?:(?!\[list(?:=(?:1|a|i))?\]).)*?)\[\/list\]/is',
                function (array $m): string {
                    $isOrdered = ($m[1] ?? '') !== '';
                    $tag = $isOrdered ? 'ol' : 'ul';
                    $body = trim($m[2]);
                    $parts = preg_split('/\[\*\]/i', $body);
                    if (!is_array($parts)) {
                        return $m[0];
                    }
                    $items = '';
                    foreach ($parts as $idx => $part) {
                        $itemText = trim($part);
                        if ($idx === 0 && $itemText === '') {
                            continue;
                        }
                        if ($itemText !== '') {
                            $items .= '<li>' . $this->parseInlineMarkdown($itemText) . '</li>';
                        }
                    }
                    if ($items === '') {
                        return $m[0];
                    }
                    return "\n" . $this->addPlaceholder("<{$tag} class=\"ec-list\">{$items}</{$tag}>") . "\n";
                },
                $text
            );
            if ($text === $prev) {
                break;
            }
        }

        // Negative lookahead ensuring innermost BBCode tags resolve first so nesting works cleanly
        $noInnerOpen = '(?!\[(?:b|i|u|s|center|quote|color|size|url|img)(?:=|\]))';

        // Iteratively resolve innermost-to-outermost BBCode tags up to depth 12
        for ($depth = 0; $depth < 12; $depth++) {
            $prev = $text;

            // Simple paired tags without attributes
            $text = (string) preg_replace_callback(
                '/\[(b|i|u|s|center)\]((?:' . $noInnerOpen . '.)*?)\[\/\1\]/is',
                function (array $m): string {
                    $tag = strtolower($m[1]);
                    $inner = $m[2];
                    return match ($tag) {
                        'b' => $this->addPlaceholder('<strong>' . $inner . '</strong>'),
                        'i' => $this->addPlaceholder('<em>' . $inner . '</em>'),
                        'u' => $this->addPlaceholder('<u>' . $inner . '</u>'),
                        's' => $this->addPlaceholder('<del>' . $inner . '</del>'),
                        'center' => $this->addPlaceholder('<div class="text-center">' . $inner . '</div>'),
                        default => $m[0],
                    };
                },
                $text
            );

            // [quote] and [quote=author]
            $text = (string) preg_replace_callback(
                '/\[quote(?:=([^\[\]]{1,80}))?\]((?:' . $noInnerOpen . '.)*?)\[\/quote\]/is',
                function (array $m): string {
                    $author = trim($m[1] ?? '');
                    $inner = trim($m[2]);
                    $header = $author !== '' ? '<div class="ec-quote-author">' . $author . '</div>' : '';
                    return $this->addPlaceholder('<blockquote class="ec-quote">' . $header . nl2br($inner, false) . '</blockquote>');
                },
                $text
            );

            // [color=...]
            $text = (string) preg_replace_callback(
                '/\[color=([^\[\]\s]{1,32})\]((?:' . $noInnerOpen . '.)*?)\[\/color\]/is',
                function (array $m): string {
                    $color = $this->sanitizeColor($m[1]);
                    if ($color === null) {
                        return $m[2];
                    }
                    return $this->addPlaceholder('<span style="color:' . $color . '">' . $m[2] . '</span>');
                },
                $text
            );

            // [size=...]
            $text = (string) preg_replace_callback(
                '/\[size=([0-9]{1,2}(?:px)?)\]((?:' . $noInnerOpen . '.)*?)\[\/size\]/is',
                function (array $m): string {
                    $sizeCss = $this->sanitizeSize($m[1]);
                    if ($sizeCss === null) {
                        return $m[2];
                    }
                    return $this->addPlaceholder('<span style="font-size:' . $sizeCss . '">' . $m[2] . '</span>');
                },
                $text
            );

            // [url]href[/url] and [url=href]label[/url]
            $text = (string) preg_replace_callback(
                '/\[url=([^\[\]]+)\]((?:' . $noInnerOpen . '.)*?)\[\/url\]/is',
                function (array $m): string {
                    $safeUrl = $this->sanitizeUrl($m[1], true);
                    if ($safeUrl === null) {
                        return $m[2];
                    }
                    return $this->addPlaceholder(
                        '<a href="' . $this->esc($safeUrl) . '" target="_blank" rel="noopener noreferrer nofollow">' . $m[2] . '</a>'
                    );
                },
                $text
            );

            $text = (string) preg_replace_callback(
                '/\[url\]([^\[\]\s]+)\[\/url\]/is',
                function (array $m): string {
                    $safeUrl = $this->sanitizeUrl($m[1], true);
                    if ($safeUrl === null) {
                        return $m[1];
                    }
                    $escUrl = $this->esc($safeUrl);
                    return $this->addPlaceholder(
                        '<a href="' . $escUrl . '" target="_blank" rel="noopener noreferrer nofollow">' . $escUrl . '</a>'
                    );
                },
                $text
            );

            // [img]url[/img]
            $text = (string) preg_replace_callback(
                '/\[img\]([^\[\]\s]+)\[\/img\]/is',
                function (array $m): string {
                    $safeUrl = $this->sanitizeUrl($m[1], false);
                    if ($safeUrl === null) {
                        return $m[1];
                    }
                    return $this->addPlaceholder(
                        '<img src="' . $this->esc($safeUrl) . '" alt="Image" loading="lazy" class="ec-img">'
                    );
                },
                $text
            );

            if ($text === $prev) {
                break;
            }
        }

        return $text;
    }

    private function parseMarkdownBlocks(string $text): string
    {
        $lines = explode("\n", $text);
        $count = count($lines);
        $out = [];
        $i = 0;

        while ($i < $count) {
            $line = $lines[$i];
            $trimmed = trim($line);

            // Blank line
            if ($trimmed === '') {
                $i++;
                continue;
            }

            // Standalone block placeholder (code block, BBCode list, etc.)
            if (preg_match('/^' . preg_quote(self::PLACEHOLDER_PREFIX, '/') . 'PH\d+' . preg_quote(self::PLACEHOLDER_PREFIX, '/') . '$/', $trimmed)) {
                $out[] = $trimmed;
                $i++;
                continue;
            }

            // Horizontal rule
            if (preg_match('/^(?:---+|___+|\*\*\*+)$/', $trimmed)) {
                $out[] = '<hr class="ec-hr">';
                $i++;
                continue;
            }

            // ATX Heading (# to ######)
            if (preg_match('/^(#{1,6})\s+(.+?)\s*#*$/', $trimmed, $hm)) {
                $level = strlen($hm[1]);
                $out[] = "<h{$level} class=\"ec-h{$level}\">" . $this->parseInlineMarkdown($hm[2]) . "</h{$level}>";
                $i++;
                continue;
            }

            // Blockquote (&gt; because text is already escaped!)
            if (preg_match('/^&gt;\s?(.*)$/', $trimmed)) {
                $quoteLines = [];
                while ($i < $count && preg_match('/^&gt;\s?(.*)$/', trim($lines[$i]), $qm)) {
                    $quoteLines[] = $this->parseInlineMarkdown($qm[1]);
                    $i++;
                }
                $out[] = '<blockquote class="ec-quote">' . implode('<br>', $quoteLines) . '</blockquote>';
                continue;
            }

            // GFM Table
            if ($i + 1 < $count && str_contains($line, '|') && $this->isTableSeparator($lines[$i + 1])) {
                $headers = $this->splitTableRow($line);
                $alignments = $this->parseTableAlignments($lines[$i + 1]);
                $i += 2;

                $thead = '<thead><tr>';
                foreach ($headers as $colIdx => $cell) {
                    $align = $alignments[$colIdx] ?? '';
                    $style = $align !== '' ? ' style="text-align:' . $align . '"' : '';
                    $thead .= "<th{$style}>" . $this->parseInlineMarkdown($cell) . '</th>';
                }
                $thead .= '</tr></thead>';

                $tbodyRows = '';
                while ($i < $count && trim($lines[$i]) !== '' && str_contains($lines[$i], '|')) {
                    $cells = $this->splitTableRow($lines[$i]);
                    $tbodyRows .= '<tr>';
                    foreach ($headers as $colIdx => $_) {
                        $cell = $cells[$colIdx] ?? '';
                        $align = $alignments[$colIdx] ?? '';
                        $style = $align !== '' ? ' style="text-align:' . $align . '"' : '';
                        $tbodyRows .= "<td{$style}>" . $this->parseInlineMarkdown($cell) . '</td>';
                    }
                    $tbodyRows .= '</tr>';
                    $i++;
                }

                $out[] = '<div class="ec-table-wrap"><table class="ec-table">' . $thead . '<tbody>' . $tbodyRows . '</tbody></table></div>';
                continue;
            }

            // Unordered or Ordered list (including checklists)
            if ($this->isListLine($line)) {
                $listHtml = $this->consumeList($lines, $i, $count);
                $out[] = $listHtml;
                continue;
            }

            // Paragraph
            $paraLines = [];
            while ($i < $count) {
                $curr = $lines[$i];
                $currTrim = trim($curr);
                if (
                    $currTrim === '' ||
                    preg_match('/^' . preg_quote(self::PLACEHOLDER_PREFIX, '/') . 'PH\d+' . preg_quote(self::PLACEHOLDER_PREFIX, '/') . '$/', $currTrim) ||
                    preg_match('/^(?:---+|___+|\*\*\*+)$/', $currTrim) ||
                    preg_match('/^(#{1,6})\s+/', $currTrim) ||
                    preg_match('/^&gt;\s?/', $currTrim) ||
                    $this->isListLine($curr) ||
                    ($i + 1 < $count && str_contains($curr, '|') && $this->isTableSeparator($lines[$i + 1]))
                ) {
                    break;
                }
                $paraLines[] = $this->parseInlineMarkdown($curr);
                $i++;
            }

            if ($paraLines !== []) {
                $out[] = '<p>' . implode('<br>', $paraLines) . '</p>';
            }
        }

        return implode("\n", $out);
    }

    private function isListLine(string $line): bool
    {
        return (bool) preg_match('/^[ \t]*(?:[-*+]|\d+\.)\s+/', $line);
    }

    private function consumeList(array $lines, int &$i, int $count): string
    {
        $first = $lines[$i];
        $isOrdered = (bool) preg_match('/^[ \t]*\d+\.\s+/', $first);
        $tag = $isOrdered ? 'ol' : 'ul';
        $items = [];

        while ($i < $count) {
            $line = $lines[$i];
            if (trim($line) === '') {
                break;
            }
            if (preg_match('/^[ \t]*(?:([-*+])|(\d+)\.)\s+(.*)$/', $line, $m)) {
                $lineOrdered = ($m[2] ?? '') !== '';
                if ($lineOrdered !== $isOrdered && $items !== []) {
                    break;
                }
                $content = $m[3];
                // Checklist item support
                if (preg_match('/^\[(x|X| )\]\s+(.*)$/', $content, $cm)) {
                    $checked = strtolower($cm[1]) === 'x';
                    $box = $checked
                        ? '<input type="checkbox" class="form-check-input me-2" checked disabled>'
                        : '<input type="checkbox" class="form-check-input me-2" disabled>';
                    $items[] = '<li class="ec-task-item">' . $box . '<span>' . $this->parseInlineMarkdown($cm[2]) . '</span></li>';
                } else {
                    $items[] = '<li>' . $this->parseInlineMarkdown($content) . '</li>';
                }
                $i++;
            } else {
                break;
            }
        }

        return "<{$tag} class=\"ec-list\">" . implode('', $items) . "</{$tag}>";
    }

    private function parseInlineMarkdown(string $text): string
    {
        // Markdown images ![alt](url)
        $text = (string) preg_replace_callback(
            '/!\[([^\]]*)\]\(([^)\s]+)\)/',
            function (array $m): string {
                $safeUrl = $this->sanitizeUrl($m[2], false);
                if ($safeUrl === null) {
                    return $m[0];
                }
                return $this->addPlaceholder(
                    '<img src="' . $this->esc($safeUrl) . '" alt="' . $m[1] . '" loading="lazy" class="ec-img">'
                );
            },
            $text
        );

        // Markdown links [label](url)
        $text = (string) preg_replace_callback(
            '/\[([^\]]+)\]\(([^)\s]+)\)/',
            function (array $m): string {
                $safeUrl = $this->sanitizeUrl($m[2], true);
                if ($safeUrl === null) {
                    return $m[1];
                }
                return $this->addPlaceholder(
                    '<a href="' . $this->esc($safeUrl) . '" target="_blank" rel="noopener noreferrer nofollow">' . $m[1] . '</a>'
                );
            },
            $text
        );

        // Bold + Italic ***text***
        $text = (string) preg_replace('/\*\*\*(.+?)\*\*\*/s', '<strong><em>$1</em></strong>', $text);
        // Bold **text** or __text__
        $text = (string) preg_replace('/\*\*(.+?)\*\*/s', '<strong>$1</strong>', $text);
        $text = (string) preg_replace('/__(.+?)__/s', '<strong>$1</strong>', $text);
        // Strikethrough ~~text~~
        $text = (string) preg_replace('/~~(.+?)~~/s', '<del>$1</del>', $text);
        // Italic *text* or _text_ (avoid breaking words with underscores like snake_case)
        $text = (string) preg_replace('/(?<!\*)\*(?!\s)(.+?)(?<!\s)\*(?!\*)/s', '<em>$1</em>', $text);
        $text = (string) preg_replace('/(?<![a-zA-Z0-9])_(?!\s)(.+?)(?<!\s)_(?![a-zA-Z0-9])/s', '<em>$1</em>', $text);

        return $text;
    }

    private function isTableSeparator(string $line): bool
    {
        $trimmed = trim($line);
        if (!str_contains($trimmed, '|') && !str_contains($trimmed, '-')) {
            return false;
        }
        return (bool) preg_match('/^\|?\s*:?-{3,}:?\s*(?:\|\s*:?-{3,}:?\s*)+\|?$/', $trimmed);
    }

    /**
     * @return array<int, string>
     */
    private function splitTableRow(string $line): array
    {
        $trimmed = trim($line);
        $trimmed = trim($trimmed, '|');
        $parts = explode('|', $trimmed);
        return array_map('trim', $parts);
    }

    /**
     * @return array<int, string>
     */
    private function parseTableAlignments(string $line): array
    {
        $cols = $this->splitTableRow($line);
        $aligns = [];
        foreach ($cols as $col) {
            $left = str_starts_with($col, ':');
            $right = str_ends_with($col, ':');
            if ($left && $right) {
                $aligns[] = 'center';
            } elseif ($right) {
                $aligns[] = 'right';
            } elseif ($left) {
                $aligns[] = 'left';
            } else {
                $aligns[] = '';
            }
        }
        return $aligns;
    }

    private function sanitizeUrl(string $escapedUrl, bool $allowMailto): ?string
    {
        $url = html_entity_decode(trim($escapedUrl), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        if ($url === '' || preg_match('/[\x00-\x1F\x7F\s]/', $url)) {
            return null;
        }
        $parts = parse_url($url);
        if (!is_array($parts) || empty($parts['scheme'])) {
            return null;
        }
        $scheme = strtolower($parts['scheme']);
        $allowed = $allowMailto ? ['http', 'https', 'mailto'] : ['http', 'https'];
        if (!in_array($scheme, $allowed, true)) {
            return null;
        }
        if (in_array($scheme, ['http', 'https'], true) && empty($parts['host'])) {
            return null;
        }
        return $url;
    }

    private function sanitizeColor(string $color): ?string
    {
        $c = strtolower(trim($color));
        if (preg_match('/^#(?:[0-9a-f]{3}|[0-9a-f]{6})$/', $c)) {
            return $c;
        }
        if (in_array($c, self::SAFE_COLORS, true)) {
            return $c;
        }
        return null;
    }

    private function sanitizeSize(string $size): ?string
    {
        $s = strtolower(trim($size));
        if (str_ends_with($s, 'px')) {
            $n = (int) substr($s, 0, -2);
            if ($n >= 10 && $n <= 32) {
                return $n . 'px';
            }
            return null;
        }
        $n = (int) $s;
        if ($n >= 1 && $n <= 7) {
            $map = [1 => '0.75rem', 2 => '0.875rem', 3 => '1rem', 4 => '1.125rem', 5 => '1.25rem', 6 => '1.5rem', 7 => '1.75rem'];
            return $map[$n];
        }
        if ($n >= 10 && $n <= 32) {
            return $n . 'px';
        }
        return null;
    }

    private function normalizeLang(string $lang): string
    {
        $lang = strtolower(trim($lang));
        if ($lang === '') {
            return '';
        }
        $aliases = [
            'c++' => 'cpp',
            'c#' => 'csharp',
            'cs' => 'csharp',
            'js' => 'javascript',
            'ts' => 'typescript',
            'py' => 'python',
            'sh' => 'bash',
            'ps1' => 'powershell',
            'yml' => 'yaml',
            'md' => 'markdown',
        ];
        if (isset($aliases[$lang])) {
            return $aliases[$lang];
        }
        return preg_replace('/[^a-z0-9_-]/', '', $lang) ?? '';
    }

    private function esc(string $text): string
    {
        return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
