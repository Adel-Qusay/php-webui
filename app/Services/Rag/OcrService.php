<?php

declare(strict_types=1);

namespace App\Services\Rag;

use App\Models\AppSettingsModel;
use App\Models\ProviderModel;
use App\Services\Security\SsrfGuard;
use RuntimeException;

/**
 * DeepSeek OCR client (POST /v1/tools/ocr).
 *
 * Accepts PDF, Word, PowerPoint and image files and returns the recognized
 * text page by page. The API key is taken from a configured provider.
 */
final class OcrService
{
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
            if ($provider && (string) ($provider['api_key'] ?? '') !== '') {
                return $provider;
            }
        }

        foreach ($this->providerModel->listAllForAdmin() as $candidate) {
            $endpoint = strtolower((string) ($candidate['api_endpoint'] ?? ''));
            if (!str_contains($endpoint, 'api.deepseek.com')) {
                continue;
            }
            $provider = $this->providerModel->findWithDecryptedKey((int) $candidate['id']);
            if ($provider && (string) ($provider['api_key'] ?? '') !== '') {
                return $provider;
            }
        }

        return null;
    }

    public function isConfigured(): bool
    {
        return $this->provider() !== null;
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
        $provider = $this->provider();
        if ($provider === null) {
            throw new RuntimeException('OCR is not configured. Add a DeepSeek provider with an API key and select it in Knowledge settings.');
        }

        if (!is_file($filePath) || !is_readable($filePath)) {
            throw new RuntimeException('Knowledge document file is missing on disk.');
        }

        $size = (int) filesize($filePath);
        if ($size <= 0 || $size > 100 * 1024 * 1024) {
            throw new RuntimeException('File size must be between 1 byte and 100 MB for OCR.');
        }

        $endpoint = (string) ($provider['api_endpoint'] ?? '');
        $parts = parse_url($endpoint);
        if (!is_array($parts) || empty($parts['host'])) {
            throw new RuntimeException('The OCR provider has an invalid API endpoint.');
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? 'https'));
        $origin = $scheme . '://' . $parts['host'];
        if (!empty($parts['port'])) {
            $origin .= ':' . (int) $parts['port'];
        }

        $url = $origin . '/v1/tools/ocr';
        $resolved = SsrfGuard::validateAndResolve($url);

        $postFields = [
            'purpose' => $this->purpose(),
            'file' => new \CURLFile($filePath, $mimeType !== '' ? $mimeType : 'application/octet-stream', $originalName),
        ];

        $ch = curl_init($resolved['url']);
        if ($ch === false) {
            throw new RuntimeException('Unable to initialize the OCR HTTP client.');
        }

        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $postFields,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . (string) $provider['api_key'],
                'Accept: application/json',
            ],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_TIMEOUT => 200,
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

        $data = json_decode($body, true);
        if (!is_array($data)) {
            throw new RuntimeException('OCR returned an invalid JSON response (HTTP ' . $status . ').');
        }

        if (isset($data['error']) && is_array($data['error'])) {
            $message = (string) ($data['error']['message'] ?? 'OCR failed.');
            throw new RuntimeException('OCR error: ' . $message);
        }

        if ($status >= 400) {
            $message = (string) ($data['error']['message'] ?? ('OCR request failed with HTTP ' . $status));
            throw new RuntimeException($message);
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
}
