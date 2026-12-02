<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\I18n;
use App\Helpers\Cache;
use App\Helpers\Logger;
use App\Helpers\Response;
use App\Middleware\AuthMiddleware;
use App\Models\AppSettingsModel;
use App\Models\ProviderModel;
use App\Models\SettingsModel;
use App\Services\AI\ProviderManager;
use App\Services\Security\InputValidator;
use App\Services\Security\SsrfGuard;

final class SettingsController
{
    public function __construct(
        private AuthMiddleware $auth,
        private SettingsModel $settingsModel,
        private AppSettingsModel $appSettingsModel,
        private ProviderModel $providerModel,
        private ProviderManager $providerManager,
        private Logger $logger,
        private array $config,
        private \PDO $pdo
    ) {
    }

    public function updateUserSettings(): void
    {
        $user = $this->auth->requireUser();
        if (!$user || !$this->auth->requireCsrf() || !$this->auth->enforceRateLimit('api', (int) $user['id'])) {
            return;
        }

        $body = $this->readJsonBody();
        $updates = [];

        if (isset($body['theme']) && in_array($body['theme'], $this->config['themes'], true)) {
            $updates['theme'] = $body['theme'];
        }
        if (isset($body['language']) && in_array($body['language'], $this->config['languages'], true)) {
            $updates['language'] = $body['language'];
        }
        if (isset($body['font']) && array_key_exists((string) $body['font'], $this->config['fonts'])) {
            $updates['font'] = (string) $body['font'];
        }
        if (array_key_exists('sidebar_open', $body)) {
            $updates['sidebar_open'] = !empty($body['sidebar_open']) ? 1 : 0;
        }
        if (isset($body['active_mode']) && in_array($body['active_mode'], $this->config['modes'], true)) {
            $updates['active_mode'] = $body['active_mode'];
        }

        $saved = $this->settingsModel->updateForUser((int) $user['id'], $updates);
        $lang = I18n::normalizeLang((string) $saved['language']);

        Response::json([
            'ok' => true,
            'settings' => $saved,
            'i18n' => I18n::all($lang),
            'dir' => I18n::dir($lang),
        ]);
    }

    public function getAdminConfig(): void
    {
        $admin = $this->auth->requireAdmin();
        if (!$admin) {
            return;
        }

        $allApp = $this->appSettingsModel->getAll();
        $platform = [
            'site_name' => ($allApp['site_name'] ?? '') !== '' ? $allApp['site_name'] : 'PHP WebUI',
            'has_logo' => ($allApp['logo_stored_name'] ?? '') !== '',
            'has_favicon' => ($allApp['favicon_stored_name'] ?? '') !== '',
            'global_system_prompt' => $allApp['global_system_prompt'] ?? '',
            'footer_text' => $allApp['footer_text'] ?? '',
            'show_token_counter' => ($allApp['show_token_counter'] ?? '1') === '1',
            'maintenance_mode' => ($allApp['maintenance_mode'] ?? '0') === '1',
            'maintenance_message' => $allApp['maintenance_message'] ?? '',
            'external_api_enabled' => ($allApp['external_api_enabled'] ?? '0') === '1',
            'external_api_key_prefix' => $allApp['external_api_key_prefix'] ?? '',
            'allow_registration' => ($allApp['allow_registration'] ?? '1') === '1',
            'daily_token_limit' => (int) ($allApp['daily_token_limit'] ?? 0),
            'guest_chat_enabled' => ($allApp['guest_chat_enabled'] ?? '0') === '1',
            'guest_daily_messages' => (int) ($allApp['guest_daily_messages'] ?? 10),
            'guest_mode_key' => (string) ($allApp['guest_mode_key'] ?? 'fast'),
            'welcome_title' => (string) ($allApp['welcome_title'] ?? ''),
            'welcome_titles' => $this->decodeTitleMap((string) ($allApp['welcome_titles_json'] ?? '{}')),
            'welcome_animation' => ($allApp['welcome_animation'] ?? '1') === '1',
            'suggestions_enabled' => ($allApp['suggestions_enabled'] ?? '1') === '1',
            'suggestions' => $this->decodeSuggestions((string) ($allApp['suggestions_json'] ?? '')),
            'suggestions_i18n' => $this->decodeSuggestionsMap((string) ($allApp['suggestions_i18n_json'] ?? '{}')),
            'theme_preset' => (string) ($allApp['theme_preset'] ?? 'default'),
            'theme_accent' => (string) ($allApp['theme_accent'] ?? '#2684FF'),
            'theme_accent_hover' => (string) ($allApp['theme_accent_hover'] ?? '#1A73E8'),
            'default_theme' => in_array(($allApp['default_theme'] ?? ''), ['dark', 'light', 'system'], true)
                ? (string) $allApp['default_theme']
                : 'dark',
            'default_language' => I18n::normalizeLang((string) ($allApp['default_language'] ?? 'en')),
            'default_font' => (string) ($allApp['default_font'] ?? 'Inter'),
        ];

        Response::json([
            'ok' => true,
            'providers' => $this->providerModel->listAllForAdmin(),
            'modes' => $this->providerModel->listModes(),
            'drivers' => $this->config['drivers'],
            'platform' => $platform,
        ]);
    }

    public function savePlatformSettings(): void
    {
        $admin = $this->auth->requireAdmin();
        if (!$admin || !$this->auth->requireCsrf()) {
            return;
        }

        $body = $this->readJsonBody();
        $updates = [];
        try {
            if (array_key_exists('site_name', $body)) {
                $updates['site_name'] = InputValidator::cleanString($body['site_name'] ?? 'PHP WebUI', 60, false, 'site name');
            }
            if (array_key_exists('global_system_prompt', $body)) {
                $updates['global_system_prompt'] = InputValidator::cleanString($body['global_system_prompt'] ?? '', 8000, true, 'global system prompt');
            }
            if (array_key_exists('footer_text', $body)) {
                $updates['footer_text'] = InputValidator::cleanString($body['footer_text'] ?? '', 300, true, 'footer text');
            }
            if (array_key_exists('default_theme', $body)) {
                $theme = (string) $body['default_theme'];
                $updates['default_theme'] = in_array($theme, ['dark', 'light', 'system'], true) ? $theme : 'dark';
            }
            if (array_key_exists('default_language', $body)) {
                $updates['default_language'] = I18n::normalizeLang((string) ($body['default_language'] ?? 'en'));
            }
            if (array_key_exists('default_font', $body)) {
                $font = (string) ($body['default_font'] ?? '');
                $updates['default_font'] = array_key_exists($font, $this->config['fonts']) ? $font : 'Inter';
            }
            if (array_key_exists('maintenance_message', $body)) {
                $updates['maintenance_message'] = InputValidator::cleanString($body['maintenance_message'] ?? '', 300, true, 'maintenance message');
            }
        } catch (\InvalidArgumentException $e) {
            Response::error($e->getMessage(), 422);
            return;
        }

        if (array_key_exists('show_token_counter', $body)) {
            $updates['show_token_counter'] = !empty($body['show_token_counter']) ? '1' : '0';
        }
        if (array_key_exists('external_api_enabled', $body)) {
            $updates['external_api_enabled'] = !empty($body['external_api_enabled']) ? '1' : '0';
        }
        if (array_key_exists('maintenance_mode', $body)) {
            $updates['maintenance_mode'] = !empty($body['maintenance_mode']) ? '1' : '0';
        }
        if (array_key_exists('allow_registration', $body)) {
            $updates['allow_registration'] = !empty($body['allow_registration']) ? '1' : '0';
        }
        if (array_key_exists('daily_token_limit', $body)) {
            $updates['daily_token_limit'] = (string) max(0, (int) $body['daily_token_limit']);
        }
        if (array_key_exists('guest_chat_enabled', $body)) {
            $updates['guest_chat_enabled'] = !empty($body['guest_chat_enabled']) ? '1' : '0';
        }
        if (array_key_exists('guest_daily_messages', $body)) {
            $updates['guest_daily_messages'] = (string) max(0, min(1000, (int) $body['guest_daily_messages']));
        }
        if (array_key_exists('guest_mode_key', $body)) {
            $guestMode = InputValidator::cleanString($body['guest_mode_key'] ?? 'fast', 20, false, 'guest mode');
            if (in_array($guestMode, $this->config['modes'], true)) {
                $updates['guest_mode_key'] = $guestMode;
            }
        }
        if (array_key_exists('welcome_title', $body)) {
            $updates['welcome_title'] = InputValidator::cleanString((string) ($body['welcome_title'] ?? ''), 120, true, 'welcome title');
        }
        if (array_key_exists('welcome_titles', $body)) {
            $updates['welcome_titles_json'] = $this->sanitizeTitleMap($body['welcome_titles']);
        }
        if (array_key_exists('suggestions_i18n', $body)) {
            $updates['suggestions_i18n_json'] = $this->sanitizeSuggestionsMap($body['suggestions_i18n']);
        }
        if (array_key_exists('welcome_animation', $body)) {
            $updates['welcome_animation'] = !empty($body['welcome_animation']) ? '1' : '0';
        }
        if (array_key_exists('suggestions_enabled', $body)) {
            $updates['suggestions_enabled'] = !empty($body['suggestions_enabled']) ? '1' : '0';
        }
        if (array_key_exists('suggestions', $body)) {
            $updates['suggestions_json'] = $this->sanitizeSuggestions($body['suggestions']);
        }
        if (array_key_exists('theme_preset', $body)) {
            $preset = (string) $body['theme_preset'];
            if (in_array($preset, ['default', 'ocean', 'violet', 'emerald', 'rose', 'amber', 'custom'], true)) {
                $updates['theme_preset'] = $preset;
            }
        }
        if (array_key_exists('theme_accent', $body)) {
            $accent = (string) $body['theme_accent'];
            if (preg_match('/^#[0-9a-fA-F]{6}$/', $accent)) {
                $updates['theme_accent'] = strtoupper($accent);
            }
        }
        if (array_key_exists('theme_accent_hover', $body)) {
            $accentHover = (string) $body['theme_accent_hover'];
            if (preg_match('/^#[0-9a-fA-F]{6}$/', $accentHover)) {
                $updates['theme_accent_hover'] = strtoupper($accentHover);
            }
        }

        if ($updates !== []) {
            $this->appSettingsModel->setMany($updates);
        }

        Response::json([
            'ok' => true,
            'branding' => $this->appSettingsModel->getPublicBranding(),
        ]);
    }

    public function generateExternalApiKey(): void
    {
        $admin = $this->auth->requireAdmin();
        if (!$admin || !$this->auth->requireCsrf()) {
            return;
        }

        $plainToken = 'ec_' . bin2hex(random_bytes(24));
        $hash = hash('sha256', $plainToken);
        $prefix = substr($plainToken, 0, 11) . '...';

        $this->appSettingsModel->setMany([
            'external_api_key_hash' => $hash,
            'external_api_key_prefix' => $prefix,
        ]);

        $this->logger->info('External API key rotated by admin', ['admin_id' => (int) $admin['id']]);
        Response::json([
            'ok' => true,
            'api_key' => $plainToken,
            'prefix' => $prefix,
        ]);
    }

    public function uploadLogo(): void
    {
        $admin = $this->auth->requireAdmin();
        if (!$admin || !$this->auth->requireCsrf()) {
            return;
        }

        if (empty($_FILES['logo']) || !is_array($_FILES['logo']) || ($_FILES['logo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            Response::error('No valid logo file uploaded.', 422);
            return;
        }

        $file = $_FILES['logo'];
        $size = (int) ($file['size'] ?? 0);
        if ($size <= 0 || $size > 1024 * 1024) {
            Response::error('Logo size must be under 1 MB.', 422);
            return;
        }

        $tmpPath = (string) ($file['tmp_name'] ?? '');
        if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
            Response::error('Invalid upload.', 422);
            return;
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = $finfo ? (string) finfo_file($finfo, $tmpPath) : '';
        if ($finfo) {
            finfo_close($finfo);
        }

        $extMap = [
            'image/png' => 'png',
            'image/jpeg' => 'jpg',
            'image/webp' => 'webp',
            'image/svg+xml' => 'svg',
        ];

        $rawContent = (string) file_get_contents($tmpPath);
        // Some systems report SVG as text/plain or text/html or application/xml
        if (($mime === 'text/plain' || $mime === 'application/xml' || $mime === 'text/xml') && preg_match('/<svg[\s>]/i', $rawContent)) {
            $mime = 'image/svg+xml';
        }

        if (!isset($extMap[$mime])) {
            Response::error('Only PNG, JPG, WebP, or SVG logos are allowed.', 422);
            return;
        }

        if ($mime === 'image/svg+xml') {
            $sanitizedSvg = $this->sanitizeSvg($rawContent);
            if ($sanitizedSvg === null) {
                Response::error('Invalid or unsafe SVG content.', 422);
                return;
            }
            $dataToWrite = $sanitizedSvg;
        } else {
            if (@getimagesize($tmpPath) === false) {
                Response::error('Invalid image file.', 422);
                return;
            }
            $dataToWrite = $rawContent;
        }

        $uploadsDir = (string) $this->config['uploads_path'];
        if (!is_dir($uploadsDir) && !mkdir($uploadsDir, 0750, true) && !is_dir($uploadsDir)) {
            Response::error('Unable to prepare storage.', 500);
            return;
        }

        $oldLogo = $this->appSettingsModel->get('logo_stored_name', '');
        $storedName = 'logo_' . bin2hex(random_bytes(12)) . '.' . $extMap[$mime];
        $dest = $uploadsDir . DIRECTORY_SEPARATOR . $storedName;
        if (file_put_contents($dest, $dataToWrite, LOCK_EX) === false) {
            Response::error('Failed to save logo.', 500);
            return;
        }
        @chmod($dest, 0640);

        $this->appSettingsModel->setMany([
            'logo_stored_name' => $storedName,
            'logo_mime_type' => $mime,
        ]);

        if ($oldLogo !== '') {
            $oldPath = $uploadsDir . DIRECTORY_SEPARATOR . basename($oldLogo);
            if (is_file($oldPath)) {
                @unlink($oldPath);
            }
        }

        Response::json([
            'ok' => true,
            'branding' => $this->appSettingsModel->getPublicBranding(),
        ]);
    }

    public function deleteLogo(): void
    {
        $admin = $this->auth->requireAdmin();
        if (!$admin || !$this->auth->requireCsrf()) {
            return;
        }

        $oldLogo = $this->appSettingsModel->get('logo_stored_name', '');
        if ($oldLogo !== '') {
            $oldPath = (string) $this->config['uploads_path'] . DIRECTORY_SEPARATOR . basename($oldLogo);
            if (is_file($oldPath)) {
                @unlink($oldPath);
            }
        }

        $this->appSettingsModel->setMany([
            'logo_stored_name' => '',
            'logo_mime_type' => '',
        ]);

        Response::json([
            'ok' => true,
            'branding' => $this->appSettingsModel->getPublicBranding(),
        ]);
    }

    public function getLogo(): void
    {
        $stored = $this->appSettingsModel->get('logo_stored_name', '');
        $mime = $this->appSettingsModel->get('logo_mime_type', 'image/png');
        if ($stored === '') {
            Response::error('No logo configured.', 404);
            return;
        }

        $path = (string) $this->config['uploads_path'] . DIRECTORY_SEPARATOR . basename($stored);
        if (!is_file($path) || !is_readable($path)) {
            Response::error('Logo not found.', 404);
            return;
        }

        Response::applySecurityHeaders(false);
        if ($mime === 'image/svg+xml') {
            header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline';");
        }
        if (class_exists(\Flight::class, false)) {
            \Flight::response()
                ->header('Content-Type', $mime)
                ->header('Content-Length', (string) filesize($path))
                ->header('Cache-Control', 'public, max-age=3600');
        }
        header('Content-Type: ' . $mime);
        header('Content-Length: ' . (string) filesize($path));
        header('Cache-Control: public, max-age=3600');
        readfile($path);
    }

    public function uploadFavicon(): void
    {
        $admin = $this->auth->requireAdmin();
        if (!$admin || !$this->auth->requireCsrf()) {
            return;
        }

        if (empty($_FILES['favicon']) || !is_array($_FILES['favicon']) || ($_FILES['favicon']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            Response::error('No valid favicon file uploaded.', 422);
            return;
        }

        $file = $_FILES['favicon'];
        $size = (int) ($file['size'] ?? 0);
        if ($size <= 0 || $size > 512 * 1024) {
            Response::error('Favicon size must be under 512 KB.', 422);
            return;
        }

        $tmpPath = (string) ($file['tmp_name'] ?? '');
        if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
            Response::error('Invalid upload.', 422);
            return;
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = $finfo ? (string) finfo_file($finfo, $tmpPath) : '';
        if ($finfo) {
            finfo_close($finfo);
        }

        $extMap = [
            'image/png' => 'png',
            'image/x-icon' => 'ico',
            'image/vnd.microsoft.icon' => 'ico',
            'image/svg+xml' => 'svg',
        ];

        $rawContent = (string) file_get_contents($tmpPath);
        if (($mime === 'text/plain' || $mime === 'application/xml' || $mime === 'text/xml') && preg_match('/<svg[\s>]/i', $rawContent)) {
            $mime = 'image/svg+xml';
        }

        if (!isset($extMap[$mime])) {
            Response::error('Only ICO, PNG, or SVG favicons are allowed.', 422);
            return;
        }

        if ($mime === 'image/svg+xml') {
            $sanitized = $this->sanitizeSvg($rawContent);
            if ($sanitized === null) {
                Response::error('Invalid or unsafe SVG content.', 422);
                return;
            }
            $dataToWrite = $sanitized;
        } else {
            $dataToWrite = $rawContent;
        }

        $uploadsDir = (string) $this->config['uploads_path'];
        if (!is_dir($uploadsDir) && !mkdir($uploadsDir, 0750, true) && !is_dir($uploadsDir)) {
            Response::error('Unable to prepare storage.', 500);
            return;
        }

        $oldFav = $this->appSettingsModel->get('favicon_stored_name', '');
        $storedName = 'favicon_' . bin2hex(random_bytes(12)) . '.' . $extMap[$mime];
        $dest = $uploadsDir . DIRECTORY_SEPARATOR . $storedName;
        if (file_put_contents($dest, $dataToWrite, LOCK_EX) === false) {
            Response::error('Failed to save favicon.', 500);
            return;
        }
        @chmod($dest, 0640);

        $this->appSettingsModel->setMany([
            'favicon_stored_name' => $storedName,
            'favicon_mime_type' => $mime,
        ]);

        if ($oldFav !== '') {
            $oldPath = $uploadsDir . DIRECTORY_SEPARATOR . basename($oldFav);
            if (is_file($oldPath)) {
                @unlink($oldPath);
            }
        }

        Response::json([
            'ok' => true,
            'branding' => $this->appSettingsModel->getPublicBranding(),
        ]);
    }

    public function deleteFavicon(): void
    {
        $admin = $this->auth->requireAdmin();
        if (!$admin || !$this->auth->requireCsrf()) {
            return;
        }

        $oldFav = $this->appSettingsModel->get('favicon_stored_name', '');
        if ($oldFav !== '') {
            $oldPath = (string) $this->config['uploads_path'] . DIRECTORY_SEPARATOR . basename($oldFav);
            if (is_file($oldPath)) {
                @unlink($oldPath);
            }
        }

        $this->appSettingsModel->setMany([
            'favicon_stored_name' => '',
            'favicon_mime_type' => '',
        ]);

        Response::json([
            'ok' => true,
            'branding' => $this->appSettingsModel->getPublicBranding(),
        ]);
    }

    public function getFavicon(): void
    {
        $stored = $this->appSettingsModel->get('favicon_stored_name', '');
        $mime = $this->appSettingsModel->get('favicon_mime_type', 'image/png');
        if ($stored === '') {
            Response::error('No favicon configured.', 404);
            return;
        }

        $path = (string) $this->config['uploads_path'] . DIRECTORY_SEPARATOR . basename($stored);
        if (!is_file($path) || !is_readable($path)) {
            Response::error('Favicon not found.', 404);
            return;
        }

        Response::applySecurityHeaders(false);
        if ($mime === 'image/svg+xml') {
            header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline';");
        }
        if (class_exists(\Flight::class, false)) {
            \Flight::response()
                ->header('Content-Type', $mime)
                ->header('Content-Length', (string) filesize($path))
                ->header('Cache-Control', 'public, max-age=3600');
        }
        header('Content-Type: ' . $mime);
        header('Content-Length: ' . (string) filesize($path));
        header('Cache-Control: public, max-age=3600');
        readfile($path);
    }

    public function getStats(): void
    {
        $user = $this->auth->requireUser();
        if (!$user) {
            return;
        }

        $uid = (int) $user['id'];
        $cache = new Cache($this->config['storage_path'] . DIRECTORY_SEPARATOR . 'cache');
        $cacheKey = 'stats:user:' . $uid . ':' . (string) ($user['role'] ?? 'user');
        $cached = $cache->get($cacheKey);
        if ($cached !== null) {
            Response::json($cached);
            return;
        }

        $convStmt = $this->pdo->prepare('SELECT COUNT(*) FROM conversations WHERE user_id = :uid');
        $convStmt->execute([':uid' => $uid]);
        $userConvs = (int) $convStmt->fetchColumn();

        $msgStmt = $this->pdo->prepare(
            "SELECT
                COUNT(*) AS total_msgs,
                SUM(CASE WHEN m.role = 'user' THEN 1 ELSE 0 END) AS user_msgs,
                SUM(CASE WHEN m.role = 'assistant' THEN 1 ELSE 0 END) AS assistant_msgs,
                COALESCE(SUM(m.tokens_used), 0) AS total_tokens,
                COALESCE(SUM(m.duration_ms), 0) AS total_duration_ms
             FROM messages m
             INNER JOIN conversations c ON c.id = m.conversation_id
             WHERE c.user_id = :uid"
        );
        $msgStmt->execute([':uid' => $uid]);
        $mRow = $msgStmt->fetch() ?: [];
        $uTokens = (int) ($mRow['total_tokens'] ?? 0);
        $uDurMs = (int) ($mRow['total_duration_ms'] ?? 0);
        $uAvgSpeed = ($uTokens > 0 && $uDurMs > 0) ? round($uTokens / ($uDurMs / 1000), 1) : 0.0;

        $attStmt = $this->pdo->prepare('SELECT COUNT(*) AS cnt, COALESCE(SUM(size_bytes), 0) AS bytes FROM attachments WHERE user_id = :uid');
        $attStmt->execute([':uid' => $uid]);
        $aRow = $attStmt->fetch() ?: [];

        $modeStmt = $this->pdo->prepare(
            "SELECT m.mode_key, COUNT(*) AS cnt
             FROM messages m
             INNER JOIN conversations c ON c.id = m.conversation_id
             WHERE c.user_id = :uid AND m.role = 'assistant'
             GROUP BY m.mode_key
             ORDER BY cnt DESC"
        );
        $modeStmt->execute([':uid' => $uid]);

        $modelStmt = $this->pdo->prepare(
            "SELECT m.model_name, COUNT(*) AS cnt, COALESCE(SUM(m.tokens_used), 0) AS tokens
             FROM messages m
             INNER JOIN conversations c ON c.id = m.conversation_id
             WHERE c.user_id = :uid AND m.role = 'assistant' AND m.model_name != ''
             GROUP BY m.model_name
             ORDER BY cnt DESC
             LIMIT 5"
        );
        $modelStmt->execute([':uid' => $uid]);

        $dailyStmt = $this->pdo->prepare(
            "SELECT substr(m.created_at, 1, 10) AS day, COUNT(*) AS cnt
             FROM messages m
             INNER JOIN conversations c ON c.id = m.conversation_id
             WHERE c.user_id = :uid AND m.created_at >= datetime('now', '-6 days')
             GROUP BY day
             ORDER BY day ASC"
        );
        $dailyStmt->execute([':uid' => $uid]);

        // RAG usage for the current user
        $ragBaseStmt = $this->pdo->prepare('SELECT COUNT(*) FROM knowledge_bases WHERE user_id = :uid');
        $ragBaseStmt->execute([':uid' => $uid]);
        $uRagBases = (int) $ragBaseStmt->fetchColumn();

        $ragDocStmt = $this->pdo->prepare(
            "SELECT COUNT(*) AS docs,
                    COALESCE(SUM(pages), 0) AS pages,
                    COALESCE(SUM(size_bytes), 0) AS bytes,
                    SUM(CASE WHEN status = 'ready' THEN 1 ELSE 0 END) AS ready,
                    SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) AS failed,
                    SUM(CASE WHEN status = 'indexing' THEN 1 ELSE 0 END) AS indexing
             FROM kb_documents WHERE user_id = :uid"
        );
        $ragDocStmt->execute([':uid' => $uid]);
        $uRagDocs = $ragDocStmt->fetch() ?: [];

        $ragChunkStmt = $this->pdo->prepare(
            "SELECT COUNT(*) AS chunks,
                    SUM(CASE WHEN c.embedding IS NOT NULL THEN 1 ELSE 0 END) AS embedded
             FROM kb_chunks c
             INNER JOIN kb_documents d ON d.id = c.document_id
             WHERE d.user_id = :uid"
        );
        $ragChunkStmt->execute([':uid' => $uid]);
        $uRagChunks = $ragChunkStmt->fetch() ?: [];

        $ragSourceStmt = $this->pdo->prepare(
            "SELECT COUNT(*) AS citations, COUNT(DISTINCT s.message_id) AS answers
             FROM message_sources s
             INNER JOIN kb_chunks c ON c.id = s.chunk_id
             INNER JOIN kb_documents d ON d.id = c.document_id
             WHERE d.user_id = :uid"
        );
        $ragSourceStmt->execute([':uid' => $uid]);
        $uRagSources = $ragSourceStmt->fetch() ?: [];

        $uChunks = (int) ($uRagChunks['chunks'] ?? 0);
        $uEmbedded = (int) ($uRagChunks['embedded'] ?? 0);

        $usageStmt = $this->pdo->prepare('SELECT tokens FROM token_usage WHERE user_id = :uid AND day = :day');
        $usageStmt->execute([':uid' => $uid, ':day' => gmdate('Y-m-d')]);
        $uUsageToday = (int) ($usageStmt->fetchColumn() ?: 0);
        $uDailyLimit = max(0, (int) $this->appSettingsModel->get('daily_token_limit', '0'));

        $res = [
            'ok' => true,
            'user_stats' => [
                'conversations' => $userConvs,
                'messages' => (int) ($mRow['total_msgs'] ?? 0),
                'user_messages' => (int) ($mRow['user_msgs'] ?? 0),
                'assistant_messages' => (int) ($mRow['assistant_msgs'] ?? 0),
                'total_tokens' => $uTokens,
                'usage_today' => $uUsageToday,
                'daily_token_limit' => $uDailyLimit,
                'avg_tokens_per_sec' => $uAvgSpeed,
                'files_count' => (int) ($aRow['cnt'] ?? 0),
                'files_bytes' => (int) ($aRow['bytes'] ?? 0),
                'modes' => $modeStmt->fetchAll(),
                'models' => $modelStmt->fetchAll(),
                'daily' => $dailyStmt->fetchAll(),
                'rag' => [
                    'bases' => $uRagBases,
                    'documents' => (int) ($uRagDocs['docs'] ?? 0),
                    'pages' => (int) ($uRagDocs['pages'] ?? 0),
                    'chunks' => $uChunks,
                    'embedded_chunks' => $uEmbedded,
                    'embedding_coverage' => $uChunks > 0 ? round($uEmbedded * 100 / $uChunks, 1) : 0.0,
                    'citations' => (int) ($uRagSources['citations'] ?? 0),
                    'answers' => (int) ($uRagSources['answers'] ?? 0),
                    'storage_bytes' => (int) ($uRagDocs['bytes'] ?? 0),
                    'ready' => (int) ($uRagDocs['ready'] ?? 0),
                    'failed' => (int) ($uRagDocs['failed'] ?? 0),
                    'indexing' => (int) ($uRagDocs['indexing'] ?? 0),
                    'strict' => $this->appSettingsModel->get('rag_strict', '0') === '1',
                ],
            ],
        ];

        if (($user['role'] ?? '') === 'admin') {
            $pUsers = (int) $this->pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
            $pConvs = (int) $this->pdo->query('SELECT COUNT(*) FROM conversations')->fetchColumn();
            $pMsgRow = $this->pdo->query(
                "SELECT COUNT(*) AS cnt, COALESCE(SUM(tokens_used), 0) AS tokens, COALESCE(SUM(duration_ms), 0) AS dur
                 FROM messages"
            )->fetch() ?: [];
            $pTokens = (int) ($pMsgRow['tokens'] ?? 0);
            $pDur = (int) ($pMsgRow['dur'] ?? 0);
            $pAvgSpeed = ($pTokens > 0 && $pDur > 0) ? round($pTokens / ($pDur / 1000), 1) : 0.0;
            $pTopModels = $this->pdo->query(
                "SELECT model_name, COUNT(*) AS cnt, COALESCE(SUM(tokens_used), 0) AS tokens
                 FROM messages WHERE role = 'assistant' AND model_name != ''
                 GROUP BY model_name ORDER BY cnt DESC LIMIT 5"
            )->fetchAll();

            $pRagBases = (int) $this->pdo->query('SELECT COUNT(*) FROM knowledge_bases')->fetchColumn();
            $pRagShared = (int) $this->pdo->query('SELECT COUNT(*) FROM knowledge_bases WHERE is_shared = 1')->fetchColumn();
            $pRagDocs = $this->pdo->query(
                "SELECT COUNT(*) AS docs,
                        COALESCE(SUM(pages), 0) AS pages,
                        COALESCE(SUM(size_bytes), 0) AS bytes,
                        SUM(CASE WHEN status = 'ready' THEN 1 ELSE 0 END) AS ready,
                        SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) AS failed,
                        SUM(CASE WHEN mime_type NOT LIKE 'text/%' THEN 1 ELSE 0 END) AS ocr_docs
                 FROM kb_documents"
            )->fetch() ?: [];
            $pRagChunks = $this->pdo->query(
                'SELECT COUNT(*) AS chunks,
                        SUM(CASE WHEN embedding IS NOT NULL THEN 1 ELSE 0 END) AS embedded
                 FROM kb_chunks'
            )->fetch() ?: [];
            $pRagSources = $this->pdo->query(
                'SELECT COUNT(*) AS citations, COUNT(DISTINCT message_id) AS answers FROM message_sources'
            )->fetch() ?: [];
            $pTopDocs = $this->pdo->query(
                "SELECT d.id, d.original_name, COUNT(s.id) AS citations
                 FROM message_sources s
                 INNER JOIN kb_chunks c ON c.id = s.chunk_id
                 INNER JOIN kb_documents d ON d.id = c.document_id
                 GROUP BY d.id, d.original_name
                 ORDER BY citations DESC LIMIT 5"
            )->fetchAll();

            $pChunks = (int) ($pRagChunks['chunks'] ?? 0);
            $pEmbedded = (int) ($pRagChunks['embedded'] ?? 0);

            $res['platform_stats'] = [
                'users' => $pUsers,
                'conversations' => $pConvs,
                'messages' => (int) ($pMsgRow['cnt'] ?? 0),
                'total_tokens' => $pTokens,
                'avg_tokens_per_sec' => $pAvgSpeed,
                'top_models' => $pTopModels,
                'rag' => [
                    'bases' => $pRagBases,
                    'shared_bases' => $pRagShared,
                    'documents' => (int) ($pRagDocs['docs'] ?? 0),
                    'pages' => (int) ($pRagDocs['pages'] ?? 0),
                    'ocr_documents' => (int) ($pRagDocs['ocr_docs'] ?? 0),
                    'ready' => (int) ($pRagDocs['ready'] ?? 0),
                    'failed' => (int) ($pRagDocs['failed'] ?? 0),
                    'chunks' => $pChunks,
                    'embedded_chunks' => $pEmbedded,
                    'embedding_coverage' => $pChunks > 0 ? round($pEmbedded * 100 / $pChunks, 1) : 0.0,
                    'citations' => (int) ($pRagSources['citations'] ?? 0),
                    'answers' => (int) ($pRagSources['answers'] ?? 0),
                    'storage_bytes' => (int) ($pRagDocs['bytes'] ?? 0),
                    'top_documents' => $pTopDocs,
                ],
            ];
        }

        $cache->set($cacheKey, $res, 60);
        Response::json($res);
    }

    public function listUsers(): void
    {
        $admin = $this->auth->requireAdmin();
        if (!$admin) {
            return;
        }

        $limit = isset($_GET['limit']) ? max(1, min(100, (int) $_GET['limit'])) : 25;
        $offset = isset($_GET['offset']) ? max(0, (int) $_GET['offset']) : 0;
        $q = isset($_GET['q']) ? trim((string) $_GET['q']) : '';
        $q = mb_substr($q, 0, 120, 'UTF-8');

        $where = '';
        $params = [];
        if ($q !== '') {
            $where = 'WHERE name LIKE :q OR email LIKE :q';
            $params[':q'] = '%' . $q . '%';
        }

        $countStmt = $this->pdo->prepare('SELECT COUNT(*) FROM users ' . $where);
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $stmt = $this->pdo->prepare(
            'SELECT id, name, email, role, is_active, created_at FROM users '
            . $where . ' ORDER BY id ASC LIMIT ' . $limit . ' OFFSET ' . $offset
        );
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        Response::json([
            'ok' => true,
            'users' => $rows,
            'total' => $total,
            'limit' => $limit,
            'offset' => $offset,
        ]);
    }

    public function updateUser(int $id): void
    {
        $admin = $this->auth->requireAdmin();
        if (!$admin || !$this->auth->requireCsrf()) {
            return;
        }
        if ((int) $admin['id'] === $id) {
            Response::error('You cannot modify your own active status or role.', 422);
            return;
        }
        $body = $this->readJsonBody();
        $isActive = !empty($body['is_active']) ? 1 : 0;
        $role = ($body['role'] ?? 'user') === 'admin' ? 'admin' : 'user';
        $stmt = $this->pdo->prepare('UPDATE users SET is_active = :active, role = :role, updated_at = CURRENT_TIMESTAMP WHERE id = :id');
        $stmt->execute([':active' => $isActive, ':role' => $role, ':id' => $id]);
        Response::json(['ok' => true]);
    }

    public function deleteUser(int $id): void
    {
        $admin = $this->auth->requireAdmin();
        if (!$admin || !$this->auth->requireCsrf()) {
            return;
        }
        if ((int) $admin['id'] === $id) {
            Response::error('You cannot delete your own account.', 422);
            return;
        }

        $stmt = $this->pdo->prepare('SELECT id, name, role FROM users WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $target = $stmt->fetch();
        if ($target === false) {
            Response::error('User not found.', 404);
            return;
        }

        if ((string) $target['role'] === 'admin') {
            $admins = (int) $this->pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
            if ($admins <= 1) {
                Response::error('You cannot delete the last administrator.', 422);
                return;
            }
        }

        $uploadsPath = (string) ($this->config['uploads_path'] ?? '');
        $knowledgePath = (string) ($this->config['knowledge_path'] ?? '');

        $files = [];
        $stmt = $this->pdo->prepare('SELECT stored_name FROM attachments WHERE user_id = :id');
        $stmt->execute([':id' => $id]);
        foreach ($stmt->fetchAll(\PDO::FETCH_COLUMN) as $stored) {
            $files[] = $uploadsPath . DIRECTORY_SEPARATOR . basename((string) $stored);
        }
        $stmt = $this->pdo->prepare('SELECT stored_name FROM kb_documents WHERE user_id = :id');
        $stmt->execute([':id' => $id]);
        foreach ($stmt->fetchAll(\PDO::FETCH_COLUMN) as $stored) {
            $files[] = $knowledgePath . DIRECTORY_SEPARATOR . basename((string) $stored);
        }

        $this->pdo->beginTransaction();
        try {
            // Keep shared knowledge bases available to the team after the owner leaves.
            $reassign = $this->pdo->prepare('UPDATE knowledge_bases SET user_id = NULL WHERE user_id = :id AND is_shared = 1');
            $reassign->execute([':id' => $id]);

            $delete = $this->pdo->prepare('DELETE FROM users WHERE id = :id');
            $delete->execute([':id' => $id]);

            $this->pdo->commit();
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }

        foreach ($files as $path) {
            if ($path !== '' && is_file($path)) {
                @unlink($path);
            }
        }

        $this->logger->info('User deleted', [
            'admin_id' => (int) $admin['id'],
            'user_id' => $id,
        ]);

        Response::json(['ok' => true]);
    }

    /**
     * @param mixed $input
     */
    private function sanitizeTitleMap($input): string
    {
        $items = is_string($input) ? json_decode($input, true) : $input;
        if (!is_array($items)) {
            return '{}';
        }

        $out = [];
        foreach (['en', 'ar', 'fr'] as $lang) {
            $value = trim((string) ($items[$lang] ?? ''));
            if ($value !== '') {
                $out[$lang] = mb_substr($value, 0, 120, 'UTF-8');
            }
        }

        return json_encode($out, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}';
    }

    /**
     * @return array<string, string>
     */
    private function decodeTitleMap(string $json): array
    {
        if ($json === '') {
            return [];
        }

        $decoded = json_decode($this->sanitizeTitleMap($json), true);

        return is_array($decoded) ? $decoded : [];
    }

    /**
     * @param mixed $input
     */
    private function sanitizeSuggestionsMap($input): string
    {
        $items = is_string($input) ? json_decode($input, true) : $input;
        if (!is_array($items)) {
            return '{}';
        }

        $out = [];
        foreach (['en', 'ar', 'fr'] as $lang) {
            $clean = json_decode($this->sanitizeSuggestions($items[$lang] ?? []), true);
            if (is_array($clean)) {
                $out[$lang] = $clean;
            }
        }

        return json_encode($out, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}';
    }

    /**
     * @return array<string, array<int, array<string, mixed>>>
     */
    private function decodeSuggestionsMap(string $json): array
    {
        if ($json === '') {
            return [];
        }

        $decoded = json_decode($this->sanitizeSuggestionsMap($json), true);

        return is_array($decoded) ? $decoded : [];
    }

    /**
     * @param mixed $input
     */
    private function sanitizeSuggestions($input): string
    {
        $items = is_string($input) ? json_decode($input, true) : $input;
        if (!is_array($items)) {
            return '[]';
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

        return json_encode($out, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '[]';
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function decodeSuggestions(string $json): array
    {
        if ($json === '') {
            return [];
        }

        $decoded = json_decode($this->sanitizeSuggestions($json), true);

        return is_array($decoded) ? $decoded : [];
    }

    private function sanitizeSvg(string $svg): ?string
    {
        if (!preg_match('/<svg[\s>]/i', $svg)) {
            return null;
        }
        // Strip dangerous tags and event handlers
        $clean = (string) preg_replace('/<\s*(?:script|foreignObject|iframe|object|embed|link|meta)[^>]*>[\s\S]*?<\s*\/\s*(?:script|foreignObject|iframe|object|embed|link|meta)\s*>/i', '', $svg);
        $clean = (string) preg_replace('/<\s*(?:script|foreignObject|iframe|object|embed|link|meta)[^>]*\/?>/i', '', $clean);
        $clean = (string) preg_replace('/\son[a-z]+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $clean);
        $clean = (string) preg_replace('/(?:href|xlink:href|src)\s*=\s*(?:"\s*(?:javascript|data|vbscript):[^"]*"|\'\s*(?:javascript|data|vbscript):[^\']*\')/i', '', $clean);
        return trim($clean) !== '' ? $clean : null;
    }

    public function saveProvider(): void
    {
        $admin = $this->auth->requireAdmin();
        if (!$admin || !$this->auth->requireCsrf() || !$this->auth->enforceRateLimit('api', (int) $admin['id'])) {
            return;
        }

        $body = $this->readJsonBody();
        try {
            $id = isset($body['id']) && (int) $body['id'] > 0 ? (int) $body['id'] : null;
            $name = InputValidator::cleanString($body['name'] ?? '', 80, false, 'provider name');
            $driver = InputValidator::cleanString($body['driver'] ?? '', 40, false, 'driver');
            if (!array_key_exists($driver, $this->config['drivers'])) {
                throw new \InvalidArgumentException('Unsupported provider driver.');
            }

            $endpoint = InputValidator::cleanString($body['api_endpoint'] ?? '', 500, false, 'API endpoint');
            SsrfGuard::validateAndResolve($endpoint);

            $plainKey = isset($body['api_key']) && is_string($body['api_key'])
                ? trim($body['api_key'])
                : null;
            if ($plainKey !== null && strlen($plainKey) > 512) {
                throw new \InvalidArgumentException('API key is too long.');
            }

            $defaultModel = InputValidator::cleanString($body['default_model'] ?? '', 120, false, 'default model');
            $modelsRaw = $body['models'] ?? '';
            $modelIds = is_array($modelsRaw)
                ? array_map('strval', $modelsRaw)
                : explode(',', (string) $modelsRaw);
            $modelIds = array_values(array_filter(array_map(
                static fn (string $m): string => trim($m),
                $modelIds
            ), static fn (string $m): bool => $m !== '' && strlen($m) <= 120));

            $timeout = isset($body['timeout_seconds']) ? max(10, min(300, (int) $body['timeout_seconds'])) : 60;
            $isActive = !empty($body['is_active']);

            $capsRaw = $body['capabilities'] ?? ['chat'];
            $capsRaw = is_array($capsRaw) ? $capsRaw : explode(',', (string) $capsRaw);
            $capabilities = array_values(array_unique(array_intersect(
                ['chat', 'embedding', 'ocr'],
                array_map(static fn ($c): string => strtolower(trim((string) $c)), $capsRaw)
            )));
            if ($capabilities === []) {
                $capabilities[] = 'chat';
            }

            $savedId = $this->providerModel->saveProvider(
                $id,
                $name,
                $driver,
                $endpoint,
                $plainKey,
                $defaultModel,
                $modelIds,
                $timeout,
                $isActive,
                implode(',', $capabilities)
            );

            $this->logger->info('Provider saved by admin', ['admin_id' => (int) $admin['id'], 'provider_id' => $savedId]);
            Response::json([
                'ok' => true,
                'provider_id' => $savedId,
                'providers' => $this->providerModel->listAllForAdmin(),
                'active_providers' => $this->providerModel->listActiveForChat(),
            ]);
        } catch (\Throwable $e) {
            Response::error($e->getMessage(), 422);
        }
    }

    public function deleteProvider(int $id): void
    {
        $admin = $this->auth->requireAdmin();
        if (!$admin || !$this->auth->requireCsrf()) {
            return;
        }

        if (!$this->providerModel->deleteProvider($id)) {
            Response::error('Provider not found.', 404);
            return;
        }

        Response::json([
            'ok' => true,
            'providers' => $this->providerModel->listAllForAdmin(),
            'active_providers' => $this->providerModel->listActiveForChat(),
        ]);
    }

    public function testProvider(int $id): void
    {
        $admin = $this->auth->requireAdmin();
        if (!$admin || !$this->auth->requireCsrf() || !$this->auth->enforceRateLimit('api', (int) $admin['id'])) {
            return;
        }

        $res = $this->providerManager->testProvider($id);
        Response::json($res, $res['ok'] ? 200 : 400);
    }

    public function saveModes(): void
    {
        $admin = $this->auth->requireAdmin();
        if (!$admin || !$this->auth->requireCsrf()) {
            return;
        }

        $body = $this->readJsonBody();
        $modes = $body['modes'] ?? null;
        if (!is_array($modes)) {
            Response::error('Invalid modes payload.', 422);
            return;
        }

        foreach ($modes as $item) {
            if (!is_array($item)) {
                continue;
            }
            $key = (string) ($item['mode_key'] ?? '');
            if (!in_array($key, $this->config['modes'], true)) {
                continue;
            }
            $pid = isset($item['provider_id']) && (int) $item['provider_id'] > 0 ? (int) $item['provider_id'] : null;
            $modelName = InputValidator::cleanString($item['model_name'] ?? '', 120, true, 'model name');
            $temp = isset($item['temperature']) ? (float) $item['temperature'] : 0.7;
            $sysPrompt = InputValidator::cleanString($item['system_prompt'] ?? '', 4000, true, 'system prompt');

            $this->providerModel->updateMode($key, $pid, $modelName, $temp, $sysPrompt);
        }

        Response::json([
            'ok' => true,
            'modes' => $this->providerModel->listModes(),
        ]);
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
