<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\Logger;
use App\Helpers\Response;
use App\Middleware\AuthMiddleware;
use App\Models\AppSettingsModel;
use App\Services\AI\ProviderManager;
use App\Services\Security\InputValidator;

final class ApiController
{
    public function __construct(
        private AppSettingsModel $appSettings,
        private ProviderManager $providerManager,
        private AuthMiddleware $auth,
        private Logger $logger,
        private array $config
    ) {
    }

    /**
     * External REST API endpoint: POST /api/v1/chat/completions
     * Requires Authorization: Bearer <admin-generated-token>
     */
    public function chatCompletions(): void
    {
        if ($this->appSettings->get('external_api_enabled', '0') !== '1') {
            Response::error('External API is disabled.', 403);
            return;
        }

        $storedHash = $this->appSettings->get('external_api_key_hash', '');
        $authHeader = (string) ($_SERVER['HTTP_AUTHORIZATION'] ?? ($_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? ''));
        if ($storedHash === '' || !preg_match('/^Bearer\s+(\S+)$/i', $authHeader, $m)) {
            Response::error('Unauthorized. Missing Bearer API token.', 401);
            return;
        }

        $providedHash = hash('sha256', trim($m[1]));
        if (!hash_equals($storedHash, $providedHash)) {
            Response::error('Unauthorized. Invalid API token.', 401);
            return;
        }

        if (!$this->auth->enforceRateLimit('api', 0)) {
            return;
        }

        $raw = file_get_contents('php://input');
        $body = is_string($raw) && $raw !== '' ? json_decode($raw, true) : null;
        if (!is_array($body)) {
            Response::error('Invalid JSON request body.', 422);
            return;
        }

        $messages = [];
        if (isset($body['messages']) && is_array($body['messages'])) {
            foreach ($body['messages'] as $msg) {
                if (!is_array($msg)) {
                    continue;
                }
                $role = (string) ($msg['role'] ?? 'user');
                if (!in_array($role, ['user', 'assistant'], true)) {
                    // Ignore caller-supplied 'system' role so global_system_prompt guardrails cannot be overridden
                    continue;
                }
                try {
                    $text = InputValidator::cleanMessageText($msg['content'] ?? '', (int) $this->config['max_message_chars']);
                    $messages[] = ['role' => $role, 'content' => $text];
                } catch (\InvalidArgumentException $e) {
                    Response::error($e->getMessage(), 422);
                    return;
                }
            }
        } elseif (isset($body['prompt'])) {
            try {
                $text = InputValidator::cleanMessageText($body['prompt'], (int) $this->config['max_message_chars']);
                $messages[] = ['role' => 'user', 'content' => $text];
            } catch (\InvalidArgumentException $e) {
                Response::error($e->getMessage(), 422);
                return;
            }
        }

        if ($messages === []) {
            Response::error('At least one user message is required.', 422);
            return;
        }

        $modeKey = isset($body['mode']) && in_array($body['mode'], $this->config['modes'], true)
            ? (string) $body['mode']
            : 'fast';
        $providerId = isset($body['provider_id']) && (int) $body['provider_id'] > 0
            ? (int) $body['provider_id']
            : null;
        $modelName = isset($body['model']) && is_string($body['model'])
            ? InputValidator::cleanString($body['model'], 120, true, 'model')
            : '';

        try {
            $result = $this->providerManager->send($modeKey, $providerId, $modelName, $messages);
            Response::json([
                'ok' => true,
                'id' => 'chatcmpl-' . bin2hex(random_bytes(8)),
                'object' => 'chat.completion',
                'model' => $result['model'],
                'choices' => [
                    [
                        'index' => 0,
                        'message' => [
                            'role' => 'assistant',
                            'content' => $result['content'],
                        ],
                        'finish_reason' => 'stop',
                    ],
                ],
                'usage' => [
                    'total_tokens' => (int) ($result['tokens_used'] ?? 0),
                ],
            ]);
        } catch (\Throwable $e) {
            $this->logger->error('External API call failed', ['error' => $e->getMessage()]);
            $msg = $e->getMessage() === 'NO_ACTIVE_PROVIDER'
                ? 'No active AI provider configured.'
                : $e->getMessage();
            Response::error($msg, 502);
        }
    }
}
