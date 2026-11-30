<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Helpers\Response;
use App\Models\UserModel;
use App\Services\Security\RateLimiter;
use App\Services\Security\SessionService;

final class AuthMiddleware
{
    public function __construct(
        private UserModel $userModel,
        private RateLimiter $rateLimiter,
        private array $config
    ) {
    }

    public function currentUser(): ?array
    {
        SessionService::start();
        $uid = $_SESSION['user_id'] ?? null;
        if (!is_int($uid) && !(is_string($uid) && ctype_digit($uid))) {
            return null;
        }
        $user = $this->userModel->findById((int) $uid);
        if (!$user || (int) ($user['is_active'] ?? 1) !== 1) {
            unset($_SESSION['user_id']);
            return null;
        }
        return $user;
    }

    public function requireUser(): ?array
    {
        $user = $this->currentUser();
        if (!$user) {
            Response::error('Authentication required.', 401);
            return null;
        }
        return $user;
    }

    public function requireAdmin(): ?array
    {
        $user = $this->requireUser();
        if (!$user) {
            return null;
        }
        if (($user['role'] ?? '') !== 'admin') {
            Response::error('Administrator privileges required.', 403);
            return null;
        }
        return $user;
    }

    public function requireCsrf(): bool
    {
        $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['_csrf_token'] ?? null);
        if (!is_string($token)) {
            $raw = file_get_contents('php://input');
            if (is_string($raw) && $raw !== '') {
                $decoded = json_decode($raw, true);
                if (is_array($decoded) && isset($decoded['_csrf_token']) && is_string($decoded['_csrf_token'])) {
                    $token = $decoded['_csrf_token'];
                }
            }
        }

        if (!SessionService::verifyCsrf(is_string($token) ? $token : null)) {
            Response::error('Invalid or missing CSRF token.', 403);
            return false;
        }
        return true;
    }

    public function enforceRateLimit(string $bucket, ?int $userId = null): bool
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $identifier = $userId !== null ? "u:{$userId}|ip:{$ip}" : "ip:{$ip}";
        $limit = (int) ($this->config['rate_limits'][$bucket] ?? 60);

        if (!$this->rateLimiter->attempt($bucket, $identifier, $limit, 60)) {
            Response::error('Too many requests. Please wait a moment and try again.', 429);
            return false;
        }
        return true;
    }
}
