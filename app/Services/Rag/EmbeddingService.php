<?php

declare(strict_types=1);

namespace App\Services\Rag;

use App\Models\AppSettingsModel;
use App\Models\ProviderModel;
use App\Services\AI\HttpClientTrait;
use RuntimeException;

/**
 * Embedding client supporting Gemini and any OpenAI-compatible /embeddings
 * endpoint (OpenAI, OpenRouter, Ollama, LM Studio, vLLM, custom gateways).
 */
final class EmbeddingService
{
    use HttpClientTrait;

    private const DEFAULT_GEMINI_BASE = 'https://generativelanguage.googleapis.com/v1beta';
    private const BATCH_SIZE = 32;

    public function __construct(
        private ProviderModel $providerModel,
        private AppSettingsModel $appSettings
    ) {
    }

    /**
     * @return array{provider: array, driver: string, model: string, dimensions: int, base: string}|null
     */
    public function config(): ?array
    {
        $provider = null;

        $configuredId = (int) $this->appSettings->get('embedding_provider_id', '0');
        if ($configuredId > 0) {
            $candidate = $this->providerModel->findWithDecryptedKey($configuredId);
            if ($candidate && (string) ($candidate['api_key'] ?? '') !== ''
                && $this->hasCapability($candidate, 'embedding')) {
                $provider = $candidate;
            }
        }

        if ($provider === null) {
            foreach ($this->providerModel->listAllForAdmin() as $candidate) {
                if ((string) ($candidate['driver'] ?? '') !== 'gemini' || empty($candidate['has_key'])
                    || !in_array('embedding', (array) ($candidate['capabilities'] ?? []), true)) {
                    continue;
                }
                $full = $this->providerModel->findWithDecryptedKey((int) $candidate['id']);
                if ($full && (string) ($full['api_key'] ?? '') !== '') {
                    $provider = $full;
                    break;
                }
            }
        }

        if ($provider === null) {
            return null;
        }

        $driver = (string) ($provider['driver'] ?? '');
        $model = trim((string) $this->appSettings->get('embedding_model', ''));
        if ($model === '') {
            $model = $this->defaultModel($driver, $provider);
        }
        if (!preg_match('/^[a-zA-Z0-9._:\/@-]{2,120}$/', $model)) {
            return null;
        }

        $dimensions = (int) $this->appSettings->get('embedding_dim', '0');
        if ($dimensions !== 0 && !in_array($dimensions, [256, 512, 768, 1024, 1536, 3072], true)) {
            $dimensions = 0;
        }

        $base = $this->resolveBase((string) ($provider['api_endpoint'] ?? ''), $driver);

        return [
            'provider' => $provider,
            'driver' => $driver,
            'model' => $model,
            'dimensions' => $dimensions,
            'base' => $base,
        ];
    }

    public function isConfigured(): bool
    {
        $config = $this->config();

        return $config !== null && $config['model'] !== '';
    }

    public function model(): string
    {
        $config = $this->config();

        return $config['model'] ?? '';
    }

    public function dimensions(): int
    {
        $config = $this->config();

        return $config['dimensions'] ?? 0;
    }

    public function driver(): string
    {
        $config = $this->config();

        return $config['driver'] ?? '';
    }

    /**
     * @param array<int, string> $texts
     * @return array<int, array<int, float>> Unit-normalized vectors, same order as $texts
     */
    public function embed(array $texts): array
    {
        $config = $this->config();
        if ($config === null || $config['model'] === '') {
            return [];
        }

        $texts = array_values($texts);
        $result = [];

        foreach (array_chunk($texts, self::BATCH_SIZE) as $batch) {
            $vectors = $config['driver'] === 'gemini'
                ? $this->embedGemini($config, $batch)
                : $this->embedOpenAi($config, $batch);

            foreach ($vectors as $vector) {
                $result[] = $this->normalize($vector);
            }
        }

        return $result;
    }

    /**
     * @param array<string, mixed> $config
     * @param array<int, string> $batch
     * @return array<int, array<int, float>>
     */
    private function embedGemini(array $config, array $batch): array
    {
        $requests = [];
        foreach ($batch as $text) {
            $request = [
                'model' => 'models/' . $config['model'],
                'content' => ['parts' => [['text' => mb_substr($text, 0, 8000, 'UTF-8')]]],
            ];
            if ($config['dimensions'] > 0) {
                $request['outputDimensionality'] = $config['dimensions'];
            }
            $requests[] = $request;
        }

        $url = $config['base'] . '/models/' . rawurlencode($config['model']) . ':batchEmbedContents';
        $headers = ['x-goog-api-key: ' . (string) $config['provider']['api_key']];

        $res = $this->requestWithRetry($url, $headers, ['requests' => $requests], 90);
        if ($res['status'] >= 400) {
            throw new RuntimeException('Embedding provider error: ' . $this->extractProviderError($res['body'], $res['status']));
        }

        $decoded = json_decode($res['body'], true);
        $vectors = is_array($decoded) ? ($decoded['embeddings'] ?? null) : null;

        if (!is_array($vectors) || count($vectors) !== count($batch)) {
            throw new RuntimeException('Gemini returned an unexpected embeddings response.');
        }

        $out = [];
        foreach ($vectors as $vector) {
            $values = is_array($vector['values'] ?? null) ? $vector['values'] : [];
            if ($values === []) {
                throw new RuntimeException('Gemini returned an empty embedding vector.');
            }
            $out[] = array_map('floatval', $values);
        }

        return $out;
    }

    /**
     * @param array<string, mixed> $config
     * @param array<int, string> $batch
     * @return array<int, array<int, float>>
     */
    private function embedOpenAi(array $config, array $batch): array
    {
        $url = $config['base'] . '/embeddings';
        $headers = ['Authorization: Bearer ' . (string) $config['provider']['api_key']];

        $payload = [
            'model' => $config['model'],
            'input' => array_values($batch),
        ];
        if ($config['dimensions'] > 0 && $config['driver'] === 'openai') {
            $payload['dimensions'] = $config['dimensions'];
        }

        try {
            $res = $this->requestWithRetry($url, $headers, $payload, 90);
        } catch (RuntimeException $e) {
            if (count($batch) > 1) {
                $out = [];
                foreach ($batch as $text) {
                    $out = array_merge($out, $this->embedOpenAi($config, [$text]));
                }
                return $out;
            }
            throw $e;
        }

        if ($res['status'] >= 400) {
            if (in_array($res['status'], [400, 422], true) && count($batch) > 1) {
                $out = [];
                foreach ($batch as $text) {
                    $out = array_merge($out, $this->embedOpenAi($config, [$text]));
                }
                return $out;
            }
            throw new RuntimeException('Embedding provider error: ' . $this->extractProviderError($res['body'], $res['status']));
        }

        $decoded = json_decode($res['body'], true);
        $items = is_array($decoded) ? ($decoded['data'] ?? null) : null;

        if (!is_array($items) || $items === []) {
            $message = is_array($decoded) ? (string) ($decoded['error']['message'] ?? 'invalid response') : 'invalid response';
            throw new RuntimeException('Embedding provider error: ' . $message);
        }

        usort($items, static function (array $a, array $b): int {
            return (int) ($a['index'] ?? 0) <=> (int) ($b['index'] ?? 0);
        });

        $out = [];
        foreach ($items as $item) {
            $values = is_array($item['embedding'] ?? null) ? $item['embedding'] : [];
            if ($values === []) {
                throw new RuntimeException('Embedding provider returned an empty vector.');
            }
            $out[] = array_map('floatval', $values);
        }

        return $out;
    }

    /**
     * @param array<int, float> $vector
     * @return array<int, float>
     */
    private function normalize(array $vector): array
    {
        $norm = 0.0;
        foreach ($vector as $value) {
            $norm += $value * $value;
        }
        $norm = sqrt($norm);

        if ($norm <= 0.0) {
            return $vector;
        }

        foreach ($vector as $index => $value) {
            $vector[$index] = $value / $norm;
        }

        return $vector;
    }

    /**
     * @return array{status:int, body:string}
     */
    private function requestWithRetry(string $url, array $headers, array $payload, int $timeout): array
    {
        $attempt = 0;
        $last = ['status' => 0, 'body' => ''];

        while ($attempt < 3) {
            $attempt++;
            $res = $this->postJson($url, $headers, $payload, $timeout);
            $last = $res;

            if ($res['status'] < 400) {
                return $res;
            }
            if (!in_array($res['status'], [429, 500, 502, 503, 504], true)) {
                break;
            }
            usleep(500000 * $attempt);
        }

        return $last;
    }

    private function defaultModel(string $driver, array $provider): string
    {
        if ($driver === 'gemini') {
            return 'gemini-embedding-001';
        }
        if ($driver === 'openai') {
            return 'text-embedding-3-small';
        }

        return trim((string) ($provider['default_model'] ?? ''));
    }

    private function hasCapability(array $provider, string $capability): bool
    {
        $caps = array_map('trim', explode(',', (string) ($provider['capabilities'] ?? 'chat')));

        return in_array($capability, $caps, true);
    }

    private function resolveBase(string $endpoint, string $driver): string
    {
        $base = rtrim(trim($endpoint), '/');

        if ($driver === 'gemini') {
            return $base !== '' ? $base : self::DEFAULT_GEMINI_BASE;
        }

        foreach (['/chat/completions', '/completions', '/embeddings'] as $suffix) {
            if (str_ends_with($base, $suffix)) {
                $base = substr($base, 0, -strlen($suffix));
                break;
            }
        }

        return rtrim($base, '/');
    }
}
