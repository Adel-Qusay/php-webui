(() => {
    'use strict';

    const bootEl = document.getElementById('app-bootstrap');
    const boot = bootEl ? JSON.parse(bootEl.textContent || '{}') : {};
    const basePath = boot.basePath || '';
    const useQueryRoute = Boolean(boot.useQueryRoute);
    const csrfToken = boot.csrfToken || '';
    const R = window.phpWebUIRenderer;

    function apiUrl(path) {
        if (!useQueryRoute) {
            return `${basePath}${path}`;
        }
        const qIdx = path.indexOf('?');
        const route = qIdx >= 0 ? path.slice(0, qIdx) : path;
        const extra = qIdx >= 0 ? `&${path.slice(qIdx + 1)}` : '';
        return `${basePath}/index.php?_route=${encodeURIComponent(route)}${extra}`;
    }

    const state = {
        user: boot.user || {},
        settings: boot.settings || { theme: 'dark', language: 'en', font: 'Inter', sidebar_open: 1, active_mode: 'fast' },
        branding: boot.branding || { site_name: 'PHP WebUI', has_logo: false, footer_text: '', show_token_counter: true },
        i18n: boot.i18n || {},
        dir: boot.dir || 'ltr',
        fonts: boot.fonts || {},
        conversations: Array.isArray(boot.conversations) ? boot.conversations : [],
        conversationsTotal: Number(boot.conversationsTotal || 0),
        providers: Array.isArray(boot.providers) ? boot.providers : [],
        modes: Array.isArray(boot.modes) ? boot.modes : [],
        activeConversationId: null,
        messages: [],
        pendingAttachments: [],
        selectedProviderId: null,
        selectedModelName: '',
        isPrivate: false,
        searchQuery: '',
        isStreaming: false,
        abortController: null,
        userScrolledUp: false,
        adminConfigLoaded: false,
        adminProviders: [],
        adminModes: [],
        adminDrivers: {},
        adminPlatform: {},
        guest: Boolean(boot.guest),
        guestQuota: boot.guestQuota || null,
        loginUrl: boot.loginUrl || '',
        suggestions: Array.isArray(boot.suggestions) ? boot.suggestions : [],
        suggestionsCustom: Boolean(boot.suggestionsCustom),
        welcomeCustom: Boolean(boot.welcomeCustom),
        welcomeTitle: boot.welcomeTitle || '',
        welcomeAnimation: Boolean(boot.welcomeAnimation),
        knowledge: { bases: [], activeId: null, loaded: false, embeddingReady: false, ocrReady: false, ragProviders: [], docQuery: '', docPage: 0, renaming: false, docs: { items: [], total: 0, offset: 0, limit: 20 }, preview: { docId: 0, offset: 0, limit: 10, q: '', total: 0, title: '' } },
        selectedKbIds: [],
        adminUsers: { offset: 0, limit: 25, q: '', total: 0 },
        library: { offset: 0, limit: 25, q: '', total: 0 },
        interfaceLang: 'en',
        interfaceDraft: { titles: {}, suggestions: {} },
        announcements: { items: [], history: [], unread: 0, shown: false, pending: [], locked: false },
    };

    if (state.guest) {
        state.isPrivate = true;
    }

    const el = {
        sidebar: document.getElementById('ecSidebar'),
        sidebarBackdrop: document.getElementById('sidebarBackdrop'),
        sidebarCollapseBtn: document.getElementById('sidebarCollapseBtn'),
        topbarSidebarBtn: document.getElementById('topbarSidebarBtn'),
        sidebarSearchToggle: document.getElementById('sidebarSearchToggle'),
        topbarSearchBtn: document.getElementById('topbarSearchBtn'),
        topbarNewChatBtn: document.getElementById('topbarNewChatBtn'),
        sidebarSearchBox: document.getElementById('sidebarSearchBox'),
        chatSearchInput: document.getElementById('chatSearchInput'),
        newChatBtn: document.getElementById('newChatBtn'),
        libraryBtn: document.getElementById('libraryBtn'),
        chatList: document.getElementById('chatList'),
        showMoreWrap: document.getElementById('showMoreWrap'),
        showMoreBtn: document.getElementById('showMoreBtn'),
        openSettingsBtn: document.getElementById('openSettingsBtn'),
        openSettingsAccountBtn: document.getElementById('openSettingsAccountBtn'),
        bannerOpenProvidersBtn: document.getElementById('bannerOpenProvidersBtn'),
        noProviderBanner: document.getElementById('noProviderBanner'),
        privateToggleBtn: document.getElementById('privateToggleBtn'),
        activeModelBadgeText: document.getElementById('activeModelBadgeText'),
        welcomeStage: document.getElementById('welcomeStage'),
        welcomeComposerSlot: document.getElementById('welcomeComposerSlot'),
        chatStage: document.getElementById('chatStage'),
        chatComposerSlot: document.getElementById('chatComposerSlot'),
        composerShell: document.getElementById('composerShell'),
        messagesScroll: document.getElementById('messagesScroll'),
        messagesContainer: document.getElementById('messagesContainer'),
        attachmentChips: document.getElementById('attachmentChips'),
        fileAttachInput: document.getElementById('fileAttachInput'),
        attachBtn: document.getElementById('attachBtn'),
        promptInput: document.getElementById('promptInput'),
        modeTriggerBtn: document.getElementById('modeTriggerBtn'),
        activeModeLabel: document.getElementById('activeModeLabel'),
        modeMenu: document.getElementById('modeMenu'),
        modeOptionsList: document.getElementById('modeOptionsList'),
        modelSelect: document.getElementById('modelSelect'),
        micBtn: document.getElementById('micBtn'),
        sendBtn: document.getElementById('sendBtn'),
        sendBtnIcon: document.getElementById('sendBtnIcon'),
        settingsModalEl: document.getElementById('settingsModal'),
        settingsTabs: document.getElementById('settingsTabs'),
        settingsPaneTitle: document.getElementById('settingsPaneTitle'),
        settingThemeSelect: document.getElementById('settingThemeSelect'),
        settingLangSelect: document.getElementById('settingLangSelect'),
        settingFontSelect: document.getElementById('settingFontSelect'),
        fontPreviewText: document.getElementById('fontPreviewText'),
        signOutBtn: document.getElementById('signOutBtn'),
        adminProvidersList: document.getElementById('adminProvidersList'),
        adminModesList: document.getElementById('adminModesList'),
        addCustomProviderBtn: document.getElementById('addCustomProviderBtn'),
        saveModesBtn: document.getElementById('saveModesBtn'),
        topbarBrandLogo: document.getElementById('topbarBrandLogo'),
        topbarBrandName: document.getElementById('topbarBrandName'),
        faviconLink: document.getElementById('faviconLink'),
        appFooter: document.getElementById('appFooter'),
        statsContainer: document.getElementById('statsContainer'),
        adminSiteName: document.getElementById('adminSiteName'),
        adminDefaultTheme: document.getElementById('adminDefaultTheme'),
        adminDefaultLanguage: document.getElementById('adminDefaultLanguage'),
        adminDefaultFont: document.getElementById('adminDefaultFont'),
        saveDefaultsBtn: document.getElementById('saveDefaultsBtn'),
        adminLogoPreview: document.getElementById('adminLogoPreview'),
        adminLogoInput: document.getElementById('adminLogoInput'),
        adminUploadLogoBtn: document.getElementById('adminUploadLogoBtn'),
        adminRemoveLogoBtn: document.getElementById('adminRemoveLogoBtn'),
        adminFaviconPreview: document.getElementById('adminFaviconPreview'),
        adminFaviconInput: document.getElementById('adminFaviconInput'),
        adminUploadFaviconBtn: document.getElementById('adminUploadFaviconBtn'),
        adminRemoveFaviconBtn: document.getElementById('adminRemoveFaviconBtn'),
        adminMaintenanceMode: document.getElementById('adminMaintenanceMode'),
        adminMaintenanceMessage: document.getElementById('adminMaintenanceMessage'),
        saveAppearanceBrandingBtn: document.getElementById('saveAppearanceBrandingBtn'),
        saveBrandingBtn: document.getElementById('saveBrandingBtn'),
        saveSystemSettingsBtn: document.getElementById('saveSystemSettingsBtn'),
        userStatsContainer: document.getElementById('userStatsContainer'),
        adminGlobalSystemPrompt: document.getElementById('adminGlobalSystemPrompt'),
        adminFooterText: document.getElementById('adminFooterText'),
        adminShowTokenCounter: document.getElementById('adminShowTokenCounter'),
        adminGuestEnabled: document.getElementById('adminGuestEnabled'),
        adminGuestLimit: document.getElementById('adminGuestLimit'),
        adminGuestMode: document.getElementById('adminGuestMode'),
        adminWelcomeTitle: document.getElementById('adminWelcomeTitle'),
        adminInterfaceLang: document.getElementById('adminInterfaceLang'),
        adminWelcomeAnimation: document.getElementById('adminWelcomeAnimation'),
        adminSuggestionsEnabled: document.getElementById('adminSuggestionsEnabled'),
        adminSuggestionsList: document.getElementById('adminSuggestionsList'),
        adminAddSuggestionBtn: document.getElementById('adminAddSuggestionBtn'),
        adminThemePreset: document.getElementById('adminThemePreset'),
        adminThemeAccent: document.getElementById('adminThemeAccent'),
        adminThemeAccentHover: document.getElementById('adminThemeAccentHover'),
        adminThemePreview: document.getElementById('adminThemePreview'),
        saveInterfaceBtn: document.getElementById('saveInterfaceBtn'),
        guestQuotaBadge: document.getElementById('guestQuotaBadge'),
        guestQuotaText: document.getElementById('guestQuotaText'),
        guestLangSelect: document.getElementById('guestLangSelect'),
        adminExternalApiEnabled: document.getElementById('adminExternalApiEnabled'),
        adminExternalApiEndpoint: document.getElementById('adminExternalApiEndpoint'),
        adminApiKeyPrefix: document.getElementById('adminApiKeyPrefix'),
        adminGenerateApiKeyBtn: document.getElementById('adminGenerateApiKeyBtn'),
        adminNewApiKeyBox: document.getElementById('adminNewApiKeyBox'),
        adminNewApiKeyValue: document.getElementById('adminNewApiKeyValue'),
        savePlatformBtn: document.getElementById('savePlatformBtn'),
        adminUsersList: document.getElementById('adminUsersList'),
        adminUserSearchInput: document.getElementById('adminUserSearchInput'),
        adminUsersMeta: document.getElementById('adminUsersMeta'),
        adminUsersPrev: document.getElementById('adminUsersPrev'),
        adminUsersNext: document.getElementById('adminUsersNext'),
        libraryModalEl: document.getElementById('libraryModal'),
        libraryListBody: document.getElementById('libraryListBody'),
        librarySearchInput: document.getElementById('librarySearchInput'),
        libraryMeta: document.getElementById('libraryMeta'),
        libraryPrev: document.getElementById('libraryPrev'),
        libraryNext: document.getElementById('libraryNext'),
        knowledgeBtn: document.getElementById('knowledgeBtn'),
        knowledgeModalEl: document.getElementById('knowledgeModal'),
        kbList: document.getElementById('kbList'),
        kbDocsList: document.getElementById('kbDocsList'),
        kbTitle: document.getElementById('kbTitle'),
        kbNewBtn: document.getElementById('kbNewBtn'),
        kbCreateForm: document.getElementById('kbCreateForm'),
        kbNameInput: document.getElementById('kbNameInput'),
        kbSharedInput: document.getElementById('kbSharedInput'),
        kbCancelBtn: document.getElementById('kbCancelBtn'),
        kbUploadBtn: document.getElementById('kbUploadBtn'),
        kbFileInput: document.getElementById('kbFileInput'),
        kbDeleteBtn: document.getElementById('kbDeleteBtn'),
        kbRenameBtn: document.getElementById('kbRenameBtn'),
        kbRenameInput: document.getElementById('kbRenameInput'),
        kbRenameSaveBtn: document.getElementById('kbRenameSaveBtn'),
        kbRenameCancelBtn: document.getElementById('kbRenameCancelBtn'),
        kbProcessQueueBtn: document.getElementById('kbProcessQueueBtn'),
        kbReadyHint: document.getElementById('kbReadyHint'),
        kbDocSearch: document.getElementById('kbDocSearch'),
        kbDocMeta: document.getElementById('kbDocMeta'),
        kbDocsPrev: document.getElementById('kbDocsPrev'),
        kbDocsNext: document.getElementById('kbDocsNext'),
        kbPreviewModalEl: document.getElementById('kbPreviewModal'),
        kbPreviewTitle: document.getElementById('kbPreviewTitle'),
        kbPreviewMeta: document.getElementById('kbPreviewMeta'),
        kbPreviewSearch: document.getElementById('kbPreviewSearch'),
        kbPreviewCount: document.getElementById('kbPreviewCount'),
        kbPreviewList: document.getElementById('kbPreviewList'),
        kbPreviewPrev: document.getElementById('kbPreviewPrev'),
        kbPreviewNext: document.getElementById('kbPreviewNext'),
        suggestionsList: document.getElementById('suggestionsList'),
        welcomeTitleEl: document.getElementById('welcomeTitle'),
        announcementBellBtn: document.getElementById('announcementBellBtn'),
        announcementBadge: document.getElementById('announcementBadge'),
        announcementModalEl: document.getElementById('announcementModal'),
        announcementModalTitle: document.getElementById('announcementModalTitle'),
        announcementModalSubtitle: document.getElementById('announcementModalSubtitle'),
        announcementModalBody: document.getElementById('announcementModalBody'),
        announcementModalClose: document.getElementById('announcementModalClose'),
        adminAnnouncementsList: document.getElementById('adminAnnouncementsList'),
        adminAnnouncementId: document.getElementById('adminAnnouncementId'),
        adminAnnouncementTitle: document.getElementById('adminAnnouncementTitle'),
        adminAnnouncementBody: document.getElementById('adminAnnouncementBody'),
        adminAnnouncementType: document.getElementById('adminAnnouncementType'),
        adminAnnouncementAudience: document.getElementById('adminAnnouncementAudience'),
        adminAnnouncementDismissible: document.getElementById('adminAnnouncementDismissible'),
        adminAnnouncementStarts: document.getElementById('adminAnnouncementStarts'),
        adminAnnouncementEnds: document.getElementById('adminAnnouncementEnds'),
        adminAnnouncementActive: document.getElementById('adminAnnouncementActive'),
        adminSaveAnnouncementBtn: document.getElementById('adminSaveAnnouncementBtn'),
        adminAnnouncementResetBtn: document.getElementById('adminAnnouncementResetBtn'),
        adminAnnouncementClearBtn: document.getElementById('adminAnnouncementClearBtn'),
        ragEnabledInput: document.getElementById('ragEnabledInput'),
        ragStrictInput: document.getElementById('ragStrictInput'),
        ragEmbedProvider: document.getElementById('ragEmbedProvider'),
        ragEmbedModel: document.getElementById('ragEmbedModel'),
        ragEmbedDim: document.getElementById('ragEmbedDim'),
        ragOcrProvider: document.getElementById('ragOcrProvider'),
        ragOcrModel: document.getElementById('ragOcrModel'),
        ragOcrPurpose: document.getElementById('ragOcrPurpose'),
        ragOcrStrategy: document.getElementById('ragOcrStrategy'),
        ragTopK: document.getElementById('ragTopK'),
        ragMaxContext: document.getElementById('ragMaxContext'),
        ragMaxPages: document.getElementById('ragMaxPages'),
        ragSaveSettingsBtn: document.getElementById('ragSaveSettingsBtn'),
        qdrantEnabled: document.getElementById('qdrantEnabled'),
        qdrantUrl: document.getElementById('qdrantUrl'),
        qdrantApiKey: document.getElementById('qdrantApiKey'),
        qdrantCollection: document.getElementById('qdrantCollection'),
        qdrantCollectionsList: document.getElementById('qdrantCollectionsList'),
        qdrantTimeout: document.getElementById('qdrantTimeout'),
        qdrantEmbedUrl: document.getElementById('qdrantEmbedUrl'),
        qdrantEmbedModel: document.getElementById('qdrantEmbedModel'),
        qdrantEmbedDim: document.getElementById('qdrantEmbedDim'),
        qdrantEmbedBatch: document.getElementById('qdrantEmbedBatch'),
        qdrantEmbedApiKey: document.getElementById('qdrantEmbedApiKey'),
        qdrantTextIndex: document.getElementById('qdrantTextIndex'),
        qdrantTestBtn: document.getElementById('qdrantTestBtn'),
        qdrantCollectionsBtn: document.getElementById('qdrantCollectionsBtn'),
        qdrantSaveBtn: document.getElementById('qdrantSaveBtn'),
        qdrantStatus: document.getElementById('qdrantStatus'),
        ragToggleBtn: document.getElementById('ragToggleBtn'),
        ragMenu: document.getElementById('ragMenu'),
        ragOptionsList: document.getElementById('ragOptionsList'),
        ragCount: document.getElementById('ragCount'),
    };

    const settingsModal = el.settingsModalEl && typeof bootstrap !== 'undefined'
        ? new bootstrap.Modal(el.settingsModalEl)
        : null;
    const libraryModal = el.libraryModalEl && typeof bootstrap !== 'undefined'
        ? new bootstrap.Modal(el.libraryModalEl)
        : null;
    const knowledgeModal = el.knowledgeModalEl && typeof bootstrap !== 'undefined'
        ? new bootstrap.Modal(el.knowledgeModalEl)
        : null;
    const kbPreviewModal = el.kbPreviewModalEl && typeof bootstrap !== 'undefined'
        ? new bootstrap.Modal(el.kbPreviewModalEl)
        : null;
    const announcementModal = el.announcementModalEl && typeof bootstrap !== 'undefined'
        ? new bootstrap.Modal(el.announcementModalEl)
        : null;

    el.announcementModalEl?.addEventListener('hide.bs.modal', (event) => {
        if (state.announcements.locked) {
            event.preventDefault();
        }
    });
    el.announcementModalEl?.addEventListener('hidden.bs.modal', () => {
        state.announcements.locked = false;
        flushAnnouncementViews();
    });

    if (typeof alertify !== 'undefined') {
        alertify.set('notifier', 'position', 'top-center');
        alertify.defaults.theme.ok = 'btn btn-sm ec-btn-accent';
        alertify.defaults.theme.cancel = 'btn btn-sm ec-btn-outline';
        alertify.defaults.theme.input = 'form-control ec-input';
        alertify.defaults.glossary.ok = state.i18n.ok_btn || 'OK';
        alertify.defaults.glossary.cancel = state.i18n.cancel || 'Cancel';
    }

    function t(key, fallback = '') {
        return state.i18n[key] || fallback || key;
    }

    async function apiFetch(path, options = {}) {
        const headers = new Headers(options.headers || {});
        if (!headers.has('X-CSRF-Token')) {
            headers.set('X-CSRF-Token', csrfToken);
        }
        if (options.body && !(options.body instanceof FormData) && !headers.has('Content-Type')) {
            headers.set('Content-Type', 'application/json');
        }

        const res = await fetch(apiUrl(path), {
            ...options,
            headers,
        });

        const data = await res.json().catch(() => ({}));
        if (!res.ok || data.ok === false) {
            throw new Error(data.error || t('error_generic', 'Request failed'));
        }
        return data;
    }

    // =========================================================================
    // Layout, Sidebar, Composer Slot & Theme/i18n
    // =========================================================================
    function isMobile() {
        return window.innerWidth < 768;
    }

    function placeComposerInWelcome() {
        if (el.welcomeComposerSlot && el.composerShell) {
            el.welcomeComposerSlot.appendChild(el.composerShell);
        }
        el.welcomeStage?.classList.remove('d-none');
        el.chatStage?.classList.add('d-none');
    }

    function placeComposerInChat() {
        if (el.chatComposerSlot && el.composerShell) {
            el.chatComposerSlot.appendChild(el.composerShell);
        }
        el.welcomeStage?.classList.add('d-none');
        el.chatStage?.classList.remove('d-none');
    }

    function syncSidebarUI() {
        const open = Boolean(Number(state.settings.sidebar_open));
        if (isMobile()) {
            el.sidebar?.classList.remove('is-collapsed');
            el.topbarSidebarBtn?.classList.remove('d-md-none');
            el.topbarSearchBtn?.classList.remove('d-md-none');
            el.topbarNewChatBtn?.classList.remove('d-md-none');
        } else {
            el.sidebar?.classList.remove('is-mobile-open');
            el.sidebarBackdrop?.classList.add('d-none');
            el.sidebar?.classList.toggle('is-collapsed', !open);
            el.topbarSidebarBtn?.classList.toggle('d-md-none', open);
            el.topbarSearchBtn?.classList.toggle('d-md-none', open);
            el.topbarNewChatBtn?.classList.toggle('d-md-none', open);
        }
    }

    function closeMobileSidebar() {
        el.sidebar?.classList.remove('is-mobile-open');
        el.sidebarBackdrop?.classList.add('d-none');
    }

    async function toggleSidebar() {
        if (isMobile()) {
            const willOpen = !el.sidebar?.classList.contains('is-mobile-open');
            el.sidebar?.classList.toggle('is-mobile-open', willOpen);
            el.sidebarBackdrop?.classList.toggle('d-none', !willOpen);
            return;
        }
        const nextOpen = Number(state.settings.sidebar_open) ? 0 : 1;
        state.settings.sidebar_open = nextOpen;
        syncSidebarUI();
        try {
            await apiFetch('/api/settings', {
                method: 'PUT',
                body: JSON.stringify({ sidebar_open: nextOpen }),
            });
        } catch {
            // non-fatal
        }
    }

    function applyTheme(theme) {
        document.documentElement.setAttribute('data-theme', theme || 'dark');
    }

    function applyFont(fontName) {
        const css = state.fonts[fontName] || "'Inter', sans-serif";
        document.documentElement.style.setProperty('--ec-font-family', css);
        if (el.fontPreviewText) {
            el.fontPreviewText.style.fontFamily = css;
        }
    }

    function defaultSuggestions(i18nMap) {
        const icons = ['bi-image', 'bi-code-slash', 'bi-layers'];
        const items = [];
        for (let i = 1; i <= 3; i++) {
            const title = i18nMap[`suggest_${i}_title`] || '';
            const prompt = i18nMap[`suggest_${i}_prompt`] || '';
            if (title && prompt) {
                items.push({ title, prompt, icon: icons[i - 1], enabled: true });
            }
        }
        return items;
    }

    function renderSuggestions() {
        if (!el.suggestionsList) return;
        el.suggestionsList.innerHTML = '';
        el.suggestionsList.classList.toggle('d-none', state.suggestions.length === 0);

        state.suggestions.forEach((suggestion) => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'ec-suggestion-item';
            btn.dataset.prompt = String(suggestion.prompt || '');

            const icon = document.createElement('i');
            icon.className = String(suggestion.icon || 'bi-image');

            const label = document.createElement('span');
            label.textContent = String(suggestion.title || '');

            btn.append(icon, label);
            el.suggestionsList.appendChild(btn);
        });
    }

    function applyLanguage(lang, dir, i18nMap) {
        state.dir = dir;
        state.i18n = i18nMap;
        document.documentElement.setAttribute('lang', lang);
        document.documentElement.setAttribute('dir', dir);

        const bsLink = document.getElementById('bootstrapCssLink');
        if (bsLink) {
            bsLink.href = dir === 'rtl'
                ? 'https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.rtl.min.css'
                : 'https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css';
        }

        document.querySelectorAll('[data-i18n]').forEach((node) => {
            const k = node.getAttribute('data-i18n');
            if (k && i18nMap[k]) {
                node.textContent = i18nMap[k];
            }
        });
        document.querySelectorAll('[data-i18n-placeholder]').forEach((node) => {
            const k = node.getAttribute('data-i18n-placeholder');
            if (k && i18nMap[k]) {
                node.setAttribute('placeholder', i18nMap[k]);
            }
        });

        if (!state.welcomeCustom) {
            state.welcomeTitle = i18nMap.welcome_title || state.welcomeTitle;
            if (el.welcomeTitleEl) el.welcomeTitleEl.textContent = state.welcomeTitle;
        }
        if (!state.suggestionsCustom) {
            state.suggestions = defaultSuggestions(i18nMap);
            renderSuggestions();
        }

        renderConversationsList();
        renderModeDropdown();
        renderModelOptions();
        if (typeof alertify !== 'undefined') {
            alertify.defaults.glossary.ok = i18nMap.ok_btn || 'OK';
            alertify.defaults.glossary.cancel = i18nMap.cancel || 'Cancel';
        }
    }

    function applyBranding(branding) {
        if (!branding) return;
        state.branding = branding;
        const name = branding.site_name || 'PHP WebUI';
        document.title = name;
        if (el.topbarBrandName) el.topbarBrandName.textContent = name;
        if (el.topbarBrandLogo) {
            if (branding.has_logo) {
                el.topbarBrandLogo.src = `${apiUrl('/api/branding/logo')}${useQueryRoute ? '&' : '?'}v=${Date.now()}`;
                el.topbarBrandLogo.classList.remove('d-none');
            } else {
                el.topbarBrandLogo.classList.add('d-none');
            }
        }
        if (el.faviconLink) {
            el.faviconLink.href = branding.has_favicon
                ? `${apiUrl('/api/branding/favicon')}${useQueryRoute ? '&' : '?'}v=${Date.now()}`
                : '';
        }
        if (el.appFooter) {
            const ft = (branding.footer_text || '').trim();
            el.appFooter.textContent = ft;
            el.appFooter.classList.toggle('d-none', ft === '');
        }
    }

    // =========================================================================
    // Provider & Mode Controls
    // =========================================================================
    function updateGuestQuota(remaining) {
        if (!state.guest) return;
        const rem = Math.max(0, Number(remaining) || 0);
        state.guestQuota = Object.assign({}, state.guestQuota || {}, { remaining: rem });
        if (el.guestQuotaText) {
            const label = t('messages_left', '{n} messages left today').replace('{n}', String(rem));
            el.guestQuotaText.textContent = label;
            if (el.guestQuotaBadge) el.guestQuotaBadge.title = label;
        }
        el.guestQuotaBadge?.classList.toggle('ec-guest-quota-empty', rem <= 0);
    }

    function applyGuestUi() {
        if (!state.guest) return;
        state.isPrivate = true;
        el.attachBtn?.classList.add('d-none');
        if (el.fileAttachInput) el.fileAttachInput.disabled = true;
        updateGuestQuota(state.guestQuota?.remaining ?? 0);
    }

    function updateProviderBanner() {
        const hasProviders = state.providers.length > 0;
        el.noProviderBanner?.classList.toggle('d-none', hasProviders);
        updateTopBadge();
    }

    function updateTopBadge() {
        if (!el.activeModelBadgeText) return;
        if (state.selectedProviderId && state.selectedModelName) {
            const p = state.providers.find((item) => Number(item.id) === Number(state.selectedProviderId));
            el.activeModelBadgeText.textContent = p ? `${p.name} · ${state.selectedModelName}` : state.selectedModelName;
            return;
        }
        const modeObj = state.modes.find((m) => m.mode_key === state.settings.active_mode);
        if (modeObj && modeObj.provider_name) {
            el.activeModelBadgeText.textContent = `${modeObj.label} · ${modeObj.model_name || modeObj.provider_name}`;
            return;
        }
        if (state.providers.length > 0) {
            const first = state.providers[0];
            el.activeModelBadgeText.textContent = `${first.name} · ${first.default_model}`;
            return;
        }
        el.activeModelBadgeText.textContent = t('app_name', 'PHP WebUI');
    }

    function renderModeDropdown() {
        if (!el.modeOptionsList) return;
        const activeMode = state.settings.active_mode || 'fast';
        const modeKeys = ['fast', 'build', 'auto', 'expert', 'heavy'];

        el.modeOptionsList.innerHTML = '';
        modeKeys.forEach((key) => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'ec-mode-option';
            const label = t(`mode_${key}`, key.charAt(0).toUpperCase() + key.slice(1));
            const labelSpan = document.createElement('span');
            labelSpan.textContent = label;
            btn.appendChild(labelSpan);

            if (key === activeMode) {
                const icon = document.createElement('i');
                icon.className = 'bi bi-check-lg';
                btn.appendChild(icon);
                if (el.activeModeLabel) {
                    el.activeModeLabel.textContent = label;
                }
            }

            btn.addEventListener('click', async () => {
                state.settings.active_mode = key;
                renderModeDropdown();
                updateTopBadge();
                el.modeMenu?.classList.add('d-none');
                el.modeTriggerBtn?.setAttribute('aria-expanded', 'false');
                try {
                    await apiFetch('/api/settings', {
                        method: 'PUT',
                        body: JSON.stringify({ active_mode: key }),
                    });
                } catch {
                    // non-fatal
                }
            });
            el.modeOptionsList.appendChild(btn);
        });
    }

    function renderModelOptions() {
        if (!el.modelSelect) return;
        el.modelSelect.innerHTML = '';

        const autoOpt = document.createElement('option');
        autoOpt.value = '';
        autoOpt.textContent = t('default_via_mode', 'Auto (from mode)');
        el.modelSelect.appendChild(autoOpt);

        state.providers.forEach((provider) => {
            const group = document.createElement('optgroup');
            group.label = provider.name;
            (provider.models || []).forEach((m) => {
                const opt = document.createElement('option');
                opt.value = `${provider.id}::${m.model_id}`;
                opt.textContent = m.display_name || m.model_id;
                if (
                    Number(state.selectedProviderId) === Number(provider.id) &&
                    state.selectedModelName === m.model_id
                ) {
                    opt.selected = true;
                }
                group.appendChild(opt);
            });
            el.modelSelect.appendChild(group);
        });
    }

    // =========================================================================
    // Conversations Sidebar
    // =========================================================================
    function parseConversationDate(value) {
        const raw = String(value || '').trim();
        if (raw === '') return null;
        let iso = raw.includes('T') ? raw : raw.replace(' ', 'T');
        if (!/([zZ]|[+-]\d{2}:?\d{2})$/.test(iso)) {
            iso += 'Z';
        }
        const date = new Date(iso);
        return Number.isNaN(date.getTime()) ? null : date;
    }

    function sortConversations() {
        state.conversations.sort((a, b) => {
            const pinned = Number(b.is_pinned || 0) - Number(a.is_pinned || 0);
            if (pinned !== 0) return pinned;
            const created = String(b.created_at || '').localeCompare(String(a.created_at || ''));
            if (created !== 0) return created;
            return Number(b.id) - Number(a.id);
        });
    }

    function groupConversations() {
        const startOfToday = new Date();
        startOfToday.setHours(0, 0, 0, 0);

        const startOfYesterday = new Date(startOfToday);
        startOfYesterday.setDate(startOfToday.getDate() - 1);

        const start7 = new Date(startOfToday);
        start7.setDate(startOfToday.getDate() - 7);

        const start30 = new Date(startOfToday);
        start30.setDate(startOfToday.getDate() - 30);

        const groups = [
            { key: 'pinned', label: t('pinned_chats', 'Pinned'), items: [] },
            { key: 'today', label: t('today', 'Today'), items: [] },
            { key: 'yesterday', label: t('yesterday', 'Yesterday'), items: [] },
            { key: 'week', label: t('last_7_days', 'Previous 7 days'), items: [] },
            { key: 'month', label: t('last_30_days', 'Previous 30 days'), items: [] },
            { key: 'older', label: t('older', 'Older'), items: [] },
        ];

        state.conversations.forEach((conv) => {
            if (Number(conv.is_pinned)) {
                groups[0].items.push(conv);
                return;
            }

            const date = parseConversationDate(conv.created_at);
            if (date === null) {
                groups[5].items.push(conv);
            } else if (date >= startOfToday) {
                groups[1].items.push(conv);
            } else if (date >= startOfYesterday) {
                groups[2].items.push(conv);
            } else if (date >= start7) {
                groups[3].items.push(conv);
            } else if (date >= start30) {
                groups[4].items.push(conv);
            } else {
                groups[5].items.push(conv);
            }
        });

        return groups.filter((group) => group.items.length > 0);
    }

    function buildConversationRow(conv) {
        const row = document.createElement('div');
        row.className = `ec-chat-item${Number(conv.id) === Number(state.activeConversationId) ? ' is-active' : ''}${Number(conv.is_pinned) ? ' is-pinned' : ''}`;

        const titleSpan = document.createElement('span');
        titleSpan.className = 'ec-chat-item-title';
        titleSpan.textContent = conv.title || 'New Chat';
        titleSpan.title = conv.title || '';

        const actions = document.createElement('div');
        actions.className = 'ec-chat-item-actions';

        const pinBtn = document.createElement('button');
        pinBtn.type = 'button';
        pinBtn.className = 'ec-chat-action-btn';
        pinBtn.title = Number(conv.is_pinned) ? t('unpin', 'Unpin') : t('pin', 'Pin');
        pinBtn.innerHTML = Number(conv.is_pinned) ? '<i class="bi bi-pin-angle-fill"></i>' : '<i class="bi bi-pin-angle"></i>';
        pinBtn.addEventListener('click', async (e) => {
            e.stopPropagation();
            try {
                const data = await apiFetch(`/api/conversations/${conv.id}/pin`, {
                    method: 'POST',
                    body: JSON.stringify({ pinned: !Number(conv.is_pinned) }),
                });
                conv.is_pinned = data.pinned ? 1 : 0;
                sortConversations();
                renderConversationsList();
            } catch (err) {
                alertify.error(err.message);
            }
        });

        const exportBtn = document.createElement('button');
        exportBtn.type = 'button';
        exportBtn.className = 'ec-chat-action-btn';
        exportBtn.title = 'Export Markdown';
        exportBtn.innerHTML = '<i class="bi bi-download"></i>';
        exportBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            window.open(apiUrl(`/api/conversations/${conv.id}/export?format=md`), '_blank', 'noopener');
        });

        const renameBtn = document.createElement('button');
        renameBtn.type = 'button';
        renameBtn.className = 'ec-chat-action-btn';
        renameBtn.title = t('rename', 'Rename');
        renameBtn.innerHTML = '<i class="bi bi-pencil"></i>';
        renameBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            promptRenameConversation(conv);
        });

        const delBtn = document.createElement('button');
        delBtn.type = 'button';
        delBtn.className = 'ec-chat-action-btn';
        delBtn.title = t('delete', 'Delete');
        delBtn.innerHTML = '<i class="bi bi-trash3"></i>';
        delBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            confirmDeleteConversation(conv);
        });

        actions.appendChild(pinBtn);
        actions.appendChild(exportBtn);
        actions.appendChild(renameBtn);
        actions.appendChild(delBtn);
        row.appendChild(titleSpan);
        row.appendChild(actions);

        row.addEventListener('click', () => {
            loadConversation(Number(conv.id));
            if (isMobile()) closeMobileSidebar();
        });

        return row;
    }

    function renderConversationsList() {
        if (!el.chatList) return;
        el.chatList.innerHTML = '';

        if (state.conversations.length === 0) {
            const empty = document.createElement('div');
            empty.className = 'px-3 py-2 small text-secondary';
            empty.textContent = t('no_chats', 'No conversations yet');
            el.chatList.appendChild(empty);
        } else {
            groupConversations().forEach((group) => {
                const label = document.createElement('div');
                label.className = 'ec-chat-group-label';
                label.textContent = group.label;
                el.chatList.appendChild(label);

                group.items.forEach((conv) => {
                    el.chatList.appendChild(buildConversationRow(conv));
                });
            });
        }

        const remaining = Math.max(0, state.conversationsTotal - state.conversations.length);
        const hasMore = remaining > 0;
        el.showMoreWrap?.classList.toggle('d-none', !hasMore);
        if (el.showMoreBtn && hasMore) {
            el.showMoreBtn.textContent = `${t('load_more', 'Load more')} (${remaining})`;
        }
    }

    async function refreshConversations(append = false) {
        const offset = append ? state.conversations.length : 0;
        const q = encodeURIComponent(state.searchQuery);
        const data = await apiFetch(`/api/conversations?limit=20&offset=${offset}&q=${q}`);
        if (append) {
            state.conversations = state.conversations.concat(data.items || []);
        } else {
            state.conversations = data.items || [];
        }
        state.conversationsTotal = Number(data.total || 0);
        renderConversationsList();
    }

    function promptRenameConversation(conv) {
        alertify.prompt(
            t('rename', 'Rename'),
            '',
            conv.title || '',
            async (_, value) => {
                const trimmed = (value || '').trim();
                if (!trimmed) return;
                try {
                    await apiFetch(`/api/conversations/${conv.id}`, {
                        method: 'PATCH',
                        body: JSON.stringify({ title: trimmed }),
                    });
                    conv.title = trimmed;
                    renderConversationsList();
                    alertify.success(t('saved_success', 'Saved'));
                } catch (err) {
                    alertify.error(err.message);
                }
            },
            () => {}
        );
    }

    function confirmDeleteConversation(conv) {
        alertify.confirm(
            t('delete', 'Delete'),
            t('confirm_delete_chat', 'Delete this conversation permanently?'),
            async () => {
                try {
                    await apiFetch(`/api/conversations/${conv.id}`, { method: 'DELETE' });
                    state.conversations = state.conversations.filter((c) => Number(c.id) !== Number(conv.id));
                    state.conversationsTotal = Math.max(0, state.conversationsTotal - 1);
                    if (Number(state.activeConversationId) === Number(conv.id)) {
                        startNewChat();
                    } else {
                        renderConversationsList();
                    }
                    alertify.success(t('deleted_success', 'Deleted'));
                } catch (err) {
                    alertify.error(err.message);
                }
            },
            () => {}
        );
    }

    function startNewChat() {
        if (state.isStreaming && state.abortController) {
            state.abortController.abort();
        }
        state.activeConversationId = null;
        state.messages = [];
        state.pendingAttachments = [];
        state.selectedKbIds = [];
        updateRagCount();
        renderAttachmentChips();
        if (el.messagesContainer) {
            el.messagesContainer.innerHTML = '';
        }
        placeComposerInWelcome();
        renderConversationsList();
        el.promptInput?.focus();
    }

    async function loadConversation(id) {
        try {
            const data = await apiFetch(`/api/conversations/${id}`);
            state.activeConversationId = Number(data.conversation.id);
            state.messages = data.messages || [];
            if (data.conversation.mode_key) {
                state.settings.active_mode = data.conversation.mode_key;
                renderModeDropdown();
            }
            if (data.conversation.provider_id && data.conversation.model_name) {
                state.selectedProviderId = Number(data.conversation.provider_id);
                state.selectedModelName = data.conversation.model_name;
            } else {
                state.selectedProviderId = null;
                state.selectedModelName = '';
            }
            renderModelOptions();
            updateTopBadge();

            state.selectedKbIds = Array.isArray(data.conversation?.kb_ids)
                ? data.conversation.kb_ids.map(Number) : [];
            updateRagCount();

            placeComposerInChat();
            renderMessages();
            scrollToBottom(true);
            renderConversationsList();
        } catch (err) {
            alertify.error(err.message);
        }
    }

    // =========================================================================
    // Messages & Streaming
    // =========================================================================
    function renderMessages() {
        if (!el.messagesContainer) return;
        el.messagesContainer.innerHTML = '';
        state.messages.forEach((msg) => {
            el.messagesContainer.appendChild(buildMessageElement(msg));
        });
        R.enhanceCodeBlocks(el.messagesContainer, t('copy', 'Copy'), t('copied', 'Copied'), t('preview', 'Preview'));
    }

    function buildMessageElement(msg) {
        const wrapper = document.createElement('div');
        wrapper.className = `ec-msg ${msg.role === 'user' ? 'ec-msg-user' : 'ec-msg-assistant'}`;
        wrapper.dataset.messageId = String(msg.id || '');

        if (msg.role === 'user') {
            if (Array.isArray(msg.attachments) && msg.attachments.length > 0) {
                const attWrap = document.createElement('div');
                attWrap.className = 'ec-msg-attachments';
                msg.attachments.forEach((att) => {
                    const a = document.createElement('a');
                    a.className = 'ec-msg-att-badge';
                    const fileUrl = apiUrl(`/api/uploads/${att.id}`);
                    a.href = fileUrl;
                    a.target = '_blank';
                    a.rel = 'noopener noreferrer';
                    if (String(att.mime_type || '').startsWith('image/')) {
                        a.innerHTML = `<img src="${fileUrl}" alt="${R.escapeHtml(att.original_name)}" class="ec-msg-att-thumb"> <span>${R.escapeHtml(att.original_name)}</span>`;
                    } else {
                        a.innerHTML = `<i class="bi bi-paperclip"></i> <span>${R.escapeHtml(att.original_name)}</span>`;
                    }
                    attWrap.appendChild(a);
                });
                wrapper.appendChild(attWrap);
            }

            const bubble = document.createElement('div');
            bubble.className = 'ec-msg-user-bubble';
            bubble.textContent = msg.content || '';
            wrapper.appendChild(bubble);

            const actions = document.createElement('div');
            actions.className = 'ec-msg-actions';

            const copyBtn = createActionBtn('bi-clipboard', t('copy', 'Copy'), () => copyText(msg.content || '', copyBtn));
            actions.append(copyBtn);
            if (!state.guest) {
                const editBtn = createActionBtn('bi-pencil', t('edit', 'Edit'), () => beginInlineEdit(wrapper, msg));
                const delBtn = createActionBtn('bi-trash3', t('delete', 'Delete'), () => deleteMessage(msg));
                actions.append(editBtn, delBtn);
            }
            wrapper.appendChild(actions);
        } else {
            const body = document.createElement('div');
            body.className = 'ec-msg-assistant-body';
            if (msg.isStreaming && !msg.content) {
                body.innerHTML = `<div class="ec-typing-dots" aria-label="${R.escapeHtml(t('thinking', 'Thinking...'))}"><span></span><span></span><span></span></div>`;
            } else if (msg.rendered_html) {
                body.innerHTML = msg.rendered_html;
            } else {
                body.innerHTML = R.renderStreaming(msg.content || '');
            }
            wrapper.appendChild(body);

            if (!msg.isStreaming && Array.isArray(msg.sources) && msg.sources.length) {
                const refs = document.createElement('div');
                refs.className = 'ec-msg-references';

                const title = document.createElement('div');
                title.className = 'ec-ref-title';
                const hasCited = msg.sources.some((source) => source.cited === true);
                title.textContent = hasCited ? t('sources', 'Sources') : t('retrieved_sources', 'Retrieved sources');
                refs.appendChild(title);

                const list = document.createElement('ol');
                list.className = 'ec-ref-list';

                msg.sources.forEach((source, index) => {
                    const item = document.createElement('li');
                    const isExternal = Number(source.document_id || 0) <= 0;
                    const link = document.createElement(isExternal ? 'div' : 'a');
                    if (!isExternal) {
                        link.href = apiUrl(`/api/knowledge/documents/${source.document_id}/file`);
                        link.target = '_blank';
                        link.rel = 'noopener noreferrer';
                    } else {
                        link.className = 'ec-ref-external';
                    }

                    const name = document.createElement('span');
                    name.className = 'ec-ref-name';
                    const page = Number(source.page || 0);
                    const number = Number(source.number) || (index + 1);
                    name.textContent = `[${number}] ${source.name || 'document'}` + (page > 0 ? ` — ${t('page', 'Page')} ${page}` : '');

                    link.appendChild(name);
                    if (source.snippet) {
                        const snippet = document.createElement('div');
                        snippet.className = 'ec-ref-snippet';
                        snippet.textContent = String(source.snippet);
                        link.appendChild(snippet);
                    }

                    item.appendChild(link);
                    list.appendChild(item);
                });

                refs.appendChild(list);
                wrapper.appendChild(refs);
            }

            if (!msg.isStreaming) {
                const actions = document.createElement('div');
                actions.className = 'ec-msg-actions';

                const copyBtn = createActionBtn('bi-clipboard', t('copy', 'Copy'), () => copyText(msg.content || '', copyBtn));
                actions.append(copyBtn);
                if (!state.guest) {
                    const regenBtn = createActionBtn('bi-arrow-clockwise', t('regenerate', 'Regenerate'), () => regenerateLatest());
                    const delBtn = createActionBtn('bi-trash3', t('delete', 'Delete'), () => deleteMessage(msg));
                    actions.append(regenBtn, delBtn);
                }

                if (msg.model_name || (state.branding?.show_token_counter && Number(msg.tokens_used || 0) > 0)) {
                    const meta = document.createElement('span');
                    meta.className = 'ec-msg-model-meta';
                    const tok = Number(msg.tokens_used || 0);
                    const durMs = Number(msg.duration_ms || 0);
                    const tps = Number(msg.tokens_per_sec || (tok > 0 && durMs > 0 ? (tok / (durMs / 1000)).toFixed(1) : 0));
                    const parts = [];
                    if (msg.model_name) parts.push(msg.model_name);
                    if (state.branding?.show_token_counter && tok > 0) {
                        if (tps > 0) parts.push(`${tps} ${t('tokens_per_sec', 'tok/s')}`);
                        parts.push(`${tok} ${t('tokens_label', 'tokens')}`);
                    }
                    meta.textContent = parts.join(' · ');
                    actions.appendChild(meta);
                }
                wrapper.appendChild(actions);
            }
        }

        return wrapper;
    }

    function createActionBtn(iconClass, label, onClick) {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'ec-msg-action-btn';
        btn.title = label;
        btn.innerHTML = `<i class="bi ${iconClass}"></i> <span>${R.escapeHtml(label)}</span>`;
        btn.addEventListener('click', onClick);
        return btn;
    }

    async function copyText(text, btn) {
        try {
            await navigator.clipboard.writeText(text);
            const span = btn?.querySelector('span');
            if (span) {
                const orig = span.textContent;
                span.textContent = t('copied', 'Copied');
                setTimeout(() => { span.textContent = orig; }, 1400);
            }
        } catch {
            // ignore
        }
    }

    function beginInlineEdit(wrapper, msg) {
        if (state.isStreaming) return;
        const bubble = wrapper.querySelector('.ec-msg-user-bubble');
        const actions = wrapper.querySelector('.ec-msg-actions');
        if (!bubble) return;

        bubble.classList.add('d-none');
        actions?.classList.add('d-none');

        const editBox = document.createElement('div');
        editBox.className = 'ec-msg-edit-box';

        const ta = document.createElement('textarea');
        ta.className = 'form-control ec-input';
        ta.rows = 3;
        ta.value = msg.content || '';

        const btnRow = document.createElement('div');
        btnRow.className = 'd-flex gap-2 justify-content-end';

        const cancelBtn = document.createElement('button');
        cancelBtn.type = 'button';
        cancelBtn.className = 'btn btn-sm ec-btn-outline';
        cancelBtn.textContent = t('cancel', 'Cancel');
        cancelBtn.addEventListener('click', () => {
            editBox.remove();
            bubble.classList.remove('d-none');
            actions?.classList.remove('d-none');
        });

        const saveBtn = document.createElement('button');
        saveBtn.type = 'button';
        saveBtn.className = 'btn btn-sm ec-btn-accent';
        saveBtn.textContent = t('send', 'Send');
        saveBtn.addEventListener('click', async () => {
            const newContent = ta.value.trim();
            if (!newContent) return;
            const idx = state.messages.findIndex((m) => Number(m.id) === Number(msg.id));
            if (idx >= 0) {
                state.messages[idx].content = newContent;
                state.messages = state.messages.slice(0, idx + 1);
            }
            await runSseStream(`/api/messages/${msg.id}/edit`, {
                content: newContent,
                mode_key: state.settings.active_mode,
                provider_id: state.selectedProviderId,
                model_name: state.selectedModelName,
            });
        });

        btnRow.append(cancelBtn, saveBtn);
        editBox.append(ta, btnRow);
        wrapper.appendChild(editBox);
        ta.focus();
    }

    async function deleteMessage(msg) {
        if (!msg.id || state.isStreaming) return;
        alertify.confirm(
            t('delete', 'Delete'),
            t('confirm_delete_msg', 'Delete this message?'),
            async () => {
                try {
                    await apiFetch(`/api/messages/${msg.id}`, { method: 'DELETE' });
                    state.messages = state.messages.filter((m) => Number(m.id) !== Number(msg.id));
                    renderMessages();
                } catch (err) {
                    alertify.error(err.message);
                }
            },
            () => {}
        );
    }

    async function regenerateLatest() {
        if (!state.activeConversationId || state.isStreaming) return;
        if (state.messages.length > 0 && state.messages[state.messages.length - 1].role === 'assistant') {
            state.messages.pop();
        }
        await runSseStream(`/api/conversations/${state.activeConversationId}/regenerate`, {
            mode_key: state.settings.active_mode,
            provider_id: state.selectedProviderId,
            model_name: state.selectedModelName,
        });
    }

    async function sendPrompt() {
        if (state.isStreaming) {
            state.abortController?.abort();
            return;
        }
        const content = (el.promptInput?.value || '').trim();
        if (!content) return;

        if (state.guest) {
            const remaining = Number(state.guestQuota?.remaining);
            if (Number.isFinite(remaining) && remaining <= 0) {
                alertify.error(t('guest_limit_reached', 'Daily guest limit reached. Please sign in to continue.'));
                return;
            }
        }

        const attachmentsSnapshot = state.guest ? [] : [...state.pendingAttachments];
        const attachmentIds = attachmentsSnapshot.map((a) => a.id);

        if (el.promptInput) {
            el.promptInput.value = '';
            autoResizeTextarea();
        }
        state.pendingAttachments = [];
        renderAttachmentChips();

        placeComposerInChat();

        const tempUserMsg = {
            id: 0,
            role: 'user',
            content,
            attachments: attachmentsSnapshot,
        };
        state.messages.push(tempUserMsg);

        const payload = {
            conversation_id: state.guest || state.isPrivate ? null : state.activeConversationId,
            content,
            mode_key: state.settings.active_mode,
            provider_id: state.guest ? null : state.selectedProviderId,
            model_name: state.guest ? '' : state.selectedModelName,
            is_private: state.guest || state.isPrivate ? 1 : 0,
            attachment_ids: state.guest ? [] : attachmentIds,
        };
        if (!state.guest && !state.isPrivate) {
            payload.kb_ids = state.selectedKbIds;
        }
        if (state.isPrivate || state.guest) {
            payload.history = state.messages.slice(0, -1).map((m) => ({ role: m.role, content: m.content }));
        }

        await runSseStream('/api/chat/stream', payload, tempUserMsg);
    }

    async function runSseStream(path, payload, tempUserMsgRef = null) {
        state.isStreaming = true;
        state.userScrolledUp = false;
        updateSendButtonState();

        const streamingMsg = {
            id: 0,
            role: 'assistant',
            content: '',
            isStreaming: true,
        };
        state.messages.push(streamingMsg);
        renderMessages();
        scrollToBottom(true);

        const controller = new AbortController();
        state.abortController = controller;
        let streamFrame = 0;

        try {
            const res = await fetch(apiUrl(path), {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': csrfToken,
                },
                body: JSON.stringify(payload),
                signal: controller.signal,
            });

            if (!res.ok) {
                const errJson = await res.json().catch(() => ({}));
                throw new Error(errJson.error || t('error_generic', 'Stream failed'));
            }

            const reader = res.body.getReader();
            const decoder = new TextDecoder('utf-8');
            let buffer = '';
            let renderScheduled = false;

            const scheduleStreamRender = () => {
                if (renderScheduled) return;
                renderScheduled = true;
                streamFrame = requestAnimationFrame(() => {
                    streamFrame = 0;
                    renderScheduled = false;
                    // Stream already finished: keep the authoritative server-rendered HTML.
                    if (!streamingMsg.isStreaming) return;
                    const lastWrapper = el.messagesContainer?.lastElementChild;
                    const body = lastWrapper?.querySelector('.ec-msg-assistant-body');
                    if (body) {
                        body.innerHTML = R.renderStreaming(streamingMsg.content);
                        R.enhanceCodeBlocks(body, t('copy', 'Copy'), t('copied', 'Copied'), t('preview', 'Preview'));
                        scrollToBottom(false);
                    }
                });
            };

            while (true) {
                const { value, done } = await reader.read();
                if (done) break;
                buffer += decoder.decode(value, { stream: true }).replace(/\r\n/g, '\n');

                let idx;
                while ((idx = buffer.indexOf('\n\n')) !== -1) {
                    const block = buffer.slice(0, idx);
                    buffer = buffer.slice(idx + 2);
                    let eventName = 'message';
                    const dataParts = [];
                    for (const line of block.split('\n')) {
                        if (line.startsWith('event:')) {
                            eventName = line.slice(6).trim();
                        } else if (line.startsWith('data:')) {
                            dataParts.push(line.slice(5).trim());
                        }
                    }
                    if (dataParts.length === 0) continue;
                    const parsed = JSON.parse(dataParts.join('\n'));

                    if (eventName === 'meta') {
                        if (parsed.conversation && parsed.conversation.id) {
                            state.activeConversationId = Number(parsed.conversation.id);
                        }
                        if (tempUserMsgRef && parsed.user_message_id) {
                            tempUserMsgRef.id = Number(parsed.user_message_id);
                        }
                        if (typeof parsed.guest_remaining === 'number') {
                            updateGuestQuota(parsed.guest_remaining);
                        }
                    } else if (eventName === 'chunk') {
                        streamingMsg.content += String(parsed.text || '');
                        scheduleStreamRender();
                    } else if (eventName === 'done') {
                        const finalMsg = parsed.message || {};
                        streamingMsg.id = Number(finalMsg.id || 0);
                        streamingMsg.content = finalMsg.content || streamingMsg.content;
                        streamingMsg.rendered_html = finalMsg.rendered_html || '';
                        streamingMsg.model_name = finalMsg.model_name || '';
                        streamingMsg.tokens_used = Number(finalMsg.tokens_used || 0);
                        streamingMsg.duration_ms = Number(finalMsg.duration_ms || 0);
                        streamingMsg.tokens_per_sec = Number(finalMsg.tokens_per_sec || 0);
                        streamingMsg.sources = Array.isArray(finalMsg.sources) ? finalMsg.sources : [];
                        streamingMsg.isStreaming = false;
                        if (typeof parsed.guest_remaining === 'number') {
                            updateGuestQuota(parsed.guest_remaining);
                        }
                    } else if (eventName === 'error') {
                        throw new Error(parsed.message || t('error_generic', 'Provider error'));
                    }
                }
            }
        } catch (err) {
            if (err.name === 'AbortError') {
                streamingMsg.isStreaming = false;
            } else {
                state.messages = state.messages.filter((m) => m !== streamingMsg);
                alertify.error(err.message || t('error_generic', 'Error'));
            }
        } finally {
            if (streamFrame) {
                cancelAnimationFrame(streamFrame);
                streamFrame = 0;
            }
            state.isStreaming = false;
            state.abortController = null;
            streamingMsg.isStreaming = false;
            updateSendButtonState();
            renderMessages();
            requestAnimationFrame(() => R.enhanceCodeBlocks(el.messagesContainer, t('copy', 'Copy'), t('copied', 'Copied'), t('preview', 'Preview')));
            scrollToBottom(false);
            if (!state.isPrivate) {
                refreshConversations(false).catch(() => {});
            }
        }
    }

    function scrollToBottom(force) {
        if (!el.messagesScroll) return;
        if (force || !state.userScrolledUp) {
            el.messagesScroll.scrollTop = el.messagesScroll.scrollHeight;
        }
    }

    function autoResizeTextarea() {
        if (!el.promptInput) return;
        el.promptInput.style.height = 'auto';
        el.promptInput.style.height = `${Math.min(el.promptInput.scrollHeight, 200)}px`;
        updateSendButtonState();
    }

    function updateSendButtonState() {
        if (!el.sendBtn || !el.sendBtnIcon) return;
        const hasText = Boolean((el.promptInput?.value || '').trim());
        el.sendBtn.classList.toggle('is-streaming', state.isStreaming);
        el.sendBtn.classList.toggle('is-ready', !state.isStreaming && hasText);

        if (state.isStreaming) {
            el.sendBtnIcon.className = 'bi bi-stop-fill';
            el.sendBtn.title = t('stop', 'Stop');
        } else if (hasText) {
            el.sendBtnIcon.className = 'bi bi-arrow-up';
            el.sendBtn.title = t('send', 'Send');
        } else {
            el.sendBtnIcon.className = 'bi bi-soundwave';
            el.sendBtn.title = t('send', 'Send');
        }
    }

    // =========================================================================
    // Attachments & Library
    // =========================================================================
    function renderAttachmentChips() {
        if (!el.attachmentChips) return;
        el.attachmentChips.innerHTML = '';
        el.attachmentChips.classList.toggle('d-none', state.pendingAttachments.length === 0);

        state.pendingAttachments.forEach((att) => {
            const chip = document.createElement('span');
            chip.className = 'ec-chip';
            const label = document.createElement('span');
            label.textContent = att.original_name;
            const rm = document.createElement('button');
            rm.type = 'button';
            rm.innerHTML = '<i class="bi bi-x"></i>';
            rm.addEventListener('click', () => {
                state.pendingAttachments = state.pendingAttachments.filter((a) => a.id !== att.id);
                renderAttachmentChips();
            });
            chip.append(label, rm);
            el.attachmentChips.appendChild(chip);
        });
    }

    async function handleFileUpload(file) {
        if (!file) return;
        const fd = new FormData();
        fd.append('file', file);
        if (state.activeConversationId) {
            fd.append('conversation_id', String(state.activeConversationId));
        }
        try {
            const data = await apiFetch('/api/uploads', {
                method: 'POST',
                body: fd,
            });
            state.pendingAttachments.push(data.attachment);
            renderAttachmentChips();
            alertify.success(t('upload_success', 'File attached'));
        } catch (err) {
            alertify.error(err.message);
        }
    }

    // =========================================================================
    // Knowledge base (RAG)
    // =========================================================================
    function openKnowledge() {
        if (!knowledgeModal) return;
        state.knowledge.renaming = false;
        knowledgeModal.show();
        loadKnowledge();
    }

    async function loadKnowledge() {
        if (!el.kbList) return;
        try {
            const data = await apiFetch('/api/knowledge');
            state.knowledge.bases = Array.isArray(data.bases) ? data.bases : [];
            state.knowledge.embeddingReady = Boolean(data.embedding_ready);
            state.knowledge.ocrReady = Boolean(data.ocr_ready);
            state.knowledge.loaded = true;

            const validIds = new Set(state.knowledge.bases.map((b) => Number(b.id)));
            state.selectedKbIds = state.selectedKbIds.filter((id) => validIds.has(Number(id)));

            const exists = state.knowledge.bases.some((b) => Number(b.id) === Number(state.knowledge.activeId));
            if (!exists) {
                state.knowledge.activeId = state.knowledge.bases.length ? Number(state.knowledge.bases[0].id) : null;
            }

            renderKnowledge();
            renderRagMenu();
        } catch (err) {
            alertify.error(err.message);
        }
    }

    function renderKnowledge() {
        if (!el.kbList) return;
        const bases = state.knowledge.bases;
        el.kbList.innerHTML = '';

        if (!bases.length) {
            const empty = document.createElement('div');
            empty.className = 'small text-secondary px-2 py-2';
            empty.textContent = t('no_knowledge_bases', 'No knowledge bases yet');
            el.kbList.appendChild(empty);
        }

        bases.forEach((base) => {
            const row = document.createElement('div');
            row.className = 'ec-kb-item' + (Number(base.id) === Number(state.knowledge.activeId) ? ' is-active' : '');

            const name = document.createElement('span');
            name.className = 'text-truncate';
            name.textContent = base.name;

            const meta = document.createElement('span');
            meta.className = 'small text-secondary';
            meta.textContent = String(Number(base.documents_count || 0));

            if (base.is_external) {
                const pill = document.createElement('span');
                pill.className = 'ec-role-pill';
                pill.textContent = t('external_readonly', 'External');
                row.append(name, meta, pill);
            } else {
                row.append(name, meta);
            }
            row.addEventListener('click', () => {
                state.knowledge.activeId = Number(base.id);
                state.knowledge.docPage = 0;
                state.knowledge.docQuery = '';
                state.knowledge.renaming = false;
                if (el.kbDocSearch) el.kbDocSearch.value = '';
                renderKnowledge();
            });
            el.kbList.appendChild(row);
        });

        const active = bases.find((b) => Number(b.id) === Number(state.knowledge.activeId)) || null;
        if (el.kbTitle) el.kbTitle.textContent = active ? active.name : '—';

        const canWrite = Boolean(active && active.can_write);
        el.kbUploadBtn?.classList.toggle('d-none', !canWrite);
        el.kbDeleteBtn?.classList.toggle('d-none', !canWrite);

        const renaming = Boolean(active && state.knowledge.renaming);
        el.kbTitle?.classList.toggle('d-none', renaming);
        el.kbRenameInput?.classList.toggle('d-none', !renaming);
        el.kbRenameSaveBtn?.classList.toggle('d-none', !renaming);
        el.kbRenameCancelBtn?.classList.toggle('d-none', !renaming);
        el.kbRenameBtn?.classList.toggle('d-none', !canWrite || renaming);
        if (renaming && el.kbRenameInput) {
            el.kbRenameInput.value = String(active.name || '');
        }

        if (el.kbReadyHint) {
            if (active && active.is_external) {
                el.kbReadyHint.textContent = t('external_kb_hint', 'Managed in Qdrant. Uploads are disabled.');
            } else {
                const notes = [];
                if (!state.knowledge.ocrReady) notes.push(t('ocr_missing', 'No OCR provider configured (DeepSeek key required).'));
                if (!state.knowledge.embeddingReady) notes.push(t('embedding_missing', 'No Gemini provider configured; keyword search only.'));
                el.kbReadyHint.textContent = notes.join(' ');
            }
        }

        if (active && !active.is_external) {
            loadKnowledgeDocs(true);
        } else {
            state.knowledge.docs = { items: [], total: 0, offset: 0, limit: 20 };
            renderKnowledgeDocs();
        }
    }

    function statusLabel(status) {
        if (status === 'ready') return t('status_ready', 'Ready');
        if (status === 'queued') return t('status_queued', 'Queued');
        if (status === 'failed') return t('status_failed', 'Failed');
        if (status === 'indexing') return t('indexing', 'Indexing...');
        return t('status_pending', 'Pending');
    }

    async function loadKnowledgeDocs(reset = false, offsetOverride = null) {
        const baseId = state.knowledge.activeId;
        if (!baseId) {
            state.knowledge.docs = { items: [], total: 0, offset: 0, limit: 20 };
            renderKnowledgeDocs();
            return;
        }

        const docs = state.knowledge.docs;
        const limit = docs.limit || 20;
        let offset = reset ? 0 : docs.offset;
        if (offsetOverride !== null) {
            offset = Math.max(0, Number(offsetOverride) || 0);
        }

        try {
            const data = await apiFetch(`/api/knowledge/bases/${baseId}/documents?limit=${limit}&offset=${offset}&q=${encodeURIComponent(state.knowledge.docQuery)}`);
            state.knowledge.docs = {
                items: Array.isArray(data.items) ? data.items : [],
                total: Number(data.total || 0),
                offset,
                limit,
            };
            renderKnowledgeDocs();
        } catch (err) {
            if (el.kbDocsList) {
                el.kbDocsList.innerHTML = `<div class="text-danger small">${R.escapeHtml(err.message)}</div>`;
            }
        }
    }

    function renderKnowledgeDocs() {
        if (!el.kbDocsList) return;
        el.kbDocsList.innerHTML = '';

        const docs = state.knowledge.docs;
        const items = Array.isArray(docs.items) ? docs.items : [];

        if (el.kbDocMeta) {
            const from = items.length ? docs.offset + 1 : 0;
            el.kbDocMeta.textContent = `${from}?${docs.offset + items.length} / ${docs.total}`;
        }
        if (el.kbDocsPrev) el.kbDocsPrev.disabled = docs.offset <= 0;
        if (el.kbDocsNext) el.kbDocsNext.disabled = docs.offset + docs.limit >= docs.total;

        if (!items.length) {
            const active = state.knowledge.bases.find((b) => Number(b.id) === Number(state.knowledge.activeId)) || null;
            const empty = document.createElement('div');
            empty.className = 'small text-secondary px-2 py-2';
            empty.textContent = active && active.is_external
                ? t('external_kb_hint', 'Managed in Qdrant. Uploads are disabled.')
                : (state.knowledge.docQuery ? t('no_results', 'No results') : t('knowledge_empty', 'No documents yet'));
            el.kbDocsList.appendChild(empty);
            return;
        }

        const wrap = document.createElement('div');
        wrap.className = 'ec-table-wrap';
        const table = document.createElement('table');
        table.className = 'ec-table';
        table.innerHTML = `
            <thead><tr>
                <th>${R.escapeHtml(t('name', 'Name'))}</th>
                <th>${R.escapeHtml(t('status', 'Status'))}</th>
                <th>${R.escapeHtml(t('page', 'Page'))}</th>
                <th>${R.escapeHtml(t('chunks', 'Chunks'))}</th>
                <th></th>
            </tr></thead>
        `;

        const tbody = document.createElement('tbody');
        items.forEach((doc) => {
            const tr = document.createElement('tr');

            const nameTd = document.createElement('td');
            nameTd.className = 'ec-table-main';
            nameTd.title = String(doc.original_name || '');
            nameTd.textContent = String(doc.original_name || 'document');
            nameTd.dataset.label = t('name', 'Name');

            const statusTd = document.createElement('td');
            const badge = document.createElement('span');
            badge.className = 'ec-role-pill';
            badge.textContent = statusLabel(doc.status);
            statusTd.appendChild(badge);
            statusTd.dataset.label = t('status', 'Status');

            const pagesTd = document.createElement('td');
            pagesTd.textContent = String(Number(doc.pages || 0));
            pagesTd.dataset.label = t('page', 'Page');

            const chunksTd = document.createElement('td');
            chunksTd.textContent = String(Number(doc.chunks_count || 0));
            chunksTd.dataset.label = t('chunks', 'Chunks');

            const actionsTd = document.createElement('td');
            const actions = document.createElement('div');
            actions.className = 'ec-table-actions';

            const previewBtn = document.createElement('button');
            previewBtn.type = 'button';
            previewBtn.className = 'ec-icon-btn';
            previewBtn.title = t('view_content', 'View content');
            previewBtn.innerHTML = '<i class="bi bi-eye"></i>';
            previewBtn.addEventListener('click', () => openKbPreview(doc));

            const openBtn = document.createElement('button');
            openBtn.type = 'button';
            openBtn.className = 'ec-icon-btn';
            openBtn.title = t('sources', 'Open');
            openBtn.innerHTML = '<i class="bi bi-box-arrow-up-right"></i>';
            openBtn.addEventListener('click', () => {
                window.open(apiUrl(`/api/knowledge/documents/${doc.id}/file`), '_blank', 'noopener');
            });

            const reindexBtn = document.createElement('button');
            reindexBtn.type = 'button';
            reindexBtn.className = 'ec-icon-btn';
            reindexBtn.title = t('reindex', 'Reindex');
            reindexBtn.innerHTML = '<i class="bi bi-arrow-repeat"></i>';
            reindexBtn.addEventListener('click', () => reindexDocument(doc.id));

            const delBtn = document.createElement('button');
            delBtn.type = 'button';
            delBtn.className = 'ec-icon-btn';
            delBtn.title = t('delete', 'Delete');
            delBtn.innerHTML = '<i class="bi bi-trash3"></i>';
            delBtn.addEventListener('click', () => deleteKnowledgeDocument(doc.id));

            actions.append(previewBtn, openBtn, reindexBtn, delBtn);
            actionsTd.appendChild(actions);
            actionsTd.dataset.label = '';

            tr.append(nameTd, statusTd, pagesTd, chunksTd, actionsTd);
            tbody.appendChild(tr);
        });

        table.appendChild(tbody);
        wrap.appendChild(table);
        el.kbDocsList.appendChild(wrap);
    }

    function openKbPreview(doc) {
        if (!kbPreviewModal) return;
        state.knowledge.preview = {
            docId: Number(doc.id),
            offset: 0,
            limit: 10,
            q: '',
            total: Number(doc.chunks_count || 0),
            title: String(doc.original_name || ''),
        };
        if (el.kbPreviewTitle) el.kbPreviewTitle.textContent = String(doc.original_name || '');
        if (el.kbPreviewMeta) {
            el.kbPreviewMeta.textContent = `${statusLabel(doc.status)} · ${Number(doc.pages || 0)} ${t('page', 'Page')} · ${Number(doc.chunks_count || 0)} ${t('chunks', 'Chunks')}` + (doc.error ? ` · ${doc.error}` : '');
        }
        if (el.kbPreviewSearch) el.kbPreviewSearch.value = '';
        kbPreviewModal.show();
        loadKbPreview();
    }

    async function loadKbPreview() {
        const s = state.knowledge.preview;
        if (!s.docId || !el.kbPreviewList) return;
        el.kbPreviewList.innerHTML = '<div class="small text-secondary">...</div>';
        try {
            const data = await apiFetch(`/api/knowledge/documents/${s.docId}/preview?offset=${s.offset}&limit=${s.limit}&q=${encodeURIComponent(s.q)}`);
            s.total = Number(data.total || 0);

            if (el.kbPreviewCount) {
                el.kbPreviewCount.textContent = `${s.total} ${t('chunks', 'Chunks')}`;
            }
            if (el.kbPreviewPrev) el.kbPreviewPrev.disabled = s.offset <= 0;
            if (el.kbPreviewNext) el.kbPreviewNext.disabled = s.offset + s.limit >= s.total;

            el.kbPreviewList.innerHTML = '';
            const chunks = Array.isArray(data.chunks) ? data.chunks : [];
            if (!chunks.length) {
                const empty = document.createElement('div');
                empty.className = 'small text-secondary px-2 py-2';
                empty.textContent = t('no_results', 'No results');
                el.kbPreviewList.appendChild(empty);
                return;
            }

            chunks.forEach((chunk) => {
                const card = document.createElement('div');
                card.className = 'ec-provider-card mb-2';
                const head = document.createElement('div');
                head.className = 'small text-secondary mb-1';
                head.textContent = `#${Number(chunk.chunk_index || 0) + 1} · ${t('page', 'Page')} ${Number(chunk.page || 0)} · ${Number(chunk.tokens || 0)} tok`;
                const body = document.createElement('div');
                body.className = 'ec-ref-snippet';
                body.style.webkitLineClamp = 'unset';
                body.style.display = 'block';
                body.textContent = String(chunk.content || '');
                card.append(head, body);
                el.kbPreviewList.appendChild(card);
            });
        } catch (err) {
            el.kbPreviewList.innerHTML = `<div class="text-danger small">${R.escapeHtml(err.message)}</div>`;
        }
    }

    let kbPollTimer = null;
    let kbPollTicks = 0;

    function startKnowledgePolling() {
        if (kbPollTimer) return;
        kbPollTicks = 0;

        kbPollTimer = setInterval(async () => {
            const baseId = state.knowledge.activeId;
            if (!baseId) {
                clearInterval(kbPollTimer);
                kbPollTimer = null;
                return;
            }

            kbPollTicks += 1;
            if (kbPollTicks > 75) {
                clearInterval(kbPollTimer);
                kbPollTimer = null;
                loadKnowledge();
                return;
            }

            await loadKnowledgeDocs(false, state.knowledge.docs.offset);

            const busy = state.knowledge.docs.items.some((doc) => doc.status === 'queued' || doc.status === 'indexing');
            if (!busy) {
                clearInterval(kbPollTimer);
                kbPollTimer = null;
                loadKnowledge();
            }
        }, 4000);
    }

    async function reindexDocument(id) {
        try {
            await apiFetch(`/api/knowledge/documents/${id}/index`, { method: 'POST' });
            alertify.success(t('status_queued', 'Queued'));
            await loadKnowledgeDocs(false, state.knowledge.docs.offset);
            startKnowledgePolling();
        } catch (err) {
            alertify.error(err.message);
        }
    }

    function deleteKnowledgeDocument(id) {
        alertify.confirm(
            t('delete', 'Delete'),
            t('confirm_delete_kb', 'Delete this document?'),
            async () => {
                try {
                    await apiFetch(`/api/knowledge/documents/${id}`, { method: 'DELETE' });
                    await loadKnowledge();
                } catch (err) {
                    alertify.error(err.message);
                }
            },
            () => {}
        );
    }

    async function loadKnowledgeSettings() {
        if (!el.ragEmbedProvider) return;
        try {
            const data = await apiFetch('/api/knowledge/settings');
            const s = data.settings || {};
            state.knowledge.ragProviders = Array.isArray(s.providers) ? s.providers : [];

            if (el.ragEnabledInput) el.ragEnabledInput.checked = Boolean(s.rag_enabled);
            if (el.ragStrictInput) el.ragStrictInput.checked = Boolean(s.rag_strict);
            if (el.ragEmbedModel) el.ragEmbedModel.value = s.embedding_model || '';
            if (el.ragEmbedDim) el.ragEmbedDim.value = String(s.embedding_dim ?? 0);
            if (el.ragOcrModel) el.ragOcrModel.value = s.ocr_model || '';
            if (el.ragOcrPurpose) el.ragOcrPurpose.value = s.ocr_purpose || 'text_recognition';
            if (el.ragTopK) el.ragTopK.value = String(s.top_k || 6);
            if (el.ragMaxContext) el.ragMaxContext.value = String(s.max_context_tokens || 3000);
            if (el.ragMaxPages) el.ragMaxPages.value = String(s.max_pages || 200);
            if (el.ragOcrStrategy) el.ragOcrStrategy.textContent = s.ocr_strategy || '';

            const providers = Array.isArray(s.providers) ? s.providers : [];
            fillProviderSelect(
                el.ragEmbedProvider,
                providers.filter((p) => (p.capabilities || []).includes('embedding')),
                s.embedding_provider_id
            );
            fillProviderSelect(
                el.ragOcrProvider,
                providers.filter((p) => (p.capabilities || []).includes('ocr')),
                s.ocr_provider_id
            );
            renderQdrantSettings(s.qdrant || {});
        } catch {
            // Admin settings are optional for non-admin users.
        }
    }

    function renderQdrantSettings(q) {
        if (!el.qdrantUrl) return;
        if (el.qdrantEnabled) el.qdrantEnabled.checked = Boolean(q.enabled);
        if (el.qdrantUrl) el.qdrantUrl.value = q.url || '';
        if (el.qdrantTimeout) el.qdrantTimeout.value = String(q.timeout || 60);
        if (el.qdrantCollection) el.qdrantCollection.value = q.collection || '';
        if (el.qdrantEmbedUrl) el.qdrantEmbedUrl.value = q.embed_url || '';
        if (el.qdrantEmbedModel) el.qdrantEmbedModel.value = q.embed_model || '';
        if (el.qdrantEmbedDim) el.qdrantEmbedDim.value = String(q.embed_dim || 0);
        if (el.qdrantEmbedBatch) el.qdrantEmbedBatch.value = String(q.embed_batch || 16);
        if (el.qdrantTextIndex) el.qdrantTextIndex.checked = Boolean(q.text_index);
        if (el.qdrantApiKey) {
            el.qdrantApiKey.value = '';
            el.qdrantApiKey.placeholder = q.has_api_key
                ? '••••••••'
                : t('qdrant_key_keep', 'Leave blank to keep the saved key');
        }
        if (el.qdrantEmbedApiKey) {
            el.qdrantEmbedApiKey.value = '';
            el.qdrantEmbedApiKey.placeholder = q.has_embed_api_key
                ? '••••••••'
                : t('qdrant_key_keep', 'Leave blank to keep the saved key');
        }
    }

    function fillProviderSelect(select, providers, selectedId) {
        if (!select) return;
        select.innerHTML = '';
        const none = document.createElement('option');
        none.value = '0';
        none.textContent = '—';
        select.appendChild(none);

        providers.forEach((p) => {
            const opt = document.createElement('option');
            opt.value = String(p.id);
            let label = String(p.name || 'Provider');
            if (p.driver) label += ' · ' + p.driver;
            if (!p.has_key) {
                label += t('provider_no_key', ' (no key)');
                opt.disabled = true;
            }
            opt.textContent = label;
            if (Number(p.id) === Number(selectedId)) opt.selected = true;
            select.appendChild(opt);
        });
    }

    async function saveKnowledgeSettings() {
        try {
            await apiFetch('/api/knowledge/settings', {
                method: 'PUT',
                body: JSON.stringify({
                    rag_enabled: Boolean(el.ragEnabledInput?.checked),
                    rag_strict: Boolean(el.ragStrictInput?.checked),
                    embedding_provider_id: Number(el.ragEmbedProvider?.value || 0),
                    embedding_model: (el.ragEmbedModel?.value || '').trim(),
                    embedding_dim: Number(el.ragEmbedDim?.value || 0),
                    ocr_provider_id: Number(el.ragOcrProvider?.value || 0),
                    ocr_model: (el.ragOcrModel?.value || '').trim(),
                    ocr_purpose: el.ragOcrPurpose?.value || 'text_recognition',
                    top_k: Number(el.ragTopK?.value || 6),
                    max_context_tokens: Number(el.ragMaxContext?.value || 3000),
                    max_pages: Number(el.ragMaxPages?.value || 200),
                }),
            });
            alertify.success(t('saved_success', 'Saved'));
            await loadKnowledgeSettings();
        } catch (err) {
            alertify.error(err.message);
        }
    }

    function qdrantPayload(silent = false) {
        return {
            enabled: Boolean(el.qdrantEnabled?.checked),
            url: (el.qdrantUrl?.value || '').trim(),
            api_key: (el.qdrantApiKey?.value || '').trim(),
            timeout: Number(el.qdrantTimeout?.value || 60),
            collection: (el.qdrantCollection?.value || '').trim(),
            embed_url: (el.qdrantEmbedUrl?.value || '').trim(),
            embed_model: (el.qdrantEmbedModel?.value || '').trim(),
            embed_dim: Number(el.qdrantEmbedDim?.value || 0),
            embed_batch: Number(el.qdrantEmbedBatch?.value || 16),
            embed_api_key: (el.qdrantEmbedApiKey?.value || '').trim(),
            text_index: Boolean(el.qdrantTextIndex?.checked),
            silent,
        };
    }

    async function saveQdrantSettings(silent = false) {
        const data = await apiFetch('/api/knowledge/qdrant', {
            method: 'PUT',
            body: JSON.stringify(qdrantPayload(silent)),
        });

        if (data.qdrant) {
            renderQdrantSettings(data.qdrant);
        }
        if (!silent) {
            alertify.success(t('qdrant_saved', 'Qdrant settings saved.'));
            await loadKnowledge();
        }

        return data;
    }

    async function testQdrantConnection() {
        if (!el.qdrantStatus) return;
        el.qdrantStatus.textContent = '...';
        try {
            await saveQdrantSettings(true);
            const data = await apiFetch('/api/knowledge/qdrant/test', { method: 'POST' });
            const collection = data.collection || {};
            const template = t('qdrant_test_ok', 'Connected: {size} dims · {points} points');
            el.qdrantStatus.textContent = template
                .replace('{size}', String(collection.size || 0))
                .replace('{points}', String(collection.points_count || 0));
            el.qdrantStatus.classList.remove('text-danger');
            el.qdrantStatus.classList.add('text-success');
            alertify.success(t('qdrant_saved', 'Qdrant settings saved.'));
            await loadKnowledge();
        } catch (err) {
            el.qdrantStatus.textContent = err.message;
            el.qdrantStatus.classList.remove('text-success');
            el.qdrantStatus.classList.add('text-danger');
            alertify.error(err.message);
        }
    }

    async function loadQdrantCollections() {
        if (!el.qdrantCollectionsList) return;
        try {
            const data = await apiFetch('/api/knowledge/qdrant/collections');
            el.qdrantCollectionsList.innerHTML = '';
            (data.collections || []).forEach((name) => {
                const opt = document.createElement('option');
                opt.value = String(name);
                el.qdrantCollectionsList.appendChild(opt);
            });
            if (el.qdrantStatus) {
                el.qdrantStatus.textContent = `${(data.collections || []).length}`;
            }
        } catch (err) {
            alertify.error(err.message);
        }
    }

    function renderRagMenu() {
        if (!el.ragOptionsList) return;
        el.ragOptionsList.innerHTML = '';

        if (!state.knowledge.bases.length) {
            const empty = document.createElement('div');
            empty.className = 'ec-rag-empty';
            empty.textContent = t('no_knowledge_bases', 'No knowledge bases yet');
            el.ragOptionsList.appendChild(empty);
            updateRagCount();
            return;
        }

        state.knowledge.bases.forEach((base) => {
            const label = document.createElement('label');
            label.className = 'ec-rag-option';

            const cb = document.createElement('input');
            cb.type = 'checkbox';
            cb.className = 'form-check-input';
            cb.value = String(base.id);
            cb.checked = state.selectedKbIds.includes(Number(base.id));
            cb.addEventListener('change', () => {
                const id = Number(base.id);
                if (cb.checked) {
                    if (!state.selectedKbIds.includes(id)) state.selectedKbIds.push(id);
                } else {
                    state.selectedKbIds = state.selectedKbIds.filter((x) => x !== id);
                }
                updateRagCount();
            });

            const text = document.createElement('span');
            text.className = 'text-truncate';
            text.textContent = base.name + (base.is_shared ? ' •' : '') + (base.is_external ? ' — Qdrant' : '');

            label.append(cb, text);
            el.ragOptionsList.appendChild(label);
        });

        updateRagCount();
    }

    function updateRagCount() {
        const count = state.selectedKbIds.length;
        if (el.ragCount) {
            el.ragCount.textContent = String(count);
            el.ragCount.classList.toggle('d-none', count === 0);
        }
        el.ragToggleBtn?.classList.toggle('text-accent', count > 0);
    }

    // =========================================================================
    // Announcements
    // =========================================================================
    function updateAnnouncementBadge() {
        const count = Number(state.announcements.unread || 0);
        const items = Array.isArray(state.announcements.items) ? state.announcements.items.length : 0;
        const history = Array.isArray(state.announcements.history) ? state.announcements.history.length : 0;
        el.announcementBellBtn?.classList.toggle('d-none', items + history === 0);

        if (!el.announcementBadge) return;
        el.announcementBadge.textContent = String(count);
        el.announcementBadge.classList.toggle('d-none', count <= 0);
    }

    function announcementNode(item) {
        const type = ['info', 'success', 'warning'].includes(String(item.type)) ? String(item.type) : 'info';
        const wrap = document.createElement('div');
        wrap.className = `ec-announcement ec-announcement-${type}`;

        const badge = document.createElement('span');
        badge.className = 'ec-announcement-type';
        badge.textContent = t(`type_${type}`, type);

        const title = document.createElement('h4');
        title.textContent = String(item.title || '');

        const body = document.createElement('p');
        body.textContent = String(item.body || '');

        wrap.append(badge, title, body);
        return wrap;
    }

    async function markAnnouncementViewed(id) {
        try {
            await apiFetch(`/api/announcements/${id}/view`, { method: 'POST' });
        } catch {
            // ignore
        }

        state.announcements.items = state.announcements.items.filter((item) => Number(item.id) !== Number(id));
        state.announcements.unread = Math.max(0, Number(state.announcements.unread || 0) - 1);
        updateAnnouncementBadge();
    }

    function showAnnouncements(items, single = false) {
        if (!announcementModal || !el.announcementModalBody) return;

        if (el.announcementModalTitle) {
            el.announcementModalTitle.textContent = t('notifications', 'Notifications');
        }
        if (el.announcementModalSubtitle) {
            el.announcementModalSubtitle.textContent = single ? t('new_announcement', 'New announcement') : '';
        }

        el.announcementModalBody.innerHTML = '';
        const list = Array.isArray(items) ? items : [];

        state.announcements.pending = list.map((item) => Number(item.id)).filter((id) => id > 0);
        state.announcements.locked = single && list.length > 0 && !Number(list[0].dismissible ?? 1);
        el.announcementModalClose?.classList.toggle('d-none', state.announcements.locked);

        if (!list.length) {
            const empty = document.createElement('div');
            empty.className = 'small text-secondary';
            empty.textContent = t('no_results', 'No results');
            el.announcementModalBody.appendChild(empty);
        } else {
            list.forEach((item) => {
                el.announcementModalBody.appendChild(announcementNode(item));
            });
        }

        announcementModal.show();
    }

    async function flushAnnouncementViews() {
        const pending = Array.isArray(state.announcements.pending) ? state.announcements.pending : [];
        state.announcements.pending = [];
        for (const id of pending) {
            await markAnnouncementViewed(id);
        }
    }

    async function loadAnnouncements(autoShow = false) {
        if (!el.announcementBellBtn) return;

        try {
            const data = await apiFetch('/api/announcements');
            state.announcements.items = Array.isArray(data.items) ? data.items : [];
            state.announcements.history = Array.isArray(data.history) ? data.history : [];
            state.announcements.unread = Number(data.unread || 0);
            updateAnnouncementBadge();

            if (autoShow && state.announcements.unread > 0 && !state.announcements.shown) {
                state.announcements.shown = true;
                const first = state.announcements.items[0];
                if (first) {
                    showAnnouncements([first], true);
                }
            }
        } catch {
            // ignore
        }
    }

    async function openAnnouncements() {
        await loadAnnouncements(false);
        showAnnouncements(state.announcements.history, false);
    }

    // -------------------------------------------------------------------------
    // Admin announcements
    // -------------------------------------------------------------------------
    function announcementStatus(item) {
        if (!Number(item.is_active)) return 'inactive';
        const now = Date.now();
        const starts = item.starts_at ? Date.parse(String(item.starts_at).replace(' ', 'T')) : null;
        const ends = item.ends_at ? Date.parse(String(item.ends_at).replace(' ', 'T')) : null;
        if (starts !== null && starts > now) return 'scheduled';
        if (ends !== null && ends < now) return 'expired';
        return 'active';
    }

    function resetAnnouncementForm() {
        if (el.adminAnnouncementId) el.adminAnnouncementId.value = '';
        if (el.adminAnnouncementTitle) el.adminAnnouncementTitle.value = '';
        if (el.adminAnnouncementBody) el.adminAnnouncementBody.value = '';
        if (el.adminAnnouncementType) el.adminAnnouncementType.value = 'info';
        if (el.adminAnnouncementAudience) el.adminAnnouncementAudience.value = 'all';
        if (el.adminAnnouncementDismissible) el.adminAnnouncementDismissible.checked = true;
        if (el.adminAnnouncementStarts) el.adminAnnouncementStarts.value = '';
        if (el.adminAnnouncementEnds) el.adminAnnouncementEnds.value = '';
        if (el.adminAnnouncementActive) el.adminAnnouncementActive.checked = true;
        if (el.adminSaveAnnouncementBtn) {
            el.adminSaveAnnouncementBtn.textContent = t('create_announcement', 'Create announcement');
        }
    }

    function editAnnouncement(item) {
        if (!item) return;
        if (el.adminAnnouncementId) el.adminAnnouncementId.value = String(item.id ?? '');
        if (el.adminAnnouncementTitle) el.adminAnnouncementTitle.value = String(item.title || '');
        if (el.adminAnnouncementBody) el.adminAnnouncementBody.value = String(item.body || '');
        if (el.adminAnnouncementType) el.adminAnnouncementType.value = String(item.type || 'info');
        if (el.adminAnnouncementAudience) el.adminAnnouncementAudience.value = String(item.audience || 'all');
        if (el.adminAnnouncementDismissible) el.adminAnnouncementDismissible.checked = Boolean(Number(item.dismissible));
        if (el.adminAnnouncementStarts) el.adminAnnouncementStarts.value = item.starts_at ? String(item.starts_at).replace(' ', 'T').slice(0, 16) : '';
        if (el.adminAnnouncementEnds) el.adminAnnouncementEnds.value = item.ends_at ? String(item.ends_at).replace(' ', 'T').slice(0, 16) : '';
        if (el.adminAnnouncementActive) el.adminAnnouncementActive.checked = Boolean(Number(item.is_active));
        if (el.adminSaveAnnouncementBtn) {
            el.adminSaveAnnouncementBtn.textContent = t('save', 'Save');
        }
        el.adminAnnouncementTitle?.focus();
    }

    function renderAdminAnnouncements(items) {
        if (!el.adminAnnouncementsList) return;
        el.adminAnnouncementsList.innerHTML = '';

        if (!Array.isArray(items) || items.length === 0) {
            const empty = document.createElement('div');
            empty.className = 'small text-secondary';
            empty.textContent = t('no_announcements', 'No announcements yet.');
            el.adminAnnouncementsList.appendChild(empty);
            return;
        }

        items.forEach((item) => {
            const status = announcementStatus(item);
            const row = document.createElement('div');
            row.className = 'ec-announcement-admin d-flex align-items-start justify-content-between gap-2 py-2';

            const info = document.createElement('div');
            info.className = 'flex-grow-1';
            const title = document.createElement('div');
            title.className = 'fw-semibold small';
            title.textContent = String(item.title || '');
            const meta = document.createElement('div');
            meta.className = 'small text-secondary';
            const audienceKey = `audience_${String(item.audience || 'all')}`;
            meta.textContent = `${t(`announcement_status_${status}`, status)} · ${t(audienceKey, item.audience || 'all')}`;
            const excerpt = document.createElement('div');
            excerpt.className = 'small text-secondary text-truncate';
            excerpt.textContent = String(item.body || '');
            info.append(title, meta, excerpt);

            const actions = document.createElement('div');
            actions.className = 'd-flex gap-1 flex-shrink-0 ec-announcement-actions';

            const editBtn = document.createElement('button');
            editBtn.type = 'button';
            editBtn.className = 'btn btn-sm ec-btn-outline';
            editBtn.innerHTML = '<i class="bi bi-pencil"></i>';
            editBtn.title = t('edit_announcement', 'Edit');
            editBtn.addEventListener('click', () => editAnnouncement(item));

            const delBtn = document.createElement('button');
            delBtn.type = 'button';
            delBtn.className = 'btn btn-sm ec-btn-outline text-danger';
            delBtn.innerHTML = '<i class="bi bi-trash"></i>';
            delBtn.title = t('delete_announcement', 'Delete');
            delBtn.addEventListener('click', () => {
                alertify.confirm(
                    t('delete', 'Delete'),
                    t('confirm_delete_announcement', 'Delete this announcement?'),
                    async () => {
                        delBtn.disabled = true;
                        try {
                            await apiFetch(`/api/admin/announcements/${Number(item.id)}`, { method: 'DELETE' });
                            alertify.success(t('deleted_success', 'Deleted'));
                            await loadAdminAnnouncements();
                            await loadAnnouncements(false);
                        } catch (err) {
                            alertify.error(err.message);
                        } finally {
                            delBtn.disabled = false;
                        }
                    },
                    () => {}
                );
            });

            actions.append(editBtn, delBtn);
            row.append(info, actions);
            el.adminAnnouncementsList.appendChild(row);
        });
    }

    async function loadAdminAnnouncements() {
        if (!el.adminAnnouncementsList) return;
        try {
            const data = await apiFetch('/api/admin/announcements');
            renderAdminAnnouncements(Array.isArray(data.items) ? data.items : []);
        } catch (err) {
            el.adminAnnouncementsList.innerHTML = `<div class="text-danger small">${R.escapeHtml(err.message)}</div>`;
        }
    }

    async function saveAnnouncement() {
        const id = Number(el.adminAnnouncementId?.value || 0);
        const payload = {
            title: (el.adminAnnouncementTitle?.value || '').trim(),
            body: (el.adminAnnouncementBody?.value || '').trim(),
            type: el.adminAnnouncementType?.value || 'info',
            audience: el.adminAnnouncementAudience?.value || 'all',
            dismissible: Boolean(el.adminAnnouncementDismissible?.checked),
            is_active: Boolean(el.adminAnnouncementActive?.checked),
            starts_at: el.adminAnnouncementStarts?.value || '',
            ends_at: el.adminAnnouncementEnds?.value || '',
        };

        if (payload.title === '' || payload.body === '') {
            alertify.error(t('announcement_required', 'Title and message are required.'));
            return;
        }

        try {
            await apiFetch(id > 0 ? `/api/admin/announcements/${id}` : '/api/admin/announcements', {
                method: id > 0 ? 'PUT' : 'POST',
                body: JSON.stringify(payload),
            });
            alertify.success(t('saved_success', 'Saved'));
            resetAnnouncementForm();
            await loadAdminAnnouncements();
        } catch (err) {
            alertify.error(err.message);
        }
    }

    async function openLibrary() {
        if (!libraryModal || !el.libraryListBody) return;
        state.library.offset = 0;
        state.library.q = '';
        if (el.librarySearchInput) el.librarySearchInput.value = '';
        libraryModal.show();
        loadLibrary();
    }

    async function loadLibrary() {
        if (!el.libraryListBody) return;
        el.libraryListBody.innerHTML = '<div class="text-secondary small">...</div>';

        const limit = state.library.limit;
        const offset = state.library.offset;
        const q = state.library.q;

        try {
            const data = await apiFetch(`/api/library?limit=${limit}&offset=${offset}&q=${encodeURIComponent(q)}`);
            const items = Array.isArray(data.items) ? data.items : [];
            state.library.total = Number(data.total || 0);

            if (el.libraryMeta) {
                const from = items.length ? offset + 1 : 0;
                el.libraryMeta.textContent = `${from}–${offset + items.length} / ${state.library.total}`;
            }
            if (el.libraryPrev) el.libraryPrev.disabled = offset <= 0;
            if (el.libraryNext) el.libraryNext.disabled = offset + limit >= state.library.total;

            el.libraryListBody.innerHTML = '';
            if (!items.length) {
                el.libraryListBody.innerHTML = `<div class="text-secondary small py-3">${R.escapeHtml(t('library_empty', 'No uploaded files yet.'))}</div>`;
                return;
            }

            const wrap = document.createElement('div');
            wrap.className = 'ec-table-wrap';
            const table = document.createElement('table');
            table.className = 'ec-table';
            table.innerHTML = `
                <thead><tr>
                    <th>${R.escapeHtml(t('name', 'Name'))}</th>
                    <th>${R.escapeHtml(t('type', 'Type'))}</th>
                    <th>${R.escapeHtml(t('size', 'Size'))}</th>
                    <th>${R.escapeHtml(t('created', 'Created'))}</th>
                    <th></th>
                </tr></thead>
            `;

            const tbody = document.createElement('tbody');
            items.forEach((item) => {
                const tr = document.createElement('tr');
                const kb = Math.max(1, Math.round(Number(item.size_bytes || 0) / 1024));

                const nameTd = document.createElement('td');
                nameTd.className = 'ec-table-main';
                nameTd.title = String(item.original_name || '');
                nameTd.textContent = String(item.original_name || '');
                nameTd.dataset.label = t('name', 'Name');

                const typeTd = document.createElement('td');
                typeTd.className = 'ec-table-muted';
                typeTd.textContent = String(item.mime_type || '');
                typeTd.dataset.label = t('type', 'Type');

                const sizeTd = document.createElement('td');
                sizeTd.textContent = `${kb} KB`;
                sizeTd.dataset.label = t('size', 'Size');

                const dateTd = document.createElement('td');
                dateTd.className = 'ec-table-muted';
                dateTd.textContent = String(item.created_at || '');
                dateTd.dataset.label = t('created', 'Created');

                const actionsTd = document.createElement('td');
                const actions = document.createElement('div');
                actions.className = 'ec-table-actions';

                const dl = document.createElement('a');
                dl.className = 'ec-icon-btn';
                dl.href = apiUrl(`/api/uploads/${item.id}`);
                dl.target = '_blank';
                dl.rel = 'noopener noreferrer';
                dl.title = t('download', 'Download');
                dl.innerHTML = '<i class="bi bi-download"></i>';

                const del = document.createElement('button');
                del.type = 'button';
                del.className = 'ec-icon-btn';
                del.title = t('delete', 'Delete');
                del.innerHTML = '<i class="bi bi-trash3"></i>';
                del.addEventListener('click', () => {
                    alertify.confirm(
                        t('delete', 'Delete'),
                        t('confirm_delete_file', 'Delete this file?'),
                        async () => {
                            try {
                                await apiFetch(`/api/uploads/${item.id}`, { method: 'DELETE' });
                                await loadLibrary();
                                alertify.success(t('deleted_success', 'Deleted'));
                            } catch (err) {
                                alertify.error(err.message);
                            }
                        },
                        () => {}
                    );
                });

                actions.append(dl, del);
                actionsTd.appendChild(actions);
                tr.append(nameTd, typeTd, sizeTd, dateTd, actionsTd);
                tbody.appendChild(tr);
            });

            table.appendChild(tbody);
            wrap.appendChild(table);
            el.libraryListBody.appendChild(wrap);
        } catch (err) {
            el.libraryListBody.innerHTML = `<div class="text-danger small">${R.escapeHtml(err.message)}</div>`;
        }
    }

    // =========================================================================
    // Settings Modal & Admin Providers/Modes
    // =========================================================================
    const SETTINGS_SECTION_ALIASES = {
        appearance: 'appearance',
        interface: 'appearance',
        account: 'account',
        ai: 'ai',
        providers: 'ai',
        modes: 'ai',
        embeddings_ocr: 'ai',
        access: 'access',
        users: 'access',
        api: 'access',
        system: 'system',
        platform: 'system',
        statistics: 'system',
    };

    function normalizeSettingsSection(tabKey) {
        return SETTINGS_SECTION_ALIASES[tabKey] || 'appearance';
    }

    function switchSettingsTab(tabKey) {
        const section = normalizeSettingsSection(tabKey);
        el.settingsTabs?.querySelectorAll('.ec-settings-tab').forEach((btn) => {
            btn.classList.toggle('is-active', btn.dataset.settingsTab === section);
        });
        document.querySelectorAll('.ec-settings-pane').forEach((pane) => {
            pane.classList.toggle('d-none', pane.dataset.settingsPane !== section);
        });
        if (el.settingsPaneTitle) {
            const titleKey = `${section}_section`;
            el.settingsPaneTitle.textContent = t(titleKey, section);
            el.settingsPaneTitle.setAttribute('data-i18n', titleKey);
        }

        const isAdmin = state.user?.role === 'admin';

        if (section === 'account') {
            loadUserStats();
        }
        if (section === 'appearance' && isAdmin) {
            loadAdminConfig();
        }
        if (section === 'ai' && isAdmin) {
            loadKnowledgeSettings();
            if (!state.adminConfigLoaded) loadAdminConfig();
        }
        if (section === 'access' && isAdmin) {
            loadAdminUsers(true);
            if (!state.adminConfigLoaded) loadAdminConfig();
        }
        if (section === 'system' && isAdmin) {
            loadStats();
            loadAdminAnnouncements();
            if (!state.adminConfigLoaded) loadAdminConfig();
        }
    }

    function statCardHtml(label, val) {
        return `
            <div class="col-6 col-md-4">
                <div class="ec-provider-card h-100">
                    <div class="ec-setting-desc">${R.escapeHtml(label)}</div>
                    <div class="fs-5 fw-semibold mt-1">${R.escapeHtml(String(val))}</div>
                </div>
            </div>
        `;
    }

    function statsFmtBytes(bytes) {
        const n = Number(bytes || 0);
        if (n >= 1073741824) return `${(n / 1073741824).toFixed(1)} GB`;
        if (n >= 1048576) return `${(n / 1048576).toFixed(1)} MB`;
        if (n >= 1024) return `${Math.round(n / 1024)} KB`;
        return `${n} B`;
    }

    function userStatsHtml(u) {
        const kb = Math.round(Number(u.files_bytes || 0) / 1024);
        const dailyLimit = Number(u.daily_token_limit || 0);
        const dailyCard = dailyLimit > 0
            ? statCardHtml(t('daily_usage', 'Daily token usage'), `${Number(u.usage_today || 0)} / ${dailyLimit}`)
            : '';
        let html = `
            <div class="row g-2 mb-3">
                ${statCardHtml(t('stat_conversations', 'Conversations'), u.conversations || 0)}
                ${statCardHtml(t('stat_messages', 'Messages'), u.messages || 0)}
                ${statCardHtml(t('stat_tokens', 'Total Tokens'), u.total_tokens || 0)}
                ${statCardHtml(t('stat_avg_speed', 'Avg Speed'), `${u.avg_tokens_per_sec || 0} ${t('tokens_per_sec', 'tok/s')}`)}
                ${statCardHtml(t('stat_files', 'Uploaded Files'), `${u.files_count || 0} (${kb} KB)`)}
                ${dailyCard}
            </div>
        `;

        if (Array.isArray(u.models) && u.models.length > 0) {
            html += `<div class="ec-provider-card mb-3"><div class="fw-semibold small mb-2">${R.escapeHtml(t('stat_models_usage', 'Top Models'))}</div>`;
            u.models.forEach((m) => {
                html += `<div class="d-flex justify-content-between small py-1 border-bottom border-secondary-subtle">
                    <span>${R.escapeHtml(m.model_name)}</span>
                    <span class="text-secondary">${Number(m.cnt)} · ${Number(m.tokens)} ${R.escapeHtml(t('tokens_label', 'tokens'))}</span>
                </div>`;
            });
            html += `</div>`;
        }

        const uRag = u.rag || {};
        html += `
            <div class="fw-semibold small mb-1 mt-3">${R.escapeHtml(t('rag_stats', 'Knowledge & RAG'))}</div>
            <div class="row g-2 mb-3">
                ${statCardHtml(t('rag_bases', 'Knowledge bases'), uRag.bases || 0)}
                ${statCardHtml(t('rag_documents', 'Documents'), uRag.documents || 0)}
                ${statCardHtml(t('rag_pages', 'Indexed pages'), uRag.pages || 0)}
                ${statCardHtml(t('rag_chunks', 'Chunks'), uRag.chunks || 0)}
                ${statCardHtml(t('rag_answers', 'Grounded answers'), uRag.answers || 0)}
                ${statCardHtml(t('rag_citations', 'Citations'), uRag.citations || 0)}
                ${statCardHtml(t('rag_coverage', 'Embedding coverage'), `${uRag.embedding_coverage || 0}%`)}
                ${statCardHtml(t('rag_storage', 'Knowledge storage'), statsFmtBytes(uRag.storage_bytes || 0))}
                ${statCardHtml(t('rag_strict', 'Strict mode'), uRag.strict ? t('enabled', 'Enabled') : t('disabled', 'Disabled'))}
            </div>
        `;

        return html;
    }

    async function loadUserStats() {
        if (!el.userStatsContainer) return;
        el.userStatsContainer.innerHTML = '<div class="text-secondary small">...</div>';
        try {
            const data = await apiFetch('/api/stats');
            el.userStatsContainer.innerHTML = userStatsHtml(data.user_stats || {});
        } catch (err) {
            el.userStatsContainer.innerHTML = `<div class="text-danger small">${R.escapeHtml(err.message)}</div>`;
        }
    }

    async function loadStats() {
        if (!el.statsContainer) return;
        el.statsContainer.innerHTML = '<div class="text-secondary small">...</div>';
        try {
            const data = await apiFetch('/api/stats');
            const u = data.user_stats || {};
            const p = data.platform_stats || null;

            let html = userStatsHtml(u);

            if (p) {
                const pRag = p.rag || {};
                html += `
                    <div class="fw-semibold small mb-1">${R.escapeHtml(t('platform_stats', 'Platform Overview'))}</div>
                    <div class="row g-2">
                        ${statCardHtml(t('stat_users', 'Users'), p.users || 0)}
                        ${statCardHtml(t('stat_conversations', 'Conversations'), p.conversations || 0)}
                        ${statCardHtml(t('stat_messages', 'Messages'), p.messages || 0)}
                        ${statCardHtml(t('stat_tokens', 'Total Tokens'), p.total_tokens || 0)}
                        ${statCardHtml(t('stat_avg_speed', 'Avg Speed'), `${p.avg_tokens_per_sec || 0} ${t('tokens_per_sec', 'tok/s')}`)}
                    </div>

                    <div class="fw-semibold small mb-1 mt-3">${R.escapeHtml(t('rag_stats', 'Knowledge & RAG'))}</div>
                    <div class="row g-2 mb-3">
                        ${statCardHtml(t('rag_bases', 'Knowledge bases'), `${pRag.bases || 0} (${pRag.shared_bases || 0} ${t('shared', 'shared')})`)}
                        ${statCardHtml(t('rag_documents', 'Documents'), pRag.documents || 0)}
                        ${statCardHtml(t('rag_pages', 'Indexed pages'), pRag.pages || 0)}
                        ${statCardHtml(t('rag_chunks', 'Chunks'), pRag.chunks || 0)}
                        ${statCardHtml(t('rag_ocr_documents', 'OCR documents'), pRag.ocr_documents || 0)}
                        ${statCardHtml(t('rag_answers', 'Grounded answers'), pRag.answers || 0)}
                        ${statCardHtml(t('rag_citations', 'Citations'), pRag.citations || 0)}
                        ${statCardHtml(t('rag_coverage', 'Embedding coverage'), `${pRag.embedding_coverage || 0}%`)}
                        ${statCardHtml(t('rag_storage', 'Knowledge storage'), statsFmtBytes(pRag.storage_bytes || 0))}
                        ${statCardHtml(t('rag_failed', 'Failed documents'), pRag.failed || 0)}
                    </div>
                `;

                if (Array.isArray(pRag.top_documents) && pRag.top_documents.length > 0) {
                    html += `<div class="ec-provider-card mb-3"><div class="fw-semibold small mb-2">${R.escapeHtml(t('rag_top_documents', 'Top cited documents'))}</div>`;
                    pRag.top_documents.forEach((doc) => {
                        html += `<div class="d-flex justify-content-between small py-1 border-bottom border-secondary-subtle">
                            <span class="text-truncate pe-2">${R.escapeHtml(doc.original_name || '')}</span>
                            <span class="text-secondary flex-shrink-0">${Number(doc.citations || 0)}</span>
                        </div>`;
                    });
                    html += `</div>`;
                }
            }

            el.statsContainer.innerHTML = html;
        } catch (err) {
            el.statsContainer.innerHTML = `<div class="text-danger small">${R.escapeHtml(err.message)}</div>`;
        }
    }

    async function loadAdminConfig() {
        try {
            const data = await apiFetch('/api/admin/config');
            state.adminProviders = data.providers || [];
            state.adminModes = data.modes || [];
            state.adminDrivers = data.drivers || {};
            state.adminPlatform = data.platform || {};
            state.adminConfigLoaded = true;
            renderAdminProviders();
            renderAdminModes();
            renderAdminPlatform();
        } catch (err) {
            alertify.error(err.message);
        }
    }

    const THEME_PRESETS = {
        default: ['#2684FF', '#1A73E8'],
        ocean: ['#0EA5E9', '#0284C7'],
        violet: ['#8B5CF6', '#7C3AED'],
        emerald: ['#10B981', '#059669'],
        rose: ['#F43F5E', '#E11D48'],
        amber: ['#F59E0B', '#D97706'],
    };
    const SUGGESTION_ICONS = [
        'bi-image', 'bi-code-slash', 'bi-layers', 'bi-lightbulb', 'bi-graph-up',
        'bi-translate', 'bi-journal-bookmark', 'bi-search', 'bi-pencil-square',
        'bi-stars', 'bi-globe2', 'bi-mortarboard',
    ];

    function applyThemeColors(accent, hover) {
        document.documentElement.style.setProperty('--ec-accent', accent);
        document.documentElement.style.setProperty('--ec-accent-hover', hover);
        const styleEl = document.getElementById('ecThemeColors');
        if (styleEl) {
            styleEl.textContent = `:root{--ec-accent:${accent};--ec-accent-hover:${hover};}`;
        }
        updateThemePreview(accent, hover);
    }

    function updateThemePreview(accent, hover) {
        if (!el.adminThemePreview) return;
        const dot = el.adminThemePreview.querySelector('.ec-theme-dot');
        const chip = el.adminThemePreview.querySelector('.ec-theme-chip');
        if (dot) dot.style.background = accent;
        if (chip) {
            chip.style.color = accent;
            chip.style.borderColor = accent;
        }
        const btn = el.adminThemePreview.querySelector('.btn');
        if (btn) btn.style.background = hover;
    }

    function renderInterfaceSettings() {
        if (!el.adminWelcomeTitle) return;
        const p = state.adminPlatform || {};

        if (el.adminWelcomeAnimation) el.adminWelcomeAnimation.checked = p.welcome_animation !== false;
        if (el.adminSuggestionsEnabled) el.adminSuggestionsEnabled.checked = p.suggestions_enabled !== false;

        const preset = p.theme_preset || 'default';
        if (el.adminThemePreset) el.adminThemePreset.value = preset;
        if (el.adminThemeAccent) el.adminThemeAccent.value = p.theme_accent || '#2684FF';
        if (el.adminThemeAccentHover) el.adminThemeAccentHover.value = p.theme_accent_hover || '#1A73E8';
        updateThemePreview(
            el.adminThemeAccent?.value || '#2684FF',
            el.adminThemeAccentHover?.value || '#1A73E8'
        );

        state.interfaceDraft = {
            titles: Object.assign({}, p.welcome_titles || {}),
            suggestions: Object.assign({}, p.suggestions_i18n || {}),
        };

        const hasPerLanguage = Object.keys(state.interfaceDraft.suggestions).length > 0;
        if (!hasPerLanguage && Array.isArray(p.suggestions) && p.suggestions.length > 0) {
            ['en', 'ar', 'fr'].forEach((lang) => {
                state.interfaceDraft.suggestions[lang] = p.suggestions.map((item) => Object.assign({}, item));
            });
        }

        const docLang = String(document.documentElement.lang || 'en').slice(0, 2);
        state.interfaceLang = ['en', 'ar', 'fr'].includes(docLang) ? docLang : 'en';
        if (el.adminInterfaceLang) el.adminInterfaceLang.value = state.interfaceLang;

        renderInterfaceLang();
    }

    function currentInterfaceLang() {
        const value = el.adminInterfaceLang?.value || state.interfaceLang || 'en';
        return ['en', 'ar', 'fr'].includes(value) ? value : 'en';
    }

    function renderInterfaceLang() {
        const lang = currentInterfaceLang();
        state.interfaceLang = lang;
        const p = state.adminPlatform || {};
        const draft = state.interfaceDraft || { titles: {}, suggestions: {} };

        const title = draft.titles[lang] ?? p.welcome_title ?? '';
        if (el.adminWelcomeTitle) el.adminWelcomeTitle.value = title;

        const list = Array.isArray(draft.suggestions[lang]) ? draft.suggestions[lang] : [];
        renderSuggestionEditors(list);
    }

    function captureInterfaceLang() {
        const lang = currentInterfaceLang();
        state.interfaceLang = lang;
        if (!state.interfaceDraft) {
            state.interfaceDraft = { titles: {}, suggestions: {} };
        }
        state.interfaceDraft.titles[lang] = (el.adminWelcomeTitle?.value || '').trim();
        state.interfaceDraft.suggestions[lang] = collectSuggestions();
    }

    function renderSuggestionEditors(items) {
        if (!el.adminSuggestionsList) return;
        el.adminSuggestionsList.innerHTML = '';
        items.slice(0, 6).forEach((item) => addSuggestionEditor(item));
        updateAddSuggestionState();
    }

    function addSuggestionEditor(item = {}) {
        if (!el.adminSuggestionsList) return;
        if (el.adminSuggestionsList.children.length >= 6) return;

        const wrapper = document.createElement('div');
        wrapper.className = 'ec-provider-card mb-2';
        wrapper.dataset.suggestion = '1';

        const iconOptions = SUGGESTION_ICONS.map((icon) => {
            const selected = String(item.icon || 'bi-image') === icon ? 'selected' : '';
            return `<option value="${icon}" ${selected}>${icon.replace('bi-', '')}</option>`;
        }).join('');

        wrapper.innerHTML = `
            <div class="d-flex align-items-center justify-content-between mb-2">
                <label class="form-check m-0 small">
                    <input class="form-check-input me-2" type="checkbox" data-suggestion-field="enabled" ${item.enabled !== false ? 'checked' : ''}>
                    ${R.escapeHtml(t('enabled', 'Enabled'))}
                </label>
                <button type="button" class="ec-icon-btn" data-suggestion-remove="1" title="${R.escapeHtml(t('delete', 'Delete'))}">
                    <i class="bi bi-trash3"></i>
                </button>
            </div>
            <div class="row g-2">
                <div class="col-md-5">
                    <label class="ec-label">${R.escapeHtml(t('suggestion_title', 'Suggestion title'))}</label>
                    <input type="text" class="form-control form-control-sm ec-input" data-suggestion-field="title" maxlength="80" value="${R.escapeHtml(item.title || '')}">
                </div>
                <div class="col-md-3">
                    <label class="ec-label">${R.escapeHtml(t('icon', 'Icon'))}</label>
                    <select class="form-select form-select-sm ec-input" data-suggestion-field="icon">${iconOptions}</select>
                </div>
                <div class="col-md-4">
                    <label class="ec-label">${R.escapeHtml(t('suggestion_prompt', 'Prompt'))}</label>
                    <input type="text" class="form-control form-control-sm ec-input" data-suggestion-field="prompt" maxlength="500" value="${R.escapeHtml(item.prompt || '')}">
                </div>
            </div>
        `;

        wrapper.querySelector('[data-suggestion-remove]')?.addEventListener('click', () => {
            wrapper.remove();
            updateAddSuggestionState();
        });

        el.adminSuggestionsList.appendChild(wrapper);
        updateAddSuggestionState();
    }

    function updateAddSuggestionState() {
        if (!el.adminAddSuggestionBtn || !el.adminSuggestionsList) return;
        el.adminAddSuggestionBtn.disabled = el.adminSuggestionsList.children.length >= 6;
    }

    function collectSuggestions() {
        if (!el.adminSuggestionsList) return [];
        const out = [];
        el.adminSuggestionsList.querySelectorAll('[data-suggestion]').forEach((row) => {
            const title = (row.querySelector('[data-suggestion-field="title"]')?.value || '').trim();
            const prompt = (row.querySelector('[data-suggestion-field="prompt"]')?.value || '').trim();
            const icon = row.querySelector('[data-suggestion-field="icon"]')?.value || 'bi-image';
            const enabled = Boolean(row.querySelector('[data-suggestion-field="enabled"]')?.checked);
            if (title !== '' && prompt !== '') {
                out.push({ title, prompt, icon, enabled });
            }
        });
        return out;
    }

    async function saveInterfaceSettings() {
        captureInterfaceLang();

        const accent = el.adminThemeAccent?.value || '#2684FF';
        const hover = el.adminThemeAccentHover?.value || '#1A73E8';
        const titles = state.interfaceDraft.titles || {};
        const suggestionsMap = state.interfaceDraft.suggestions || {};

        try {
            await apiFetch('/api/admin/platform', {
                method: 'PUT',
                body: JSON.stringify({
                    welcome_titles: titles,
                    suggestions_i18n: suggestionsMap,
                    welcome_animation: Boolean(el.adminWelcomeAnimation?.checked),
                    suggestions_enabled: Boolean(el.adminSuggestionsEnabled?.checked),
                    theme_preset: el.adminThemePreset?.value || 'default',
                    theme_accent: accent,
                    theme_accent_hover: hover,
                }),
            });

            state.adminPlatform.welcome_titles = titles;
            state.adminPlatform.suggestions_i18n = suggestionsMap;
            state.adminPlatform.welcome_animation = Boolean(el.adminWelcomeAnimation?.checked);
            state.adminPlatform.suggestions_enabled = Boolean(el.adminSuggestionsEnabled?.checked);
            state.adminPlatform.theme_preset = el.adminThemePreset?.value || 'default';
            state.adminPlatform.theme_accent = accent;
            state.adminPlatform.theme_accent_hover = hover;

            applyThemeColors(accent, hover);

            const docLang = String(document.documentElement.lang || 'en').slice(0, 2);
            const liveLang = ['en', 'ar', 'fr'].includes(docLang) ? docLang : 'en';
            const liveTitle = (titles[liveLang] || '').trim();
            const liveList = Array.isArray(suggestionsMap[liveLang]) ? suggestionsMap[liveLang] : [];

            state.welcomeCustom = liveTitle !== '';
            state.welcomeTitle = liveTitle !== '' ? liveTitle : (state.i18n.welcome_title || state.welcomeTitle);
            state.suggestionsCustom = true;

            if (Boolean(el.adminSuggestionsEnabled?.checked)) {
                const enabled = liveList.filter((s) => s.enabled);
                state.suggestions = enabled.length > 0 ? enabled : defaultSuggestions(state.i18n);
            } else {
                state.suggestions = [];
            }

            if (el.welcomeTitleEl) el.welcomeTitleEl.textContent = state.welcomeTitle;
            renderSuggestions();

            const animate = Boolean(el.adminWelcomeAnimation?.checked);
            el.welcomeTitleEl?.classList.toggle('is-animated', animate);
            el.suggestionsList?.classList.toggle('is-animated', animate);

            alertify.success(t('saved_success', 'Saved'));
        } catch (err) {
            alertify.error(err.message);
        }
    }

    function renderAdminPlatform() {
        const p = state.adminPlatform || {};
        if (el.adminSiteName) el.adminSiteName.value = p.site_name || 'PHP WebUI';
        if (el.adminGlobalSystemPrompt) el.adminGlobalSystemPrompt.value = p.global_system_prompt || '';
        if (el.adminFooterText) el.adminFooterText.value = p.footer_text || '';
        if (el.adminDefaultTheme) el.adminDefaultTheme.value = p.default_theme || 'dark';
        if (el.adminDefaultLanguage) el.adminDefaultLanguage.value = p.default_language || 'en';
        if (el.adminDefaultFont) el.adminDefaultFont.value = p.default_font || 'Inter';
        if (el.adminMaintenanceMode) el.adminMaintenanceMode.checked = Boolean(p.maintenance_mode);
        if (el.adminMaintenanceMessage) el.adminMaintenanceMessage.value = p.maintenance_message || '';
        if (el.adminShowTokenCounter) el.adminShowTokenCounter.checked = Boolean(p.show_token_counter);
        const regEl = document.getElementById('adminAllowRegistration');
        if (regEl) regEl.checked = Boolean(p.allow_registration);
        const limEl = document.getElementById('adminDailyTokenLimit');
        if (limEl) limEl.value = String(p.daily_token_limit || 0);
        if (el.adminGuestEnabled) el.adminGuestEnabled.checked = Boolean(p.guest_chat_enabled);
        if (el.adminGuestLimit) el.adminGuestLimit.value = String(p.guest_daily_messages ?? 10);
        if (el.adminGuestMode) {
            el.adminGuestMode.innerHTML = '';
            (state.adminModes || []).forEach((mode) => {
                const opt = document.createElement('option');
                opt.value = String(mode.mode_key || '');
                opt.textContent = String(mode.label || mode.mode_key || '');
                if (String(mode.mode_key) === String(p.guest_mode_key || 'fast')) {
                    opt.selected = true;
                }
                el.adminGuestMode.appendChild(opt);
            });
        }
        loadAdminUsers();
        renderInterfaceSettings();
        if (el.adminExternalApiEnabled) el.adminExternalApiEnabled.checked = Boolean(p.external_api_enabled);
        if (el.adminApiKeyPrefix) el.adminApiKeyPrefix.textContent = p.external_api_key_prefix || '—';
        if (el.adminExternalApiEndpoint) {
            el.adminExternalApiEndpoint.value = `${window.location.origin}${apiUrl('/api/v1/chat/completions')}`;
        }
        if (el.adminLogoPreview && el.adminRemoveLogoBtn) {
            if (p.has_logo) {
                el.adminLogoPreview.src = `${apiUrl('/api/branding/logo')}${useQueryRoute ? '&' : '?'}v=${Date.now()}`;
                el.adminLogoPreview.classList.remove('d-none');
                el.adminRemoveLogoBtn.classList.remove('d-none');
            } else {
                el.adminLogoPreview.classList.add('d-none');
                el.adminRemoveLogoBtn.classList.add('d-none');
            }
        }
        if (el.adminFaviconPreview && el.adminRemoveFaviconBtn) {
            if (p.has_favicon) {
                el.adminFaviconPreview.src = `${apiUrl('/api/branding/favicon')}${useQueryRoute ? '&' : '?'}v=${Date.now()}`;
                el.adminFaviconPreview.classList.remove('d-none');
                el.adminRemoveFaviconBtn.classList.remove('d-none');
            } else {
                el.adminFaviconPreview.classList.add('d-none');
                el.adminRemoveFaviconBtn.classList.add('d-none');
            }
        }
    }

    function renderAdminProviders() {
        if (!el.adminProvidersList) return;
        el.adminProvidersList.innerHTML = '';

        state.adminProviders.forEach((p) => {
            const card = createProviderEditorCard(p);
            el.adminProvidersList.appendChild(card);
        });
    }

    function createProviderEditorCard(p) {
        const card = document.createElement('div');
        card.className = 'ec-provider-card';
        const isNew = !p.id;
        const driverOptions = Object.entries(state.adminDrivers)
            .map(([k, lbl]) => `<option value="${R.escapeHtml(k)}" ${p.driver === k ? 'selected' : ''}>${R.escapeHtml(lbl)}</option>`)
            .join('');

        card.innerHTML = `
            <div class="d-flex justify-content-between align-items-center mb-2">
                <div class="d-flex align-items-center gap-2">
                    <strong class="small">${R.escapeHtml(p.name || t('add_provider', 'Custom Provider'))}</strong>
                    ${(p.capabilities || ['chat']).map((cap) => `<span class="ec-role-pill">${R.escapeHtml(cap)}</span>`).join(' ')}
                    ${p.has_key ? `<span class="ec-role-pill">${R.escapeHtml(p.masked_key)}</span>` : ''}
                </div>
                <div class="form-check form-switch m-0">
                    <input class="form-check-input" type="checkbox" data-field="is_active" ${Number(p.is_active) ? 'checked' : ''}>
                </div>
            </div>
            <div class="row g-2">
                <div class="col-md-6">
                    <label class="ec-label">${R.escapeHtml(t('provider_name', 'Name'))}</label>
                    <input type="text" class="form-control form-control-sm ec-input" data-field="name" value="${R.escapeHtml(p.name || '')}">
                </div>
                <div class="col-md-6">
                    <label class="ec-label">${R.escapeHtml(t('provider_driver', 'Driver'))}</label>
                    <select class="form-select form-select-sm ec-input" data-field="driver">${driverOptions}</select>
                </div>
                <div class="col-md-6">
                    <label class="ec-label">${R.escapeHtml(t('api_key', 'API Key'))}</label>
                    <input type="password" class="form-control form-control-sm ec-input" dir="ltr" data-field="api_key" value="" placeholder="${R.escapeHtml(t('api_key_placeholder', 'Enter API key'))}" autocomplete="off">
                </div>
                <div class="col-md-6">
                    <label class="ec-label">${R.escapeHtml(t('default_model', 'Default Model'))}</label>
                    <input type="text" class="form-control form-control-sm ec-input" dir="ltr" data-field="default_model" value="${R.escapeHtml(p.default_model || '')}">
                </div>
            </div>
            <details class="ec-advanced">
                <summary>${R.escapeHtml(t('advanced', 'Advanced options'))}</summary>
                <div class="row g-2 mt-2">
                    <div class="col-12">
                        <label class="ec-label">${R.escapeHtml(t('api_endpoint', 'API Endpoint'))}</label>
                        <input type="url" class="form-control form-control-sm ec-input" dir="ltr" data-field="api_endpoint" value="${R.escapeHtml(p.api_endpoint || '')}" placeholder="https://api.example.com/v1/chat/completions">
                        <div class="form-text small text-secondary">${R.escapeHtml(t('local_endpoint_hint', 'Private/local endpoints must be allowlisted in SSRF_ALLOWED_HOSTS.'))}</div>
                    </div>
                    <div class="col-md-4">
                        <label class="ec-label">${R.escapeHtml(t('timeout_seconds', 'Timeout'))}</label>
                        <input type="number" class="form-control form-control-sm ec-input" min="10" max="300" data-field="timeout_seconds" value="${Number(p.timeout_seconds || 60)}">
                    </div>
                    <div class="col-md-8">
                        <label class="ec-label">${R.escapeHtml(t('models_list', 'Models'))}</label>
                        <input type="text" class="form-control form-control-sm ec-input" dir="ltr" data-field="models" value="${R.escapeHtml((p.models || []).join(', '))}">
                    </div>
                    <div class="col-12">
                        <label class="ec-label">Capabilities</label>
                        <div class="d-flex gap-3 flex-wrap small">
                            <label class="form-check m-0"><input class="form-check-input" type="checkbox" data-cap="chat" ${(p.capabilities || ['chat']).includes('chat') ? 'checked' : ''}> Chat</label>
                            <label class="form-check m-0"><input class="form-check-input" type="checkbox" data-cap="embedding" ${(p.capabilities || []).includes('embedding') ? 'checked' : ''}> Embeddings</label>
                            <label class="form-check m-0"><input class="form-check-input" type="checkbox" data-cap="ocr" ${(p.capabilities || []).includes('ocr') ? 'checked' : ''}> OCR</label>
                        </div>
                    </div>
                </div>
            </details>
            <div class="d-flex justify-content-end gap-2 mt-3">
                ${!isNew ? `<button type="button" class="btn btn-sm ec-btn-outline" data-action="test">${R.escapeHtml(t('test_connection', 'Test'))}</button>` : ''}
                ${!isNew ? `<button type="button" class="btn btn-sm ec-btn-outline" data-action="delete">${R.escapeHtml(t('delete', 'Delete'))}</button>` : ''}
                <button type="button" class="btn btn-sm ec-btn-accent" data-action="save">${R.escapeHtml(t('save', 'Save'))}</button>
            </div>
        `;

        const getVal = (field) => card.querySelector(`[data-field="${field}"]`);

        card.querySelector('[data-action="save"]')?.addEventListener('click', async () => {
            try {
                const payload = {
                    id: p.id || null,
                    name: getVal('name').value.trim(),
                    driver: getVal('driver').value,
                    api_endpoint: getVal('api_endpoint').value.trim(),
                    api_key: getVal('api_key').value.trim(),
                    default_model: getVal('default_model').value.trim(),
                    timeout_seconds: Number(getVal('timeout_seconds').value || 60),
                    models: getVal('models').value,
                    is_active: getVal('is_active').checked,
                    capabilities: Array.from(card.querySelectorAll('[data-cap]:checked')).map((el) => el.dataset.cap),
                };
                const data = await apiFetch('/api/admin/providers', {
                    method: 'POST',
                    body: JSON.stringify(payload),
                });
                state.adminProviders = data.providers || [];
                state.providers = data.active_providers || [];
                renderAdminProviders();
                renderAdminModes();
                renderModelOptions();
                updateProviderBanner();
                alertify.success(t('saved_success', 'Saved'));
            } catch (err) {
                alertify.error(err.message);
            }
        });

        card.querySelector('[data-action="test"]')?.addEventListener('click', async (e) => {
            const btn = e.currentTarget;
            btn.disabled = true;
            try {
                const res = await apiFetch(`/api/admin/providers/${p.id}/test`, { method: 'POST' });
                alertify.success(res.message || 'OK');
            } catch (err) {
                alertify.error(err.message);
            } finally {
                btn.disabled = false;
            }
        });

        card.querySelector('[data-action="delete"]')?.addEventListener('click', async () => {
            try {
                const data = await apiFetch(`/api/admin/providers/${p.id}`, { method: 'DELETE' });
                state.adminProviders = data.providers || [];
                state.providers = data.active_providers || [];
                renderAdminProviders();
                renderAdminModes();
                renderModelOptions();
                updateProviderBanner();
                alertify.success(t('deleted_success', 'Deleted'));
            } catch (err) {
                alertify.error(err.message);
            }
        });

        return card;
    }

    function renderAdminModes() {
        if (!el.adminModesList) return;
        el.adminModesList.innerHTML = '';

        state.adminModes.forEach((m) => {
            const card = document.createElement('div');
            card.className = 'ec-provider-card';
            card.dataset.modeKey = m.mode_key;

            const providerOpts = [`<option value="">—</option>`]
                .concat(state.adminProviders.filter((p) => (p.capabilities || ['chat']).includes('chat')).map((p) => `<option value="${p.id}" ${Number(m.provider_id) === Number(p.id) ? 'selected' : ''}>${R.escapeHtml(p.name)}</option>`))
                .join('');

            card.innerHTML = `
                <div class="fw-semibold small mb-2">${R.escapeHtml(m.label)} (${R.escapeHtml(m.mode_key)})</div>
                <div class="row g-2">
                    <div class="col-md-5">
                        <label class="ec-label">${R.escapeHtml(t('providers', 'Provider'))}</label>
                        <select class="form-select form-select-sm ec-input" data-mode-field="provider_id">${providerOpts}</select>
                    </div>
                    <div class="col-md-5">
                        <label class="ec-label">${R.escapeHtml(t('default_model', 'Model'))}</label>
                        <input type="text" class="form-control form-control-sm ec-input" dir="ltr" data-mode-field="model_name" value="${R.escapeHtml(m.model_name || '')}">
                    </div>
                    <div class="col-md-2">
                        <label class="ec-label">${R.escapeHtml(t('temperature', 'Temp'))}</label>
                        <input type="number" step="0.1" min="0" max="2" class="form-control form-control-sm ec-input" data-mode-field="temperature" value="${Number(m.temperature ?? 0.7)}">
                    </div>
                </div>
                <details class="ec-advanced">
                    <summary>${R.escapeHtml(t('advanced', 'Advanced options'))}</summary>
                    <div class="mt-2">
                        <label class="ec-label">${R.escapeHtml(t('system_prompt', 'System Prompt'))}</label>
                        <textarea rows="2" class="form-control form-control-sm ec-input" data-mode-field="system_prompt">${R.escapeHtml(m.system_prompt || '')}</textarea>
                    </div>
                </details>
            `;
            el.adminModesList.appendChild(card);
        });
    }

    // =========================================================================
    // Voice Input (Web Speech API)
    // =========================================================================
    function bindVoiceInput() {
        if (!el.micBtn) return;
        const SpeechRec = window.SpeechRecognition || window.webkitSpeechRecognition;
        let recognition = null;
        let listening = false;

        el.micBtn.addEventListener('click', () => {
            if (!SpeechRec) {
                alertify.message(t('voice_unsupported', 'Voice input is not supported in this browser.'));
                return;
            }
            if (listening && recognition) {
                recognition.stop();
                return;
            }
            recognition = new SpeechRec();
            recognition.lang = state.settings.language === 'ar' ? 'ar-SA' : (state.settings.language === 'fr' ? 'fr-FR' : 'en-US');
            recognition.interimResults = false;

            recognition.onstart = () => {
                listening = true;
                el.micBtn.classList.add('is-listening');
            };
            recognition.onresult = (event) => {
                const transcript = event.results?.[0]?.[0]?.transcript || '';
                if (transcript && el.promptInput) {
                    el.promptInput.value = (el.promptInput.value ? `${el.promptInput.value} ` : '') + transcript;
                    autoResizeTextarea();
                    el.promptInput.focus();
                }
            };
            recognition.onend = () => {
                listening = false;
                el.micBtn.classList.remove('is-listening');
            };
            recognition.onerror = () => {
                listening = false;
                el.micBtn.classList.remove('is-listening');
            };
            recognition.start();
        });
    }

    // =========================================================================
    // Event Bindings & Init
    // =========================================================================
    function bindEvents() {
        el.sidebarCollapseBtn?.addEventListener('click', toggleSidebar);
        el.topbarSidebarBtn?.addEventListener('click', toggleSidebar);
        el.sidebarBackdrop?.addEventListener('click', closeMobileSidebar);

        el.guestLangSelect?.addEventListener('change', async () => {
            const language = el.guestLangSelect.value;
            try {
                await apiFetch('/api/auth/locale', {
                    method: 'POST',
                    body: JSON.stringify({ language }),
                });
            } catch {
                // Non-fatal: reload anyway so the UI follows the stored language.
            }
            window.location.reload();
        });

        const openSearch = () => {
            if (isMobile() && !el.sidebar?.classList.contains('is-mobile-open')) {
                toggleSidebar();
            } else if (!isMobile() && !Number(state.settings.sidebar_open)) {
                toggleSidebar();
            }
            el.sidebarSearchBox?.classList.toggle('d-none');
            if (!el.sidebarSearchBox?.classList.contains('d-none')) {
                el.chatSearchInput?.focus();
            }
        };
        el.sidebarSearchToggle?.addEventListener('click', openSearch);
        el.topbarSearchBtn?.addEventListener('click', openSearch);

        let searchTimer = null;
        el.chatSearchInput?.addEventListener('input', () => {
            clearTimeout(searchTimer);
            searchTimer = setTimeout(() => {
                state.searchQuery = el.chatSearchInput.value.trim();
                refreshConversations(false).catch(() => {});
            }, 250);
        });

        el.showMoreBtn?.addEventListener('click', () => refreshConversations(true).catch(() => {}));
        el.newChatBtn?.addEventListener('click', () => {
            startNewChat();
            if (isMobile()) closeMobileSidebar();
        });
        el.topbarNewChatBtn?.addEventListener('click', () => startNewChat());
        el.libraryBtn?.addEventListener('click', () => {
            openLibrary();
            if (isMobile()) closeMobileSidebar();
        });

        el.knowledgeBtn?.addEventListener('click', () => {
            openKnowledge();
            if (isMobile()) closeMobileSidebar();
        });

        el.ragToggleBtn?.addEventListener('click', (event) => {
            event.stopPropagation();
            const willOpen = el.ragMenu?.classList.contains('d-none');
            el.ragMenu?.classList.toggle('d-none', !willOpen);
            el.ragToggleBtn.setAttribute('aria-expanded', String(Boolean(willOpen)));
            if (willOpen) {
                loadKnowledge();
            }
        });
        document.addEventListener('click', (event) => {
            if (el.ragMenu && !el.ragMenu.classList.contains('d-none')
                && !el.ragMenu.contains(event.target)
                && !el.ragToggleBtn?.contains(event.target)) {
                el.ragMenu.classList.add('d-none');
                el.ragToggleBtn?.setAttribute('aria-expanded', 'false');
            }
        });

        el.kbNewBtn?.addEventListener('click', () => {
            el.kbCreateForm?.classList.remove('d-none');
            el.kbNameInput?.focus();
        });
        el.kbCancelBtn?.addEventListener('click', () => el.kbCreateForm?.classList.add('d-none'));
        el.kbCreateForm?.addEventListener('submit', async (event) => {
            event.preventDefault();
            const name = (el.kbNameInput?.value || '').trim();
            if (!name) return;
            try {
                await apiFetch('/api/knowledge/bases', {
                    method: 'POST',
                    body: JSON.stringify({ name, is_shared: Boolean(el.kbSharedInput?.checked) }),
                });
                if (el.kbNameInput) el.kbNameInput.value = '';
                if (el.kbSharedInput) el.kbSharedInput.checked = false;
                el.kbCreateForm?.classList.add('d-none');
                await loadKnowledge();
            } catch (err) {
                alertify.error(err.message);
            }
        });

        el.kbUploadBtn?.addEventListener('click', () => el.kbFileInput?.click());
        el.kbProcessQueueBtn?.addEventListener('click', async () => {
            try {
                const data = await apiFetch('/api/knowledge/process-queue', { method: 'POST' });
                if (!Number(data.processed)) {
                    alertify.message(t('no_results', 'No results'), 2);
                } else {
                    alertify.success(t('status_ready', 'Ready'));
                }
                await loadKnowledgeDocs(false, state.knowledge.docs.offset);
                startKnowledgePolling();
            } catch (err) {
                alertify.error(err.message);
            }
        });
        el.kbFileInput?.addEventListener('change', async () => {
            const files = Array.from(el.kbFileInput.files || []);
            el.kbFileInput.value = '';
            const baseId = state.knowledge.activeId;
            if (!baseId || !files.length) return;

            for (const file of files) {
                const form = new FormData();
                form.append('kb_id', String(baseId));
                form.append('file', file);
                try {
                    await apiFetch('/api/knowledge/documents', { method: 'POST', body: form });
                } catch (err) {
                    alertify.error(err.message);
                }
            }
            await loadKnowledge();
            startKnowledgePolling();
        });

        function syncKbRenameUi(renaming) {
            const base = state.knowledge.bases.find((b) => Number(b.id) === Number(state.knowledge.activeId));
            const canWrite = Boolean(base && base.can_write);
            el.kbTitle?.classList.toggle('d-none', renaming);
            el.kbRenameInput?.classList.toggle('d-none', !renaming);
            el.kbRenameSaveBtn?.classList.toggle('d-none', !renaming);
            el.kbRenameCancelBtn?.classList.toggle('d-none', !renaming);
            el.kbRenameBtn?.classList.toggle('d-none', !canWrite || renaming);
        }

        function stopKbRename() {
            state.knowledge.renaming = false;
            if (el.kbRenameInput) el.kbRenameInput.value = '';
            syncKbRenameUi(false);
        }

        async function saveKbRename() {
            const base = state.knowledge.bases.find((b) => Number(b.id) === Number(state.knowledge.activeId));
            if (!base || !el.kbRenameInput) return;

            const name = (el.kbRenameInput.value || '').trim();
            if (!name) {
                alertify.error(t('name_required', 'Name is required.'));
                el.kbRenameInput.focus();
                return;
            }

            try {
                await apiFetch(`/api/knowledge/bases/${base.id}`, {
                    method: 'PUT',
                    body: JSON.stringify({ name }),
                });
                base.name = name;
                state.knowledge.renaming = false;
                renderKnowledge();
                alertify.success(t('saved_success', 'Saved'));
            } catch (err) {
                alertify.error(err.message);
            }
        }

        el.kbRenameBtn?.addEventListener('click', () => {
            const base = state.knowledge.bases.find((b) => Number(b.id) === Number(state.knowledge.activeId));
            if (!base || !el.kbRenameInput) return;

            state.knowledge.renaming = true;
            el.kbRenameInput.value = String(base.name || '');
            syncKbRenameUi(true);
            el.kbRenameInput.focus();
            el.kbRenameInput.select();
        });

        el.kbRenameSaveBtn?.addEventListener('click', saveKbRename);
        el.kbRenameCancelBtn?.addEventListener('click', stopKbRename);

        el.kbRenameInput?.addEventListener('keydown', (event) => {
            if (event.key === 'Enter') {
                event.preventDefault();
                event.stopPropagation();
                saveKbRename();
            } else if (event.key === 'Escape') {
                event.preventDefault();
                event.stopPropagation();
                stopKbRename();
            }
        });

        el.kbDeleteBtn?.addEventListener('click', () => {
            const baseId = state.knowledge.activeId;
            if (!baseId) return;
            alertify.confirm(
                t('delete', 'Delete'),
                t('confirm_delete_kb', 'Delete this knowledge base and all its documents?'),
                async () => {
                    try {
                        await apiFetch(`/api/knowledge/bases/${baseId}`, { method: 'DELETE' });
                        state.knowledge.activeId = null;
                        state.selectedKbIds = state.selectedKbIds.filter((id) => id !== Number(baseId));
                        updateRagCount();
                        await loadKnowledge();
                    } catch (err) {
                        alertify.error(err.message);
                    }
                },
                () => {}
            );
        });

        let kbDocSearchTimer = null;
        el.kbDocSearch?.addEventListener('input', () => {
            state.knowledge.docQuery = el.kbDocSearch.value.trim();
            clearTimeout(kbDocSearchTimer);
            kbDocSearchTimer = setTimeout(() => loadKnowledgeDocs(true), 250);
        });
        el.kbDocsPrev?.addEventListener('click', () => {
            const docs = state.knowledge.docs;
            loadKnowledgeDocs(false, Math.max(0, docs.offset - docs.limit));
        });
        el.kbDocsNext?.addEventListener('click', () => {
            const docs = state.knowledge.docs;
            loadKnowledgeDocs(false, docs.offset + docs.limit);
        });

        let kbPreviewTimer = null;
        el.kbPreviewSearch?.addEventListener('input', () => {
            state.knowledge.preview.q = el.kbPreviewSearch.value.trim();
            state.knowledge.preview.offset = 0;
            clearTimeout(kbPreviewTimer);
            kbPreviewTimer = setTimeout(() => loadKbPreview(), 300);
        });
        el.kbPreviewPrev?.addEventListener('click', () => {
            state.knowledge.preview.offset = Math.max(0, state.knowledge.preview.offset - state.knowledge.preview.limit);
            loadKbPreview();
        });
        el.kbPreviewNext?.addEventListener('click', () => {
            const s = state.knowledge.preview;
            if (s.offset + s.limit >= s.total) return;
            s.offset += s.limit;
            loadKbPreview();
        });

        let librarySearchTimer = null;
        el.librarySearchInput?.addEventListener('input', () => {
            state.library.q = el.librarySearchInput.value.trim();
            state.library.offset = 0;
            clearTimeout(librarySearchTimer);
            librarySearchTimer = setTimeout(() => loadLibrary(), 300);
        });
        el.libraryPrev?.addEventListener('click', () => {
            state.library.offset = Math.max(0, state.library.offset - state.library.limit);
            loadLibrary();
        });
        el.libraryNext?.addEventListener('click', () => {
            if (state.library.offset + state.library.limit >= state.library.total) return;
            state.library.offset += state.library.limit;
            loadLibrary();
        });

        el.ragSaveSettingsBtn?.addEventListener('click', saveKnowledgeSettings);
        el.qdrantSaveBtn?.addEventListener('click', () => saveQdrantSettings(false).catch((err) => alertify.error(err.message)));
        el.qdrantTestBtn?.addEventListener('click', testQdrantConnection);
        el.qdrantCollectionsBtn?.addEventListener('click', loadQdrantCollections);

        el.adminAddSuggestionBtn?.addEventListener('click', () => addSuggestionEditor({ enabled: true }));
        el.adminInterfaceLang?.addEventListener('change', () => {
            captureInterfaceLang();
            renderInterfaceLang();
        });
        el.saveInterfaceBtn?.addEventListener('click', saveInterfaceSettings);
        el.adminThemePreset?.addEventListener('change', () => {
            const colors = THEME_PRESETS[el.adminThemePreset.value];
            if (colors) {
                if (el.adminThemeAccent) el.adminThemeAccent.value = colors[0];
                if (el.adminThemeAccentHover) el.adminThemeAccentHover.value = colors[1];
                updateThemePreview(colors[0], colors[1]);
            }
        });
        [el.adminThemeAccent, el.adminThemeAccentHover].forEach((input) => {
            input?.addEventListener('input', () => {
                if (el.adminThemePreset) el.adminThemePreset.value = 'custom';
                updateThemePreview(
                    el.adminThemeAccent?.value || '#2684FF',
                    el.adminThemeAccentHover?.value || '#1A73E8'
                );
            });
        });

        let adminUserSearchTimer = null;
        el.adminUserSearchInput?.addEventListener('input', () => {
            const value = el.adminUserSearchInput.value.trim();
            state.adminUsers.q = value;
            clearTimeout(adminUserSearchTimer);
            adminUserSearchTimer = setTimeout(() => loadAdminUsers(true), 300);
        });
        el.adminUsersPrev?.addEventListener('click', () => {
            state.adminUsers.offset = Math.max(0, state.adminUsers.offset - state.adminUsers.limit);
            loadAdminUsers();
        });
        el.adminUsersNext?.addEventListener('click', () => {
            if (state.adminUsers.offset + state.adminUsers.limit >= state.adminUsers.total) return;
            state.adminUsers.offset += state.adminUsers.limit;
            loadAdminUsers();
        });

        el.ragEmbedProvider?.addEventListener('change', () => {
            const provider = state.knowledge.ragProviders.find((p) => Number(p.id) === Number(el.ragEmbedProvider.value));
            if (!provider || !el.ragEmbedModel || el.ragEmbedModel.value.trim() !== '') return;
            if (provider.driver === 'gemini') {
                el.ragEmbedModel.value = 'gemini-embedding-001';
            } else if (provider.driver === 'openai') {
                el.ragEmbedModel.value = 'text-embedding-3-small';
            } else {
                el.ragEmbedModel.value = provider.default_model || '';
            }
        });

        el.ragOcrProvider?.addEventListener('change', () => {
            const provider = state.knowledge.ragProviders.find((p) => Number(p.id) === Number(el.ragOcrProvider.value));
            if (provider && el.ragOcrModel && el.ragOcrModel.value.trim() === '') {
                el.ragOcrModel.value = provider.default_model || '';
            }
        });

        el.privateToggleBtn?.addEventListener('click', () => {
            state.isPrivate = !state.isPrivate;
            el.privateToggleBtn.classList.toggle('is-active', state.isPrivate);
            el.privateToggleBtn.setAttribute('aria-pressed', String(state.isPrivate));
        });

        el.attachBtn?.addEventListener('click', () => el.fileAttachInput?.click());
        el.fileAttachInput?.addEventListener('change', () => {
            const file = el.fileAttachInput.files?.[0];
            if (file) {
                handleFileUpload(file);
                el.fileAttachInput.value = '';
            }
        });

        el.promptInput?.addEventListener('input', autoResizeTextarea);
        el.promptInput?.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                sendPrompt();
            }
        });
        el.sendBtn?.addEventListener('click', sendPrompt);

        el.suggestionsList?.addEventListener('click', (event) => {
            const btn = event.target.closest('[data-prompt]');
            if (!btn || !el.promptInput) return;
            const prompt = btn.getAttribute('data-prompt') || '';
            if (prompt !== '') {
                el.promptInput.value = prompt;
                autoResizeTextarea();
                el.promptInput.focus();
            }
        });

        // Mode dropdown toggle & outside click close
        el.modeTriggerBtn?.addEventListener('click', (e) => {
            e.stopPropagation();
            const isHidden = el.modeMenu?.classList.contains('d-none');
            el.modeMenu?.classList.toggle('d-none', !isHidden);
            el.modeTriggerBtn.setAttribute('aria-expanded', String(isHidden));
        });
        document.addEventListener('click', (e) => {
            if (el.modeMenu && !el.modeMenu.contains(e.target) && !el.modeTriggerBtn?.contains(e.target)) {
                el.modeMenu.classList.add('d-none');
                el.modeTriggerBtn?.setAttribute('aria-expanded', 'false');
            }
        });

        el.modelSelect?.addEventListener('change', () => {
            const val = el.modelSelect.value;
            if (!val) {
                state.selectedProviderId = null;
                state.selectedModelName = '';
            } else {
                const sep = val.indexOf('::');
                state.selectedProviderId = Number(val.slice(0, sep));
                state.selectedModelName = val.slice(sep + 2);
            }
            updateTopBadge();
        });

        // Preserve scroll position when user reads older messages
        el.messagesScroll?.addEventListener('scroll', () => {
            const s = el.messagesScroll;
            const distanceFromBottom = s.scrollHeight - s.scrollTop - s.clientHeight;
            state.userScrolledUp = distanceFromBottom > 120;
        });

        // Settings Modal
        const openSettings = (tab = 'appearance') => {
            switchSettingsTab(tab);
            settingsModal?.show();
        };
        el.openSettingsBtn?.addEventListener('click', () => openSettings('appearance'));
        el.openSettingsAccountBtn?.addEventListener('click', () => openSettings('account'));
        el.bannerOpenProvidersBtn?.addEventListener('click', () => openSettings('providers'));

        el.announcementBellBtn?.addEventListener('click', openAnnouncements);
        el.adminAnnouncementResetBtn?.addEventListener('click', resetAnnouncementForm);
        el.adminAnnouncementClearBtn?.addEventListener('click', resetAnnouncementForm);
        el.adminSaveAnnouncementBtn?.addEventListener('click', saveAnnouncement);

        el.settingsTabs?.querySelectorAll('.ec-settings-tab').forEach((btn) => {
            btn.addEventListener('click', () => switchSettingsTab(btn.dataset.settingsTab));
        });

        el.settingThemeSelect?.addEventListener('change', async () => {
            const theme = el.settingThemeSelect.value;
            state.settings.theme = theme;
            applyTheme(theme);
            try {
                await apiFetch('/api/settings', { method: 'PUT', body: JSON.stringify({ theme }) });
                alertify.success(t('saved_success', 'Saved'));
            } catch (err) {
                alertify.error(err.message);
            }
        });

        el.settingLangSelect?.addEventListener('change', async () => {
            const language = el.settingLangSelect.value;
            state.settings.language = language;
            try {
                const data = await apiFetch('/api/settings', { method: 'PUT', body: JSON.stringify({ language }) });
                applyLanguage(language, data.dir, data.i18n);
                alertify.success(t('saved_success', 'Saved'));
            } catch (err) {
                alertify.error(err.message);
            }
        });

        el.settingFontSelect?.addEventListener('change', async () => {
            const font = el.settingFontSelect.value;
            state.settings.font = font;
            applyFont(font);
            try {
                await apiFetch('/api/settings', { method: 'PUT', body: JSON.stringify({ font }) });
                alertify.success(t('saved_success', 'Saved'));
            } catch (err) {
                alertify.error(err.message);
            }
        });

        el.signOutBtn?.addEventListener('click', async () => {
            try {
                const data = await apiFetch('/api/auth/logout', { method: 'POST' });
                window.location.assign(`${basePath}${data.redirect || '/'}`);
            } catch (err) {
                alertify.error(err.message);
            }
        });

        el.addCustomProviderBtn?.addEventListener('click', () => {
            if (!el.adminProvidersList) return;
            const card = createProviderEditorCard({
                id: null,
                name: '',
                driver: 'openai_compatible',
                api_endpoint: '',
                default_model: '',
                models: [],
                timeout_seconds: 60,
                is_active: 1,
                has_key: false,
            });
            el.adminProvidersList.prepend(card);
        });

        el.saveModesBtn?.addEventListener('click', async () => {
            if (!el.adminModesList) return;
            const modesPayload = [];
            el.adminModesList.querySelectorAll('[data-mode-key]').forEach((card) => {
                const q = (f) => card.querySelector(`[data-mode-field="${f}"]`);
                modesPayload.push({
                    mode_key: card.dataset.modeKey,
                    provider_id: q('provider_id').value ? Number(q('provider_id').value) : null,
                    model_name: q('model_name').value.trim(),
                    temperature: Number(q('temperature').value || 0.7),
                    system_prompt: q('system_prompt').value,
                });
            });
            try {
                const data = await apiFetch('/api/admin/modes', {
                    method: 'PUT',
                    body: JSON.stringify({ modes: modesPayload }),
                });
                state.modes = data.modes || [];
                updateTopBadge();
                alertify.success(t('saved_success', 'Saved'));
            } catch (err) {
                alertify.error(err.message);
            }
        });

        const saveBranding = async () => {
            try {
                const data = await apiFetch('/api/admin/platform', {
                    method: 'PUT',
                    body: JSON.stringify({
                        site_name: (el.adminSiteName?.value || 'PHP WebUI').trim(),
                        footer_text: (el.adminFooterText?.value || '').trim(),
                    }),
                });
                applyBranding(data.branding);
                alertify.success(t('saved_success', 'Saved'));
            } catch (err) {
                alertify.error(err.message);
            }
        };
        el.saveBrandingBtn?.addEventListener('click', saveBranding);
        el.saveAppearanceBrandingBtn?.addEventListener('click', saveBranding);

        el.saveDefaultsBtn?.addEventListener('click', async () => {
            try {
                const payload = {
                    default_theme: el.adminDefaultTheme?.value || 'dark',
                    default_language: el.adminDefaultLanguage?.value || 'en',
                    default_font: el.adminDefaultFont?.value || 'Inter',
                };
                await apiFetch('/api/admin/platform', {
                    method: 'PUT',
                    body: JSON.stringify(payload),
                });
                Object.assign(state.adminPlatform || (state.adminPlatform = {}), payload);
                alertify.success(t('saved_success', 'Saved'));
            } catch (err) {
                alertify.error(err.message);
            }
        });

        el.saveSystemSettingsBtn?.addEventListener('click', async () => {
            try {
                const payload = {
                    maintenance_mode: Boolean(el.adminMaintenanceMode?.checked),
                    maintenance_message: (el.adminMaintenanceMessage?.value || '').trim(),
                    guest_chat_enabled: Boolean(el.adminGuestEnabled?.checked),
                    guest_daily_messages: Number(el.adminGuestLimit?.value || 0),
                    guest_mode_key: el.adminGuestMode?.value || 'fast',
                    show_token_counter: Boolean(el.adminShowTokenCounter?.checked),
                    allow_registration: Boolean(document.getElementById('adminAllowRegistration')?.checked),
                    daily_token_limit: Number(document.getElementById('adminDailyTokenLimit')?.value || 0),
                };
                const data = await apiFetch('/api/admin/platform', {
                    method: 'PUT',
                    body: JSON.stringify(payload),
                });
                applyBranding(data.branding);
                alertify.success(t('saved_success', 'Saved'));
            } catch (err) {
                alertify.error(err.message);
            }
        });

        el.adminUploadFaviconBtn?.addEventListener('click', () => el.adminFaviconInput?.click());
        el.adminFaviconInput?.addEventListener('change', async () => {
            const file = el.adminFaviconInput.files?.[0];
            if (!file) return;
            const fd = new FormData();
            fd.append('favicon', file);
            try {
                const data = await apiFetch('/api/admin/favicon', { method: 'POST', body: fd });
                state.adminPlatform.has_favicon = true;
                applyBranding(data.branding);
                renderAdminPlatform();
                alertify.success(t('saved_success', 'Saved'));
            } catch (err) {
                alertify.error(err.message);
            } finally {
                el.adminFaviconInput.value = '';
            }
        });

        el.adminRemoveFaviconBtn?.addEventListener('click', async () => {
            try {
                const data = await apiFetch('/api/admin/favicon', { method: 'DELETE' });
                state.adminPlatform.has_favicon = false;
                applyBranding(data.branding);
                renderAdminPlatform();
                alertify.success(t('deleted_success', 'Deleted'));
            } catch (err) {
                alertify.error(err.message);
            }
        });

        el.savePlatformBtn?.addEventListener('click', async () => {
            try {
                const payload = {
                    global_system_prompt: el.adminGlobalSystemPrompt?.value || '',
                    external_api_enabled: Boolean(el.adminExternalApiEnabled?.checked),
                };
                const data = await apiFetch('/api/admin/platform', {
                    method: 'PUT',
                    body: JSON.stringify(payload),
                });
                applyBranding(data.branding);
                renderMessages();
                alertify.success(t('saved_success', 'Saved'));
            } catch (err) {
                alertify.error(err.message);
            }
        });

        el.adminUploadLogoBtn?.addEventListener('click', () => el.adminLogoInput?.click());
        el.adminLogoInput?.addEventListener('change', async () => {
            const file = el.adminLogoInput.files?.[0];
            if (!file) return;
            const fd = new FormData();
            fd.append('logo', file);
            try {
                const data = await apiFetch('/api/admin/logo', { method: 'POST', body: fd });
                state.adminPlatform.has_logo = true;
                applyBranding(data.branding);
                renderAdminPlatform();
                alertify.success(t('saved_success', 'Saved'));
            } catch (err) {
                alertify.error(err.message);
            } finally {
                el.adminLogoInput.value = '';
            }
        });

        el.adminRemoveLogoBtn?.addEventListener('click', async () => {
            try {
                const data = await apiFetch('/api/admin/logo', { method: 'DELETE' });
                state.adminPlatform.has_logo = false;
                applyBranding(data.branding);
                renderAdminPlatform();
                alertify.success(t('deleted_success', 'Deleted'));
            } catch (err) {
                alertify.error(err.message);
            }
        });

        el.adminGenerateApiKeyBtn?.addEventListener('click', async () => {
            try {
                const data = await apiFetch('/api/admin/api-key', { method: 'POST' });
                if (el.adminApiKeyPrefix) el.adminApiKeyPrefix.textContent = data.prefix || '—';
                if (el.adminNewApiKeyValue) el.adminNewApiKeyValue.value = data.api_key || '';
                el.adminNewApiKeyBox?.classList.remove('d-none');
                alertify.success(t('saved_success', 'Saved'));
            } catch (err) {
                alertify.error(err.message);
            }
        });

        window.addEventListener('resize', syncSidebarUI);
        bindVoiceInput();
        const creditEl = document.getElementById('ecDevCredit');
        if (creditEl) {
            const creditLink = document.createElement('a');
            creditLink.href = atob('aHR0cHM6Ly9naXRodWIuY29tL0FkZWwtUXVzYXk=');
            creditLink.textContent = atob('QVE=');
            creditLink.target = '_blank';
            creditLink.rel = 'noopener noreferrer';
            creditEl.textContent = atob('UEhQIFdlYlVJIERldmVsb3BlZCBieSA=');
            creditEl.appendChild(creditLink);
        }
    }

    async function loadAdminUsers(reset = false) {
        const listEl = document.getElementById('adminUsersList');
        if (!listEl) return;

        if (reset) {
            state.adminUsers.offset = 0;
        }

        const limit = state.adminUsers.limit;
        const offset = state.adminUsers.offset;
        const q = state.adminUsers.q;

        try {
            const data = await apiFetch(`/api/admin/users?limit=${limit}&offset=${offset}&q=${encodeURIComponent(q)}`);
            const users = Array.isArray(data.users) ? data.users : [];
            state.adminUsers.total = Number(data.total || 0);

            listEl.innerHTML = '';

            const wrap = document.createElement('div');
            wrap.className = 'ec-table-wrap';
            const table = document.createElement('table');
            table.className = 'ec-table';
            table.innerHTML = `
                <thead>
                    <tr>
                        <th>#</th>
                        <th>${R.escapeHtml(t('name', 'Name'))}</th>
                        <th>${R.escapeHtml(t('email', 'Email'))}</th>
                        <th>${R.escapeHtml(t('role', 'Role'))}</th>
                        <th>${R.escapeHtml(t('enabled', 'Active'))}</th>
                        <th>${R.escapeHtml(t('created', 'Created'))}</th>
                        <th></th>
                    </tr>
                </thead>
            `;

            const tbody = document.createElement('tbody');
            users.forEach((u) => {
                const isSelf = Number(u.id) === Number(state.user?.id);
                const tr = document.createElement('tr');

                const idTd = document.createElement('td');
                idTd.textContent = String(u.id);
                idTd.dataset.label = '#';

                const nameTd = document.createElement('td');
                nameTd.className = 'ec-table-main';
                nameTd.textContent = String(u.name || '');
                nameTd.dataset.label = t('name', 'Name');

                const emailTd = document.createElement('td');
                emailTd.className = 'ec-table-muted';
                emailTd.textContent = String(u.email || '');
                emailTd.dataset.label = t('email', 'Email');

                const roleTd = document.createElement('td');
                const roleSelect = document.createElement('select');
                roleSelect.className = 'form-select form-select-sm ec-input ec-select-compact';
                roleSelect.disabled = isSelf;
                ['user', 'admin'].forEach((role) => {
                    const opt = document.createElement('option');
                    opt.value = role;
                    opt.textContent = role;
                    if (role === u.role) opt.selected = true;
                    roleSelect.appendChild(opt);
                });
                roleSelect.addEventListener('change', async () => {
                    try {
                        await apiFetch(`/api/admin/users/${u.id}`, {
                            method: 'PATCH',
                            body: JSON.stringify({ is_active: Number(u.is_active) === 1, role: roleSelect.value }),
                        });
                        u.role = roleSelect.value;
                        alertify.success(t('saved_success', 'Saved'));
                    } catch (err) {
                        roleSelect.value = u.role;
                        alertify.error(err.message);
                    }
                });
                roleTd.appendChild(roleSelect);
                roleTd.dataset.label = t('role', 'Role');

                const activeTd = document.createElement('td');
                const switchWrap = document.createElement('div');
                switchWrap.className = 'form-check form-switch m-0';
                const toggle = document.createElement('input');
                toggle.type = 'checkbox';
                toggle.className = 'form-check-input';
                toggle.checked = Number(u.is_active) === 1;
                toggle.disabled = isSelf;
                toggle.addEventListener('change', async () => {
                    try {
                        await apiFetch(`/api/admin/users/${u.id}`, {
                            method: 'PATCH',
                            body: JSON.stringify({ is_active: toggle.checked, role: u.role }),
                        });
                        u.is_active = toggle.checked ? 1 : 0;
                        alertify.success(t('saved_success', 'Saved'));
                    } catch (err) {
                        toggle.checked = !toggle.checked;
                        alertify.error(err.message);
                    }
                });
                switchWrap.appendChild(toggle);
                activeTd.appendChild(switchWrap);
                activeTd.dataset.label = t('enabled', 'Active');

                const createdTd = document.createElement('td');
                createdTd.className = 'ec-table-muted';
                createdTd.textContent = String(u.created_at || '');
                createdTd.dataset.label = t('created', 'Created');

                const actionsTd = document.createElement('td');
                const delBtn = document.createElement('button');
                delBtn.type = 'button';
                delBtn.className = 'ec-icon-btn';
                delBtn.title = t('delete_user', 'Delete user');
                delBtn.setAttribute('aria-label', delBtn.title);
                delBtn.innerHTML = '<i class="bi bi-trash3"></i>';
                delBtn.disabled = isSelf;
                if (isSelf) {
                    delBtn.classList.add('opacity-50');
                }
                delBtn.addEventListener('click', () => {
                    if (isSelf) return;
                    alertify.confirm(
                        t('delete_user', 'Delete user'),
                        t('confirm_delete_user', 'Delete this user and all their data? This cannot be undone.'),
                        async () => {
                            try {
                                await apiFetch(`/api/admin/users/${u.id}`, { method: 'DELETE' });
                                alertify.success(t('deleted_success', 'Deleted'));
                                if (users.length === 1 && offset > 0) {
                                    state.adminUsers.offset = Math.max(0, offset - limit);
                                }
                                await loadAdminUsers();
                            } catch (err) {
                                alertify.error(err.message);
                            }
                        },
                        () => {}
                    );
                });
                actionsTd.appendChild(delBtn);

                tr.append(idTd, nameTd, emailTd, roleTd, activeTd, createdTd, actionsTd);
                tbody.appendChild(tr);
            });

            table.appendChild(tbody);
            wrap.appendChild(table);
            listEl.appendChild(wrap);

            if (el.adminUsersMeta) {
                const from = users.length ? offset + 1 : 0;
                const to = offset + users.length;
                el.adminUsersMeta.textContent = `${from}–${to} / ${state.adminUsers.total}`;
            }
            if (el.adminUsersPrev) el.adminUsersPrev.disabled = offset <= 0;
            if (el.adminUsersNext) el.adminUsersNext.disabled = offset + limit >= state.adminUsers.total;
        } catch (err) {
            listEl.innerHTML = `<div class="text-danger small">${R.escapeHtml(err.message)}</div>`;
        }
    }

    function init() {
        applyTheme(state.settings.theme);
        applyFont(state.settings.font);
        applyGuestUi();
        renderSuggestions();
        placeComposerInWelcome();
        syncSidebarUI();
        renderModeDropdown();
        renderModelOptions();
        renderConversationsList();
        updateProviderBanner();
        updateSendButtonState();
        bindEvents();
        loadAnnouncements(true);
    }

    init();
})();
