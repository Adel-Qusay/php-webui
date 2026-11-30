<?php

declare(strict_types=1);

use App\Services\Security\InputValidator;

$esc = static fn (string $v): string => InputValidator::esc($v);
$activeMode = (string) ($settings['active_mode'] ?? 'fast');
?>
<div class="ec-composer-shell" id="composerShell">
    <div id="attachmentChips" class="ec-attachment-chips d-none"></div>

    <div class="ec-composer-box">
        <input type="file" id="fileAttachInput" class="d-none" accept=".txt,.md,.csv,.json,.pdf,.png,.jpg,.jpeg,.webp">
        <?php if (empty($isGuest)): ?>
        <button type="button" class="ec-composer-attach-btn" id="attachBtn" title="<?= $esc($i18n['attach_file']) ?>" aria-label="<?= $esc($i18n['attach_file']) ?>">
            <i class="bi bi-plus-lg"></i>
        </button>
        <?php endif; ?>

        <textarea
            id="promptInput"
            class="ec-composer-textarea"
            rows="1"
            maxlength="32000"
            placeholder="<?= $esc($i18n['input_placeholder']) ?>"
            data-i18n-placeholder="input_placeholder"
            aria-label="<?= $esc($i18n['input_placeholder']) ?>"
        ></textarea>

        <div class="ec-composer-controls">
            <?php if (!empty($isGuest)): ?>
                <span class="ec-top-status" title="<?= $esc($i18n['guest_mode']) ?>">
                    <i class="bi bi-person"></i>
                    <span><?= $esc(ucfirst($activeMode)) ?></span>
                </span>
            <?php else: ?>
            <div class="ec-rag-wrap" id="ragWrap">
                <button type="button" class="ec-icon-btn" id="ragToggleBtn" title="<?= $esc($i18n['use_knowledge']) ?>" aria-label="<?= $esc($i18n['use_knowledge']) ?>" aria-expanded="false">
                    <i class="bi bi-journal-bookmark"></i>
                    <span class="ec-rag-count d-none" id="ragCount">0</span>
                </button>
                <div class="ec-mode-menu d-none" id="ragMenu" role="menu">
                    <div id="ragOptionsList"></div>
                </div>
            </div>
            <div class="ec-mode-dropdown-wrap">
                <button type="button" class="ec-mode-trigger" id="modeTriggerBtn" aria-expanded="false">
                    <span id="activeModeLabel"><?= $esc(ucfirst($activeMode)) ?></span>
                    <i class="bi bi-chevron-down"></i>
                </button>
                <div class="ec-mode-menu d-none" id="modeMenu" role="menu">
                    <div id="modeOptionsList"></div>
                    <div class="ec-mode-menu-divider"></div>
                    <div class="ec-mode-model-section">
                        <label class="ec-mode-model-label" for="modelSelect" data-i18n="active_model"><?= $esc($i18n['active_model']) ?></label>
                        <select id="modelSelect" class="form-select form-select-sm ec-select-compact"></select>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <button type="button" class="ec-icon-btn ec-mic-btn" id="micBtn" title="<?= $esc($i18n['voice_input']) ?>" aria-label="<?= $esc($i18n['voice_input']) ?>">
                <i class="bi bi-mic"></i>
            </button>

            <button type="button" class="ec-send-btn" id="sendBtn" title="<?= $esc($i18n['send']) ?>" aria-label="<?= $esc($i18n['send']) ?>">
                <i class="bi bi-soundwave" id="sendBtnIcon"></i>
            </button>
        </div>
    </div>
</div>
