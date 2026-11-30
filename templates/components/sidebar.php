<?php

declare(strict_types=1);

use App\Services\Security\InputValidator;

$esc = static fn (string $v): string => InputValidator::esc($v);
$userInitial = mb_strtoupper(mb_substr((string) ($user['name'] ?? 'U'), 0, 1, 'UTF-8'), 'UTF-8');
?>
<aside id="ecSidebar" class="ec-sidebar <?= !empty($settings['sidebar_open']) ? 'is-open' : 'is-collapsed' ?>" aria-label="Sidebar">
    <div class="ec-sidebar-top">
        <button type="button" class="ec-icon-btn" id="sidebarCollapseBtn" title="<?= $esc($i18n['toggle_sidebar']) ?>" aria-label="<?= $esc($i18n['toggle_sidebar']) ?>">
            <i class="bi bi-layout-sidebar"></i>
        </button>
        <button type="button" class="ec-icon-btn" id="sidebarSearchToggle" title="<?= $esc($i18n['search_chats']) ?>" aria-label="<?= $esc($i18n['search_chats']) ?>">
            <i class="bi bi-search"></i>
        </button>
    </div>

    <div class="ec-sidebar-search d-none" id="sidebarSearchBox">
        <input type="search" id="chatSearchInput" class="form-control form-control-sm ec-input" placeholder="<?= $esc($i18n['search_chats']) ?>" autocomplete="off">
    </div>

    <div class="ec-sidebar-actions">
        <button type="button" class="ec-new-chat-btn" id="newChatBtn">
            <span class="ec-plus-badge"><i class="bi bi-plus-lg"></i></span>
            <span data-i18n="new_chat"><?= $esc($i18n['new_chat']) ?></span>
        </button>

        <button type="button" class="ec-nav-item" id="libraryBtn">
            <i class="bi bi-collection"></i>
            <span data-i18n="library"><?= $esc($i18n['library']) ?></span>
        </button>

        <button type="button" class="ec-nav-item" id="knowledgeBtn">
            <i class="bi bi-journal-bookmark"></i>
            <span data-i18n="knowledge"><?= $esc($i18n['knowledge']) ?></span>
        </button>
    </div>

    <div class="ec-sidebar-section-label" data-i18n="chats"><?= $esc($i18n['chats']) ?></div>

    <div class="ec-chat-list" id="chatList"></div>

    <div class="px-2 pb-2 d-none" id="showMoreWrap">
        <button type="button" class="ec-show-more-btn" id="showMoreBtn" data-i18n="show_more">
            <?= $esc($i18n['show_more']) ?>
        </button>
    </div>

    <div class="ec-sidebar-footer">
        <button type="button" class="ec-account-btn" id="openSettingsAccountBtn">
            <span class="ec-avatar-circle"><?= $esc($userInitial) ?></span>
            <span class="ec-account-name text-truncate"><?= $esc((string) $user['name']) ?></span>
        </button>
        <button type="button" class="ec-icon-btn" id="openSettingsBtn" title="<?= $esc($i18n['settings']) ?>" aria-label="<?= $esc($i18n['settings']) ?>">
            <i class="bi bi-gear"></i>
        </button>
    </div>
</aside>
<div id="sidebarBackdrop" class="ec-sidebar-backdrop d-none"></div>
