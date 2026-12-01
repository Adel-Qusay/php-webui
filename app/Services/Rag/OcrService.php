<?php

declare(strict_types=1);

namespace App\Services\Rag;

use App\Models\AppSettingsModel;
use App\Models\ProviderModel;
use App\Services\Security\SsrfGuard;
use RuntimeException;

/**
 * Document OCR with pluggable providers:
 *  - DeepSeek native OCR endpoint (/v1/tools/ocr) for PDF / Office / images
 *  - Google Gemini vision (inline PDF or image)
 *  - Any OpenAI-compatible vision chat model (OpenAI, OpenRouter, Ollama, LM Studio...)
 */
final class OcrService
{
    private const MAX_DEEPSEEK_BYTES = 100 * 1024 * 1024;
    private const MAX_INLINE_BYTES = 18 * 1024 * 1024;

    public function __construct(
        private ProviderModel $providerModel,
        private AppSettingsModel $appSettings
    ) {
    }

    public function provider(): ?array
    {
        $configuredId = (int) $this->appSettings->get('ocr_provider_id', '0');
        if ($configuredId > 0) {
            $provider = $this->providerModel->findWithDecryptedKey($configuredId);
            if ($provider && (string) ($provider['api_key'] ?? '') !== ''
                && $this->hasCapability($provider, 'ocr')) {
                return $provider;
            }
        }

        // Backwards compatible auto-detection of a DeepSeek provider.
        foreach ($this->providerModel->listAllForAdmin() as $candidate) {
            $endpoint = strtolower((string) ($candidate['api_endpoint'] ?? ''));
            if (!str_contains($endpoint, 'api.deepseek.com') || empty($candidate['has_key'])
                || !in_array('ocr', (array) ($candidate['capabilities'] ?? []), true)) {
                continue;
            }
            $provider = $this->providerModel->findWithDecryptedKey((int) $candidate['id']);
            if ($provider && (string) ($provider['api_key'] ?? '') !== '') {
                return $provider;
            }
        }

        return null;
    }

    private function hasCapability(array $provider, string $capability): bool
    {
        $caps = array_map('trim', explode(',', (string) ($provider['capabilities'] ?? 'chat')));

        return in_array($capability, $caps, true);
    }

    public function strategy(): string
    {
        $provider = $this->provider();
        if ($provider === null) {
            return '';
        }

        $host = strtolower((string) parse_url((string) ($provider['api_endpoint'] ?? ''), PHP_URL_HOST));
        if (str_contains($host, 'api.deepseek.com')) {
            return 'deepseek';
        }
        if ((string) ($provider['driver'] ?? '') === 'gemini') {
            return 'gemini';
        }

        return 'vision';
    }

    public function driverLabel(): string
    {
        return match ($this->strategy()) {
            'deepseek' => 'DeepSeek OCR',
            'gemini' => 'Gemini vision',
            'vision' => 'OpenAI-compatible vision',
            default => 'not configured',
        };
    }

    public function isConfigured(): bool
    {
        $strategy = $this->strategy();
        if ($strategy === '') {
            return false;
        }

        return $strategy === 'deepseek' || $this->model() !== '';
    }

    public function model(): string
    {
        $configured = trim((string) $this->appSettings->get('ocr_model', ''));
        if ($configured !== '') {
            return $configured;
        }

        $provider = $this->provider();
        if ($provider === null) {
            return '';
        }

        $strategy = $this->strategy();
        if ($strategy === 'deepseek') {
            return '';
        }

        $default = trim((string) ($provider['default_model'] ?? ''));
        if ($default !== '') {
            return $default;
        }

        return $strategy === 'gemini' ? 'gemini-2.5-flash' : '';
    }

    public function purpose(): string
    {
        $purpose = (string) $this->appSettings->get('ocr_purpose', 'text_recognition');

        return in_array($purpose, ['text_recognition', 'rich_layout_recognition'], true)
            ? $purpose
            : 'text_recognition';
    }

    /**
     * @return array{pages: array<int, array{index:int, text:string}>, page_count:int, usage: array<string, mixed>}
     */
    public function extract(string $filePath, string $originalName, string $mimeType): array
    {
        if (!$this->isConfigured()) {
            throw new RuntimeException('OCR is not configured. Select an OCR provider and model in Settings.');
        }

        if (!is_file($filePath) || !is_readable($filePath)) {
            throw new RuntimeException('Knowledge document file is missing on disk.');
        }

        $strategy = $this->strategy();

        return match ($strategy) {
            'deepseek' => $this->extractDeepSeek($filePath, $originalName, $mimeType),
            'gemini' => $this->extractGemini($filePath, $mimeType),
            'vision' => $this->extractVision($filePath, $mimeType),
            default => throw new RuntimeException('Unsupported OCR provider configuration.'),
        };
    }

    /**
     * @return array{pages: array<int, array{index:int, text:string}>, page_count:int, usage: array<string, mixed>}
     */
    private function extractDeepSeek(string $filePath, string $originalName, string $mimeType): array
    {
        $provider = $this->provider();
        if ($provider === null) {
            throw new RuntimeException('OCR provider is not configured.');
        }

        $size = (int) filesize($filePath);
        if ($size <= 0 || $size > self::MAX_DEEPSEEK_BYTES) {
            throw new RuntimeException('File size must be between 1 byte and 100 MB for DeepSeek OCR.');
        }

        $url = $this->origin((string) $provider['api_endpoint']) . '/v1/tools/ocr';
        $resolved = SsrfGuard::validateAndResolve($url);

        $postFields = [
            'purpose' => $this->purpose(),
            'file' => new \CURLFile($filePath, $mimeType !== '' ? $mimeType : 'application/octet-stream', $originalName),
        ];

        $raw = $this->curlRequest($resolved, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $postFields,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . (string) $provider['api_key'],
                'Accept: application/json',
            ],
            CURLOPT_TIMEOUT => 200,
        ]);

        $data = $this->decodeJson($raw, 'OCR');

        if (isset($data['error']) && is_array($data['error'])) {
            throw new RuntimeException('OCR error: ' . (string) ($data['error']['message'] ?? 'OCR failed.'));
        }

        $pages = [];
        foreach (($data['pages'] ?? []) as $index => $page) {
            $text = is_array($page) ? (string) ($page['text'] ?? '') : '';
            if ($text !== '') {
                $pages[] = ['index' => (int) ($page['index'] ?? $index) + 1, 'text' => $text];
            }
        }

        return [
            'pages' => $pages,
            'page_count' => (int) ($data['page_count'] ?? count($pages)),
            'usage' => is_array($data['usage'] ?? null) ? $data['usage'] : [],
        ];
    }

    /**
     * @return array{pages: array<int, array{index:int, text:string}>, page_count:int, usage: array<string, mixed>}
     */
    private function extractGemini(string $filePath, string $mimeType): array
    {
        $provider = $this->provider();
        $model = $this->model();
        if ($provider === null || $model === '') {
            throw new RuntimeException('Gemini OCR provider or model is not configured.');
        }

        $size = (int) filesize($filePath);
        if ($size <= 0 || $size > self::MAX_INLINE_BYTES) {
            throw new RuntimeException('Gemini OCR accepts files up to 18 MB. Use DeepSeek OCR for larger documents.');
        }

        $base = $this->geminiBase((string) $provider['api_endpoint']);
        $url = $base . '/models/' . rawurlencode($model) . ':generateContent';
        $resolved = SsrfGuard::validateAndResolve($url);

        $base64 = base64_encode((string) file_get_contents($filePath));
        $payload = [
            'contents' => [[
                'role' => 'user',
                'parts' => [
                    ['text' => $this->ocrPrompt()],
                    ['inline_data' => ['mime_type' => $mimeType !== '' ? $mimeType : 'application/pdf', 'data' => $base64]],
                ],
            ]],
            'generationConfig' => ['temperature' => 0, 'maxOutputTokens' => 32000],
        ];

        $raw = $this->curlRequest($resolved, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'x-goog-api-key: ' . (string) $provider['api_key'],
            ],
            CURLOPT_TIMEOUT => 180,
        ]);

        $data = $this->decodeJson($raw, 'Gemini OCR');
        $parts = $data['candidates'][0]['content']['parts'] ?? null;
        if (!is_array($parts)) {
            $reason = (string) ($data['candidates'][0]['finishReason'] ?? 'no content');
            throw new RuntimeException('Gemini OCR returned no text (' . $reason . ').');
        }

        $text = '';
        foreach ($parts as $part) {
            if (isset($part['text']) && is_string($part['text'])) {
                $text .= $part['text'];
            }
        }

        $text = trim($text);
        if ($text === '') {
            throw new RuntimeException('Gemini OCR returned an empty result.');
        }

        return [
            'pages' => [['index' => 1, 'text' => $text]],
            'page_count' => 1,
            'usage' => is_array($data['usageMetadata'] ?? null) ? $data['usageMetadata'] : [],
        ];
    }

    /**
     * @return array{pages: array<int, array{index:int, text:string}>, page_count:int, usage: array<string, mixed>}
     */
    private function extractVision(string $filePath, string $mimeType): array
    {
        $provider = $this->provider();
        $model = $this->model();
        if ($provider === null || $model === '') {
            throw new RuntimeException('Vision OCR provider or model is not configured.');
        }

        if (!str_starts_with(strtolower($mimeType), 'image/')) {
            throw new RuntimeException('This OCR provider reads images only. For PDFs use DeepSeek OCR or Gemini vision.');
        }

        $size = (int) filesize($filePath);
        if ($size <= 0 || $size > self::MAX_INLINE_BYTES) {
            throw new RuntimeException('Image must be smaller than 18 MB for this OCR provider.');
        }

        $url = $this->chatEndpoint((string) $provider['api_endpoint']);
        $resolved = SsrfGuard::validateAndResolve($url);

        $base64 = base64_encode((string) file_get_contents($filePath));
        $payload = [
            'model' => $model,
            'temperature' => 0,
            'stream' => false,
            'messages' => [[
                'role' => 'user',
                'content' => [
                    ['type' => 'text', 'text' => $this->ocrPrompt()],
                    ['type' => 'image_url', 'image_url' => ['url' => "data:{$mimeType};base64,{$base64}"]],
                ],
            ]],
        ];

        $raw = $this->curlRequest($resolved, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Authorization: Bearer ' . (string) $provider['api_key'],
            ],
            CURLOPT_TIMEOUT => 180,
        ]);

        $data = $this->decodeJson($raw, 'Vision OCR');
        $content = $data['choices'][0]['message']['content'] ?? null;

        $text = '';
        if (is_string($content)) {
            $text = $content;
        } elseif (is_array($content)) {
            foreach ($content as $part) {
                if (is_array($part) && isset($part['text']) && is_string($part['text'])) {
                    $text .= $part['text'];
                }
            }
        }

        $text = trim($text);
        if ($text === '') {
            throw new RuntimeException('Vision OCR returned an empty result.');
        }

        return [
            'pages' => [['index' => 1, 'text' => $text]],
            'page_count' => 1,
            'usage' => is_array($data['usage'] ?? null) ? $data['usage'] : [],
        ];
    }

    private function ocrPrompt(): string
    {
        return 'Extract all text from this document or image exactly as written, preserving reading order, '
            . 'paragraphs and table structure. Return only the extracted text without commentary or Markdown fences.';
    }

    private function origin(string $endpoint): string
    {
        $parts = parse_url($endpoint);
        if (!is_array($parts) || empty($parts['host'])) {
            throw new RuntimeException('The OCR provider has an invalid API endpoint.');
        }

        $origin = strtolower((string) ($parts['scheme'] ?? 'https')) . '://' . $parts['host'];
        if (!empty($parts['port'])) {
            $origin .= ':' . (int) $parts['port'];
        }

        return $origin;
    }

    private function geminiBase(string $endpoint): string
    {
        $base = rtrim(trim($endpoint), '/');
        if ($base === '') {
            return 'https://generativelanguage.googleapis.com/v1beta';
        }

        foreach (['/chat/completions', '/completions', '/generateContent'] as $suffix) {
            if (str_ends_with($base, $suffix)) {
                $base = rtrim(substr($base, 0, -strlen($suffix)), '/');
                break;
            }
        }

        if (!str_contains($base, '/v1') && !str_contains($base, '/v1beta')) {
            $base .= '/v1beta';
        }

        return $base;
    }

    private function chatEndpoint(string $endpoint): string
    {
        $base = rtrim(trim($endpoint), '/');
        if ($base === '') {
            throw new RuntimeException('The OCR provider has an empty API endpoint.');
        }

        if (str_ends_with($base, '/chat/completions')) {
            return $base;
        }
        if (str_ends_with($base, '/completions')) {
            return $base;
        }

        return $base . '/chat/completions';
    }

    /**
     * @param array{url:string,resolve:array<int,string>} $resolved
     */
    private function curlRequest(array $resolved, array $options): string
    {
        $ch = curl_init($resolved['url']);
        if ($ch === false) {
            throw new RuntimeException('Unable to initialize the OCR HTTP client.');
        }

        curl_setopt_array($ch, $options + [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_RESOLVE => $resolved['resolve'],
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_USERAGENT => 'PHP-WebUI/1.0 (OCR)',
        ]);

        $raw = curl_exec($ch);
        $errno = curl_errno($ch);
        $error = curl_error($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($errno !== 0) {
            throw new RuntimeException('OCR connection error: ' . ($error !== '' ? $error : 'request failed'));
        }

        $body = is_string($raw) ? trim($raw) : '';
        if ($body === '') {
            throw new RuntimeException('OCR returned an empty response (HTTP ' . $status . ').');
        }

        if ($status >= 400) {
            $decoded = json_decode($body, true);
            $message = is_array($decoded)
                ? (string) ($decoded['error']['message'] ?? $decoded['error'] ?? ('HTTP ' . $status))
                : ('HTTP ' . $status);
            throw new RuntimeException('OCR request failed: ' . $message);
        }

        return $body;
    }

    private function decodeJson(string $body, string $label): array
    {
        $body = trim($body);
        $data = json_decode($body, true);
        if (!is_array($data)) {
            throw new RuntimeException($label . ' returned an invalid JSON response.');
        }

        return $data;
    }
}
