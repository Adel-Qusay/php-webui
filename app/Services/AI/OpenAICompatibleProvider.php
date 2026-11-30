<?php

declare(strict_types=1);

namespace App\Services\AI;

use RuntimeException;

class OpenAICompatibleProvider implements AIProviderInterface
{
    use HttpClientTrait;

    public function sendMessage(array $providerConfig, array $messages, array $options): array
    {
        $endpoint = $this->resolveEndpoint((string) $providerConfig['api_endpoint']);
        $model = (string) ($options['model'] ?: $providerConfig['default_model']);
        $timeout = (int) ($options['timeout'] ?? $providerConfig['timeout_seconds'] ?? 60);

        $formatted = $this->formatMessages($messages, (string) ($options['system_prompt'] ?? ''));
        $payload = [
            'model' => $model,
            'messages' => $formatted,
            'temperature' => (float) ($options['temperature'] ?? 0.7),
            'stream' => false,
        ];

        $res = $this->postJson($endpoint, $this->buildHeaders($providerConfig), $payload, $timeout);
        if ($res['status'] >= 400) {
            throw new RuntimeException($this->extractProviderError($res['body'], $res['status']));
        }

        $data = json_decode($res['body'], true);
        $content = $data['choices'][0]['message']['content'] ?? null;
        if (!is_string($content)) {
            throw new RuntimeException('Unexpected response format from AI provider.');
        }

        $tokens = (int) ($data['usage']['total_tokens'] ?? 0);
        if ($tokens === 0) {
            $tokens = $this->estimateTokens($messages, $content, (string) ($options['system_prompt'] ?? ''));
        }

        return [
            'content' => $content,
            'tokens_used' => $tokens,
            'model' => (string) ($data['model'] ?? $model),
        ];
    }

    public function streamMessage(array $providerConfig, array $messages, array $options, callable $onChunk): array
    {
        $endpoint = $this->resolveEndpoint((string) $providerConfig['api_endpoint']);
        $model = (string) ($options['model'] ?: $providerConfig['default_model']);
        $timeout = (int) ($options['timeout'] ?? $providerConfig['timeout_seconds'] ?? 60);

        $payload = [
            'model' => $model,
            'messages' => $this->formatMessages($messages, (string) ($options['system_prompt'] ?? '')),
            'temperature' => (float) ($options['temperature'] ?? 0.7),
            'stream' => true,
        ];

        $fullText = '';
        $tokensUsed = 0;
        $res = $this->postJson(
            $endpoint,
            $this->buildHeaders($providerConfig),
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
                if (isset($json['usage']['total_tokens'])) {
                    $tokensUsed = (int) $json['usage']['total_tokens'];
                }
                $delta = $json['choices'][0]['delta']['content'] ?? null;
                if (is_string($delta) && $delta !== '') {
                    $fullText .= $delta;
                    $onChunk($delta);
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
                [
                    'model' => (string) $providerConfig['default_model'],
                    'temperature' => 0.0,
                    'timeout' => 20,
                ]
            );
            return ['ok' => $result['content'] !== '', 'message' => 'Connected (' . $result['model'] . ')'];
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }

    protected function resolveEndpoint(string $endpoint): string
    {
        $clean = rtrim(trim($endpoint), '/');
        if ($clean === '') {
            throw new RuntimeException('Provider API endpoint is empty.');
        }
        if (str_ends_with($clean, '/chat/completions') || str_ends_with($clean, '/completions')) {
            return $clean;
        }
        return $clean . '/chat/completions';
    }

    /**
     * @return array<int, string>
     */
    protected function buildHeaders(array $providerConfig): array
    {
        $headers = [
            'Authorization: Bearer ' . (string) ($providerConfig['api_key'] ?? ''),
        ];
        if (($providerConfig['driver'] ?? '') === 'openrouter') {
            $headers[] = 'X-Title: EduChat';
        }
        return $headers;
    }

    /**
     * @param array<int, array{role: string, content: string, images?: array<int, array{mime_type: string, base64: string}>}> $messages
     * @return array<int, array{role: string, content: mixed}>
     */
    protected function formatMessages(array $messages, string $systemPrompt): array
    {
        $out = [];
        if (trim($systemPrompt) !== '') {
            $out[] = ['role' => 'system', 'content' => trim($systemPrompt)];
        }
        foreach ($messages as $m) {
            $role = in_array($m['role'], ['user', 'assistant', 'system'], true) ? $m['role'] : 'user';
            $images = $m['images'] ?? [];
            if ($role === 'user' && is_array($images) && $images !== []) {
                $parts = [
                    ['type' => 'text', 'text' => (string) $m['content']],
                ];
                foreach ($images as $img) {
                    $mime = (string) ($img['mime_type'] ?? 'image/jpeg');
                    $b64 = (string) ($img['base64'] ?? '');
                    if ($b64 !== '') {
                        $parts[] = [
                            'type' => 'image_url',
                            'image_url' => [
                                'url' => "data:{$mime};base64,{$b64}",
                            ],
                        ];
                    }
                }
                $out[] = ['role' => $role, 'content' => $parts];
            } else {
                $out[] = ['role' => $role, 'content' => (string) $m['content']];
            }
        }
        return $out;
    }

    protected function estimateTokens(array $messages, string $output, string $systemPrompt): int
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
