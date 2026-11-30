<?php

declare(strict_types=1);

use App\Controllers\ApiController;
use App\Controllers\AuthController;
use App\Controllers\ChatController;
use App\Controllers\SettingsController;
use App\Controllers\UploadController;
use App\Helpers\Response;

return static function (
    ChatController $chatController,
    AuthController $authController,
    SettingsController $settingsController,
    UploadController $uploadController,
    ApiController $apiController
): void {
    // Pages
    Flight::route('GET /', [$chatController, 'index']);

    // Auth
    Flight::route('POST /api/auth/login', [$authController, 'login']);
    Flight::route('POST /api/auth/register', [$authController, 'register']);
    Flight::route('POST /api/auth/logout', [$authController, 'logout']);
    Flight::route('POST /api/auth/locale', [$authController, 'setGuestLocale']);

    // Conversations & Messages
    Flight::route('GET /api/conversations', [$chatController, 'listConversations']);
    Flight::route('POST /api/conversations', [$chatController, 'createConversation']);
    Flight::route('GET /api/conversations/@id:[0-9]+', static function (string $id) use ($chatController): void {
        $chatController->getConversation((int) $id);
    });
    Flight::route('PATCH /api/conversations/@id:[0-9]+', static function (string $id) use ($chatController): void {
        $chatController->renameConversation((int) $id);
    });
    Flight::route('DELETE /api/conversations/@id:[0-9]+', static function (string $id) use ($chatController): void {
        $chatController->deleteConversation((int) $id);
    });
    Flight::route('GET /api/conversations/@id:[0-9]+/export', static function (string $id) use ($chatController): void {
        $chatController->exportConversation((int) $id);
    });

    // Chat Streaming & Message Operations
    Flight::route('POST /api/chat/stream', [$chatController, 'sendStream']);
    Flight::route('POST /api/conversations/@id:[0-9]+/regenerate', static function (string $id) use ($chatController): void {
        $chatController->regenerateStream((int) $id);
    });
    Flight::route('POST /api/messages/@id:[0-9]+/edit', static function (string $id) use ($chatController): void {
        $chatController->editAndStream((int) $id);
    });
    Flight::route('DELETE /api/messages/@id:[0-9]+', static function (string $id) use ($chatController): void {
        $chatController->deleteMessage((int) $id);
    });

    // Uploads & Library
    Flight::route('GET /api/library', [$uploadController, 'listLibrary']);
    Flight::route('POST /api/uploads', [$uploadController, 'upload']);
    Flight::route('GET /api/uploads/@id:[0-9]+', static function (string $id) use ($uploadController): void {
        $uploadController->download((int) $id);
    });
    Flight::route('DELETE /api/uploads/@id:[0-9]+', static function (string $id) use ($uploadController): void {
        $uploadController->delete((int) $id);
    });

    // Branding, Stats & External Model API
    Flight::route('GET /api/branding/logo', [$settingsController, 'getLogo']);
    Flight::route('GET /api/branding/favicon', [$settingsController, 'getFavicon']);
    Flight::route('GET /api/stats', [$settingsController, 'getStats']);
    Flight::route('POST /api/v1/chat/completions', [$apiController, 'chatCompletions']);

    // User Settings
    Flight::route('PUT /api/settings', [$settingsController, 'updateUserSettings']);

    // Admin Provider, Mode & Platform Configuration
    Flight::route('GET /api/admin/config', [$settingsController, 'getAdminConfig']);
    Flight::route('PUT /api/admin/platform', [$settingsController, 'savePlatformSettings']);
    Flight::route('POST /api/admin/logo', [$settingsController, 'uploadLogo']);
    Flight::route('DELETE /api/admin/logo', [$settingsController, 'deleteLogo']);
    Flight::route('POST /api/admin/favicon', [$settingsController, 'uploadFavicon']);
    Flight::route('DELETE /api/admin/favicon', [$settingsController, 'deleteFavicon']);
    Flight::route('POST /api/admin/api-key', [$settingsController, 'generateExternalApiKey']);
    Flight::route('GET /api/admin/users', [$settingsController, 'listUsers']);
    Flight::route('PATCH /api/admin/users/@id:[0-9]+', static function (string $id) use ($settingsController): void {
        $settingsController->updateUser((int) $id);
    });
    Flight::route('POST /api/admin/providers', [$settingsController, 'saveProvider']);
    Flight::route('DELETE /api/admin/providers/@id:[0-9]+', static function (string $id) use ($settingsController): void {
        $settingsController->deleteProvider((int) $id);
    });
    Flight::route('POST /api/admin/providers/@id:[0-9]+/test', static function (string $id) use ($settingsController): void {
        $settingsController->testProvider((int) $id);
    });
    Flight::route('PUT /api/admin/modes', [$settingsController, 'saveModes']);

    // 404 handler
    Flight::map('notFound', static function (): void {
        $uri = (string) ($_SERVER['REQUEST_URI'] ?? '');
        if (str_contains($uri, '/api/')) {
            Response::error('Endpoint not found.', 404);
            return;
        }
        Flight::response()->status(404);
        http_response_code(404);
        Response::applySecurityHeaders(true);
        echo '<!DOCTYPE html><html><body style="background:#1E1E1E;color:#E7E7E7;font-family:sans-serif;display:flex;align-items:center;justify-content:center;height:100vh;margin:0;"><div>404 — Not Found</div></body></html>';
    });
};
