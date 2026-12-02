<?php

declare(strict_types=1);

use App\Services\Security\InputValidator;

$esc = static fn (string $v): string => InputValidator::esc($v);
$theme = in_array($settings['theme'] ?? 'dark', ['dark', 'light', 'system'], true) ? $settings['theme'] : 'dark';
$bootstrapCss = $dir === 'rtl'
    ? 'https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.rtl.min.css'
    : 'https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css';
$faviconSrc = !empty($branding['has_favicon'])
    ? ($useQueryRoute ? "{$basePath}/index.php?_route=/api/branding/favicon" : "{$basePath}/api/branding/favicon")
    : '';
?>
<!DOCTYPE html>
<html lang="<?= $esc($lang) ?>" dir="<?= $esc($dir) ?>" data-theme="<?= $esc($theme) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= $esc($csrfToken) ?>">
    <title><?= $esc($appName) ?></title>
    <?php if ($faviconSrc !== ''): ?>
        <link id="faviconLink" rel="icon" href="<?= $esc($faviconSrc) ?>">
    <?php else: ?>
        <link id="faviconLink" rel="icon" href="">
    <?php endif; ?>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700&family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&family=Inter:wght@400;500;600;700&family=Noto+Sans+Arabic:wght@400;500;600;700&family=Roboto:wght@400;500;700&family=Tajawal:wght@400;500;700&display=swap" rel="stylesheet">
    <link id="bootstrapCssLink" rel="stylesheet" href="<?= $esc($bootstrapCss) ?>">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/alertifyjs@1.14.0/build/css/alertify.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/highlight.js/11.10.0/styles/atom-one-dark.min.css">
    <link rel="stylesheet" href="<?= $esc($basePath) ?>/assets/css/app.css">
    <style id="ecThemeColors">:root{--ec-accent:<?= $esc($themeAccent) ?>;--ec-accent-hover:<?= $esc($themeAccentHover) ?>;}</style>
    <style id="dynamicFontStyle">:root { --ec-font-family: <?= $fontCss ?>; }</style>
</head>
<body>
    <div class="ec-app-shell">
        <?php if (empty($isGuest)): ?>
            <?php require $this->config['templates_path'] . DIRECTORY_SEPARATOR . 'components' . DIRECTORY_SEPARATOR . 'sidebar.php'; ?>
        <?php endif; ?>

        <main class="ec-main">
            <header class="ec-topbar">
                <div class="ec-topbar-start">
                    <?php if (empty($isGuest)): ?>
                    <button type="button" class="ec-icon-btn <?= !empty($settings['sidebar_open']) ? 'd-md-none' : '' ?>" id="topbarSidebarBtn" title="<?= $esc($i18n['toggle_sidebar']) ?>" aria-label="<?= $esc($i18n['toggle_sidebar']) ?>">
                        <i class="bi bi-layout-sidebar"></i>
                    </button>
                    <button type="button" class="ec-icon-btn <?= !empty($settings['sidebar_open']) ? 'd-md-none' : '' ?>" id="topbarSearchBtn" title="<?= $esc($i18n['search_chats']) ?>" aria-label="<?= $esc($i18n['search_chats']) ?>">
                        <i class="bi bi-search"></i>
                    </button>
                    <?php endif; ?>
                    <button type="button" class="ec-icon-btn" id="topbarNewChatBtn" title="<?= $esc($i18n['new_chat']) ?>" aria-label="<?= $esc($i18n['new_chat']) ?>">
                        <i class="bi bi-plus-circle"></i>
                    </button>
                    <div class="ec-brand-mark ms-1" id="topbarBrandMark">
                        <?php
                        $logoSrc = !empty($branding['has_logo'])
                            ? ($useQueryRoute ? "{$basePath}/index.php?_route=/api/branding/logo" : "{$basePath}/api/branding/logo")
                            : '';
                        ?>
                        <img src="<?= $esc($logoSrc) ?>" alt="<?= $esc($appName) ?>" class="ec-brand-logo <?= $logoSrc === '' ? 'd-none' : '' ?>" id="topbarBrandLogo">
                        <span id="topbarBrandName" class="d-none d-sm-inline"><?= $esc($appName) ?></span>
                    </div>
                </div>

                <div class="ec-topbar-end">
                    <button type="button" class="ec-icon-btn position-relative d-none" id="announcementBellBtn" title="<?= $esc($i18n['notifications']) ?>" aria-label="<?= $esc($i18n['notifications']) ?>">
                        <i class="bi bi-bell"></i>
                        <span id="announcementBadge" class="ec-notif-badge d-none">0</span>
                    </button>
                    <!-- <span class="ec-top-status" id="activeModelBadge">
                        <i class="bi bi-stars"></i>
                        <span id="activeModelBadgeText"><?= $esc($appName) ?></span>
                    </span> -->
                    <?php if (!empty($isGuest)): ?>
                        <span class="ec-top-status" id="guestQuotaBadge" data-limit="<?= (int) ($guestQuota['limit'] ?? 0) ?>">
                            <i class="bi bi-hourglass-split"></i>
                            <span id="guestQuotaText"><?= $esc(str_replace('{n}', (string) ($guestQuota['remaining'] ?? 0), (string) $i18n['messages_left'])) ?></span>
                        </span>
                        <a class="btn btn-sm ec-btn-accent" id="guestSignInBtn" href="<?= $esc($loginUrl) ?>"><?= $esc($i18n['sign_in']) ?></a>
                        <select id="guestLangSelect" class="form-select form-select-sm ec-select-compact ec-guest-lang" aria-label="<?= $esc($i18n['language']) ?>">
                            <option value="en" <?= $lang === 'en' ? 'selected' : '' ?>>English</option>
                            <option value="ar" <?= $lang === 'ar' ? 'selected' : '' ?>>العربية</option>
                            <option value="fr" <?= $lang === 'fr' ? 'selected' : '' ?>>Français</option>
                        </select>						
                    <?php else: ?>
                    <button type="button" class="ec-private-btn" id="privateToggleBtn" aria-pressed="false">
                        <svg class="ec-ghost-icon" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M12 2a7 7 0 0 0-7 7v11l2.5-2 2.5 2 2-2 2 2 2.5-2 2.5 2V9a7 7 0 0 0-7-7z"/>
                            <circle cx="9.5" cy="10" r="1" fill="currentColor" stroke="none"/>
                            <circle cx="14.5" cy="10" r="1" fill="currentColor" stroke="none"/>
                        </svg>
                        <span data-i18n="private_chat"><?= $esc($i18n['private_chat']) ?></span>
                    </button>
                    <?php endif; ?>
                </div>
            </header>

            <!-- Provider Setup Notice (only shown if no active provider is configured) -->
            <div id="noProviderBanner" class="ec-provider-notice d-none">
                <span data-i18n="no_provider_configured"><?= $esc($i18n['no_provider_configured']) ?></span>
                <?php if (($user['role'] ?? '') === 'admin'): ?>
                    <button type="button" class="btn btn-sm ec-btn-accent ms-2" id="bannerOpenProvidersBtn" data-i18n="configure_provider_btn">
                        <?= $esc($i18n['configure_provider_btn']) ?>
                    </button>
                <?php endif; ?>
            </div>

            <!-- Empty / Welcome Home State -->
            <section class="ec-welcome-stage" id="welcomeStage">
                <div class="ec-welcome-inner">
                    <h1 class="ec-welcome-title<?= !empty($welcomeAnimation) ? ' is-animated' : '' ?>" id="welcomeTitle"><?= $esc($welcomeTitle) ?></h1>
                    <div id="welcomeComposerSlot"></div>
                    <div class="ec-suggestions<?= empty($suggestions) ? ' d-none' : '' ?><?= !empty($welcomeAnimation) ? ' is-animated' : '' ?>" id="suggestionsList">
                        <?php foreach ($suggestions as $suggestion): ?>
                            <button type="button" class="ec-suggestion-item" data-prompt="<?= $esc((string) $suggestion['prompt']) ?>">
                                <i class="<?= $esc((string) $suggestion['icon']) ?>"></i>
                                <span><?= $esc((string) $suggestion['title']) ?></span>
                            </button>
                        <?php endforeach; ?>
                    </div>
                </div>
            </section>

            <!-- Active Chat Messages Stage -->
            <section class="ec-chat-stage d-none" id="chatStage">
                <div class="ec-messages-scroll" id="messagesScroll">
                    <div class="ec-messages-container" id="messagesContainer"></div>
                </div>
                <div class="ec-chat-footer">
                    <div id="chatComposerSlot"></div>
                </div>
            </section>

            <footer id="appFooter" class="ec-footer-bar <?= empty($branding['footer_text']) ? 'd-none' : '' ?>">
                <?= $esc((string) ($branding['footer_text'] ?? '')) ?>
            </footer>
            <div id="ecDevCredit" class="ec-dev-credit" dir="ltr"></div>
        </main>
    </div>

    <!-- Hidden composer moved seamlessly between welcome slot and chat footer -->
    <div class="d-none" id="composerStash">
        <?php require $this->config['templates_path'] . DIRECTORY_SEPARATOR . 'components' . DIRECTORY_SEPARATOR . 'composer.php'; ?>
    </div>

    <?php if (empty($isGuest)): ?>
        <?php require $this->config['templates_path'] . DIRECTORY_SEPARATOR . 'settings' . DIRECTORY_SEPARATOR . 'modal.php'; ?>
        <?php require $this->config['templates_path'] . DIRECTORY_SEPARATOR . 'components' . DIRECTORY_SEPARATOR . 'knowledge.php'; ?>
    <?php endif; ?>

    <div class="modal fade" id="announcementModal" tabindex="-1" aria-labelledby="announcementModalTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content ec-settings-modal">
                <div class="modal-header border-0">
                    <div>
                        <h2 class="h6 mb-1" id="announcementModalTitle" data-i18n="notifications"><?= $esc($i18n['notifications']) ?></h2>
                        <div class="small text-secondary" id="announcementModalSubtitle"></div>
                    </div>
                    <button type="button" class="btn-close" id="announcementModalClose" data-bs-dismiss="modal" aria-label="<?= $esc($i18n['close']) ?>"></button>
                </div>
                <div class="modal-body" id="announcementModalBody"></div>
            </div>
        </div>
    </div>

    <script id="app-bootstrap" type="application/json"><?= json_encode($bootstrap, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/alertifyjs@1.14.0/build/alertify.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/highlight.js/11.10.0/highlight.min.js"></script>
    <script src="<?= $esc($basePath) ?>/assets/js/renderer.js"></script>
    <script src="<?= $esc($basePath) ?>/assets/js/app.js"></script>
</body>
</html>
