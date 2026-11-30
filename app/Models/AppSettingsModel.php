<?php

declare(strict_types=1);

namespace App\Models;

use PDO;

final class AppSettingsModel
{
    public function __construct(private PDO $pdo)
    {
    }

    /**
     * @return array<string, string>
     */
    public function getAll(): array
    {
        $rows = $this->pdo->query('SELECT setting_key, setting_value FROM app_settings')->fetchAll();
        $out = [];
        foreach ($rows as $row) {
            $out[(string) $row['setting_key']] = (string) $row['setting_value'];
        }
        return $out;
    }

    public function get(string $key, string $default = ''): string
    {
        $stmt = $this->pdo->prepare('SELECT setting_value FROM app_settings WHERE setting_key = :k LIMIT 1');
        $stmt->execute([':k' => $key]);
        $val = $stmt->fetchColumn();
        return $val === false ? $default : (string) $val;
    }

    public function set(string $key, string $value): void
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO app_settings (setting_key, setting_value, updated_at)
             VALUES (:k, :v, CURRENT_TIMESTAMP)
             ON CONFLICT(setting_key) DO UPDATE SET setting_value = :v2, updated_at = CURRENT_TIMESTAMP'
        );
        $stmt->execute([':k' => $key, ':v' => $value, ':v2' => $value]);
    }

    /**
     * @param array<string, string> $pairs
     */
    public function setMany(array $pairs): void
    {
        $this->pdo->beginTransaction();
        try {
            foreach ($pairs as $k => $v) {
                $this->set($k, $v);
            }
            $this->pdo->commit();
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Public-safe subset for frontend rendering (never includes API key hash).
     */
    public function getPublicBranding(): array
    {
        $all = $this->getAll();
        return [
            'site_name' => ($all['site_name'] ?? '') !== '' ? $all['site_name'] : 'PHP WebUI',
            'has_logo' => ($all['logo_stored_name'] ?? '') !== '',
            'has_favicon' => ($all['favicon_stored_name'] ?? '') !== '',
            'footer_text' => $all['footer_text'] ?? '',
            'show_token_counter' => ($all['show_token_counter'] ?? '1') === '1',
            'maintenance_mode' => ($all['maintenance_mode'] ?? '0') === '1',
            'maintenance_message' => $all['maintenance_message'] ?? '',
        ];
    }
}
