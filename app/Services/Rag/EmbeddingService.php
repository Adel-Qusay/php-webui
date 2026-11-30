<?php

declare(strict_types=1);

namespace App\Services\Rag;

use App\Models\AppSettingsModel;
use App\Models\ProviderModel;
use App\Services\AI\HttpClientTrait;
use RuntimeException;

/**
 * Google Gemini embeddings (models/gemini-embedding-001).
 */
final class EmbeddingService
{
    use HttpClientTrait;

    private const DEFAULT_BASE = 'https://generativelanguage.googleapis.com/v1beta';
    private const BATCH_SIZE = 50;

    public function __construct(
        private ProviderModel $providerModel,
        private AppSettingsModel $appSettings
    ) {
    }

    /**
     * @return array{provider: array, model: string, dimensions: int, base: string}|null
     */
    public function config(): ?array
    {
        $provider = null;

        $configuredId = (int) $this->appSettings->get('embedding_provider_id', '0');
        if ($configuredId > 0) {
            $candidate = $this->providerModel->findWithDecryptedKey($configuredId);
            if ($candidate && (string) ($candidate['driver'] ?? '') === 'gemini' && (string) ($candidate['api_key'] ?? '') !== '') {
                $provider = $candidate;
            }
        }

        if ($provider === null) {
            foreach ($this->providerModel->listAllForAdmin() as $candidate) {
                if ((string) ($candidate['driver'] ?? '') !== 'gemini') {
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

        $model = trim((string) $this->appSettings->get('embedding_model', 'gemini-embedding-001'));
        if ($model === '' || !preg_match('/^[a-zA-Z0-9._-]{2,80}$/', $model)) {
            $model = 'gemini-embedding-001';
        }

        $dimensions = (int) $this->appSettings->get('embedding_dim', '1536');
        if (!in_array($dimensions, [768, 1536, 3072], true)) {
            $dimensions = 1536;
        }

        $base = rtrim(trim((string) ($provider['api_endpoint'] ?? '')), '/');
        if ($base === '') {
            $base = self::DEFAULT_BASE;
        }

        return [
            'provider' => $provider,
            'model' => $model,
            'dimensions' => $dimensions,
            'base' => $base,
        ];
    }

    public function isConfigured(): bool
    {
        return $this->config() !== null;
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

    /**
     * @param array<int, string> $texts
     * @return array<int, array<int, float>> Unit-normalized vectors, same order as $texts
     */
    public function embed(array $texts): array
    {
        $config = $this->config();
        if ($config === null) {
            return [];
        }

        $texts = array_values($texts);
        $result = [];

        foreach (array_chunk($texts, self::BATCH_SIZE) as $batch) {
            $requests = [];
            foreach ($batch as $text) {
                $requests[] = [
                    'model' => 'models/' . $config['model'],
                    'content' => ['parts' => [['text' => mb_substr($text, 0, 8000, 'UTF-8')]]],
                    'outputDimensionality' => $config['dimensions'],
                ];
            }

            $url = $config['base'] . '/models/' . rawurlencode($config['model']) . ':batchEmbedContents';
            $payload = ['requests' => $requests];
            $headers = ['x-goog-api-key: ' . (string) $config['provider']['api_key']];

            $res = $this->requestWithRetry($url, $headers, $payload, 90);
            $decoded = json_decode($res, true);
            $vectors = is_array($decoded) ? ($decoded['embeddings'] ?? null) : null;

            if (!is_array($vectors) || count($vectors) !== count($batch)) {
                throw new RuntimeException('Gemini returned an unexpected embeddings response.');
            }

            foreach ($vectors as $vector) {
                $values = is_array($vector['values'] ?? null) ? $vector['values'] : [];
                if ($values === []) {
                    throw new RuntimeException('Gemini returned an empty embedding vector.');
                }
                $result[] = $this->normalize(array_map('floatval', $values));
            }
        }

        return $result;
    }

    private function requestWithRetry(string $url, array $headers, array $payload, int $timeout): string
    {
        $attempt = 0;
        $lastMessage = 'Embedding request failed.';

        while ($attempt < 3) {
            $attempt++;
            $res = $this->postJson($url, $headers, $payload, $timeout);

            if ($res['status'] < 400) {
                return $res['body'];
            }

            $lastMessage = $this->extractProviderError($res['body'], $res['status']);
            if (!in_array($res['status'], [429, 500, 502, 503, 504], true)) {
                break;
            }
            usleep(500000 * $attempt);
        }

        throw new RuntimeException('Embedding provider error: ' . $lastMessage);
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
}
