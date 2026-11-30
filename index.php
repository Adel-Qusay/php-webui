<?php

declare(strict_types=1);

$requestPath = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
$scriptDir = rtrim(str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_NAME'] ?? ''))), '/');

// If accessed via a subdirectory without URL rewriting (e.g. http://localhost/php-webui/ on Laragon Nginx),
// redirect cleanly to the public front controller directory.
if ($scriptDir !== '' && $scriptDir !== '/' && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET' && !str_contains($requestPath, '/public')) {
    header('Location: ' . $scriptDir . '/public/', true, 302);
    exit;
}

// When served from project root vhost (e.g. http://php-webui.test/),
// serve static files strictly from public/assets/* only.
if (str_starts_with($requestPath, '/assets/')) {
    $assetsRoot = realpath(__DIR__ . '/public/assets');
    $relative = ltrim(substr($requestPath, strlen('/assets/')), '/');
    $candidate = $assetsRoot !== false ? realpath($assetsRoot . DIRECTORY_SEPARATOR . $relative) : false;

    if ($assetsRoot !== false && $candidate !== false && str_starts_with($candidate, $assetsRoot . DIRECTORY_SEPARATOR) && is_file($candidate)) {
        $ext = strtolower(pathinfo($candidate, PATHINFO_EXTENSION));
        $mime = match ($ext) {
            'css' => 'text/css; charset=UTF-8',
            'js' => 'application/javascript; charset=UTF-8',
            'png' => 'image/png',
            'jpg', 'jpeg' => 'image/jpeg',
            'svg' => 'image/svg+xml',
            'webp' => 'image/webp',
            default => 'application/octet-stream',
        };
        header('Content-Type: ' . $mime);
        header('X-Content-Type-Options: nosniff');
        readfile($candidate);
        return;
    }

    http_response_code(404);
    exit;
}

require __DIR__ . '/public/index.php';
