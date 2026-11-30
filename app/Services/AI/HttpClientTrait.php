<?php

declare(strict_types=1);

namespace App\Services\AI;

use App\Services\Security\SsrfGuard;
use RuntimeException;

trait HttpClientTrait
{
    /**
     * Execute a JSON POST request with SSRF verification and optional SSE line streaming.
     *
     * @param array<int, string> $headers
     * @param callable(string): void|null $onSseData
     * @return array{status: int, body: string}
     */
    protected function postJson(
        string $url,
        array $headers,
        array $payload,
        int $timeoutSeconds = 60,
        ?callable $onSseData = null
    ): array {
        $resolved = SsrfGuard::validateAndResolve($url);
        $jsonBody = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($jsonBody === false) {
            throw new RuntimeException('Failed to encode AI request payload.');
        }

        $ch = curl_init();
        if ($ch === false) {
            throw new RuntimeException('Unable to initialize HTTP client.');
        }

        $responseBuffer = '';
        $sseBuffer = '';
        $isErrorResponse = false;
        $httpStatus = 0;

        $allHeaders = array_merge([
            'Content-Type: application/json',
            'Accept: ' . ($onSseData !== null ? 'text/event-stream, application/json' : 'application/json'),
        ], $headers);

        $opts = [
            CURLOPT_URL => $resolved['url'],
            CURLOPT_RESOLVE => $resolved['resolve'],
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $jsonBody,
            CURLOPT_HTTPHEADER => $allHeaders,
            CURLOPT_RETURNTRANSFER => $onSseData === null,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_TIMEOUT => max(10, min(300, $timeoutSeconds)),
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_USERAGENT => 'EduChat/1.0',
        ];

        if ($onSseData !== null) {
            $opts[CURLOPT_HEADERFUNCTION] = static function ($curl, string $headerLine) use (&$httpStatus, &$isErrorResponse): int {
                if (preg_match('/^HTTP\/\S+\s+(\d{3})/', $headerLine, $m)) {
                    $httpStatus = (int) $m[1];
                    $isErrorResponse = $httpStatus >= 400;
                }
                return strlen($headerLine);
            };

            $opts[CURLOPT_WRITEFUNCTION] = static function ($curl, string $chunk) use (
                &$responseBuffer,
                &$sseBuffer,
                &$isErrorResponse,
                $onSseData
            ): int {
                if ($isErrorResponse) {
                    $responseBuffer .= $chunk;
                    return strlen($chunk);
                }

                $sseBuffer .= str_replace("\r\n", "\n", $chunk);
                while (($pos = strpos($sseBuffer, "\n\n")) !== false) {
                    $eventBlock = substr($sseBuffer, 0, $pos);
                    $sseBuffer = substr($sseBuffer, $pos + 2);
                    $lines = explode("\n", $eventBlock);
                    $dataLines = [];
                    foreach ($lines as $line) {
                        if (str_starts_with($line, 'data:')) {
                            $dataLines[] = ltrim(substr($line, 5));
                        }
                    }
                    if ($dataLines !== []) {
                        $onSseData(implode("\n", $dataLines));
                    }
                }

                return strlen($chunk);
            };
        }

        curl_setopt_array($ch, $opts);
        $raw = curl_exec($ch);
        $errno = curl_errno($ch);
        $err = curl_error($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($errno !== 0) {
            throw new RuntimeException('AI provider connection error: ' . ($err !== '' ? $err : 'Request failed.'));
        }

        // Flush any remaining SSE buffer
        if ($onSseData !== null && !$isErrorResponse && trim($sseBuffer) !== '') {
            foreach (explode("\n", $sseBuffer) as $line) {
                if (str_starts_with($line, 'data:')) {
                    $onSseData(ltrim(substr($line, 5)));
                }
            }
        }

        $body = $onSseData === null ? (is_string($raw) ? $raw : '') : $responseBuffer;
        return ['status' => $status, 'body' => $body];
    }

    protected function extractProviderError(string $body, int $status): string
    {
        $decoded = json_decode($body, true);
        if (is_array($decoded)) {
            if (isset($decoded['error']['message']) && is_string($decoded['error']['message'])) {
                return "Provider error ({$status}): " . $decoded['error']['message'];
            }
            if (isset($decoded['message']) && is_string($decoded['message'])) {
                return "Provider error ({$status}): " . $decoded['message'];
            }
        }
        return "Provider returned HTTP {$status}.";
    }
}
