<?php

declare(strict_types=1);

/**
 * Router script for PHP's built-in development server.
 *
 * Usage:
 *   php -S 127.0.0.1:8000 -t public router.php
 *
 * Static files inside public/ are served directly by the built-in server;
 * every other request is forwarded to the front controller so clean routes
 * (for example /api/chat/stream) work during local development.
 */

$path = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
$publicDir = realpath(__DIR__ . DIRECTORY_SEPARATOR . 'public');

if ($publicDir !== false && $path !== '/' && $path !== '') {
    $candidate = realpath($publicDir . str_replace('/', DIRECTORY_SEPARATOR, $path));

    if (
        $candidate !== false
        && str_starts_with($candidate, $publicDir . DIRECTORY_SEPARATOR)
        && is_file($candidate)
    ) {
        return false;
    }
}

require ($publicDir !== false ? $publicDir : __DIR__ . DIRECTORY_SEPARATOR . 'public') . DIRECTORY_SEPARATOR . 'index.php';
