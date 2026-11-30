<?php

declare(strict_types=1);

namespace App\Models;

use PDO;

final class SettingsModel
{
    public function __construct(private PDO $pdo)
    {
    }

    public function getForUser(int $userId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT user_id, theme, language, font, sidebar_open, active_mode, updated_at
             FROM user_settings WHERE user_id = :uid LIMIT 1'
        );
        $stmt->execute([':uid' => $userId]);
        $row = $stmt->fetch();

        if (!$row) {
            $ins = $this->pdo->prepare(
                'INSERT OR IGNORE INTO user_settings (user_id) VALUES (:uid)'
            );
            $ins->execute([':uid' => $userId]);
            return [
                'user_id' => $userId,
                'theme' => 'dark',
                'language' => 'en',
                'font' => 'Inter',
                'sidebar_open' => 1,
                'active_mode' => 'fast',
            ];
        }

        return $row;
    }

    public function updateForUser(int $userId, array $fields): array
    {
        $allowed = ['theme', 'language', 'font', 'sidebar_open', 'active_mode'];
        $sets = [];
        $params = [':uid' => $userId];

        foreach ($allowed as $col) {
            if (array_key_exists($col, $fields)) {
                $sets[] = "{$col} = :{$col}";
                $params[":{$col}"] = $fields[$col];
            }
        }

        if ($sets !== []) {
            $sets[] = 'updated_at = CURRENT_TIMESTAMP';
            $sql = 'UPDATE user_settings SET ' . implode(', ', $sets) . ' WHERE user_id = :uid';
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
        }

        return $this->getForUser($userId);
    }
}
