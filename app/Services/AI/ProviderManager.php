<?php

declare(strict_types=1);

namespace App\Services\AI;

use App\Models\AppSettingsModel;
use App\Models\ProviderModel;
use RuntimeException;

final class ProviderManager
{
    public function __construct(
        private ProviderModel $providerModel,
        private ?AppSettingsModel $appSettingsModel = null
    ) {
    }

    public function getAdapter(string $driver): AIProviderInterface
    {
        return match ($driver) {
            'openai' => new OpenAIProvider(),
            'gemini' => new GeminiProvider(),
            'claude' => new ClaudeProvider(),
            'groq', 'grok', 'openrouter', 'openai_compatible' => new OpenAICompatibleProvider(),
            default => throw new RuntimeException("Unsupported AI provider driver: {$driver}"),
        };
    }

    /**
     * Resolve effective provider config, model name, temperature, and system prompt
     * based on user selection + operating mode.
     *
     * @return array{provider: array, model: string, temperature: float, system_prompt: string}
     */
    public function resolveExecutionContext(string $modeKey, ?int $requestedProviderId, ?string $requestedModel): array
    {
        $mode = $this->providerModel->findMode($modeKey) ?? [
            'mode_key' => 'fast',
            'provider_id' => null,
            'model_name' => '',
            'temperature' => 0.7,
            'system_prompt' => 'You are a helpful AI assistant.',
        ];

        $provider = null;
        $model = '';

        // 1. Explicit provider/model chosen by user in chat bar
        if ($requestedProviderId !== null && $requestedProviderId > 0) {
            $candidate = $this->providerModel->findWithDecryptedKey($requestedProviderId);
            if ($candidate && (int) $candidate['is_active'] === 1 && $candidate['api_key'] !== ''
                && $this->hasCapability($candidate, 'chat')) {
                $provider = $candidate;
                $model = trim((string) ($requestedModel ?? ''));
            }
        }

        // 2. Mode's configured provider & model
        if ($provider === null && !empty($mode['provider_id'])) {
            $candidate = $this->providerModel->findWithDecryptedKey((int) $mode['provider_id']);
            if ($candidate && (int) $candidate['is_active'] === 1 && $candidate['api_key'] !== ''
                && $this->hasCapability($candidate, 'chat')) {
                $provider = $candidate;
                $model = trim((string) ($mode['model_name'] ?? ''));
            }
        }

        // 3. Fallback to first active provider with key
        if ($provider === null) {
            $provider = $this->providerModel->findFirstActiveWithKey();
        }

        if ($provider === null || ($provider['api_key'] ?? '') === '') {
            throw new RuntimeException('NO_ACTIVE_PROVIDER');
        }

        if ($model === '') {
            $model = trim((string) ($requestedModel ?: ($mode['model_name'] ?: $provider['default_model'])));
        }

        if ($model === '') {
            throw new RuntimeException('No model is configured for the selected AI provider.');
        }

        $globalPrompt = $this->appSettingsModel
            ? trim($this->appSettingsModel->get('global_system_prompt', ''))
            : '';
        $modePrompt = trim((string) ($mode['system_prompt'] ?? ''));
        $combinedPrompt = match (true) {
            $globalPrompt !== '' && $modePrompt !== '' => $globalPrompt . "\n\n" . $modePrompt,
            $globalPrompt !== '' => $globalPrompt,
            default => $modePrompt,
        };

        return [
            'provider' => $provider,
            'model' => $model,
            'temperature' => (float) ($mode['temperature'] ?? 0.7),
            'system_prompt' => $combinedPrompt,
        ];
    }

    /**
     * @param array<int, array{role: string, content: string}> $messages
     * @return array{content: string, tokens_used: int, model: string}
     */
    public function send(string $modeKey, ?int $providerId, ?string $modelName, array $messages, string $systemContext = ''): array
    {
        $ctx = $this->resolveExecutionContext($modeKey, $providerId, $modelName);
        $adapter = $this->getAdapter((string) $ctx['provider']['driver']);

        return $adapter->sendMessage($ctx['provider'], $messages, [
            'model' => $ctx['model'],
            'temperature' => $ctx['temperature'],
            'system_prompt' => $this->withSystemContext((string) $ctx['system_prompt'], $systemContext),
            'timeout' => (int) ($ctx['provider']['timeout_seconds'] ?? 60),
        ]);
    }

    /**
     * @param array<int, array{role: string, content: string}> $messages
     * @param callable(string): void $onChunk
     * @return array{content: string, tokens_used: int, model: string, provider_id: int}
     */
    public function stream(string $modeKey, ?int $providerId, ?string $modelName, array $messages, callable $onChunk, string $systemContext = ''): array
    {
        $ctx = $this->resolveExecutionContext($modeKey, $providerId, $modelName);
        $adapter = $this->getAdapter((string) $ctx['provider']['driver']);

        $result = $adapter->streamMessage($ctx['provider'], $messages, [
            'model' => $ctx['model'],
            'temperature' => $ctx['temperature'],
            'system_prompt' => $this->withSystemContext((string) $ctx['system_prompt'], $systemContext),
            'timeout' => (int) ($ctx['provider']['timeout_seconds'] ?? 60),
        ], $onChunk);

        $result['provider_id'] = (int) $ctx['provider']['id'];
        return $result;
    }

    /**
     * @return array{ok: bool, message: string}
     */
    public function testProvider(int $providerId): array
    {
        $provider = $this->providerModel->findWithDecryptedKey($providerId);
        if (!$provider) {
            return ['ok' => false, 'message' => 'Provider not found.'];
        }
        if (($provider['api_key'] ?? '') === '') {
            return ['ok' => false, 'message' => 'API key is not configured.'];
        }
        $adapter = $this->getAdapter((string) $provider['driver']);
        return $adapter->testConnection($provider);
    }

    private function withSystemContext(string $systemPrompt, string $systemContext): string
    {
        $systemContext = trim($systemContext);
        if ($systemContext === '') {
            return $systemPrompt;
        }

        $systemPrompt = trim($systemPrompt);

        return $systemPrompt === '' ? $systemContext : $systemPrompt . "\n\n" . $systemContext;
    }

    private function hasCapability(array $provider, string $capability): bool
    {
        $caps = array_map('trim', explode(',', (string) ($provider['capabilities'] ?? 'chat')));

        return in_array($capability, $caps, true);
    }
}
