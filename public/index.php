<?php

declare(strict_types=1);

use App\Controllers\ApiController;
use App\Controllers\AnnouncementController;
use App\Controllers\AuthController;
use App\Controllers\ChatController;
use App\Controllers\KnowledgeController;
use App\Controllers\SettingsController;
use App\Controllers\UploadController;
use App\Helpers\Database;
use App\Helpers\Env;
use App\Helpers\Logger;
use App\Helpers\Response;
use App\Middleware\AuthMiddleware;
use App\Models\AppSettingsModel;
use App\Models\AnnouncementModel;
use App\Models\AttachmentModel;
use App\Models\ConversationModel;
use App\Models\KnowledgeModel;
use App\Models\MessageModel;
use App\Models\ProviderModel;
use App\Models\SettingsModel;
use App\Models\TokenUsageModel;
use App\Models\UserModel;
use App\Services\AI\ProviderManager;
use App\Services\ContentRenderer\ContentRenderer;
use App\Services\Rag\EmbeddingService;
use App\Services\Rag\KnowledgeService;
use App\Services\Rag\OcrService;
use App\Services\Rag\QdrantService;
use App\Services\Security\CryptoService;
use App\Services\Security\GuestQuota;
use App\Services\Security\RateLimiter;
use App\Services\Security\SsrfGuard;

$rootDir = dirname(__DIR__);
require_once $rootDir . '/vendor/autoload.php';

Env::load($rootDir . '/.env');
$config = require $rootDir . '/config/app.php';

// Explicit allowlist for private/local AI endpoints (Ollama, LM Studio, vLLM, ...).
// Empty by default: private and loopback addresses stay blocked.
SsrfGuard::setAllowedHosts($config['ssrf_allowed_hosts'] ?? []);

if (empty($config['debug'])) {
    ini_set('display_errors', '0');
    error_reporting(E_ALL);
}

$logger = new Logger($config['logs_path']);

// Handle query-based routing fallback for servers without URL rewriting (e.g. Laragon Nginx default localhost)
$queryRoute = $_GET['_route'] ?? null;
if (is_string($queryRoute) && str_starts_with($queryRoute, '/') && !str_contains($queryRoute, "\0")) {
    Flight::request()->url = $queryRoute;
} else {
    // Handle sub-directory rewrite when Apache forwards /project/* -> /project/public/index.php
    $scriptName = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
    $requestUri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
    $requestPath = (string) parse_url($requestUri, PHP_URL_PATH);
    $scriptDir = rtrim(dirname($scriptName), '/');
    if (str_ends_with($scriptDir, '/public')) {
        $parentBase = substr($scriptDir, 0, -7);
        if ($parentBase !== '' && str_starts_with($requestPath, $parentBase) && !str_starts_with($requestPath, $scriptDir)) {
            Flight::request()->base = $parentBase;
            $stripped = substr($requestPath, strlen($parentBase));
            Flight::request()->url = $stripped !== '' ? $stripped : '/';
        }
    }
}

Flight::map('error', static function (\Throwable $ex) use ($logger, $config): void {
    $logger->error('Unhandled exception', [
        'message' => $ex->getMessage(),
        'file' => $ex->getFile(),
        'line' => $ex->getLine(),
    ]);

    $msg = !empty($config['debug']) ? $ex->getMessage() : 'Internal server error.';
    Response::error($msg, 500);
});

$pdo = Database::connection($config['db_path'], $config['migrations_path']);
$crypto = new CryptoService($config['storage_path'], (string) Env::get('APP_KEY', ''));

$userModel = new UserModel($pdo);
$settingsModel = new SettingsModel($pdo);
$appSettingsModel = new AppSettingsModel($pdo);
$announcementModel = new AnnouncementModel($pdo);
$conversationModel = new ConversationModel($pdo);
$messageModel = new MessageModel($pdo);
$tokenUsageModel = new TokenUsageModel($pdo);
$knowledgeModel = new KnowledgeModel($pdo);
$providerModel = new ProviderModel($pdo, $crypto);
$attachmentModel = new AttachmentModel($pdo);
$rateLimiter = new RateLimiter($pdo);
$guestQuota = new GuestQuota($pdo);

$providerManager = new ProviderManager($providerModel, $appSettingsModel);
$renderer = new ContentRenderer();
$ocrService = new OcrService($providerModel, $appSettingsModel);
$embeddingService = new EmbeddingService($providerModel, $appSettingsModel);
$qdrantService = new QdrantService($appSettingsModel, $crypto, $knowledgeModel, $logger, $config);
$knowledgeService = new KnowledgeService(
    $knowledgeModel,
    $providerModel,
    $appSettingsModel,
    $ocrService,
    $embeddingService,
    $qdrantService,
    $logger,
    $config
);
$authMiddleware = new AuthMiddleware($userModel, $rateLimiter, $config);

$chatController = new ChatController(
    $authMiddleware,
    $userModel,
    $settingsModel,
    $appSettingsModel,
    $conversationModel,
    $messageModel,
    $tokenUsageModel,
    $providerModel,
    $attachmentModel,
    $providerManager,
    $renderer,
    $guestQuota,
    $knowledgeService,
    $logger,
    $config
);
$authController = new AuthController($userModel, $appSettingsModel, $authMiddleware, $logger, $config);
$settingsController = new SettingsController(
    $authMiddleware,
    $settingsModel,
    $appSettingsModel,
    $providerModel,
    $providerManager,
    $logger,
    $config,
    $pdo
);
$uploadController = new UploadController($authMiddleware, $attachmentModel, $conversationModel, $config);
$knowledgeController = new KnowledgeController($authMiddleware, $knowledgeModel, $knowledgeService, $logger, $config);
$announcementController = new AnnouncementController($authMiddleware, $announcementModel, $logger);
$apiController = new ApiController($appSettingsModel, $providerManager, $authMiddleware, $logger, $config);

$registerRoutes = require $rootDir . '/routes/web.php';
$registerRoutes($chatController, $authController, $settingsController, $uploadController, $apiController, $knowledgeController, $announcementController);

Flight::start();
