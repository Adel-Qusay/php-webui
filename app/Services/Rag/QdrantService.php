<?php

declare(strict_types=1);

namespace App\Services\Rag;

use App\Helpers\Logger;
use App\Models\AppSettingsModel;
use App\Models\KnowledgeModel;
use App\Services\Security\CryptoService;
use App\Services\Security\SsrfGuard;
use RuntimeException;

/**
 * Read-only Qdrant client used as an external vector store for RAG.
 *
 * The collection is managed outside the application; this client only
 * discovers collections, reads payload metadata and performs dense + text
 * queries. Query embeddings are generated with a configurable bge-m3
 * compatible endpoint (Ollama native or OpenAI-compatible).
 */
final class QdrantService
{
    private const RRF_K = 60;

    public function __construct(
        private AppSettingsModel $appSettings,
        private CryptoService $crypto,
        private KnowledgeModel $knowledgeModel,
        private Logger $logger,
        private array $config
    ) {
    }

    public function isEnabled(): bool
    {
        $settings = $this->settings();

        return $settings['enabled']
            && $settings['url'] !== ''
            && $settings['collection'] !== '';
    }

    /**
     * @return array{
     *   enabled:bool,url:string,api_key:string,timeout:int,collection:string,
     *   embed_url:string,embed_model:string,embed_dim:int,embed_batch:int,
     *   embed_api_key:string,text_index:bool,payload_map:array<string,string>
     * }
     */
    public function settings(): array
    {
        $map = json_decode($this->appSettings->get('qdrant_payload_map', '{}'), true);

        return [
            'enabled' => $this->appSettings->get('qdrant_enabled', '0') === '1',
            'url' => rtrim(trim($this->appSettings->get('qdrant_url', 'http://127.0.0.1:6333')), '/'),
            'api_key' => $this->decrypt($this->appSettings->get('qdrant_api_key_enc', '')),
            'timeout' => max(5, min(300, (int) $this->appSettings->get('qdrant_timeout', '60'))),
            'collection' => trim($this->appSettings->get('qdrant_collection', '')),
            'embed_url' => trim($this->appSettings->get('qdrant_embed_url', 'http://127.0.0.1:11434/api/embed')),
            'embed_model' => trim($this->appSettings->get('qdrant_embed_model', 'bge-m3')),
            'embed_dim' => max(0, (int) $this->appSettings->get('qdrant_embed_dim', '1024')),
            'embed_batch' => max(1, min(64, (int) $this->appSettings->get('qdrant_embed_batch', '16'))),
            'embed_api_key' => $this->decrypt($this->appSettings->get('qdrant_embed_api_key_enc', '')),
            'text_index' => $this->appSettings->get('qdrant_text_index', '1') === '1',
            'payload_map' => is_array($map) ? array_map('strval', $map) : [],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function publicSettings(): array
    {
        $settings = $this->settings();

        return [
            'enabled' => $settings['enabled'],
            'url' => $settings['url'],
            'has_api_key' => $settings['api_key'] !== '',
            'timeout' => $settings['timeout'],
            'collection' => $settings['collection'],
            'embed_url' => $settings['embed_url'],
            'embed_model' => $settings['embed_model'],
            'embed_dim' => $settings['embed_dim'],
            'embed_batch' => $settings['embed_batch'],
            'has_embed_api_key' => $settings['embed_api_key'] !== '',
            'text_index' => $settings['text_index'],
            'payload_map' => $settings['payload_map'],
        ];
    }

    /**
     * @return array<int, string>
     */
    public function collections(): array
    {
        $res = $this->request('GET', '/collections');
        $decoded = $this->decode($res['body'], $res['status']);
        $collections = $decoded['result']['collections'] ?? null;
        if (!is_array($collections)) {
            return [];
        }

        $names = [];
        foreach ($collections as $collection) {
            $name = is_array($collection) ? (string) ($collection['name'] ?? '') : '';
            if ($name !== '') {
                $names[] = $name;
            }
        }

        return $names;
    }

    /**
     * @return array{exists:bool,size:int,distance:string,points_count:int}
     */
    public function collectionInfo(string $name): array
    {
        try {
            $res = $this->request('GET', '/collections/' . rawurlencode($name));
        } catch (RuntimeException $e) {
            if (str_contains($e->getMessage(), '404')) {
                return ['exists' => false, 'size' => 0, 'distance' => '', 'points_count' => 0];
            }
            throw $e;
        }

        $decoded = $this->decode($res['body'], $res['status']);
        $result = is_array($decoded['result'] ?? null) ? $decoded['result'] : [];
        $vectors = $result['config']['params']['vectors'] ?? [];
        $size = 0;
        $distance = '';

        if (is_array($vectors) && isset($vectors['size'])) {
            $size = (int) $vectors['size'];
            $distance = (string) ($vectors['distance'] ?? '');
        } elseif (is_array($vectors)) {
            foreach ($vectors as $named) {
                if (is_array($named) && isset($named['size'])) {
                    $size = (int) $named['size'];
                    $distance = (string) ($named['distance'] ?? '');
                    break;
                }
            }
        }

        return [
            'exists' => true,
            'size' => $size,
            'distance' => $distance,
            'points_count' => (int) ($result['points_count'] ?? 0),
        ];
    }

    /**
     * @return array{keys:array<int,string>,map:array<string,string>}
     */
    public function discoverPayload(string $name): array
    {
        $res = $this->request('POST', '/collections/' . rawurlencode($name) . '/points/scroll?with_payload=true&with_vector=false', [
            'limit' => 1,
            'with_payload' => true,
            'with_vector' => false,
        ]);
        $decoded = $this->decode($res['body'], $res['status']);
        $point = $decoded['result']['points'][0] ?? null;
        $payload = is_array($point['payload'] ?? null) ? $point['payload'] : [];
        $keys = array_values(array_map('strval', array_keys($payload)));

        $map = [
            'text' => $this->firstKey($payload, ['text', 'content', 'chunk', 'page_content', 'body', 'document']),
            'name' => $this->firstKey($payload, ['source', 'file', 'filename', 'title', 'document_name', 'name']),
            'page' => $this->firstKey($payload, ['page', 'page_number', 'pageno']),
        ];

        $this->appSettings->set(
            'qdrant_payload_map',
            json_encode($map, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}'
        );

        return ['keys' => $keys, 'map' => $map];
    }

    public function ensureTextIndex(string $name, string $field): void
    {
        if ($field === '') {
            return;
        }

        try {
            $this->request('PUT', '/collections/' . rawurlencode($name) . '/index?wait=true', [
                'field_name' => $field,
                'field_schema' => 'text',
            ]);
        } catch (RuntimeException $e) {
            $message = $e->getMessage();
            if (stripos($message, 'already exists') !== false || stripos($message, 'exists') !== false) {
                return;
            }
            throw $e;
        }
    }

    /**
     * Validate, persist and apply Qdrant settings.
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function saveSettings(array $data): array
    {
        $updates = [];

        if (array_key_exists('enabled', $data)) {
            $updates['qdrant_enabled'] = !empty($data['enabled']) ? '1' : '0';
        }
        if (array_key_exists('url', $data)) {
            $url = rtrim(trim((string) $data['url']), '/');
            if ($url !== '' && !filter_var($url, FILTER_VALIDATE_URL)) {
                throw new RuntimeException('Invalid Qdrant URL.');
            }
            $updates['qdrant_url'] = $url;
        }
        if (array_key_exists('api_key', $data)) {
            $key = trim((string) $data['api_key']);
            if ($key !== '') {
                $updates['qdrant_api_key_enc'] = $this->crypto->encrypt($key);
            }
        }
        if (!empty($data['clear_api_key'])) {
            $updates['qdrant_api_key_enc'] = '';
        }
        if (array_key_exists('timeout', $data)) {
            $updates['qdrant_timeout'] = (string) max(5, min(300, (int) $data['timeout']));
        }
        if (array_key_exists('collection', $data)) {
            $collection = trim((string) $data['collection']);
            if ($collection !== '' && !preg_match('/^[a-zA-Z0-9_.-]{1,120}$/', $collection)) {
                throw new RuntimeException('Invalid collection name.');
            }
            $updates['qdrant_collection'] = $collection;
        }
        if (array_key_exists('embed_url', $data)) {
            $embedUrl = trim((string) $data['embed_url']);
            if ($embedUrl !== '' && !filter_var($embedUrl, FILTER_VALIDATE_URL)) {
                throw new RuntimeException('Invalid embedding URL.');
            }
            $updates['qdrant_embed_url'] = $embedUrl;
        }
        if (array_key_exists('embed_model', $data)) {
            $model = trim((string) $data['embed_model']);
            if ($model !== '' && !preg_match('/^[a-zA-Z0-9._:\/@-]{2,120}$/', $model)) {
                throw new RuntimeException('Invalid embedding model name.');
            }
            $updates['qdrant_embed_model'] = $model;
        }
        if (array_key_exists('embed_dim', $data)) {
            $updates['qdrant_embed_dim'] = (string) max(0, min(4096, (int) $data['embed_dim']));
        }
        if (array_key_exists('embed_batch', $data)) {
            $updates['qdrant_embed_batch'] = (string) max(1, min(64, (int) $data['embed_batch']));
        }
        if (array_key_exists('embed_api_key', $data)) {
            $key = trim((string) $data['embed_api_key']);
            if ($key !== '') {
                $updates['qdrant_embed_api_key_enc'] = $this->crypto->encrypt($key);
            }
        }
        if (!empty($data['clear_embed_api_key'])) {
            $updates['qdrant_embed_api_key_enc'] = '';
        }
        if (array_key_exists('text_index', $data)) {
            $updates['qdrant_text_index'] = !empty($data['text_index']) ? '1' : '0';
        }

        if ($updates !== []) {
            $this->appSettings->setMany($updates);
        }

        $settings = $this->settings();
        if ($settings['enabled'] && $settings['collection'] !== '') {
            $this->knowledgeModel->upsertExternalBase($settings['collection']);
        } else {
            $this->knowledgeModel->deleteExternalBases();
        }

        if ($settings['text_index'] && $settings['collection'] !== '') {
            $field = (string) ($settings['payload_map']['text'] ?? '');
            if ($field === '') {
                try {
                    $payload = $this->discoverPayload($settings['collection']);
                    $field = (string) ($payload['map']['text'] ?? '');
                } catch (\Throwable $e) {
                    $this->logger->error('Qdrant payload discovery failed', ['error' => $e->getMessage()]);
                }
            }
            if ($field !== '') {
                try {
                    $this->ensureTextIndex($settings['collection'], $field);
                } catch (\Throwable $e) {
                    $this->logger->error('Qdrant text index creation failed', ['error' => $e->getMessage()]);
                }
            }
        }

        return $this->publicSettings();
    }

    /**
     * @return array<int, float>
     */
    public function embedQuery(string $text): array
    {
        $settings = $this->settings();
        if ($settings['embed_url'] === '' || $settings['embed_model'] === '') {
            throw new RuntimeException('Qdrant embedding endpoint or model is not configured.');
        }

        $headers = ['Content-Type: application/json'];
        if ($settings['embed_api_key'] !== '') {
            $headers[] = 'Authorization: Bearer ' . $settings['embed_api_key'];
        }

        $payload = [
            'model' => $settings['embed_model'],
            'input' => [mb_substr($text, 0, 8000, 'UTF-8')],
        ];

        $res = $this->httpRequest(
            'POST',
            $settings['embed_url'],
            $headers,
            $payload,
            max(30, $settings['timeout'])
        );

        if ($res['status'] >= 400) {
            throw new RuntimeException('Embedding endpoint error: ' . $this->errorMessage($res['body'], $res['status']));
        }

        $decoded = json_decode($res['body'], true);
        $vector = $this->extractVector(is_array($decoded) ? $decoded : []);
        if ($vector === []) {
            throw new RuntimeException('Embedding endpoint returned an empty vector.');
        }

        if ($settings['embed_dim'] > 0 && count($vector) !== $settings['embed_dim']) {
            throw new RuntimeException(sprintf(
                'Embedding dimension mismatch: got %d, expected %d.',
                count($vector),
                $settings['embed_dim']
            ));
        }

        return $this->normalize($vector);
    }

    /**
     * Dense + payload text search fused with RRF.
     *
     * @return array<int, array{id:string,score:float,payload:array<string,mixed>}>
     */
    public function search(string $query, int $limit = 20): array
    {
        $settings = $this->settings();
        if (!$this->isEnabled()) {
            return [];
        }

        $vector = $this->embedQuery($query);
        $collection = rawurlencode($settings['collection']);
        $limit = max(1, min(50, $limit));

        $dense = $this->request('POST', '/collections/' . $collection . '/points/search', [
            'vector' => $vector,
            'limit' => max($limit * 2, 20),
            'with_payload' => true,
            'with_vector' => false,
        ]);
        $denseDecoded = $this->decode($dense['body'], $dense['status']);
        $densePoints = is_array($denseDecoded['result'] ?? null) ? $denseDecoded['result'] : [];

        $textPoints = [];
        $textField = (string) ($settings['payload_map']['text'] ?? '');
        if ($settings['text_index'] && $textField !== '') {
            try {
                $text = $this->request('POST', '/collections/' . $collection . '/points/scroll', [
                    'limit' => max($limit, 20),
                    'with_payload' => true,
                    'with_vector' => false,
                    'filter' => [
                        'must' => [
                            ['key' => $textField, 'match' => ['text' => mb_substr($query, 0, 500, 'UTF-8')]],
                        ],
                    ],
                ]);
                $textDecoded = $this->decode($text['body'], $text['status']);
                $textPoints = is_array($textDecoded['result']['points'] ?? null) ? $textDecoded['result']['points'] : [];
            } catch (RuntimeException $e) {
                $this->logger->error('Qdrant text search failed', ['error' => $e->getMessage()]);
            }
        }

        $scores = [];
        $payloads = [];

        foreach ($densePoints as $rank => $point) {
            $id = (string) ($point['id'] ?? '');
            if ($id === '') {
                continue;
            }
            $scores[$id] = ($scores[$id] ?? 0.0) + 1.0 / (self::RRF_K + $rank + 1);
            $payloads[$id] = is_array($point['payload'] ?? null) ? $point['payload'] : [];
        }

        foreach ($textPoints as $rank => $point) {
            $id = (string) ($point['id'] ?? '');
            if ($id === '') {
                continue;
            }
            $scores[$id] = ($scores[$id] ?? 0.0) + 1.0 / (self::RRF_K + $rank + 1);
            $payloads[$id] = $payloads[$id] ?? (is_array($point['payload'] ?? null) ? $point['payload'] : []);
        }

        arsort($scores);
        $out = [];
        foreach ($scores as $id => $score) {
            $out[] = ['id' => (string) $id, 'score' => (float) $score, 'payload' => $payloads[$id] ?? []];
            if (count($out) >= $limit) {
                break;
            }
        }

        return $out;
    }

    /**
     * @return array<string, mixed>
     */
    public function test(): array
    {
        $settings = $this->settings();
        if ($settings['url'] === '') {
            throw new RuntimeException('Qdrant URL is not configured.');
        }

        $collections = $this->collections();
        $collection = $settings['collection'];
        if ($collection === '') {
            throw new RuntimeException('Collection is required.');
        }

        $info = $this->collectionInfo($collection);
        if (!$info['exists']) {
            throw new RuntimeException('Collection "' . $collection . '" was not found.');
        }
        if ($settings['embed_dim'] > 0 && $info['size'] > 0 && $info['size'] !== $settings['embed_dim']) {
            throw new RuntimeException(sprintf(
                'Collection vector size is %d but the embedding dimension is %d.',
                $info['size'],
                $settings['embed_dim']
            ));
        }

        $payload = $this->discoverPayload($collection);
        $vector = $this->embedQuery('connection test');
        if ($info['size'] > 0 && count($vector) !== $info['size']) {
            throw new RuntimeException(sprintf(
                'Embedding returned %d dimensions but the collection expects %d.',
                count($vector),
                $info['size']
            ));
        }

        $indexed = false;
        if ($settings['text_index'] && ($payload['map']['text'] ?? '') !== '') {
            $this->ensureTextIndex($collection, (string) $payload['map']['text']);
            $indexed = true;
        }

        return [
            'collections' => $collections,
            'collection' => [
                'name' => $collection,
                'size' => $info['size'],
                'distance' => $info['distance'],
                'points_count' => $info['points_count'],
            ],
            'payload' => $payload,
            'embedding_dim' => count($vector),
            'text_index' => $indexed,
        ];
    }

    private function decrypt(string $value): string
    {
        if ($value === '') {
            return '';
        }

        try {
            return $this->crypto->decrypt($value);
        } catch (\Throwable) {
            return '';
        }
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function firstKey(array $payload, array $candidates): string
    {
        foreach ($candidates as $key) {
            if (array_key_exists($key, $payload) && is_scalar($payload[$key]) && trim((string) $payload[$key]) !== '') {
                return $key;
            }
        }

        return '';
    }

    /**
     * @param array<string, mixed> $decoded
     * @return array<int, float>
     */
    private function extractVector(array $decoded): array
    {
        $candidate = null;

        if (isset($decoded['embeddings'])) {
            $embeddings = $decoded['embeddings'];
            if (is_array($embeddings) && isset($embeddings[0]) && is_array($embeddings[0])) {
                $candidate = $embeddings[0];
            } elseif (is_array($embeddings) && $embeddings !== [] && !is_array($embeddings[0])) {
                $candidate = $embeddings;
            }
        }

        if ($candidate === null && isset($decoded['data'][0]['embedding'])) {
            $candidate = $decoded['data'][0]['embedding'];
        }

        if ($candidate === null && isset($decoded['embedding'])) {
            $candidate = $decoded['embedding'];
        }

        if (!is_array($candidate)) {
            return [];
        }

        $vector = [];
        foreach ($candidate as $value) {
            if (!is_numeric($value)) {
                return [];
            }
            $vector[] = (float) $value;
        }

        return $vector;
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
     * @return array{status:int,body:string}
     */
    private function request(string $method, string $path, ?array $payload = null): array
    {
        $settings = $this->settings();
        if ($settings['url'] === '') {
            throw new RuntimeException('Qdrant URL is not configured.');
        }

        $headers = [];
        if ($settings['api_key'] !== '') {
            $headers[] = 'api-key: ' . $settings['api_key'];
        }

        return $this->httpRequest(
            $method,
            $settings['url'] . $path,
            $headers,
            $payload,
            $settings['timeout']
        );
    }

    /**
     * @param array<int, string> $headers
     * @return array{status:int,body:string}
     */
    private function httpRequest(string $method, string $url, array $headers, ?array $payload, int $timeout): array
    {
        $resolved = SsrfGuard::validateAndResolve($url);
        $body = null;
        if ($payload !== null) {
            $body = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            if ($body === false) {
                throw new RuntimeException('Failed to encode the Qdrant request.');
            }
        }

        $ch = curl_init();
        if ($ch === false) {
            throw new RuntimeException('Unable to initialize the Qdrant HTTP client.');
        }

        $allHeaders = array_merge(['Accept: application/json'], $headers);
        if ($body !== null) {
            $allHeaders[] = 'Content-Type: application/json';
        }

        $opts = [
            CURLOPT_URL => $resolved['url'],
            CURLOPT_RESOLVE => $resolved['resolve'],
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => $allHeaders,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => max(5, min(300, $timeout)),
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_USERAGENT => 'PHP-WebUI/1.0',
        ];
        if ($body !== null) {
            $opts[CURLOPT_POSTFIELDS] = $body;
        }

        curl_setopt_array($ch, $opts);
        $raw = curl_exec($ch);
        $errno = curl_errno($ch);
        $error = curl_error($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($errno !== 0) {
            throw new RuntimeException('Qdrant connection error: ' . ($error !== '' ? $error : 'Request failed.'));
        }

        $response = is_string($raw) ? $raw : '';
        if ($status >= 400) {
            throw new RuntimeException('Qdrant error (' . $status . '): ' . $this->errorMessage($response, $status));
        }

        return ['status' => $status, 'body' => $response];
    }

    /**
     * @return array<string, mixed>
     */
    private function decode(string $body, int $status): array
    {
        $decoded = json_decode($body, true);
        if (!is_array($decoded)) {
            throw new RuntimeException('Qdrant returned an invalid response (' . $status . ').');
        }

        return $decoded;
    }

    private function errorMessage(string $body, int $status): string
    {
        $decoded = json_decode($body, true);
        if (is_array($decoded)) {
            if (isset($decoded['status']['error']) && is_string($decoded['status']['error'])) {
                return $decoded['status']['error'];
            }
            if (isset($decoded['error']) && is_string($decoded['error'])) {
                return $decoded['error'];
            }
            if (isset($decoded['message']) && is_string($decoded['message'])) {
                return $decoded['message'];
            }
        }

        return 'HTTP ' . $status;
    }
}
