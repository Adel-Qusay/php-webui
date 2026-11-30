<?php

declare(strict_types=1);

namespace App\Services\Rag;

final class Chunker
{
    public function __construct(
        private int $maxChars = 1200,
        private int $overlap = 200
    ) {
        $this->maxChars = max(400, $this->maxChars);
        $this->overlap = max(0, min($this->overlap, (int) ($this->maxChars / 2)));
    }

    /**
     * @param array<int, array{index:int, text:string}> $pages
     * @return array<int, array{page:int, content:string, tokens:int}>
     */
    public function chunk(array $pages): array
    {
        $chunks = [];

        foreach ($pages as $page) {
            $pageNumber = max(1, (int) ($page['index'] ?? 1));
            $text = $this->normalize((string) ($page['text'] ?? ''));
            if ($text === '') {
                continue;
            }

            $length = mb_strlen($text, 'UTF-8');
            $start = 0;

            while ($start < $length) {
                $remaining = $length - $start;
                $take = min($this->maxChars, $remaining);
                $piece = mb_substr($text, $start, $take, 'UTF-8');

                if ($take === $this->maxChars && $remaining > $this->maxChars) {
                    $cut = $this->findBreak($piece);
                    if ($cut > 0) {
                        $piece = mb_substr($piece, 0, $cut, 'UTF-8');
                    }
                }

                $clean = trim($piece);
                if (mb_strlen($clean, 'UTF-8') >= 20) {
                    $chunks[] = [
                        'page' => $pageNumber,
                        'content' => $clean,
                        'tokens' => max(1, (int) ceil(mb_strlen($clean, 'UTF-8') / 4)),
                    ];
                }

                $advance = mb_strlen($piece, 'UTF-8') - $this->overlap;
                if ($advance < 1) {
                    $advance = mb_strlen($piece, 'UTF-8');
                }
                $start += $advance;

                if ($start >= $length) {
                    break;
                }
            }
        }

        return $chunks;
    }

    private function normalize(string $text): string
    {
        $text = str_replace(["\r\n", "\r"], "\n", $text);
        $text = preg_replace("/\n{3,}/", "\n\n", $text) ?? $text;
        $text = preg_replace('/[ \t]+\n/', "\n", $text) ?? $text;

        return trim($text);
    }

    private function findBreak(string $piece): int
    {
        $length = mb_strlen($piece, 'UTF-8');
        $minimum = (int) floor($length * 0.6);

        $candidates = ["\n\n", "\n", '. ', '۔ ', '؟ ', '! ', '? ', '؛ ', '; '];
        $best = 0;
        foreach ($candidates as $needle) {
            $pos = mb_strrpos($piece, $needle, 0, 'UTF-8');
            if ($pos !== false && $pos >= $minimum && $pos > $best) {
                $best = $pos + mb_strlen($needle, 'UTF-8');
            }
        }

        if ($best === 0) {
            $space = mb_strrpos($piece, ' ', 0, 'UTF-8');
            if ($space !== false && $space >= $minimum) {
                $best = $space + 1;
            }
        }

        return $best;
    }
}
