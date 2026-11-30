<?php

declare(strict_types=1);

namespace App\Services\Security;

use PDO;
use Throwable;

/**
 * Daily message quota for anonymous (guest) visitors.
 *
 * Two counters are kept per guest: one bound to the session identifier and one
 * bound to the client IP. Both must stay under the limit, so clearing cookies
 * does not reset the daily allowance.
 */
final class GuestQuota
{
    public function __construct(private PDO $pdo)
    {
    }

    public static function ensureGuestId(): string
    {
        $current = $_SESSION['guest_id'] ?? null;
        if (!is_string($current) || strlen($current) < 16) {
            $current = bin2hex(random_bytes(16));
            $_SESSION['guest_id'] = $current;
        }

        return $current;
    }

    public function used(string $guestId): int
    {
        $this->cleanup();

        $day = gmdate('Y-m-d');
        $stmt = $this->pdo->prepare('SELECT messages FROM guest_usage WHERE guest_key = :k AND day = :d');

        $max = 0;
        foreach ($this->keys($guestId) as $key) {
            $stmt->execute([':k' => $key, ':d' => $day]);
            $max = max($max, (int) $stmt->fetchColumn());
        }

        return $max;
    }

    /**
     * Atomically consume one message for both counters.
     * Returns false when the guest already reached the daily limit.
     */
    public function tryConsume(string $guestId, int $limit): bool
    {
        $limit = max(0, $limit);
        if ($limit <= 0) {
            return false;
        }

        $day = gmdate('Y-m-d');
        $sql = 'INSERT INTO guest_usage (guest_key, day, messages, updated_at)
                VALUES (:k, :d, 1, CURRENT_TIMESTAMP)
                ON CONFLICT(guest_key, day) DO UPDATE
                    SET messages = messages + 1, updated_at = CURRENT_TIMESTAMP
                    WHERE messages < :limit';

        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare($sql);
            foreach ($this->keys($guestId) as $key) {
                $stmt->execute([':k' => $key, ':d' => $day, ':limit' => $limit]);
                if ($stmt->rowCount() === 0) {
                    $this->pdo->rollBack();
                    return false;
                }
            }
            $this->pdo->commit();
            return true;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * @return array<int, string>
     */
    private function keys(string $guestId): array
    {
        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');

        return [
            's:' . hash('sha256', $guestId),
            'ip:' . hash('sha256', $ip),
        ];
    }

    private function cleanup(): void
    {
        if (random_int(1, 50) !== 1) {
            return;
        }

        try {
            $this->pdo->exec("DELETE FROM guest_usage WHERE day < date('now', '-30 day')");
        } catch (Throwable) {
            // Cleanup is best-effort only.
        }
    }
}
