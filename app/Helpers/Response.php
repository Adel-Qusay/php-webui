<?php

declare(strict_types=1);

namespace App\Helpers;

final class Response
{
    public static function applySecurityHeaders(bool $isHtml = true): void
    {
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: DENY');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Permissions-Policy: camera=(), geolocation=(), payment=()');

        if ($isHtml) {
            $csp = implode('; ', [
                "default-src 'self'",
                "script-src 'self' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com",
                "style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com https://fonts.googleapis.com",
                "font-src 'self' https://fonts.gstatic.com https://cdn.jsdelivr.net data:",
                "img-src 'self' https: data:",
                "connect-src 'self'",
                "frame-ancestors 'none'",
                "base-uri 'self'",
                "form-action 'self'",
            ]);
            header("Content-Security-Policy: {$csp}");
        }
    }

    public static function json(mixed $data, int $status = 200): void
    {
        self::applySecurityHeaders(false);
        if (class_exists(\Flight::class, false)) {
            $res = \Flight::response();
            $res->status($status);
            $res->header('Content-Type', 'application/json; charset=UTF-8');
            $res->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
        }
        http_response_code($status);
        header('Content-Type: application/json; charset=UTF-8');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    public static function error(string $message, int $status = 400, array $extra = []): void
    {
        self::json(array_merge(['ok' => false, 'error' => $message], $extra), $status);
    }
}
