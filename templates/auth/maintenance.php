<?php

declare(strict_types=1);

use App\Services\Security\InputValidator;

$esc = static fn (string $v): string => InputValidator::esc($v);
$bootstrapCss = $dir === 'rtl'
    ? 'https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.rtl.min.css'
    : 'https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css';
$logoUrl = !empty($branding['has_logo'])
    ? ($useQueryRoute ? "{$basePath}/index.php?_route=/api/branding/logo" : "{$basePath}/api/branding/logo")
    : '';
$faviconUrl = !empty($branding['has_favicon'])
    ? ($useQueryRoute ? "{$basePath}/index.php?_route=/api/branding/favicon" : "{$basePath}/api/branding/favicon")
    : '';
$msgText = trim((string) ($branding['maintenance_message'] ?? '')) !== ''
    ? (string) $branding['maintenance_message']
    : $i18n['maintenance_default_msg'];
?>
<!DOCTYPE html>
<html lang="<?= $esc($lang) ?>" dir="<?= $esc($dir) ?>" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $esc($appName) ?> — <?= $esc($i18n['maintenance_mode']) ?></title>
    <?php if ($faviconUrl !== ''): ?>
        <link rel="icon" href="<?= $esc($faviconUrl) ?>">
    <?php endif; ?>
    <link rel="stylesheet" href="<?= $esc($bootstrapCss) ?>">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?= $esc($basePath) ?>/assets/css/app.css">
</head>
<body class="ec-auth-body">
    <main class="ec-auth-wrap">
        <div class="ec-auth-card text-center">
            <div class="mb-3 d-flex justify-content-center align-items-center gap-2">
                <?php if ($logoUrl !== ''): ?>
                    <img src="<?= $esc($logoUrl) ?>" alt="<?= $esc($appName) ?>" class="ec-brand-logo">
                <?php else: ?>
                    <i class="bi bi-tools fs-3 text-secondary"></i>
                <?php endif; ?>
                <span class="fw-semibold fs-5"><?= $esc($appName) ?></span>
            </div>
            <h1 class="ec-auth-title"><?= $esc($i18n['maintenance_mode']) ?></h1>
            <p class="ec-auth-subtitle mb-0"><?= $esc($msgText) ?></p>
        </div>
    </main>
    <?php if (!empty($branding['footer_text'])): ?>
        <footer class="ec-footer-bar"><?= $esc((string) $branding['footer_text']) ?></footer>
    <?php endif; ?>
</body>
</html>
