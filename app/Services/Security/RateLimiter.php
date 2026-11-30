<?php

declare(strict_types=1);

namespace App\Services\Security;

use PDO;

final class RateLimiter
{
    public function __construct(private PDO $pdo)
    {
    }

    public function attempt(string $bucket, string $identifier, int $maxRequests, int $windowSeconds = 60): bool
    {
        if ($maxRequests <= 0) {
            return true;
        }

        $now = time();
        $key = hash('sha256', $bucket . '|' . $identifier);

        if (random_int(1, 25) === 1) {
            $cleanup = $this->pdo->prepare('DELETE FROM rate_limits WHERE window_start < :cutoff');
            $cleanup->execute([':cutoff' => $now - 3600]);
        }

        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare('SELECT window_start, request_count FROM rate_limits WHERE rate_key = :key');
            $stmt->execute([':key' => $key]);
            $row = $stmt->fetch();

            if (!$row || ($now - (int) $row['window_start']) >= $windowSeconds) {
                $upsert = $this->pdo->prepare(
                    'INSERT INTO rate_limits (rate_key, window_start, request_count)
                     VALUES (:key, :ws, 1)
                     ON CONFLICT(rate_key) DO UPDATE SET window_start = :ws2, request_count = 1'
                );
                $upsert->execute([':key' => $key, ':ws' => $now, ':ws2' => $now]);
                $this->pdo->commit();
                return true;
            }

            $count = (int) $row['request_count'];
            if ($count >= $maxRequests) {
                $this->pdo->commit();
                return false;
            }

            $upd = $this->pdo->prepare('UPDATE rate_limits SET request_count = request_count + 1 WHERE rate_key = :key');
            $upd->execute([':key' => $key]);
            $this->pdo->commit();
            return true;
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            return true;
        }
    }
}
