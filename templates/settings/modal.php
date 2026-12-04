<?php

declare(strict_types=1);

use App\Services\Security\InputValidator;

$esc = static fn (string $v): string => InputValidator::esc($v);
$isAdmin = ($user['role'] ?? '') === 'admin';
$userInitial = mb_strtoupper(mb_substr((string) ($user['name'] ?? 'U'), 0, 1, 'UTF-8'), 'UTF-8');
?>
<!-- Settings Modal -->
<div class="modal fade" id="settingsModal" tabindex="-1" aria-labelledby="settingsModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg ec-settings-dialog">
        <div class="modal-content ec-settings-modal">
            <div class="ec-settings-layout">
                <nav class="ec-settings-nav" aria-label="<?= $esc($i18n['settings']) ?>">
                    <div class="ec-settings-nav-header">
                        <span class="fw-semibold" id="settingsModalTitle" data-i18n="settings"><?= $esc($i18n['settings']) ?></span>
                        <button type="button" class="btn-close ec-btn-close d-md-none" data-bs-dismiss="modal" aria-label="<?= $esc($i18n['close']) ?>"></button>
                    </div>
                    <div class="ec-settings-tabs" id="settingsTabs">
                        <button type="button" class="ec-settings-tab is-active" data-settings-tab="appearance">
                            <i class="bi bi-palette"></i>
                            <span data-i18n="appearance_section"><?= $esc($i18n['appearance_section']) ?></span>
                        </button>
                        <button type="button" class="ec-settings-tab" data-settings-tab="account">
                            <i class="bi bi-person-circle"></i>
                            <span data-i18n="account_section"><?= $esc($i18n['account_section']) ?></span>
                        </button>
                        <?php if ($isAdmin): ?>
                            <button type="button" class="ec-settings-tab" data-settings-tab="ai">
                                <i class="bi bi-cpu"></i>
                                <span data-i18n="ai_section"><?= $esc($i18n['ai_section']) ?></span>
                            </button>
                            <button type="button" class="ec-settings-tab" data-settings-tab="access">
                                <i class="bi bi-shield-lock"></i>
                                <span data-i18n="access_section"><?= $esc($i18n['access_section']) ?></span>
                            </button>
                            <button type="button" class="ec-settings-tab" data-settings-tab="system">
                                <i class="bi bi-gear-wide-connected"></i>
                                <span data-i18n="system_section"><?= $esc($i18n['system_section']) ?></span>
                            </button>
                        <?php endif; ?>
                    </div>
                </nav>

                <div class="ec-settings-content">
                    <div class="ec-settings-content-header">
                        <h2 class="ec-settings-pane-title" id="settingsPaneTitle" data-i18n="appearance_section"><?= $esc($i18n['appearance_section']) ?></h2>
                        <button type="button" class="btn-close ec-btn-close d-none d-md-inline-block" data-bs-dismiss="modal" aria-label="<?= $esc($i18n['close']) ?>"></button>
                    </div>

                    <!-- 1) Appearance & customization -->
                    <div class="ec-settings-pane" data-settings-pane="appearance">
                        <div class="ec-section-header">
                            <div class="ec-section-title" data-i18n="appearance_section"><?= $esc($i18n['appearance_section']) ?></div>
                            <div class="ec-section-desc" data-i18n="section_appearance_desc"><?= $esc($i18n['section_appearance_desc']) ?></div>
                        </div>

                        <div class="ec-provider-card mb-3">
                            <div class="ec-card-title" data-i18n="theme_and_language"><?= $esc($i18n['theme_and_language']) ?></div>
                            <div class="ec-setting-row">
                                <div class="ec-setting-name" data-i18n="theme"><?= $esc($i18n['theme']) ?></div>
                                <select id="settingThemeSelect" class="form-select form-select-sm ec-select-compact">
                                    <option value="dark" <?= $settings['theme'] === 'dark' ? 'selected' : '' ?> data-i18n="theme_dark"><?= $esc($i18n['theme_dark']) ?></option>
                                    <option value="light" <?= $settings['theme'] === 'light' ? 'selected' : '' ?> data-i18n="theme_light"><?= $esc($i18n['theme_light']) ?></option>
                                    <option value="system" <?= $settings['theme'] === 'system' ? 'selected' : '' ?> data-i18n="theme_system"><?= $esc($i18n['theme_system']) ?></option>
                                </select>
                            </div>
                            <div class="ec-setting-row">
                                <div class="ec-setting-name" data-i18n="language"><?= $esc($i18n['language']) ?></div>
                                <select id="settingLangSelect" class="form-select form-select-sm ec-select-compact">
                                    <option value="en" <?= $settings['language'] === 'en' ? 'selected' : '' ?>>English (LTR)</option>
                                    <option value="ar" <?= $settings['language'] === 'ar' ? 'selected' : '' ?>>العربية (RTL)</option>
                                    <option value="fr" <?= $settings['language'] === 'fr' ? 'selected' : '' ?>>Français (LTR)</option>
                                </select>
                            </div>
                            <div class="ec-setting-row">
                                <div class="ec-setting-name" data-i18n="font_family"><?= $esc($i18n['font_family']) ?></div>
                                <select id="settingFontSelect" class="form-select form-select-sm ec-select-compact">
                                    <?php foreach ($fontsList as $fName): ?>
                                        <option value="<?= $esc($fName) ?>" <?= $settings['font'] === $fName ? 'selected' : '' ?>><?= $esc($fName) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="ec-setting-row ec-font-preview-row">
                                <div class="ec-font-preview" id="fontPreviewText" data-i18n="font_preview">
                                    <?= $esc($i18n['font_preview']) ?>
                                </div>
                            </div>
                        </div>

                        <?php if ($isAdmin): ?>
                            <div class="ec-provider-card mb-3">
                                <div class="ec-card-title" data-i18n="appearance_defaults"><?= $esc($i18n['appearance_defaults']) ?></div>
                                <div class="ec-setting-desc mb-3" data-i18n="appearance_defaults_hint"><?= $esc($i18n['appearance_defaults_hint']) ?></div>
                                <div class="row g-2">
                                    <div class="col-md-4">
                                        <label class="ec-label" for="adminDefaultTheme" data-i18n="theme"><?= $esc($i18n['theme']) ?></label>
                                        <select class="form-select form-select-sm ec-input" id="adminDefaultTheme">
                                            <option value="dark" data-i18n="theme_dark"><?= $esc($i18n['theme_dark']) ?></option>
                                            <option value="light" data-i18n="theme_light"><?= $esc($i18n['theme_light']) ?></option>
                                            <option value="system" data-i18n="theme_system"><?= $esc($i18n['theme_system']) ?></option>
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="ec-label" for="adminDefaultLanguage" data-i18n="language"><?= $esc($i18n['language']) ?></label>
                                        <select class="form-select form-select-sm ec-input" id="adminDefaultLanguage">
                                            <option value="en">English (LTR)</option>
                                            <option value="ar">العربية (RTL)</option>
                                            <option value="fr">Français (LTR)</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="ec-label" for="adminDefaultFont" data-i18n="font_family"><?= $esc($i18n['font_family']) ?></label>
                                        <select class="form-select form-select-sm ec-input" id="adminDefaultFont">
                                            <?php foreach ($fontsList as $fName): ?>
                                                <option value="<?= $esc($fName) ?>"><?= $esc($fName) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="d-flex justify-content-end mt-3">
                                    <button type="button" class="btn btn-sm ec-btn-accent" id="saveDefaultsBtn" data-i18n="save">
                                        <?= $esc($i18n['save']) ?>
                                    </button>
                                </div>
                            </div>

                            <div class="ec-provider-card mb-3">
                                <div class="ec-card-title" data-i18n="branding"><?= $esc($i18n['branding']) ?></div>
                                <div class="mb-3">
                                    <label class="ec-label" for="adminSiteName" data-i18n="site_name"><?= $esc($i18n['site_name']) ?></label>
                                    <input type="text" class="form-control form-control-sm ec-input" id="adminSiteName" maxlength="60">
                                </div>

                                <div class="mb-3">
                                    <label class="ec-label" for="adminFooterText" data-i18n="footer_text"><?= $esc($i18n['footer_text']) ?></label>
                                    <input type="text" class="form-control form-control-sm ec-input" id="adminFooterText" maxlength="300" placeholder="...">
                                </div>

                                <details class="ec-advanced">
                                    <summary data-i18n="advanced"><?= $esc($i18n['advanced']) ?></summary>
                                    <div class="mt-2">
                                        <div class="mb-3">
                                            <label class="ec-label" data-i18n="site_logo"><?= $esc($i18n['site_logo']) ?></label>
                                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                                <img src="" alt="Logo" id="adminLogoPreview" class="ec-brand-logo d-none">
                                                <input type="file" id="adminLogoInput" class="d-none" accept=".png,.jpg,.jpeg,.webp,.svg">
                                                <button type="button" class="btn btn-sm ec-btn-outline" id="adminUploadLogoBtn" data-i18n="upload_logo">
                                                    <?= $esc($i18n['upload_logo']) ?>
                                                </button>
                                                <button type="button" class="btn btn-sm ec-btn-outline d-none" id="adminRemoveLogoBtn" data-i18n="remove_logo">
                                                    <?= $esc($i18n['remove_logo']) ?>
                                                </button>
                                            </div>
                                        </div>

                                        <div class="mb-3">
                                            <label class="ec-label" data-i18n="favicon"><?= $esc($i18n['favicon']) ?></label>
                                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                                <img src="" alt="Favicon" id="adminFaviconPreview" class="ec-brand-logo d-none">
                                                <input type="file" id="adminFaviconInput" class="d-none" accept=".ico,.png,.svg">
                                                <button type="button" class="btn btn-sm ec-btn-outline" id="adminUploadFaviconBtn" data-i18n="upload_favicon">
                                                    <?= $esc($i18n['upload_favicon']) ?>
                                                </button>
                                                <button type="button" class="btn btn-sm ec-btn-outline d-none" id="adminRemoveFaviconBtn" data-i18n="remove_favicon">
                                                    <?= $esc($i18n['remove_favicon']) ?>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </details>

                                <div class="d-flex justify-content-end">
                                    <button type="button" class="btn btn-sm ec-btn-accent" id="saveBrandingBtn" data-i18n="save">
                                        <?= $esc($i18n['save']) ?>
                                    </button>
                                </div>
                            </div>

                            <div class="ec-provider-card mb-3">
                                <div class="d-flex align-items-center justify-content-between mb-2">
                                    <div class="ec-card-title mb-0" data-i18n="welcome_section"><?= $esc($i18n['welcome_section']) ?></div>
                                    <select class="form-select form-select-sm ec-select-compact" id="adminInterfaceLang" aria-label="<?= $esc($i18n['language']) ?>">
                                        <option value="en">English</option>
                                        <option value="ar">العربية</option>
                                        <option value="fr">Français</option>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="ec-label" for="adminWelcomeTitle" data-i18n="welcome_title"><?= $esc($i18n['welcome_title']) ?></label>
                                    <input type="text" class="form-control form-control-sm ec-input" id="adminWelcomeTitle" maxlength="120" placeholder="<?= $esc($i18n['welcome_title']) ?>">
                                    <div class="form-text small text-secondary"><?= $esc($i18n['welcome_title_hint']) ?></div>
                                </div>
                                <div class="d-flex align-items-center justify-content-between mb-2">
                                    <span class="ec-setting-name" data-i18n="welcome_animation"><?= $esc($i18n['welcome_animation']) ?></span>
                                    <div class="form-check form-switch m-0">
                                        <input class="form-check-input" type="checkbox" id="adminWelcomeAnimation">
                                    </div>
                                </div>
                                <div class="d-flex align-items-center justify-content-between mb-3">
                                    <span class="ec-setting-name" data-i18n="suggestions_enabled"><?= $esc($i18n['suggestions_enabled']) ?></span>
                                    <div class="form-check form-switch m-0">
                                        <input class="form-check-input" type="checkbox" id="adminSuggestionsEnabled">
                                    </div>
                                </div>
                                <div id="adminSuggestionsList" class="ec-admin-list"></div>
                                <button type="button" class="btn btn-sm ec-btn-outline mt-2" id="adminAddSuggestionBtn">
                                    <i class="bi bi-plus-lg"></i> <span data-i18n="add_suggestion"><?= $esc($i18n['add_suggestion']) ?></span>
                                </button>
                            </div>

                            <div class="ec-provider-card">
                                <div class="ec-card-title" data-i18n="theme_colors"><?= $esc($i18n['theme_colors']) ?></div>
                                <div class="row g-2">
                                    <div class="col-md-4">
                                        <label class="ec-label" for="adminThemePreset" data-i18n="theme_preset"><?= $esc($i18n['theme_preset']) ?></label>
                                        <select class="form-select form-select-sm ec-input" id="adminThemePreset">
                                            <option value="default" data-i18n="preset_default"><?= $esc($i18n['preset_default']) ?></option>
                                            <option value="ocean" data-i18n="preset_ocean"><?= $esc($i18n['preset_ocean']) ?></option>
                                            <option value="violet" data-i18n="preset_violet"><?= $esc($i18n['preset_violet']) ?></option>
                                            <option value="emerald" data-i18n="preset_emerald"><?= $esc($i18n['preset_emerald']) ?></option>
                                            <option value="rose" data-i18n="preset_rose"><?= $esc($i18n['preset_rose']) ?></option>
                                            <option value="amber" data-i18n="preset_amber"><?= $esc($i18n['preset_amber']) ?></option>
                                            <option value="custom" data-i18n="preset_custom"><?= $esc($i18n['preset_custom']) ?></option>
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="ec-label" for="adminThemeAccent" data-i18n="accent_color"><?= $esc($i18n['accent_color']) ?></label>
                                        <input type="color" class="form-control form-control-color ec-input w-100" id="adminThemeAccent" value="#2684FF">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="ec-label" for="adminThemeAccentHover" data-i18n="accent_hover"><?= $esc($i18n['accent_hover']) ?></label>
                                        <input type="color" class="form-control form-control-color ec-input w-100" id="adminThemeAccentHover" value="#1A73E8">
                                    </div>
                                </div>
                                <div class="ec-theme-preview mt-3" id="adminThemePreview">
                                    <span class="ec-theme-dot"></span>
                                    <span class="ec-theme-chip">Aa</span>
                                    <button type="button" class="btn btn-sm ec-btn-accent" tabindex="-1" data-i18n="preview"><?= $esc($i18n['preview']) ?></button>
                                </div>
                                <div class="d-flex justify-content-end mt-3">
                                    <button type="button" class="btn btn-sm ec-btn-accent" id="saveInterfaceBtn" data-i18n="save"><?= $esc($i18n['save']) ?></button>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- 2) Account -->
                    <div class="ec-settings-pane d-none" data-settings-pane="account">
                        <div class="ec-section-header">
                            <div class="ec-section-title" data-i18n="account_section"><?= $esc($i18n['account_section']) ?></div>
                            <div class="ec-section-desc" data-i18n="section_account_desc"><?= $esc($i18n['section_account_desc']) ?></div>
                        </div>
                        <div class="ec-provider-card">
                            <div class="ec-setting-row">
                                <div class="d-flex align-items-center gap-3">
                                    <span class="ec-avatar-circle ec-avatar-lg"><?= $esc($userInitial) ?></span>
                                    <div>
                                        <div class="ec-setting-name"><?= $esc((string) $user['name']) ?></div>
                                        <div class="ec-setting-desc"><?= $esc((string) $user['email']) ?></div>
                                    </div>
                                </div>
                                <button type="button" class="btn btn-sm ec-btn-danger" id="signOutBtn" data-i18n="sign_out">
                                    <?= $esc($i18n['sign_out']) ?>
                                </button>
                            </div>
                            <div class="ec-setting-row">
                                <span class="ec-setting-name" data-i18n="account"><?= $esc($i18n['account']) ?></span>
                                <span class="ec-role-pill"><?= $esc(($user['role'] === 'admin') ? $i18n['role_admin'] : $i18n['role_user']) ?></span>
                            </div>
                        </div>
                        <div class="ec-provider-card mt-3">
                            <div class="ec-card-title" data-i18n="your_activity"><?= $esc($i18n['your_activity']) ?></div>
                            <div id="userStatsContainer" class="ec-admin-list">
                                <div class="text-secondary small">...</div>
                            </div>
                        </div>
                    </div>

                    <?php if ($isAdmin): ?>
                        <!-- 3) Artificial intelligence -->
                        <div class="ec-settings-pane d-none" data-settings-pane="ai">
                            <div class="ec-section-header">
                                <div class="ec-section-title" data-i18n="ai_section"><?= $esc($i18n['ai_section']) ?></div>
                                <div class="ec-section-desc" data-i18n="section_ai_desc"><?= $esc($i18n['section_ai_desc']) ?></div>
                            </div>

                            <div class="ec-provider-card mb-3">
                                <div class="d-flex flex-wrap gap-2 align-items-center justify-content-between mb-2">
                                    <div class="ec-card-title mb-0" data-i18n="ai_providers"><?= $esc($i18n['ai_providers']) ?></div>
                                    <button type="button" class="btn btn-sm ec-btn-outline" id="addCustomProviderBtn">
                                        <i class="bi bi-plus-lg"></i>
                                        <span data-i18n="add_provider"><?= $esc($i18n['add_provider']) ?></span>
                                    </button>
                                </div>
                                <div id="adminProvidersList" class="ec-admin-list"></div>
                            </div>

                            <div class="ec-provider-card mb-3">
                                <div class="ec-card-title" data-i18n="modes_and_models"><?= $esc($i18n['modes_and_models']) ?></div>
                                <div id="adminModesList" class="ec-admin-list"></div>
                                <div class="mt-3 d-flex justify-content-end">
                                    <button type="button" class="btn btn-sm ec-btn-accent" id="saveModesBtn" data-i18n="save">
                                        <?= $esc($i18n['save']) ?>
                                    </button>
                                </div>
                            </div>

                            <div class="ec-provider-card mb-3">
                                <div class="ec-card-title" data-i18n="embeddings"><?= $esc($i18n['embeddings']) ?></div>
                                <div class="row g-2">
                                    <div class="col-md-6">
                                        <label class="ec-label" for="ragEmbedProvider" data-i18n="embedding_provider"><?= $esc($i18n['embedding_provider']) ?></label>
                                        <select class="form-select form-select-sm ec-input" id="ragEmbedProvider"></select>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="ec-label" for="ragEmbedModel" data-i18n="embedding_model"><?= $esc($i18n['embedding_model']) ?></label>
                                        <input type="text" class="form-control form-control-sm ec-input" id="ragEmbedModel" dir="ltr" placeholder="text-embedding-3-small">
                                    </div>
                                </div>
                                <details class="ec-advanced">
                                    <summary data-i18n="advanced"><?= $esc($i18n['advanced']) ?></summary>
                                    <div class="row g-2 mt-2">
                                        <div class="col-md-4">
                                            <label class="ec-label" for="ragEmbedDim" data-i18n="embedding_dim"><?= $esc($i18n['embedding_dim']) ?></label>
                                            <select class="form-select form-select-sm ec-input" id="ragEmbedDim">
                                                <option value="0" data-i18n="dimension_auto"><?= $esc($i18n['dimension_auto']) ?></option>
                                                <option value="256">256</option>
                                                <option value="512">512</option>
                                                <option value="768">768</option>
                                                <option value="1024">1024</option>
                                                <option value="1536">1536</option>
                                                <option value="3072">3072</option>
                                            </select>
                                        </div>
                                        <div class="col-md-8">
                                            <div class="form-text small text-secondary mt-md-4" data-i18n="embedding_hint"><?= $esc($i18n['embedding_hint']) ?></div>
                                        </div>
                                    </div>
                                </details>
                            </div>

                            <div class="ec-provider-card mb-3">
                                <div class="ec-card-title" data-i18n="ocr"><?= $esc($i18n['ocr']) ?></div>
                                <div class="row g-2">
                                    <div class="col-md-6">
                                        <label class="ec-label" for="ragOcrProvider" data-i18n="ocr_provider"><?= $esc($i18n['ocr_provider']) ?></label>
                                        <select class="form-select form-select-sm ec-input" id="ragOcrProvider"></select>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="ec-label" for="ragOcrModel" data-i18n="ocr_model"><?= $esc($i18n['ocr_model']) ?></label>
                                        <input type="text" class="form-control form-control-sm ec-input" id="ragOcrModel" dir="ltr" placeholder="gemini-2.5-flash">
                                    </div>
                                </div>
                                <details class="ec-advanced">
                                    <summary data-i18n="advanced"><?= $esc($i18n['advanced']) ?></summary>
                                    <div class="row g-2 mt-2">
                                        <div class="col-md-6">
                                            <label class="ec-label" for="ragOcrPurpose" data-i18n="ocr_purpose"><?= $esc($i18n['ocr_purpose']) ?></label>
                                            <select class="form-select form-select-sm ec-input" id="ragOcrPurpose">
                                                <option value="text_recognition" data-i18n="ocr_text"><?= $esc($i18n['ocr_text']) ?></option>
                                                <option value="rich_layout_recognition" data-i18n="ocr_rich"><?= $esc($i18n['ocr_rich']) ?></option>
                                            </select>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="ec-label">&nbsp;</label>
                                            <div class="small text-secondary" id="ragOcrStrategy"></div>
                                        </div>
                                    </div>
                                </details>
                                <div class="form-text small text-secondary mt-2" data-i18n="ocr_hint"><?= $esc($i18n['ocr_hint']) ?></div>
                            </div>

                            <div class="ec-provider-card">
                                <div class="d-flex align-items-center justify-content-between mb-3">
                                    <span class="ec-setting-name" data-i18n="rag_enabled"><?= $esc($i18n['rag_enabled']) ?></span>
                                    <div class="form-check form-switch m-0">
                                        <input class="form-check-input" type="checkbox" id="ragEnabledInput">
                                    </div>
                                </div>
                                <div class="d-flex align-items-center justify-content-between mb-3">
                                    <div class="pe-3">
                                        <div class="ec-setting-name" data-i18n="rag_strict"><?= $esc($i18n['rag_strict']) ?></div>
                                        <div class="ec-setting-desc" data-i18n="rag_strict_hint"><?= $esc($i18n['rag_strict_hint']) ?></div>
                                    </div>
                                    <div class="form-check form-switch m-0">
                                        <input class="form-check-input" type="checkbox" id="ragStrictInput">
                                    </div>
                                </div>
                                <details class="ec-advanced">
                                    <summary data-i18n="advanced"><?= $esc($i18n['advanced']) ?></summary>
                                    <div class="row g-2 mt-2">
                                        <div class="col-md-4">
                                            <label class="ec-label" for="ragTopK" data-i18n="rag_top_k"><?= $esc($i18n['rag_top_k']) ?></label>
                                            <input type="number" min="1" max="20" class="form-control form-control-sm ec-input" id="ragTopK">
                                        </div>
                                        <div class="col-md-4">
                                            <label class="ec-label" for="ragMaxContext" data-i18n="rag_max_context"><?= $esc($i18n['rag_max_context']) ?></label>
                                            <input type="number" min="500" max="20000" step="100" class="form-control form-control-sm ec-input" id="ragMaxContext">
                                        </div>
                                        <div class="col-md-4">
                                            <label class="ec-label" for="ragMaxPages" data-i18n="rag_max_pages"><?= $esc($i18n['rag_max_pages']) ?></label>
                                            <input type="number" min="1" max="1000" class="form-control form-control-sm ec-input" id="ragMaxPages">
                                        </div>
                                    </div>
                                </details>
                                <div class="d-flex justify-content-end mt-3">
                                    <button type="button" class="btn btn-sm ec-btn-accent" id="ragSaveSettingsBtn" data-i18n="save"><?= $esc($i18n['save']) ?></button>
                                </div>
                            </div>

                            <div class="ec-provider-card mb-3">
                                <div class="d-flex align-items-center justify-content-between mb-2">
                                    <div class="ec-card-title mb-0" data-i18n="qdrant_title"><?= $esc($i18n['qdrant_title']) ?></div>
                                    <div class="form-check form-switch m-0">
                                        <input class="form-check-input" type="checkbox" id="qdrantEnabled">
                                    </div>
                                </div>
                                <div class="ec-setting-desc mb-3" data-i18n="qdrant_hint"><?= $esc($i18n['qdrant_hint']) ?></div>

                                <div class="row g-2">
                                    <div class="col-md-8">
                                        <label class="ec-label" for="qdrantUrl" data-i18n="qdrant_url"><?= $esc($i18n['qdrant_url']) ?></label>
                                        <input type="url" class="form-control form-control-sm ec-input" dir="ltr" id="qdrantUrl" placeholder="http://127.0.0.1:6333">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="ec-label" for="qdrantApiKey" data-i18n="qdrant_api_key"><?= $esc($i18n['qdrant_api_key']) ?></label>
                                        <input type="password" class="form-control form-control-sm ec-input" dir="ltr" id="qdrantApiKey" autocomplete="off" placeholder="<?= $esc($i18n['qdrant_key_keep']) ?>">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="ec-label" for="qdrantCollection" data-i18n="qdrant_collection"><?= $esc($i18n['qdrant_collection']) ?></label>
                                        <input type="text" class="form-control form-control-sm ec-input" dir="ltr" id="qdrantCollection" list="qdrantCollectionsList">
                                        <datalist id="qdrantCollectionsList"></datalist>
                                    </div>
                                    <div class="col-md-2">
                                        <label class="ec-label" for="qdrantTimeout" data-i18n="qdrant_timeout"><?= $esc($i18n['qdrant_timeout']) ?></label>
                                        <input type="number" min="5" max="300" class="form-control form-control-sm ec-input" id="qdrantTimeout">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="ec-label" for="qdrantEmbedModel" data-i18n="qdrant_embed_model"><?= $esc($i18n['qdrant_embed_model']) ?></label>
                                        <input type="text" class="form-control form-control-sm ec-input" dir="ltr" id="qdrantEmbedModel" placeholder="bge-m3">
                                    </div>
                                    <div class="col-md-8">
                                        <label class="ec-label" for="qdrantEmbedUrl" data-i18n="qdrant_embed_url"><?= $esc($i18n['qdrant_embed_url']) ?></label>
                                        <input type="url" class="form-control form-control-sm ec-input" dir="ltr" id="qdrantEmbedUrl" placeholder="http://127.0.0.1:11434/api/embed">
                                    </div>
                                    <div class="col-md-2">
                                        <label class="ec-label" for="qdrantEmbedDim" data-i18n="qdrant_embed_dim"><?= $esc($i18n['qdrant_embed_dim']) ?></label>
                                        <input type="number" min="0" max="4096" class="form-control form-control-sm ec-input" id="qdrantEmbedDim" placeholder="1024">
                                    </div>
                                    <div class="col-md-2">
                                        <label class="ec-label" for="qdrantEmbedBatch" data-i18n="qdrant_embed_batch"><?= $esc($i18n['qdrant_embed_batch']) ?></label>
                                        <input type="number" min="1" max="64" class="form-control form-control-sm ec-input" id="qdrantEmbedBatch" placeholder="16">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="ec-label" for="qdrantEmbedApiKey" data-i18n="qdrant_embed_key"><?= $esc($i18n['qdrant_embed_key']) ?></label>
                                        <input type="password" class="form-control form-control-sm ec-input" dir="ltr" id="qdrantEmbedApiKey" autocomplete="off" placeholder="<?= $esc($i18n['qdrant_key_keep']) ?>">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="ec-label">&nbsp;</label>
                                        <div class="d-flex align-items-center justify-content-between">
                                            <span class="ec-setting-name" data-i18n="qdrant_text_index"><?= $esc($i18n['qdrant_text_index']) ?></span>
                                            <div class="form-check form-switch m-0">
                                                <input class="form-check-input" type="checkbox" id="qdrantTextIndex">
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="d-flex flex-wrap align-items-center gap-2 mt-3">
                                    <button type="button" class="btn btn-sm ec-btn-outline" id="qdrantTestBtn" data-i18n="test_connection"><?= $esc($i18n['test_connection']) ?></button>
                                    <button type="button" class="btn btn-sm ec-btn-outline" id="qdrantCollectionsBtn" data-i18n="qdrant_collections"><?= $esc($i18n['qdrant_collections']) ?></button>
                                    <span class="small text-secondary" id="qdrantStatus"></span>
                                    <button type="button" class="btn btn-sm ec-btn-accent ms-auto" id="qdrantSaveBtn" data-i18n="save"><?= $esc($i18n['save']) ?></button>
                                </div>
                            </div>
                        </div>

                        <!-- 4) Access & security -->
                        <div class="ec-settings-pane d-none" data-settings-pane="access">
                            <div class="ec-section-header">
                                <div class="ec-section-title" data-i18n="access_section"><?= $esc($i18n['access_section']) ?></div>
                                <div class="ec-section-desc" data-i18n="section_access_desc"><?= $esc($i18n['section_access_desc']) ?></div>
                            </div>

                            <div class="ec-provider-card mb-3">
                                <div class="d-flex flex-wrap gap-2 align-items-center justify-content-between mb-2">
                                    <div class="ec-card-title mb-0" data-i18n="users_and_roles"><?= $esc($i18n['users_and_roles']) ?></div>
                                    <input type="search" id="adminUserSearchInput" class="form-control form-control-sm ec-input" style="max-width:240px" placeholder="<?= $esc($i18n['search']) ?>">
                                </div>
                                <div id="adminUsersList" class="ec-admin-list"></div>
                                <div class="d-flex align-items-center justify-content-between mt-2">
                                    <div class="small text-secondary" id="adminUsersMeta"></div>
                                    <div class="d-flex gap-2">
                                        <button type="button" class="btn btn-sm ec-btn-outline" id="adminUsersPrev" aria-label="<?= $esc($i18n['previous']) ?>"><i class="bi bi-chevron-left"></i></button>
                                        <button type="button" class="btn btn-sm ec-btn-outline" id="adminUsersNext" aria-label="<?= $esc($i18n['next']) ?>"><i class="bi bi-chevron-right"></i></button>
                                    </div>
                                </div>
                            </div>

                            <div class="ec-provider-card">
                                <div class="ec-card-title" data-i18n="guardrails"><?= $esc($i18n['guardrails']) ?></div>
                                <div class="mb-3">
                                    <label class="ec-label" for="adminGlobalSystemPrompt" data-i18n="global_system_prompt"><?= $esc($i18n['global_system_prompt']) ?></label>
                                    <textarea rows="3" class="form-control form-control-sm ec-input" id="adminGlobalSystemPrompt" maxlength="8000" placeholder="..."></textarea>
                                    <div class="ec-setting-desc mt-1" data-i18n="global_system_prompt_hint"><?= $esc($i18n['global_system_prompt_hint']) ?></div>
                                </div>

                                <details class="ec-advanced">
                                    <summary data-i18n="external_api"><?= $esc($i18n['external_api']) ?></summary>
                                    <div class="mt-2">
                                        <div class="d-flex align-items-center justify-content-between mb-2">
                                            <span class="ec-setting-name" data-i18n="external_api"><?= $esc($i18n['external_api']) ?></span>
                                            <div class="form-check form-switch m-0">
                                                <input class="form-check-input" type="checkbox" id="adminExternalApiEnabled">
                                            </div>
                                        </div>

                                        <div class="mb-2">
                                            <label class="ec-label" data-i18n="external_api_endpoint"><?= $esc($i18n['external_api_endpoint']) ?></label>
                                            <input type="text" class="form-control form-control-sm ec-input" dir="ltr" id="adminExternalApiEndpoint" readonly>
                                        </div>

                                        <div class="mb-2">
                                            <label class="ec-label" data-i18n="external_api_key"><?= $esc($i18n['external_api_key']) ?></label>
                                            <div class="d-flex align-items-center gap-2">
                                                <span class="ec-role-pill" id="adminApiKeyPrefix">—</span>
                                                <button type="button" class="btn btn-sm ec-btn-outline" id="adminGenerateApiKeyBtn" data-i18n="generate_api_key">
                                                    <?= $esc($i18n['generate_api_key']) ?>
                                                </button>
                                            </div>
                                            <div class="mt-2 d-none" id="adminNewApiKeyBox">
                                                <div class="ec-setting-desc mb-1" data-i18n="api_key_copy_once"><?= $esc($i18n['api_key_copy_once']) ?></div>
                                                <input type="text" class="form-control form-control-sm ec-input" dir="ltr" id="adminNewApiKeyValue" readonly>
                                            </div>
                                        </div>
                                    </div>
                                </details>

                                <div class="mt-3 d-flex justify-content-end">
                                    <button type="button" class="btn btn-sm ec-btn-accent" id="savePlatformBtn" data-i18n="save">
                                        <?= $esc($i18n['save']) ?>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- 5) System management -->
                        <div class="ec-settings-pane d-none" data-settings-pane="system">
                            <div class="ec-section-header">
                                <div class="ec-section-title" data-i18n="system_section"><?= $esc($i18n['system_section']) ?></div>
                                <div class="ec-section-desc" data-i18n="section_system_desc"><?= $esc($i18n['section_system_desc']) ?></div>
                            </div>

                            <div class="ec-provider-card mb-3">
                                <div class="ec-card-title" data-i18n="statistics"><?= $esc($i18n['statistics']) ?></div>
                                <div id="statsContainer" class="ec-admin-list">
                                    <div class="text-secondary small">...</div>
                                </div>
                            </div>

                            <div class="ec-provider-card mb-3">
                                <div class="ec-card-title" data-i18n="maintenance_and_access"><?= $esc($i18n['maintenance_and_access']) ?></div>

                                <div class="d-flex align-items-center justify-content-between mb-2">
                                    <span class="ec-setting-name" data-i18n="maintenance_mode"><?= $esc($i18n['maintenance_mode']) ?></span>
                                    <div class="form-check form-switch m-0">
                                        <input class="form-check-input" type="checkbox" id="adminMaintenanceMode">
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="ec-label" for="adminMaintenanceMessage" data-i18n="maintenance_message"><?= $esc($i18n['maintenance_message']) ?></label>
                                    <input type="text" class="form-control form-control-sm ec-input" id="adminMaintenanceMessage" maxlength="300" placeholder="...">
                                </div>

                                <div class="d-flex align-items-center justify-content-between mb-3">
                                    <span class="ec-setting-name" data-i18n="show_token_counter"><?= $esc($i18n['show_token_counter']) ?></span>
                                    <div class="form-check form-switch m-0">
                                        <input class="form-check-input" type="checkbox" id="adminShowTokenCounter">
                                    </div>
                                </div>

                                <details class="ec-advanced">
                                    <summary data-i18n="advanced"><?= $esc($i18n['advanced']) ?></summary>
                                    <div class="mt-2">
                                        <div class="d-flex align-items-center justify-content-between mb-2 mt-3">
                                            <span class="ec-setting-name" data-i18n="guest_mode"><?= $esc($i18n['guest_mode']) ?></span>
                                            <div class="form-check form-switch m-0">
                                                <input class="form-check-input" type="checkbox" id="adminGuestEnabled">
                                            </div>
                                        </div>

                                        <div class="mb-3">
                                            <label class="ec-label" for="adminGuestLimit" data-i18n="guest_daily_limit"><?= $esc($i18n['guest_daily_limit']) ?></label>
                                            <input type="number" min="0" max="1000" class="form-control form-control-sm ec-input" id="adminGuestLimit">
                                            <div class="form-text small text-secondary"><?= $esc($i18n['guest_chat_hint']) ?></div>
                                        </div>

                                        <div class="mb-3">
                                            <label class="ec-label" for="adminGuestMode" data-i18n="guest_chat_mode"><?= $esc($i18n['guest_chat_mode']) ?></label>
                                            <select class="form-select form-select-sm ec-input" id="adminGuestMode"></select>
                                        </div>

                                        <div class="d-flex align-items-center justify-content-between mb-3">
                                            <span class="ec-setting-name" data-i18n="allow_registration"><?= $esc($i18n['allow_registration'] ?? 'Allow Public Registration') ?></span>
                                            <div class="form-check form-switch m-0">
                                                <input class="form-check-input" type="checkbox" id="adminAllowRegistration">
                                            </div>
                                        </div>

                                        <div class="mb-3">
                                            <label class="ec-label" for="adminDailyTokenLimit" data-i18n="daily_token_limit"><?= $esc($i18n['daily_token_limit'] ?? 'Daily Token Limit per User (0 = unlimited)') ?></label>
                                            <input type="number" min="0" class="form-control form-control-sm ec-input" id="adminDailyTokenLimit" value="0">
                                        </div>
                                    </div>
                                </details>

                                <div class="d-flex justify-content-end">
                                    <button type="button" class="btn btn-sm ec-btn-accent" id="saveSystemSettingsBtn" data-i18n="save">
                                        <?= $esc($i18n['save']) ?>
                                    </button>
                                </div>
                            </div>

                            <div class="ec-provider-card">
                                <div class="d-flex align-items-center justify-content-between mb-2">
                                    <div class="ec-card-title mb-0" data-i18n="notifications"><?= $esc($i18n['notifications']) ?></div>
                                    <button type="button" class="btn btn-sm ec-btn-outline" id="adminAnnouncementResetBtn">
                                        <i class="bi bi-plus-lg"></i>
                                        <span data-i18n="new_announcement"><?= $esc($i18n['new_announcement']) ?></span>
                                    </button>
                                </div>
                                <div class="ec-setting-desc mb-2" data-i18n="announcement_hint"><?= $esc($i18n['announcement_hint']) ?></div>
                                <div id="adminAnnouncementsList" class="ec-admin-list mb-3"></div>

                                <input type="hidden" id="adminAnnouncementId">
                                <div class="mb-2">
                                    <label class="ec-label" for="adminAnnouncementTitle" data-i18n="announcement_title"><?= $esc($i18n['announcement_title']) ?></label>
                                    <input type="text" class="form-control form-control-sm ec-input" id="adminAnnouncementTitle" maxlength="140">
                                </div>
                                <div class="mb-2">
                                    <label class="ec-label" for="adminAnnouncementBody" data-i18n="announcement_body"><?= $esc($i18n['announcement_body']) ?></label>
                                    <textarea rows="3" class="form-control form-control-sm ec-input" id="adminAnnouncementBody" maxlength="4000"></textarea>
                                </div>
                                <div class="row g-2">
                                    <div class="col-md-4">
                                        <label class="ec-label" for="adminAnnouncementType" data-i18n="announcement_type"><?= $esc($i18n['announcement_type']) ?></label>
                                        <select class="form-select form-select-sm ec-input" id="adminAnnouncementType">
                                            <option value="info"><?= $esc($i18n['type_info']) ?></option>
                                            <option value="success"><?= $esc($i18n['type_success']) ?></option>
                                            <option value="warning"><?= $esc($i18n['type_warning']) ?></option>
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="ec-label" for="adminAnnouncementAudience" data-i18n="announcement_audience"><?= $esc($i18n['announcement_audience']) ?></label>
                                        <select class="form-select form-select-sm ec-input" id="adminAnnouncementAudience">
                                            <option value="all"><?= $esc($i18n['audience_all']) ?></option>
                                            <option value="users"><?= $esc($i18n['audience_users']) ?></option>
                                            <option value="guests"><?= $esc($i18n['audience_guests']) ?></option>
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="ec-label">&nbsp;</label>
                                        <div class="d-flex align-items-center justify-content-between">
                                            <span class="ec-setting-name" data-i18n="dismissible"><?= $esc($i18n['dismissible']) ?></span>
                                            <div class="form-check form-switch m-0">
                                                <input class="form-check-input" type="checkbox" id="adminAnnouncementDismissible" checked>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="row g-2 mt-1">
                                    <div class="col-md-5">
                                        <label class="ec-label" for="adminAnnouncementStarts" data-i18n="starts_at"><?= $esc($i18n['starts_at']) ?></label>
                                        <input type="datetime-local" class="form-control form-control-sm ec-input" id="adminAnnouncementStarts">
                                    </div>
                                    <div class="col-md-5">
                                        <label class="ec-label" for="adminAnnouncementEnds" data-i18n="ends_at"><?= $esc($i18n['ends_at']) ?></label>
                                        <input type="datetime-local" class="form-control form-control-sm ec-input" id="adminAnnouncementEnds">
                                    </div>
                                    <div class="col-md-2">
                                        <label class="ec-label">&nbsp;</label>
                                        <div class="d-flex align-items-center justify-content-between">
                                            <span class="ec-setting-name" data-i18n="active"><?= $esc($i18n['active']) ?></span>
                                            <div class="form-check form-switch m-0">
                                                <input class="form-check-input" type="checkbox" id="adminAnnouncementActive" checked>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="d-flex justify-content-end gap-2 mt-3">
                                    <button type="button" class="btn btn-sm ec-btn-outline" id="adminAnnouncementClearBtn" data-i18n="reset"><?= $esc($i18n['reset']) ?></button>
                                    <button type="button" class="btn btn-sm ec-btn-accent" id="adminSaveAnnouncementBtn" data-i18n="create_announcement"><?= $esc($i18n['create_announcement']) ?></button>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Library Modal -->
<div class="modal fade" id="libraryModal" tabindex="-1" aria-labelledby="libraryModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content ec-settings-modal">
            <div class="modal-header border-bottom border-secondary-subtle">
                <h5 class="modal-title fs-6 fw-semibold" id="libraryModalTitle" data-i18n="library"><?= $esc($i18n['library']) ?></h5>
                <button type="button" class="btn-close ec-btn-close" data-bs-dismiss="modal" aria-label="<?= $esc($i18n['close']) ?>"></button>
            </div>
            <div class="modal-body">
                <div class="d-flex flex-wrap gap-2 align-items-center justify-content-between mb-2">
                    <input type="search" id="librarySearchInput" class="form-control form-control-sm ec-input" style="max-width:260px" placeholder="<?= $esc($i18n['search']) ?>">
                    <span class="small text-secondary" id="libraryMeta"></span>
                </div>
                <div id="libraryListBody"></div>
                <div class="d-flex justify-content-between align-items-center mt-2">
                    <button type="button" class="btn btn-sm ec-btn-outline" id="libraryPrev" disabled aria-label="<?= $esc($i18n['previous']) ?>"><i class="bi bi-chevron-left"></i></button>
                    <button type="button" class="btn btn-sm ec-btn-outline" id="libraryNext" disabled aria-label="<?= $esc($i18n['next']) ?>"><i class="bi bi-chevron-right"></i></button>
                </div>
            </div>
        </div>
    </div>
</div>
