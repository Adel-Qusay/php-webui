<?php

declare(strict_types=1);

namespace App\Services\AI;

use RuntimeException;

final class ClaudeProvider implements AIProviderInterface
{
    use HttpClientTrait;

    public function sendMessage(array $providerConfig, array $messages, array $options): array
    {
        $endpoint = trim((string) $providerConfig['api_endpoint']) ?: 'https://api.anthropic.com/v1/messages';
        $model = (string) ($options['model'] ?: $providerConfig['default_model']);
        $timeout = (int) ($options['timeout'] ?? $providerConfig['timeout_seconds'] ?? 60);

        $payload = $this->buildPayload($messages, $model, $options, false);
        $headers = [
            'x-api-key: ' . (string) ($providerConfig['api_key'] ?? ''),
            'anthropic-version: 2023-06-01',
        ];

        $res = $this->postJson($endpoint, $headers, $payload, $timeout);
        if ($res['status'] >= 400) {
            throw new RuntimeException($this->extractProviderError($res['body'], $res['status']));
        }

        $data = json_decode($res['body'], true);
        $blocks = $data['content'] ?? null;
        if (!is_array($blocks)) {
            throw new RuntimeException('Unexpected response format from Claude.');
        }

        $text = '';
        foreach ($blocks as $b) {
            if (($b['type'] ?? '') === 'text' && isset($b['text']) && is_string($b['text'])) {
                $text .= $b['text'];
            }
        }

        $tokens = (int) (($data['usage']['input_tokens'] ?? 0) + ($data['usage']['output_tokens'] ?? 0));
        if ($tokens === 0 && $text !== '') {
            $tokens = $this->estimateTokens($messages, $text, (string) ($options['system_prompt'] ?? ''));
        }

        return [
            'content' => $text,
            'tokens_used' => $tokens,
            'model' => (string) ($data['model'] ?? $model),
        ];
    }

    public function streamMessage(array $providerConfig, array $messages, array $options, callable $onChunk): array
    {
        $endpoint = trim((string) $providerConfig['api_endpoint']) ?: 'https://api.anthropic.com/v1/messages';
        $model = (string) ($options['model'] ?: $providerConfig['default_model']);
        $timeout = (int) ($options['timeout'] ?? $providerConfig['timeout_seconds'] ?? 60);

        $payload = $this->buildPayload($messages, $model, $options, true);
        $headers = [
            'x-api-key: ' . (string) ($providerConfig['api_key'] ?? ''),
            'anthropic-version: 2023-06-01',
        ];

        $fullText = '';
        $inputTokens = 0;
        $outputTokens = 0;
        $res = $this->postJson(
            $endpoint,
            $headers,
            $payload,
            $timeout,
            static function (string $dataLine) use (&$fullText, &$inputTokens, &$outputTokens, $onChunk): void {
                $trimmed = trim($dataLine);
                if ($trimmed === '' || $trimmed === '[DONE]') {
                    return;
                }
                $json = json_decode($trimmed, true);
                if (!is_array($json)) {
                    return;
                }
                $type = $json['type'] ?? '';
                if ($type === 'message_start' && isset($json['message']['usage']['input_tokens'])) {
                    $inputTokens = (int) $json['message']['usage']['input_tokens'];
                } elseif ($type === 'message_delta' && isset($json['usage']['output_tokens'])) {
                    $outputTokens = (int) $json['usage']['output_tokens'];
                } elseif ($type === 'content_block_delta' && ($json['delta']['type'] ?? '') === 'text_delta') {
                    $chunk = (string) ($json['delta']['text'] ?? '');
                    if ($chunk !== '') {
                        $fullText .= $chunk;
                        $onChunk($chunk);
                    }
                }
            }
        );

        if ($res['status'] >= 400) {
            throw new RuntimeException($this->extractProviderError($res['body'], $res['status']));
        }

        $tokensUsed = $inputTokens + $outputTokens;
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

    private function buildPayload(array $messages, string $model, array $options, bool $stream): array
    {
        $formatted = [];
        foreach ($messages as $m) {
            if ($m['role'] === 'system') {
                continue;
            }
            $role = $m['role'] === 'assistant' ? 'assistant' : 'user';
            if ($role === 'user' && ((!empty($m['images']) && is_array($m['images'])) || (!empty($m['files']) && is_array($m['files'])))) {
                $blocks = [];
                foreach (($m['images'] ?? []) as $img) {
                    $b64 = (string) ($img['base64'] ?? '');
                    if ($b64 !== '') {
                        $blocks[] = [
                            'type' => 'image',
                            'source' => [
                                'type' => 'base64',
                                'media_type' => (string) ($img['mime_type'] ?? 'image/jpeg'),
                                'data' => $b64,
                            ],
                        ];
                    }
                }
                foreach (($m['files'] ?? []) as $f) {
                    $b64 = (string) ($f['base64'] ?? '');
                    if ($b64 !== '') {
                        $blocks[] = [
                            'type' => 'document',
                            'source' => [
                                'type' => 'base64',
                                'media_type' => (string) ($f['mime_type'] ?? 'application/pdf'),
                                'data' => $b64,
                            ],
                        ];
                    }
                }
                $blocks[] = ['type' => 'text', 'text' => (string) $m['content']];
                $formatted[] = ['role' => $role, 'content' => $blocks];
            } else {
                $formatted[] = ['role' => $role, 'content' => (string) $m['content']];
            }
        }

        $payload = [
            'model' => $model,
            'max_tokens' => 4096,
            'temperature' => (float) ($options['temperature'] ?? 0.7),
            'messages' => $formatted,
            'stream' => $stream,
        ];

        $sys = trim((string) ($options['system_prompt'] ?? ''));
        if ($sys !== '') {
            $payload['system'] = $sys;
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
