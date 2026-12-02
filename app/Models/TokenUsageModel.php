<?php

declare(strict_types=1);

namespace App\Models;

use PDO;

final class TokenUsageModel
{
    public function __construct(private PDO $pdo)
    {
    }

    public function usedToday(int $userId): int
    {
        $stmt = $this->pdo->prepare('SELECT tokens FROM token_usage WHERE user_id = :uid AND day = :day');
        $stmt->execute([':uid' => $userId, ':day' => $this->today()]);

        return (int) ($stmt->fetchColumn() ?: 0);
    }

    public function add(int $userId, int $tokens): void
    {
        if ($userId <= 0 || $tokens <= 0) {
            return;
        }

        $stmt = $this->pdo->prepare(
            'INSERT INTO token_usage (user_id, day, tokens) VALUES (:uid, :day, :tokens)
             ON CONFLICT(user_id, day) DO UPDATE SET
                tokens = token_usage.tokens + excluded.tokens,
                updated_at = CURRENT_TIMESTAMP'
        );
        $stmt->execute([
            ':uid' => $userId,
            ':day' => $this->today(),
            ':tokens' => $tokens,
        ]);
    }

    private function today(): string
    {
        return gmdate('Y-m-d');
    }
}
