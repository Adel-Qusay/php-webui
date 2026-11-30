<?php

declare(strict_types=1);

namespace App\Services\AI;

interface AIProviderInterface
{
    /**
     * Send a synchronous chat completion request.
     *
     * @param array<int, array{role: string, content: string}> $messages
     * @param array{model: string, temperature?: float, system_prompt?: string, timeout?: int} $options
     * @return array{content: string, tokens_used: int, model: string}
     */
    public function sendMessage(array $providerConfig, array $messages, array $options): array;

    /**
     * Stream a chat completion request, invoking $onChunk(string $textChunk) as chunks arrive.
     *
     * @param array<int, array{role: string, content: string}> $messages
     * @param array{model: string, temperature?: float, system_prompt?: string, timeout?: int} $options
     * @param callable(string): void $onChunk
     * @return array{content: string, tokens_used: int, model: string}
     */
    public function streamMessage(array $providerConfig, array $messages, array $options, callable $onChunk): array;

    /**
     * Lightweight connection check (minimal 1-token or ping request).
     *
     * @return array{ok: bool, message: string}
     */
    public function testConnection(array $providerConfig): array;
}
