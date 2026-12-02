<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\I18n;
use App\Helpers\Logger;
use App\Helpers\Response;
use App\Middleware\AuthMiddleware;
use App\Models\AppSettingsModel;
use App\Models\AttachmentModel;
use App\Models\ConversationModel;
use App\Models\MessageModel;
use App\Models\ProviderModel;
use App\Models\SettingsModel;
use App\Models\TokenUsageModel;
use App\Models\UserModel;
use App\Services\AI\ProviderManager;
use App\Services\ContentRenderer\ContentRenderer;
use App\Services\Rag\KnowledgeService;
use App\Services\Security\GuestQuota;
use App\Services\Security\InputValidator;
use App\Services\Security\SessionService;

final class ChatController
{
    public function __construct(
        private AuthMiddleware $auth,
        private UserModel $userModel,
        private SettingsModel $settingsModel,
        private AppSettingsModel $appSettingsModel,
        private ConversationModel $conversationModel,
        private MessageModel $messageModel,
        private TokenUsageModel $tokenUsageModel,
        private ProviderModel $providerModel,
        private AttachmentModel $attachmentModel,
        private ProviderManager $providerManager,
        private ContentRenderer $renderer,
        private GuestQuota $guestQuota,
        private KnowledgeService $knowledgeService,
        private Logger $logger,
        private array $config
    ) {
    }

    public function index(): void
    {
        Response::applySecurityHeaders(true);
        SessionService::start();
        $basePath = $this->detectBasePath();
        $useQueryRoute = $this->shouldUseQueryRoute();
        $csrfToken = SessionService::csrfToken();
        $user = $this->auth->currentUser();
        $branding = $this->appSettingsModel->getPublicBranding();
        $appName = (string) ($branding['site_name'] ?? $this->config['app_name']);

        if (!$user) {
            $defaults = $this->settingsModel->defaults();
            $lang = I18n::normalizeLang($_SESSION['guest_lang'] ?? $defaults['language']);
            $dir = I18n::dir($lang);
            $i18n = I18n::all($lang);
            $ui = $this->interfaceSettings($lang);
            $welcomeTitle = $ui['title'];
            $welcomeAnimation = $ui['animation'];
            $suggestions = $ui['suggestions'];
            $themeAccent = $ui['accent'];
            $themeAccentHover = $ui['accent_hover'];
            $defaultFont = array_key_exists((string) $defaults['font'], $this->config['fonts'])
                ? (string) $defaults['font']
                : 'Inter';
            $themeDefault = $defaults['theme'];
            $font = $defaultFont;
            $fontCss = $this->config['fonts'][$font];
            $needsSetup = $this->userModel->countUsers() === 0;
            $allowRegistration = !empty($this->config['allow_registration']);
            $guestEnabled = !$needsSetup && empty($branding['maintenance_mode']) && $this->guestEnabled();
            $guestUrl = $useQueryRoute ? "{$basePath}/index.php?_route=/" : "{$basePath}/";
            $loginUrl = $useQueryRoute ? "{$basePath}/index.php?_route=/&auth=1" : "{$basePath}/?auth=1";

            if (!$guestEnabled || isset($_GET['auth'])) {
                require $this->config['templates_path'] . DIRECTORY_SEPARATOR . 'auth' . DIRECTORY_SEPARATOR . 'auth.php';
                return;
            }

            // Account-less guest chat: ephemeral conversation with a daily quota.
            $isGuest = true;
            $guestId = GuestQuota::ensureGuestId();
            $guestLimit = $this->guestDailyLimit();
            $guestUsed = $this->guestQuota->used($guestId);
            $guestQuotaInfo = [
                'limit' => $guestLimit,
                'used' => $guestUsed,
                'remaining' => max(0, $guestLimit - $guestUsed),
            ];
            $guestMode = $this->guestModeKey();
            $settings = [
                'user_id' => 0,
                'theme' => $defaults['theme'],
                'language' => $lang,
                'font' => $defaultFont,
                'sidebar_open' => 0,
                'active_mode' => $guestMode,
            ];
            $font = $defaultFont;
            $fontCss = $this->config['fonts'][$font];
            $user = [
                'id' => 0,
                'name' => (string) ($i18n['guest_user'] ?? 'Guest'),
                'email' => '',
                'role' => 'guest',
                'is_active' => 1,
            ];
            $initialConversations = ['items' => [], 'total' => 0];
            $activeProviders = $this->providerModel->listActiveForChat();
            $modes = $this->providerModel->listModes();
            $fontsList = array_keys($this->config['fonts']);

            $bootstrap = [
                'basePath' => $basePath,
                'useQueryRoute' => $useQueryRoute,
                'csrfToken' => $csrfToken,
                'user' => $user,
                'settings' => $settings,
                'branding' => $branding,
                'i18n' => $i18n,
                'dir' => $dir,
                'fonts' => $this->config['fonts'],
                'conversations' => [],
                'conversationsTotal' => 0,
                'providers' => $activeProviders,
                'modes' => $modes,
                'guest' => true,
                'guestQuota' => $guestQuotaInfo,
                'loginUrl' => $loginUrl,
                'welcomeTitle' => $welcomeTitle,
                'welcomeCustom' => $ui['custom_title'],
                'welcomeAnimation' => $welcomeAnimation,
                'suggestions' => $suggestions,
                'suggestionsCustom' => $ui['suggestions_custom'],
                'themeAccent' => $themeAccent,
                'themeAccentHover' => $themeAccentHover,
            ];

            require $this->config['templates_path'] . DIRECTORY_SEPARATOR . 'layouts' . DIRECTORY_SEPARATOR . 'main.php';
            return;
        }

        $settings = $this->settingsModel->getForUser((int) $user['id']);
        $lang = I18n::normalizeLang((string) $settings['language']);
        $dir = I18n::dir($lang);
        $i18n = I18n::all($lang);
        $ui = $this->interfaceSettings($lang);
        $welcomeTitle = $ui['title'];
        $welcomeAnimation = $ui['animation'];
        $suggestions = $ui['suggestions'];
        $themeAccent = $ui['accent'];
        $themeAccentHover = $ui['accent_hover'];

        if (!empty($branding['maintenance_mode']) && ($user['role'] ?? '') !== 'admin') {
            require $this->config['templates_path'] . DIRECTORY_SEPARATOR . 'auth' . DIRECTORY_SEPARATOR . 'maintenance.php';
            return;
        }
        $font = array_key_exists((string) $settings['font'], $this->config['fonts'])
            ? (string) $settings['font']
            : 'Inter';
        $fontCss = $this->config['fonts'][$font];

        $initialConversations = $this->conversationModel->listForUser((int) $user['id'], 20, 0, '');
        $activeProviders = $this->providerModel->listActiveForChat();
        $modes = $this->providerModel->listModes();
        $fontsList = array_keys($this->config['fonts']);

        $bootstrap = [
            'basePath' => $basePath,
            'useQueryRoute' => $useQueryRoute,
            'csrfToken' => $csrfToken,
            'user' => $user,
            'settings' => $settings,
            'branding' => $branding,
            'i18n' => $i18n,
            'dir' => $dir,
            'fonts' => $this->config['fonts'],
            'conversations' => $initialConversations['items'],
            'conversationsTotal' => $initialConversations['total'],
            'providers' => $activeProviders,
            'modes' => $modes,
            'welcomeTitle' => $welcomeTitle,
            'welcomeCustom' => $ui['custom_title'],
            'welcomeAnimation' => $welcomeAnimation,
            'suggestions' => $suggestions,
            'suggestionsCustom' => $ui['suggestions_custom'],
            'themeAccent' => $themeAccent,
            'themeAccentHover' => $themeAccentHover,
        ];

        require $this->config['templates_path'] . DIRECTORY_SEPARATOR . 'layouts' . DIRECTORY_SEPARATOR . 'main.php';
    }

    private function dailyTokenLimit(): int
    {
        return max(0, (int) $this->appSettingsModel->get('daily_token_limit', '0'));
    }

    private function enforceDailyTokenLimit(int $userId): bool
    {
        $limit = $this->dailyTokenLimit();
        if ($limit <= 0) {
            return true;
        }

        $used = $this->tokenUsageModel->usedToday($userId);
        if ($used < $limit) {
            return true;
        }

        $i18n = I18n::all($this->userLanguage($userId));
        $template = (string) ($i18n['daily_token_limit_reached'] ?? 'Daily token limit reached ({used}/{limit}). Try again tomorrow.');
        $message = str_replace(['{used}', '{limit}'], [(string) $used, (string) $limit], $template);
        Response::error($message, 429);

        return false;
    }

    private function guestEnabled(): bool
    {
        $default = !empty($this->config['guest']['enabled']) ? '1' : '0';

        return $this->appSettingsModel->get('guest_chat_enabled', $default) === '1';
    }

    private function guestDailyLimit(): int
    {
        $default = (string) max(0, (int) ($this->config['guest']['daily_messages'] ?? 10));

        return max(0, (int) $this->appSettingsModel->get('guest_daily_messages', $default));
    }

    private function guestModeKey(): string
    {
        $default = (string) ($this->config['guest']['mode_key'] ?? 'fast');
        $mode = $this->appSettingsModel->get('guest_mode_key', $default);

        return in_array($mode, $this->config['modes'], true) ? $mode : 'fast';
    }

    /**
     * @return array{title:string, custom_title:bool, animation:bool, suggestions:array<int,array<string,mixed>>, suggestions_custom:bool, accent:string, accent_hover:string}
     */
    private function interfaceSettings(string $lang): array
    {
        $i18n = I18n::all($lang);

        $titles = [];
        $titlesDecoded = json_decode((string) $this->appSettingsModel->get('welcome_titles_json', '{}'), true);
        if (is_array($titlesDecoded)) {
            foreach (['en', 'ar', 'fr'] as $code) {
                $value = trim((string) ($titlesDecoded[$code] ?? ''));
                if ($value !== '') {
                    $titles[$code] = mb_substr($value, 0, 120, 'UTF-8');
                }
            }
        }

        $legacyTitle = trim((string) $this->appSettingsModel->get('welcome_title', ''));
        $title = $titles[$lang] ?? $legacyTitle;
        $customTitle = $title !== '';
        if (!$customTitle) {
            $title = (string) ($i18n['welcome_title'] ?? "What's on the agenda today?");
        }

        $animation = $this->appSettingsModel->get('welcome_animation', '1') === '1';
        $suggestionsEnabled = $this->appSettingsModel->get('suggestions_enabled', '1') === '1';

        $defaults = [];
        $defaultIcons = ['bi-image', 'bi-code-slash', 'bi-layers'];
        for ($i = 1; $i <= 3; $i++) {
            $defaults[] = [
                'title' => (string) ($i18n['suggest_' . $i . '_title'] ?? ''),
                'prompt' => (string) ($i18n['suggest_' . $i . '_prompt'] ?? ''),
                'icon' => $defaultIcons[$i - 1],
                'enabled' => true,
            ];
        }

        $perLanguage = json_decode((string) $this->appSettingsModel->get('suggestions_i18n_json', '{}'), true);
        $perLanguageList = is_array($perLanguage)
            ? $this->normalizeSuggestionList($perLanguage[$lang] ?? [])
            : [];

        $legacyRaw = (string) $this->appSettingsModel->get('suggestions_json', '');
        $legacyList = $legacyRaw !== ''
            ? $this->normalizeSuggestionList(json_decode($legacyRaw, true))
            : [];

        if ($perLanguageList !== []) {
            $suggestions = $perLanguageList;
            $custom = true;
        } elseif ($legacyList !== []) {
            $suggestions = $legacyList;
            $custom = true;
        } else {
            $suggestions = $defaults;
            $custom = false;
        }

        $suggestions = array_values(array_filter($suggestions, static fn (array $s): bool => !empty($s['enabled'])));
        if (!$suggestionsEnabled) {
            $suggestions = [];
        }

        $accent = (string) $this->appSettingsModel->get('theme_accent', '#2684FF');
        $accentHover = (string) $this->appSettingsModel->get('theme_accent_hover', '#1A73E8');
        if (!preg_match('/^#[0-9a-fA-F]{6}$/', $accent)) {
            $accent = '#2684FF';
        }
        if (!preg_match('/^#[0-9a-fA-F]{6}$/', $accentHover)) {
            $accentHover = '#1A73E8';
        }

        return [
            'title' => $title,
            'custom_title' => $customTitle,
            'animation' => $animation,
            'suggestions' => $suggestions,
            'suggestions_custom' => $custom,
            'accent' => $accent,
            'accent_hover' => $accentHover,
        ];
    }

    /**
     * @param mixed $items
     * @return array<int, array<string, mixed>>
     */
    private function normalizeSuggestionList($items): array
    {
        if (!is_array($items)) {
            return [];
        }

        $out = [];
        foreach (array_slice($items, 0, 6) as $item) {
            if (!is_array($item)) {
                continue;
            }
            $title = trim((string) ($item['title'] ?? ''));
            $prompt = trim((string) ($item['prompt'] ?? ''));
            if ($title === '' || $prompt === '') {
                continue;
            }
            $icon = (string) ($item['icon'] ?? 'bi-image');
            if (!preg_match('/^bi-[a-z0-9-]{1,40}$/', $icon)) {
                $icon = 'bi-image';
            }
            $out[] = [
                'title' => mb_substr($title, 0, 80, 'UTF-8'),
                'prompt' => mb_substr($prompt, 0, 500, 'UTF-8'),
                'icon' => $icon,
                'enabled' => !empty($item['enabled']),
            ];
        }

        return $out;
    }

    public function listConversations(): void
    {
        $user = $this->auth->requireUser();
        if (!$user) {
            return;
        }

        $limit = isset($_GET['limit']) ? max(1, min(100, (int) $_GET['limit'])) : 20;
        $offset = isset($_GET['offset']) ? max(0, (int) $_GET['offset']) : 0;
        $search = isset($_GET['q']) ? InputValidator::cleanString((string) $_GET['q'], 120, true, 'search') : '';

        $res = $this->conversationModel->listForUser((int) $user['id'], $limit, $offset, $search);
        Response::json(['ok' => true, 'items' => $res['items'], 'total' => $res['total']]);
    }

    public function createConversation(): void
    {
        $user = $this->auth->requireUser();
        if (!$user || !$this->auth->requireCsrf() || !$this->auth->enforceRateLimit('api', (int) $user['id'])) {
            return;
        }

        $body = $this->readJsonBody();
        $modeKey = isset($body['mode_key']) && in_array($body['mode_key'], $this->config['modes'], true)
            ? (string) $body['mode_key']
            : 'fast';
        $providerId = isset($body['provider_id']) && (int) $body['provider_id'] > 0 ? (int) $body['provider_id'] : null;
        $modelName = isset($body['model_name']) ? InputValidator::cleanString($body['model_name'], 120, true, 'model') : '';
        $isPrivate = !empty($body['is_private']) ? 1 : 0;
        $title = isset($body['title']) && trim((string) $body['title']) !== ''
            ? InputValidator::cleanString($body['title'], (int) $this->config['max_title_chars'], false, 'title')
            : 'New Chat';

        $conv = $this->conversationModel->create((int) $user['id'], $title, $modeKey, $providerId, $modelName, $isPrivate);
        Response::json(['ok' => true, 'conversation' => $conv], 201);
    }

    public function getConversation(int $id): void
    {
        $user = $this->auth->requireUser();
        if (!$user) {
            return;
        }

        $conv = $this->conversationModel->findOwned($id, (int) $user['id']);
        if (!$conv) {
            Response::error('Conversation not found.', 404);
            return;
        }

        $messages = $this->messageModel->listByConversation($id, (int) $user['id']);
        $assistantIds = [];
        foreach ($messages as &$m) {
            $m['attachments'] = json_decode((string) $m['attachments_json'], true) ?: [];
            unset($m['attachments_json']);
            if ($m['role'] === 'assistant') {
                $m['rendered_html'] = $this->renderer->render((string) $m['content']);
                $assistantIds[] = (int) $m['id'];
            }
        }
        unset($m);

        if ($assistantIds !== []) {
            $grouped = $this->knowledgeService->sourcesForMessages($assistantIds);
            foreach ($messages as &$m) {
                if (isset($grouped[(int) $m['id']])) {
                    $m['sources'] = $this->filterCitedSources($grouped[(int) $m['id']], (string) $m['content']);
                }
            }
            unset($m);
        }

        $conv['kb_ids'] = $this->knowledgeService->conversationKbIds($id);

        Response::json(['ok' => true, 'conversation' => $conv, 'messages' => $messages]);
    }

    public function pinConversation(int $id): void
    {
        $user = $this->auth->requireUser();
        if (!$user || !$this->auth->requireCsrf()) {
            return;
        }

        $body = $this->readJsonBody();
        $pinned = !empty($body['pinned']);

        if (!$this->conversationModel->setPinnedOwned($id, (int) $user['id'], $pinned)) {
            Response::error('Conversation not found.', 404);
            return;
        }

        Response::json(['ok' => true, 'pinned' => $pinned]);
    }

    public function renameConversation(int $id): void
    {
        $user = $this->auth->requireUser();
        if (!$user || !$this->auth->requireCsrf()) {
            return;
        }

        $body = $this->readJsonBody();
        try {
            $title = InputValidator::cleanString($body['title'] ?? '', (int) $this->config['max_title_chars'], false, 'title');
        } catch (\InvalidArgumentException $e) {
            Response::error($e->getMessage(), 422);
            return;
        }

        if (!$this->conversationModel->renameOwned($id, (int) $user['id'], $title)) {
            Response::error('Conversation not found.', 404);
            return;
        }

        Response::json(['ok' => true, 'title' => $title]);
    }

    public function deleteConversation(int $id): void
    {
        $user = $this->auth->requireUser();
        if (!$user || !$this->auth->requireCsrf()) {
            return;
        }

        if (!$this->conversationModel->deleteOwned($id, (int) $user['id'])) {
            Response::error('Conversation not found.', 404);
            return;
        }

        Response::json(['ok' => true]);
    }

    public function exportConversation(int $id): void
    {
        $user = $this->auth->requireUser();
        if (!$user) {
            return;
        }

        $conv = $this->conversationModel->findOwned($id, (int) $user['id']);
        if (!$conv) {
            Response::error('Conversation not found.', 404);
            return;
        }

        $messages = $this->messageModel->listByConversation($id, (int) $user['id']);
        $format = strtolower((string) ($_GET['format'] ?? 'md')) === 'json' ? 'json' : 'md';
        $safeTitle = preg_replace('/[^a-zA-Z0-9_-]+/', '-', (string) $conv['title']) ?: 'chat-' . $id;
        $filename = trim($safeTitle, '-') . '.' . $format;

        Response::applySecurityHeaders(false);
        if ($format === 'json') {
            $payload = json_encode(['conversation' => $conv, 'messages' => $messages], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}';
            if (class_exists(\Flight::class, false)) {
                \Flight::response()
                    ->header('Content-Type', 'application/json; charset=UTF-8')
                    ->header('Content-Disposition', 'attachment; filename="' . $filename . '"');
            }
            header('Content-Type: application/json; charset=UTF-8');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            echo $payload;
            return;
        }

        $md = '# ' . (string) $conv['title'] . "\n\n";
        foreach ($messages as $m) {
            $roleLabel = $m['role'] === 'assistant' ? 'Assistant' : 'User';
            $md .= "## {$roleLabel}\n\n" . (string) $m['content'] . "\n\n---\n\n";
        }
        if (class_exists(\Flight::class, false)) {
            \Flight::response()
                ->header('Content-Type', 'text/markdown; charset=UTF-8')
                ->header('Content-Disposition', 'attachment; filename="' . $filename . '"');
        }
        header('Content-Type: text/markdown; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        echo $md;
    }

    public function deleteMessage(int $id): void
    {
        $user = $this->auth->requireUser();
        if (!$user || !$this->auth->requireCsrf()) {
            return;
        }

        if (!$this->messageModel->deleteOwned($id, (int) $user['id'])) {
            Response::error('Message not found.', 404);
            return;
        }

        Response::json(['ok' => true]);
    }

    /**
     * Edit an existing user message, truncate messages after it, and stream a fresh AI reply.
     */
    public function editAndStream(int $messageId): void
    {
        $user = $this->auth->requireUser();
        if (!$user || !$this->auth->requireCsrf() || !$this->auth->enforceRateLimit('chat', (int) $user['id'])) {
            return;
        }

        if (!$this->enforceDailyTokenLimit((int) $user['id'])) {
            return;
        }

        $msg = $this->messageModel->findOwned($messageId, (int) $user['id']);
        if (!$msg || $msg['role'] !== 'user') {
            Response::error('User message not found.', 404);
            return;
        }

        $body = $this->readJsonBody();
        try {
            $newContent = InputValidator::cleanMessageText($body['content'] ?? '', (int) $this->config['max_message_chars']);
        } catch (\InvalidArgumentException $e) {
            Response::error($e->getMessage(), 422);
            return;
        }

        $convId = (int) $msg['conversation_id'];
        $conv = $this->conversationModel->findOwned($convId, (int) $user['id']);
        if (!$conv) {
            Response::error('Conversation not found.', 404);
            return;
        }

        $this->messageModel->updateAndTruncateAfter($messageId, $convId, $newContent);

        $kbIds = $this->knowledgeService->conversationKbIds($convId);
        $rag = $this->knowledgeService->retrieve($kbIds, $newContent);
        $strictBlocked = $this->knowledgeService->isStrict() && $kbIds !== [] && $rag['sources'] === [];

        $modeKey = isset($body['mode_key']) && in_array($body['mode_key'], $this->config['modes'], true)
            ? (string) $body['mode_key']
            : (string) $conv['mode_key'];
        $providerId = isset($body['provider_id']) && (int) $body['provider_id'] > 0
            ? (int) $body['provider_id']
            : ($conv['provider_id'] ? (int) $conv['provider_id'] : null);
        $modelName = isset($body['model_name']) && trim((string) $body['model_name']) !== ''
            ? InputValidator::cleanString($body['model_name'], 120, true, 'model')
            : (string) $conv['model_name'];

        $this->streamAssistantForConversation((int) $user['id'], $conv, $modeKey, $providerId, $modelName, $messageId, $rag['context'], $rag['sources'], $strictBlocked);
    }

    /**
     * Regenerate the latest assistant response in a conversation.
     */
    public function regenerateStream(int $conversationId): void
    {
        $user = $this->auth->requireUser();
        if (!$user || !$this->auth->requireCsrf() || !$this->auth->enforceRateLimit('chat', (int) $user['id'])) {
            return;
        }

        if (!$this->enforceDailyTokenLimit((int) $user['id'])) {
            return;
        }

        $conv = $this->conversationModel->findOwned($conversationId, (int) $user['id']);
        if (!$conv) {
            Response::error('Conversation not found.', 404);
            return;
        }

        $messages = $this->messageModel->listByConversation($conversationId, (int) $user['id']);
        if ($messages === []) {
            Response::error('Conversation has no messages to regenerate.', 422);
            return;
        }

        $last = end($messages);
        if ($last['role'] === 'assistant') {
            $this->messageModel->deleteFromMessage((int) $last['id'], $conversationId);
        }

        $query = '';
        foreach (array_reverse($messages) as $m) {
            if (($m['role'] ?? '') === 'user') {
                $query = (string) $m['content'];
                break;
            }
        }
        $kbIds = $this->knowledgeService->conversationKbIds($conversationId);
        $rag = $this->knowledgeService->retrieve($kbIds, $query);
        $strictBlocked = $this->knowledgeService->isStrict() && $kbIds !== [] && $rag['sources'] === [];

        $body = $this->readJsonBody();
        $modeKey = isset($body['mode_key']) && in_array($body['mode_key'], $this->config['modes'], true)
            ? (string) $body['mode_key']
            : (string) $conv['mode_key'];
        $providerId = isset($body['provider_id']) && (int) $body['provider_id'] > 0
            ? (int) $body['provider_id']
            : ($conv['provider_id'] ? (int) $conv['provider_id'] : null);
        $modelName = isset($body['model_name']) && trim((string) $body['model_name']) !== ''
            ? InputValidator::cleanString($body['model_name'], 120, true, 'model')
            : (string) $conv['model_name'];

        $this->streamAssistantForConversation((int) $user['id'], $conv, $modeKey, $providerId, $modelName, null, $rag['context'], $rag['sources'], $strictBlocked);
    }

    /**
     * Send a new user message (creating conversation if needed) and stream the AI response via SSE.
     */
    public function sendStream(): void
    {
        $user = $this->auth->currentUser();
        $isGuest = false;
        if (!$user) {
            if (!$this->guestEnabled()) {
                Response::error('Authentication required.', 401);
                return;
            }
            $isGuest = true;
        }

        $userId = $user ? (int) $user['id'] : 0;
        if (!$this->auth->requireCsrf() || !$this->auth->enforceRateLimit('chat', $user ? $userId : null)) {
            return;
        }

        $body = $this->readJsonBody();
        try {
            $content = InputValidator::cleanMessageText($body['content'] ?? '', (int) $this->config['max_message_chars']);
        } catch (\InvalidArgumentException $e) {
            Response::error($e->getMessage(), 422);
            return;
        }

        if ($isGuest) {
            $this->streamGuest($content, $body);
            return;
        }

        if (!$this->enforceDailyTokenLimit($userId)) {
            return;
        }

        $modeKey = isset($body['mode_key']) && in_array($body['mode_key'], $this->config['modes'], true)
            ? (string) $body['mode_key']
            : 'fast';
        $providerId = isset($body['provider_id']) && (int) $body['provider_id'] > 0 ? (int) $body['provider_id'] : null;
        $modelName = isset($body['model_name']) ? InputValidator::cleanString($body['model_name'], 120, true, 'model') : '';
        $isPrivate = !empty($body['is_private']) ? 1 : 0;

        if ($isPrivate === 1) {
            $ephemeralHistory = is_array($body['history'] ?? null) ? $body['history'] : [];
            $this->streamEphemeralPrivate($userId, $content, $ephemeralHistory, $modeKey, $providerId, $modelName);
            return;
        }

        $convId = isset($body['conversation_id']) && (int) $body['conversation_id'] > 0 ? (int) $body['conversation_id'] : null;

        if ($convId !== null) {
            $conv = $this->conversationModel->findOwned($convId, $userId);
            if (!$conv) {
                Response::error('Conversation not found.', 404);
                return;
            }
            $this->conversationModel->updateSelectionOwned($convId, $userId, $modeKey, $providerId, $modelName);
        } else {
            $title = $this->generateTitle($content);
            $conv = $this->conversationModel->create($userId, $title, $modeKey, $providerId, $modelName, $isPrivate);
            $convId = (int) $conv['id'];
        }

        // Knowledge base selection (optional)
        if (array_key_exists('kb_ids', $body)) {
            $kbIds = $this->knowledgeService->filterAccessibleIds(
                is_array($body['kb_ids']) ? $body['kb_ids'] : [],
                $userId,
                ($user['role'] ?? '') === 'admin'
            );
            $this->knowledgeService->setConversationKbs($convId, $kbIds);
        } else {
            $kbIds = $this->knowledgeService->conversationKbIds($convId);
        }
        $rag = $this->knowledgeService->retrieve($kbIds, $content);
        $strictBlocked = $this->knowledgeService->isStrict() && $kbIds !== [] && $rag['sources'] === [];

        // Validate owned attachment IDs
        $attachmentIds = is_array($body['attachment_ids'] ?? null) ? $body['attachment_ids'] : [];
        $attachments = $this->attachmentModel->findManyOwned($attachmentIds, $userId);
        $attachmentMeta = array_map(static fn (array $a): array => [
            'id' => (int) $a['id'],
            'original_name' => $a['original_name'],
            'mime_type' => $a['mime_type'],
            'size_bytes' => (int) $a['size_bytes'],
        ], $attachments);

        $userMsg = $this->messageModel->create(
            $convId,
            'user',
            $content,
            $attachmentMeta,
            $providerId,
            $modelName,
            $modeKey
        );

        $this->streamAssistantForConversation($userId, $conv, $modeKey, $providerId, $modelName, (int) $userMsg['id'], $rag['context'], $rag['sources'], $strictBlocked);
    }

    private function streamAssistantForConversation(
        int $userId,
        array $conv,
        string $modeKey,
        ?int $providerId,
        string $modelName,
        ?int $userMessageId,
        string $ragContext = '',
        array $ragSources = [],
        bool $strictBlocked = false
    ): void {
        $convId = (int) $conv['id'];

        // Release session lock before external HTTP call so parallel UI requests never stall
        session_write_close();

        Response::applySecurityHeaders(false);
        header('Content-Type: text/event-stream; charset=UTF-8');
        header('Cache-Control: no-cache, no-transform');
        header('Connection: keep-alive');
        header('X-Accel-Buffering: no');

        while (ob_get_level() > 0) {
            @ob_end_flush();
        }
        // Keep one buffer so Flight's own ob_get_clean() at the end returns a string.
        ob_start();
        if (class_exists(\Flight::class, false)) {
            \Flight::response()->markAsSent();
        }

        $this->emitSse('meta', [
            'conversation' => $conv,
            'user_message_id' => $userMessageId,
        ]);

        // Build full message context (including text, multimodal images & PDFs)
        $historyRows = $this->messageModel->listByConversation($convId, $userId);
        $contextMessages = [];
        foreach ($historyRows as $row) {
            $text = (string) $row['content'];
            $images = [];
            $files = [];
            $attList = json_decode((string) $row['attachments_json'], true);
            if (is_array($attList) && $attList !== []) {
                $attPayload = $this->buildAttachmentContext($attList, $userId);
                $text .= $attPayload['text'];
                $images = $attPayload['images'];
                $files = $attPayload['files'];
            }
            $entry = [
                'role' => (string) $row['role'],
                'content' => $text,
            ];
            if ($images !== []) {
                $entry['images'] = $images;
            }
            if ($files !== []) {
                $entry['files'] = $files;
            }
            $contextMessages[] = $entry;
        }

        try {
            $startedAt = microtime(true);

            if ($strictBlocked) {
                $refusal = $this->strictRefusalText($userId);
                $this->emitSse('chunk', ['text' => $refusal]);
                $result = [
                    'content' => $refusal,
                    'tokens_used' => 0,
                    'model' => $modelName,
                    'provider_id' => $providerId,
                ];
            } else {
                $result = $this->providerManager->stream(
                    $modeKey,
                    $providerId,
                    $modelName,
                    $contextMessages,
                    function (string $chunk): void {
                        $this->emitSse('chunk', ['text' => $chunk]);
                    },
                    $ragContext
                );
            }
            $durationMs = max(1, (int) round((microtime(true) - $startedAt) * 1000));
            $tokensUsed = (int) ($result['tokens_used'] ?? 0);
            $tokensPerSec = $tokensUsed > 0 ? round($tokensUsed / ($durationMs / 1000), 1) : 0.0;
            $this->tokenUsageModel->add($userId, $tokensUsed);

            $assistantContent = trim($result['content']) !== '' ? $result['content'] : '(Empty response)';

            if (!$strictBlocked && $this->knowledgeService->isStrict() && $ragSources !== []
                && $this->extractCitationNumbers($assistantContent) === []) {
                $assistantContent .= "\n\n> ⚠️ " . $this->strictUncitedText($userId);
            }

            if (!$strictBlocked && $ragSources !== []) {
                $ragSources = $this->filterCitedSources($ragSources, $assistantContent);
            }
            $savedMsg = $this->messageModel->create(
                $convId,
                'assistant',
                $assistantContent,
                [],
                $result['provider_id'] ?? $providerId,
                $result['model'] ?? $modelName,
                $modeKey,
                $tokensUsed,
                $durationMs
            );
            $this->conversationModel->touchOwned($convId, $userId);

            if ($ragSources !== [] && (int) $savedMsg['id'] > 0) {
                $this->knowledgeService->storeSources((int) $savedMsg['id'], $ragSources);
            }

            $this->emitSse('done', [
                'conversation_id' => $convId,
                'message' => [
                    'id' => (int) $savedMsg['id'],
                    'role' => 'assistant',
                    'content' => $assistantContent,
                    'rendered_html' => $this->renderer->render($assistantContent),
                    'model_name' => $savedMsg['model_name'],
                    'mode_key' => $savedMsg['mode_key'],
                    'tokens_used' => (int) ($savedMsg['tokens_used'] ?? 0),
                    'duration_ms' => (int) ($savedMsg['duration_ms'] ?? $durationMs),
                    'tokens_per_sec' => $tokensPerSec,
                    'created_at' => $savedMsg['created_at'],
                    'sources' => $ragSources,
                ],
            ]);
        } catch (\Throwable $e) {
            $this->logger->error('AI stream failed', [
                'user_id' => $userId,
                'conversation_id' => $convId,
                'error' => $e->getMessage(),
            ]);

            $errorCode = $e->getMessage() === 'NO_ACTIVE_PROVIDER' ? 'NO_ACTIVE_PROVIDER' : 'PROVIDER_ERROR';
            $publicMsg = $errorCode === 'NO_ACTIVE_PROVIDER'
                ? 'No active AI provider is configured. Please ask an administrator to configure a provider in Settings.'
                : $e->getMessage();

            $this->emitSse('error', [
                'code' => $errorCode,
                'message' => $publicMsg,
            ]);
        }
    }

    private function streamGuest(string $content, array $body): void
    {
        $limit = $this->guestDailyLimit();
        $guestId = GuestQuota::ensureGuestId();
        $used = $this->guestQuota->used($guestId);

        if ($limit <= 0 || $used >= $limit || !$this->guestQuota->tryConsume($guestId, $limit)) {
            $i18n = I18n::all(I18n::normalizeLang($_SESSION['guest_lang'] ?? 'en'));
            Response::error((string) ($i18n['guest_limit_reached'] ?? 'Guest daily limit reached.'), 429);
            return;
        }

        $history = [];
        $rawHistory = is_array($body['history'] ?? null) ? array_slice($body['history'], -10) : [];
        foreach ($rawHistory as $item) {
            if (!is_array($item)) {
                continue;
            }
            $role = ($item['role'] ?? '') === 'assistant' ? 'assistant' : 'user';
            $text = trim((string) ($item['content'] ?? ''));
            if ($text !== '') {
                $history[] = ['role' => $role, 'content' => mb_substr($text, 0, 4000, 'UTF-8')];
            }
        }

        $remaining = max(0, $limit - $used - 1);
        $this->streamEphemeralPrivate(0, $content, $history, $this->guestModeKey(), null, '', $remaining);
    }

    private function streamEphemeralPrivate(
        int $userId,
        string $content,
        array $history,
        string $modeKey,
        ?int $providerId,
        string $modelName,
        ?int $guestRemaining = null
    ): void {
        session_write_close();

        Response::applySecurityHeaders(false);
        header('Content-Type: text/event-stream; charset=UTF-8');
        header('Cache-Control: no-cache, no-transform');
        header('Connection: keep-alive');
        header('X-Accel-Buffering: no');

        while (ob_get_level() > 0) {
            @ob_end_flush();
        }
        // Keep one buffer so Flight's own ob_get_clean() at the end returns a string.
        ob_start();
        if (class_exists(\Flight::class, false)) {
            \Flight::response()->markAsSent();
        }

        if ($guestRemaining !== null) {
            $this->emitSse('meta', [
                'conversation' => null,
                'user_message_id' => 0,
                'guest_remaining' => $guestRemaining,
            ]);
        }

        $contextMessages = [];
        foreach ($history as $item) {
            if (!is_array($item)) {
                continue;
            }
            $role = ($item['role'] ?? '') === 'assistant' ? 'assistant' : 'user';
            $text = trim((string) ($item['content'] ?? ''));
            if ($text !== '') {
                $contextMessages[] = ['role' => $role, 'content' => $text];
            }
        }
        $contextMessages[] = ['role' => 'user', 'content' => $content];

        try {
            $startedAt = microtime(true);
            $result = $this->providerManager->stream(
                $modeKey,
                $providerId,
                $modelName,
                $contextMessages,
                function (string $chunk): void {
                    $this->emitSse('chunk', ['text' => $chunk]);
                }
            );
            $durationMs = max(1, (int) round((microtime(true) - $startedAt) * 1000));
            $tokensUsed = (int) ($result['tokens_used'] ?? 0);
            $tokensPerSec = $tokensUsed > 0 ? round($tokensUsed / ($durationMs / 1000), 1) : 0.0;
            $this->tokenUsageModel->add($userId, $tokensUsed);
            $assistantContent = trim($result['content']) !== '' ? $result['content'] : '(Empty response)';

            $this->emitSse('done', [
                'conversation_id' => null,
                'guest_remaining' => $guestRemaining,
                'message' => [
                    'id' => 0,
                    'role' => 'assistant',
                    'content' => $assistantContent,
                    'rendered_html' => $this->renderer->render($assistantContent),
                    'model_name' => $result['model'] ?? $modelName,
                    'mode_key' => $modeKey,
                    'tokens_used' => $tokensUsed,
                    'duration_ms' => $durationMs,
                    'tokens_per_sec' => $tokensPerSec,
                ],
            ]);
        } catch (\Throwable $e) {
            $this->logger->error('Private AI stream failed', ['user_id' => $userId, 'error' => $e->getMessage()]);
            $errorCode = $e->getMessage() === 'NO_ACTIVE_PROVIDER' ? 'NO_ACTIVE_PROVIDER' : 'PROVIDER_ERROR';
            $publicMsg = $errorCode === 'NO_ACTIVE_PROVIDER'
                ? 'No active AI provider is configured. Please ask an administrator to configure a provider in Settings.'
                : $e->getMessage();
            $this->emitSse('error', ['code' => $errorCode, 'message' => $publicMsg]);
        }
    }

    /**
     * Keep only the excerpts actually cited in the answer (e.g. [2]).
     * Falls back to all retrieved excerpts, flagged as uncited.
     *
     * @param array<int, array<string, mixed>> $sources
     * @return array<int, array<string, mixed>>
     */
    private function filterCitedSources(array $sources, string $content): array
    {
        $citedNumbers = array_flip($this->extractCitationNumbers($content));
        $selected = [];

        if ($citedNumbers !== []) {
            foreach ($sources as $source) {
                $number = (int) ($source['number'] ?? 0);
                if ($number > 0 && isset($citedNumbers[$number])) {
                    $source['cited'] = true;
                    $selected[] = $source;
                }
            }
        }

        if ($selected === []) {
            foreach ($sources as $source) {
                $source['cited'] = false;
                $selected[] = $source;
            }
        }

        usort($selected, static function (array $a, array $b): int {
            return (int) ($a['number'] ?? 0) <=> (int) ($b['number'] ?? 0);
        });

        return $selected;
    }

    /**
     * @return array<int, int>
     */
    private function extractCitationNumbers(string $content): array
    {
        $numbers = [];
        if (!preg_match_all('/\[([0-9\s,\-–—]+)\]/u', $content, $matches)) {
            return [];
        }

        foreach ($matches[1] as $group) {
            $group = str_replace(['–', '—'], '-', $group);
            foreach (preg_split('/[,\s]+/', $group) ?: [] as $part) {
                if ($part === '') {
                    continue;
                }
                if (preg_match('/^(\d{1,2})\s*-\s*(\d{1,2})$/', $part, $range)) {
                    $start = (int) $range[1];
                    $end = (int) $range[2];
                    if ($end >= $start && $end - $start <= 20) {
                        for ($i = $start; $i <= $end; $i++) {
                            $numbers[$i] = true;
                        }
                    }
                } elseif (ctype_digit($part)) {
                    $number = (int) $part;
                    if ($number > 0 && $number <= 50) {
                        $numbers[$number] = true;
                    }
                }
            }
        }

        return array_keys($numbers);
    }

    private function strictRefusalText(int $userId): string
    {
        $i18n = I18n::all($this->userLanguage($userId));

        return (string) ($i18n['rag_strict_not_found'] ?? 'Not found in the knowledge base.');
    }

    private function strictUncitedText(int $userId): string
    {
        $i18n = I18n::all($this->userLanguage($userId));

        return (string) ($i18n['rag_strict_uncited'] ?? 'Strict mode: no source was cited.');
    }

    private function userLanguage(int $userId): string
    {
        try {
            $settings = $this->settingsModel->getForUser($userId);

            return I18n::normalizeLang((string) ($settings['language'] ?? 'en'));
        } catch (\Throwable) {
            return 'en';
        }
    }

    private function emitSse(string $event, array $data): void
    {
        echo "event: {$event}\n";
        echo 'data: ' . (json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}') . "\n\n";
        @ob_flush();
        @flush();
    }

    /**
     * @return array{text: string, images: array<int, array{mime_type: string, base64: string}>, files: array<int, array{mime_type: string, base64: string}>}
     */
    private function buildAttachmentContext(array $attList, int $userId): array
    {
        $ids = array_map(static fn (array $a): int => (int) ($a['id'] ?? 0), $attList);
        $records = $this->attachmentModel->findManyOwned($ids, $userId);
        if ($records === []) {
            return ['text' => '', 'images' => [], 'files' => []];
        }

        $snippets = [];
        $images = [];
        $files = [];
        $uploadsDir = (string) $this->config['uploads_path'];
        foreach ($records as $rec) {
            $mime = (string) $rec['mime_type'];
            $name = (string) $rec['original_name'];
            $path = $uploadsDir . DIRECTORY_SEPARATOR . basename((string) $rec['stored_name']);

            if (in_array($mime, ['image/png', 'image/jpeg', 'image/webp'], true)) {
                if (is_file($path) && is_readable($path)) {
                    $bytes = file_get_contents($path);
                    if (is_string($bytes) && $bytes !== '') {
                        $images[] = [
                            'mime_type' => $mime,
                            'base64' => base64_encode($bytes),
                        ];
                    }
                }
            } elseif ($mime === 'application/pdf') {
                if (is_file($path) && is_readable($path)) {
                    $bytes = file_get_contents($path);
                    if (is_string($bytes) && $bytes !== '') {
                        $files[] = [
                            'mime_type' => 'application/pdf',
                            'base64' => base64_encode($bytes),
                        ];
                    }
                }
                $snippets[] = "\n[Attached PDF: {$name}]";
            } elseif (in_array($mime, ['text/plain', 'text/markdown', 'text/csv', 'application/json'], true)) {
                if (is_file($path) && is_readable($path)) {
                    $raw = (string) file_get_contents($path, false, null, 0, 24000);
                    $snippets[] = "\n[Attached file: {$name}]\n```\n{$raw}\n```";
                }
            } else {
                $snippets[] = "\n[Attached file: {$name} ({$mime})]";
            }
        }
        return [
            'text' => implode("\n", $snippets),
            'images' => $images,
            'files' => $files,
        ];
    }

    private function generateTitle(string $prompt): string
    {
        $singleLine = trim((string) preg_replace('/\s+/u', ' ', $prompt));
        if (mb_strlen($singleLine, 'UTF-8') <= 56) {
            return $singleLine !== '' ? $singleLine : 'New Chat';
        }
        return mb_substr($singleLine, 0, 53, 'UTF-8') . '...';
    }

    private function detectBasePath(): string
    {
        $scriptName = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
        $requestPath = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
        $dir = rtrim(dirname($scriptName), '/');
        if ($dir === '' || $dir === '.') {
            return '';
        }
        if (str_ends_with($dir, '/public') && !str_starts_with($requestPath, $dir)) {
            return substr($dir, 0, -7);
        }
        return $dir;
    }

    private function shouldUseQueryRoute(): bool
    {
        $scriptName = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
        $requestPath = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
        $dir = rtrim(dirname($scriptName), '/');
        // Accessed explicitly under .../public/ without URL rewriting (e.g. Nginx localhost/educhat/public/)
        return str_ends_with($dir, '/public') && str_starts_with($requestPath, $dir);
    }

    private function readJsonBody(): array
    {
        $raw = file_get_contents('php://input');
        if (!is_string($raw) || $raw === '') {
            return [];
        }
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : [];
    }
}
