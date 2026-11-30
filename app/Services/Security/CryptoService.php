<?php

declare(strict_types=1);

namespace App\Services\Security;

use RuntimeException;

final class CryptoService
{
    private string $keyBytes;

    public function __construct(string $storagePath, ?string $envKey = null)
    {
        $rawKey = $envKey !== null && $envKey !== '' ? $envKey : $this->loadOrCreateKeyFile($storagePath);
        $this->keyBytes = hash('sha256', $rawKey, true);
    }

    public function encrypt(string $plaintext): string
    {
        if ($plaintext === '') {
            return '';
        }

        if (function_exists('sodium_crypto_secretbox')) {
            $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
            $cipher = sodium_crypto_secretbox($plaintext, $nonce, $this->keyBytes);
            $encoded = base64_encode($nonce . $cipher);
            sodium_memzero($plaintext);
            return 'v1:sodium:' . $encoded;
        }

        $iv = random_bytes(12);
        $tag = '';
        $cipher = openssl_encrypt($plaintext, 'aes-256-gcm', $this->keyBytes, OPENSSL_RAW_DATA, $iv, $tag, '', 16);
        if ($cipher === false || strlen($tag) !== 16) {
            throw new RuntimeException('Failed to encrypt sensitive data.');
        }

        return 'v1:gcm:' . base64_encode($iv . $tag . $cipher);
    }

    public function decrypt(string $payload): string
    {
        if ($payload === '') {
            return '';
        }

        if (str_starts_with($payload, 'v1:sodium:')) {
            if (!function_exists('sodium_crypto_secretbox_open')) {
                throw new RuntimeException('Sodium extension is required to decrypt this key.');
            }
            $raw = base64_decode(substr($payload, 10), true);
            if ($raw === false || strlen($raw) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES) {
                throw new RuntimeException('Invalid encrypted payload.');
            }
            $nonce = substr($raw, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
            $cipher = substr($raw, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
            $plain = sodium_crypto_secretbox_open($cipher, $nonce, $this->keyBytes);
            if ($plain === false) {
                throw new RuntimeException('Failed to decrypt sensitive data.');
            }
            return $plain;
        }

        if (str_starts_with($payload, 'v1:gcm:')) {
            $raw = base64_decode(substr($payload, 7), true);
            if ($raw === false || strlen($raw) <= 28) {
                throw new RuntimeException('Invalid encrypted payload.');
            }
            $iv = substr($raw, 0, 12);
            $tag = substr($raw, 12, 16);
            $cipher = substr($raw, 28);
            $plain = openssl_decrypt($cipher, 'aes-256-gcm', $this->keyBytes, OPENSSL_RAW_DATA, $iv, $tag);
            if ($plain === false) {
                throw new RuntimeException('Failed to decrypt sensitive data.');
            }
            return $plain;
        }

        throw new RuntimeException('Unsupported encryption format.');
    }

    public static function maskSecret(string $secret): string
    {
        if ($secret === '') {
            return '';
        }
        $len = strlen($secret);
        if ($len <= 8) {
            return str_repeat('*', $len);
        }
        return substr($secret, 0, 4) . str_repeat('*', max(4, $len - 8)) . substr($secret, -4);
    }

    private function loadOrCreateKeyFile(string $storagePath): string
    {
        $keyFile = $storagePath . DIRECTORY_SEPARATOR . 'app.key';
        if (is_file($keyFile) && is_readable($keyFile)) {
            $content = trim((string) file_get_contents($keyFile));
            if ($content !== '') {
                return $content;
            }
        }

        if (!is_dir($storagePath) && !mkdir($storagePath, 0750, true) && !is_dir($storagePath)) {
            throw new RuntimeException('Unable to create storage directory for app key.');
        }

        $generated = bin2hex(random_bytes(32));
        if (file_put_contents($keyFile, $generated, LOCK_EX) === false) {
            throw new RuntimeException('Unable to persist application key.');
        }
        @chmod($keyFile, 0600);
        return $generated;
    }
}
