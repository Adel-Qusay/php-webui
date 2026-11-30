<?php

declare(strict_types=1);

namespace App\Helpers;

final class Logger
{
    public function __construct(private string $logsPath)
    {
    }

    public function error(string $message, array $context = []): void
    {
        $this->write('ERROR', $message, $context);
    }

    public function info(string $message, array $context = []): void
    {
        $this->write('INFO', $message, $context);
    }

    private function write(string $level, string $message, array $context): void
    {
        if (!is_dir($this->logsPath)) {
            @mkdir($this->logsPath, 0750, true);
        }

        // Never log secrets
        $sanitizedContext = $this->redactSecrets($context);
        $line = sprintf(
            "[%s] %s: %s %s\n",
            gmdate('Y-m-d H:i:s'),
            $level,
            $this->redactString($message),
            $sanitizedContext === [] ? '' : json_encode($sanitizedContext, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
        );

        @file_put_contents(
            $this->logsPath . DIRECTORY_SEPARATOR . 'app-' . gmdate('Y-m-d') . '.log',
            $line,
            FILE_APPEND | LOCK_EX
        );
    }

    private function redactSecrets(array $data): array
    {
        $out = [];
        foreach ($data as $k => $v) {
            $keyLower = strtolower((string) $k);
            if (str_contains($keyLower, 'key') || str_contains($keyLower, 'token') || str_contains($keyLower, 'password') || str_contains($keyLower, 'secret') || str_contains($keyLower, 'authorization')) {
                $out[$k] = '[REDACTED]';
            } elseif (is_array($v)) {
                $out[$k] = $this->redactSecrets($v);
            } elseif (is_string($v)) {
                $out[$k] = $this->redactString($v);
            } else {
                $out[$k] = $v;
            }
        }
        return $out;
    }

    private function redactString(string $text): string
    {
        return (string) preg_replace(
            '/(sk-[A-Za-z0-9_-]{8,}|AIza[A-Za-z0-9_-]{12,}|Bearer\s+[A-Za-z0-9._-]{8,}|xai-[A-Za-z0-9_-]{8,}|gsk_[A-Za-z0-9_-]{8,})/i',
            '[REDACTED_KEY]',
            $text
        );
    }
}
