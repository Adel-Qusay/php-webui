<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\I18n;
use App\Helpers\Logger;
use App\Helpers\Response;
use App\Middleware\AuthMiddleware;
use App\Models\AppSettingsModel;
use App\Models\UserModel;
use App\Services\Security\InputValidator;
use App\Services\Security\SessionService;

final class AuthController
{
    public function __construct(
        private UserModel $userModel,
        private AppSettingsModel $appSettingsModel,
        private AuthMiddleware $auth,
        private Logger $logger,
        private array $config
    ) {
    }

    public function login(): void
    {
        if (!$this->auth->requireCsrf() || !$this->auth->enforceRateLimit('auth')) {
            return;
        }

        $body = $this->readJsonBody();
        try {
            $email = InputValidator::email($body['email'] ?? '');
            $password = InputValidator::cleanString($body['password'] ?? '', 200, false, 'password');
        } catch (\InvalidArgumentException $e) {
            Response::error($e->getMessage(), 422);
            return;
        }

        $user = $this->userModel->findByEmailWithPassword($email);
        if (!$user || !password_verify($password, (string) $user['password_hash'])) {
            Response::error('Invalid email or password.', 401);
            return;
        }
        if ((int) ($user['is_active'] ?? 1) !== 1) {
            Response::error('This account has been disabled by an administrator.', 403);
            return;
        }

        SessionService::regenerate();
        $_SESSION['user_id'] = (int) $user['id'];

        $this->logger->info('User signed in', ['user_id' => (int) $user['id']]);
        Response::json([
            'ok' => true,
            'redirect' => InputValidator::safeRedirectPath($body['redirect'] ?? '/'),
        ]);
    }

    public function register(): void
    {
        if (!$this->auth->requireCsrf() || !$this->auth->enforceRateLimit('auth')) {
            return;
        }

        $userCount = $this->userModel->countUsers();
        $allowReg = $this->appSettingsModel->get('allow_registration', !empty($this->config['allow_registration']) ? '1' : '0') === '1';
        if ($userCount > 0 && !$allowReg) {
            Response::error('Registration is disabled by administrator.', 403);
            return;
        }

        $body = $this->readJsonBody();
        try {
            $name = InputValidator::cleanString($body['name'] ?? '', 80, false, 'name');
            $email = InputValidator::email($body['email'] ?? '');
            $password = InputValidator::cleanString($body['password'] ?? '', 200, false, 'password');
            if (mb_strlen($password, 'UTF-8') < 8) {
                throw new \InvalidArgumentException('Password must be at least 8 characters.');
            }
        } catch (\InvalidArgumentException $e) {
            Response::error($e->getMessage(), 422);
            return;
        }

        if ($this->userModel->findByEmailWithPassword($email) !== null) {
            Response::error('An account with this email already exists.', 409);
            return;
        }

        $created = $this->userModel->create($name, $email, $password);
        SessionService::regenerate();
        $_SESSION['user_id'] = (int) $created['id'];

        $this->logger->info('User registered', ['user_id' => (int) $created['id'], 'role' => $created['role']]);
        Response::json([
            'ok' => true,
            'user' => $created,
            'redirect' => '/',
        ], 201);
    }

    public function logout(): void
    {
        if (!$this->auth->requireCsrf()) {
            return;
        }

        SessionService::destroy();
        Response::json(['ok' => true, 'redirect' => '/']);
    }

    public function setGuestLocale(): void
    {
        if (!$this->auth->requireCsrf()) {
            return;
        }
        SessionService::start();
        $body = $this->readJsonBody();
        $lang = I18n::normalizeLang($body['language'] ?? 'en');
        $_SESSION['guest_lang'] = $lang;
        Response::json(['ok' => true, 'language' => $lang]);
    }

    private function readJsonBody(): array
    {
        $raw = file_get_contents('php://input');
        if (!is_string($raw) || $raw === '') {
            return $_POST;
        }
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : [];
    }
}
