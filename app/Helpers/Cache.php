<?php

declare(strict_types=1);

namespace App\Helpers;

/**
 * Minimal file-based cache with TTL (no external dependencies).
 */
final class Cache
{
    public function __construct(private string $dir)
    {
        if (!is_dir($this->dir) && !mkdir($this->dir, 0750, true) && !is_dir($this->dir)) {
            throw new \RuntimeException('Unable to create cache directory.');
        }
    }

    public function get(string $key): ?array
    {
        $file = $this->path($key);
        if (!is_file($file)) {
            return null;
        }

        $raw = @file_get_contents($file);
        if (!is_string($raw) || $raw === '') {
            return null;
        }

        $decoded = json_decode($raw, true);
        if (!is_array($decoded) || !isset($decoded['expires'], $decoded['data'])) {
            @unlink($file);
            return null;
        }

        if ((int) $decoded['expires'] < time()) {
            @unlink($file);
            return null;
        }

        return is_array($decoded['data']) ? $decoded['data'] : null;
    }

    public function set(string $key, array $data, int $ttl = 60): void
    {
        $payload = json_encode([
            'expires' => time() + max(1, $ttl),
            'data' => $data,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        if ($payload !== false) {
            @file_put_contents($this->path($key), $payload, LOCK_EX);
        }
    }

    public function forget(string $key): void
    {
        @unlink($this->path($key));
    }

    private function path(string $key): string
    {
        return $this->dir . DIRECTORY_SEPARATOR . sha1($key) . '.json';
    }
}
