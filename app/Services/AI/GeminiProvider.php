<?php

declare(strict_types=1);

namespace App\Services\AI;

use RuntimeException;

final class GeminiProvider implements AIProviderInterface
{
    use HttpClientTrait;

    public function sendMessage(array $providerConfig, array $messages, array $options): array
    {
        $model = (string) ($options['model'] ?: $providerConfig['default_model']);
        $url = $this->buildUrl((string) $providerConfig['api_endpoint'], $model, false);
        $timeout = (int) ($options['timeout'] ?? $providerConfig['timeout_seconds'] ?? 60);

        $payload = $this->buildPayload($messages, $options);
        $headers = ['x-goog-api-key: ' . (string) ($providerConfig['api_key'] ?? '')];

        $res = $this->postJson($url, $headers, $payload, $timeout);
        if ($res['status'] >= 400) {
            throw new RuntimeException($this->extractProviderError($res['body'], $res['status']));
        }

        $data = json_decode($res['body'], true);
        $parts = $data['candidates'][0]['content']['parts'] ?? null;
        if (!is_array($parts)) {
            throw new RuntimeException('Unexpected response format from Gemini.');
        }

        $text = '';
        foreach ($parts as $part) {
            if (isset($part['text']) && is_string($part['text'])) {
                $text .= $part['text'];
            }
        }

        $tokens = (int) ($data['usageMetadata']['totalTokenCount'] ?? 0);
        if ($tokens === 0 && $text !== '') {
            $tokens = $this->estimateTokens($messages, $text, (string) ($options['system_prompt'] ?? ''));
        }

        return [
            'content' => $text,
            'tokens_used' => $tokens,
            'model' => $model,
        ];
    }

    public function streamMessage(array $providerConfig, array $messages, array $options, callable $onChunk): array
    {
        $model = (string) ($options['model'] ?: $providerConfig['default_model']);
        $url = $this->buildUrl((string) $providerConfig['api_endpoint'], $model, true);
        $timeout = (int) ($options['timeout'] ?? $providerConfig['timeout_seconds'] ?? 60);

        $payload = $this->buildPayload($messages, $options);
        $headers = ['x-goog-api-key: ' . (string) ($providerConfig['api_key'] ?? '')];

        $fullText = '';
        $tokensUsed = 0;
        $res = $this->postJson(
            $url,
            $headers,
            $payload,
            $timeout,
            static function (string $dataLine) use (&$fullText, &$tokensUsed, $onChunk): void {
                $trimmed = trim($dataLine);
                if ($trimmed === '' || $trimmed === '[DONE]') {
                    return;
                }
                $json = json_decode($trimmed, true);
                if (!is_array($json)) {
                    return;
                }
                if (isset($json['usageMetadata']['totalTokenCount'])) {
                    $tokensUsed = (int) $json['usageMetadata']['totalTokenCount'];
                }
                $parts = $json['candidates'][0]['content']['parts'] ?? null;
                if (!is_array($parts)) {
                    return;
                }
                foreach ($parts as $part) {
                    if (isset($part['text']) && is_string($part['text']) && $part['text'] !== '') {
                        $fullText .= $part['text'];
                        $onChunk($part['text']);
                    }
                }
            }
        );

        if ($res['status'] >= 400) {
            throw new RuntimeException($this->extractProviderError($res['body'], $res['status']));
        }

        if ($tokensUsed === 0 && $fullText !== '') {
            $tokensUsed = $this->estimateTokens($messages, $fullText, (string) ($options['system_prompt'] ?? ''));
        }

        return [
            'content' => $fullText,
            'tokens_used' => $tokensUsed,
            'model' => $model,
        ];
    }

    public function testConnection(array $providerConfig): array
    {
        try {
            $result = $this->sendMessage(
                $providerConfig,
                [['role' => 'user', 'content' => 'Reply with OK']],
                ['model' => (string) $providerConfig['default_model'], 'temperature' => 0.0, 'timeout' => 20]
            );
            return ['ok' => $result['content'] !== '', 'message' => 'Connected (' . $result['model'] . ')'];
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }

    private function buildUrl(string $baseEndpoint, string $model, bool $stream): string
    {
        $base = rtrim(trim($baseEndpoint), '/');
        if ($base === '') {
            $base = 'https://generativelanguage.googleapis.com/v1beta';
        }
        $safeModel = rawurlencode($model);
        $action = $stream ? 'streamGenerateContent?alt=sse' : 'generateContent';
        return "{$base}/models/{$safeModel}:{$action}";
    }

    private function buildPayload(array $messages, array $options): array
    {
        $contents = [];
        foreach ($messages as $m) {
            if ($m['role'] === 'system') {
                continue;
            }
            $parts = [['text' => (string) $m['content']]];
            if ($m['role'] !== 'assistant' && !empty($m['images']) && is_array($m['images'])) {
                foreach ($m['images'] as $img) {
                    $b64 = (string) ($img['base64'] ?? '');
                    if ($b64 !== '') {
                        $parts[] = [
                            'inline_data' => [
                                'mime_type' => (string) ($img['mime_type'] ?? 'image/jpeg'),
                                'data' => $b64,
                            ],
                        ];
                    }
                }
            }
            if ($m['role'] !== 'assistant' && !empty($m['files']) && is_array($m['files'])) {
                foreach ($m['files'] as $f) {
                    $b64 = (string) ($f['base64'] ?? '');
                    if ($b64 !== '') {
                        $parts[] = [
                            'inline_data' => [
                                'mime_type' => (string) ($f['mime_type'] ?? 'application/pdf'),
                                'data' => $b64,
                            ],
                        ];
                    }
                }
            }
            $contents[] = [
                'role' => $m['role'] === 'assistant' ? 'model' : 'user',
                'parts' => $parts,
            ];
        }

        $payload = [
            'contents' => $contents,
            'generationConfig' => [
                'temperature' => (float) ($options['temperature'] ?? 0.7),
            ],
        ];

        $sys = trim((string) ($options['system_prompt'] ?? ''));
        if ($sys !== '') {
            $payload['systemInstruction'] = [
                'parts' => [['text' => $sys]],
            ];
        }

        return $payload;
    }

    private function estimateTokens(array $messages, string $output, string $systemPrompt): int
    {
        $chars = mb_strlen($systemPrompt, 'UTF-8') + mb_strlen($output, 'UTF-8');
        foreach ($messages as $m) {
            $chars += mb_strlen((string) ($m['content'] ?? ''), 'UTF-8');
            if (!empty($m['images']) && is_array($m['images'])) {
                $chars += count($m['images']) * 340;
            }
        }
        return max(1, (int) ceil($chars / 4));
    }
}
