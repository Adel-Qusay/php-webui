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
            $defaults = $this->defaults();
            $ins = $this->pdo->prepare(
                'INSERT OR IGNORE INTO user_settings (user_id, theme, language, font)
                 VALUES (:uid, :theme, :language, :font)'
            );
            $ins->execute([
                ':uid' => $userId,
                ':theme' => $defaults['theme'],
                ':language' => $defaults['language'],
                ':font' => $defaults['font'],
            ]);
            return [
                'user_id' => $userId,
                'theme' => $defaults['theme'],
                'language' => $defaults['language'],
                'font' => $defaults['font'],
                'sidebar_open' => 1,
                'active_mode' => 'fast',
            ];
        }

        return $row;
    }

    /**
     * Appearance defaults configured by the administrator for guests and new users.
     *
     * @return array{theme:string,language:string,font:string}
     */
    public function defaults(): array
    {
        return self::defaultsFor($this->pdo);
    }

    /**
     * @return array{theme:string,language:string,font:string}
     */
    public static function defaultsFor(PDO $pdo): array
    {
        $defaults = ['theme' => 'dark', 'language' => 'en', 'font' => 'Inter'];

        try {
            $stmt = $pdo->query(
                "SELECT setting_key, setting_value FROM app_settings
                 WHERE setting_key IN ('default_theme', 'default_language', 'default_font')"
            );
            foreach ($stmt->fetchAll(PDO::FETCH_KEY_PAIR) as $key => $value) {
                $value = trim((string) $value);
                if ($key === 'default_theme' && in_array($value, ['dark', 'light', 'system'], true)) {
                    $defaults['theme'] = $value;
                } elseif ($key === 'default_language' && in_array($value, ['en', 'ar', 'fr'], true)) {
                    $defaults['language'] = $value;
                } elseif ($key === 'default_font' && $value !== '') {
                    $defaults['font'] = $value;
                }
            }
        } catch (\Throwable) {
            // Fall back to built-in defaults if app_settings is not ready yet.
        }

        return $defaults;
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
