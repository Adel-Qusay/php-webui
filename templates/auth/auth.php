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
$footerText = (string) ($branding['footer_text'] ?? '');
?>
<!DOCTYPE html>
<html lang="<?= $esc($lang) ?>" dir="<?= $esc($dir) ?>" data-theme="<?= $esc($themeDefault ?? 'dark') ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= $esc($csrfToken) ?>">
    <title><?= $esc($appName) ?> — <?= $esc($needsSetup ? $i18n['setup_admin'] : $i18n['sign_in']) ?></title>
    <?php if ($faviconUrl !== ''): ?>
        <link rel="icon" href="<?= $esc($faviconUrl) ?>">
    <?php endif; ?>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700&family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&family=Inter:wght@400;500;600;700&family=Noto+Sans+Arabic:wght@400;500;600;700&family=Roboto:wght@400;500;700&family=Tajawal:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= $esc($bootstrapCss) ?>">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/alertifyjs@1.14.0/build/css/alertify.min.css">
    <link rel="stylesheet" href="<?= $esc($basePath) ?>/assets/css/app.css">
    <style id="ecThemeColors">:root{--ec-accent:<?= $esc($themeAccent) ?>;--ec-accent-hover:<?= $esc($themeAccentHover) ?>;--ec-font-family:'<?= $esc($font ?? 'Inter') ?>', sans-serif;}</style>
</head>
<body class="ec-auth-body">
    <div class="ec-auth-topbar">
        <div class="ec-brand-mark">
            <?php if ($logoUrl !== ''): ?>
                <img src="<?= $esc($logoUrl) ?>" alt="<?= $esc($appName) ?>" class="ec-brand-logo">
            <?php else: ?>
                <span class="ec-brand-dot"></span>
            <?php endif; ?>
            <span><?= $esc($appName) ?></span>
        </div>
        <select id="guestLangSelect" class="form-select form-select-sm ec-select-compact" aria-label="<?= $esc($i18n['language']) ?>">
            <option value="en" <?= $lang === 'en' ? 'selected' : '' ?>>English</option>
            <option value="ar" <?= $lang === 'ar' ? 'selected' : '' ?>>العربية</option>
            <option value="fr" <?= $lang === 'fr' ? 'selected' : '' ?>>Français</option>
        </select>
    </div>

    <main class="ec-auth-wrap">
        <div class="ec-auth-card">
            <h1 class="ec-auth-title" id="authHeading">
                <?= $esc($needsSetup ? $i18n['setup_admin'] : $i18n['sign_in']) ?>
            </h1>
            <?php if ($needsSetup): ?>
                <p class="ec-auth-subtitle"><?= $esc($i18n['setup_admin_desc']) ?></p>
            <?php endif; ?>

            <form id="authForm" novalidate data-mode="<?= $needsSetup ? 'register' : 'login' ?>">
                <div class="mb-3 <?= $needsSetup ? '' : 'd-none' ?>" id="nameFieldGroup">
                    <label class="form-label ec-label" for="authName"><?= $esc($i18n['name']) ?></label>
                    <input type="text" class="form-control ec-input" id="authName" name="name" maxlength="80" autocomplete="name">
                </div>
                <div class="mb-3">
                    <label class="form-label ec-label" for="authEmail"><?= $esc($i18n['email']) ?></label>
                    <input type="email" class="form-control ec-input" id="authEmail" name="email" maxlength="190" required autocomplete="email">
                </div>
                <div class="mb-4">
                    <label class="form-label ec-label" for="authPassword"><?= $esc($i18n['password']) ?></label>
                    <input type="password" class="form-control ec-input" id="authPassword" name="password" minlength="8" maxlength="200" required autocomplete="<?= $needsSetup ? 'new-password' : 'current-password' ?>">
                </div>
                <button type="submit" class="btn ec-btn-accent w-100 py-2" id="authSubmitBtn">
                    <?= $esc($needsSetup ? $i18n['sign_up'] : $i18n['sign_in']) ?>
                </button>
            </form>

            <?php if (!$needsSetup && $allowRegistration): ?>
                <div class="ec-auth-switch mt-3 text-center">
                    <button type="button" class="btn btn-link ec-link-muted" id="toggleAuthMode"
                        data-login-label="<?= $esc($i18n['sign_in']) ?>"
                        data-register-label="<?= $esc($i18n['sign_up']) ?>">
                        <?= $esc($i18n['sign_up']) ?>
                    </button>
                </div>
            <?php endif; ?>

            <?php if (!empty($guestEnabled)): ?>
                <div class="ec-auth-switch mt-2 text-center">
                    <a class="btn btn-link ec-link-muted" href="<?= $esc($guestUrl) ?>">
                        <?= $esc($i18n['continue_as_guest']) ?>
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <?php if ($footerText !== ''): ?>
        <footer class="ec-footer-bar"><?= $esc($footerText) ?></footer>
    <?php endif; ?>
    <div id="ecDevCredit" class="ec-dev-credit" dir="ltr"></div>

    <script id="auth-bootstrap" type="application/json"><?= json_encode([
        'basePath' => $basePath,
        'useQueryRoute' => $useQueryRoute,
        'csrfToken' => $csrfToken,
        'needsSetup' => $needsSetup,
        'i18n' => $i18n,
    ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?></script>
    <script src="https://cdn.jsdelivr.net/npm/alertifyjs@1.14.0/build/alertify.min.js"></script>
    <script src="<?= $esc($basePath) ?>/assets/js/auth.js"></script>
</body>
</html>
