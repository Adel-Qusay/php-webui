<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\Security\CryptoService;
use PDO;

final class ProviderModel
{
    public function __construct(private PDO $pdo, private CryptoService $crypto)
    {
    }

    /**
     * Public-safe list of active providers & their models (never includes API keys or internal endpoints).
     */
    public function listActiveForChat(): array
    {
        $providers = $this->pdo->query(
            "SELECT id, slug, name, driver, default_model
             FROM providers
             WHERE is_active = 1 AND api_key_encrypted != ''
               AND instr(',' || capabilities || ',', ',chat,') > 0
             ORDER BY id ASC"
        )->fetchAll();

        if ($providers === []) {
            return [];
        }

        $models = $this->pdo->query(
            'SELECT provider_id, model_id, display_name
             FROM models
             WHERE is_active = 1
             ORDER BY id ASC'
        )->fetchAll();

        $byProvider = [];
        foreach ($models as $m) {
            $byProvider[(int) $m['provider_id']][] = [
                'model_id' => $m['model_id'],
                'display_name' => $m['display_name'],
            ];
        }

        foreach ($providers as &$p) {
            $pid = (int) $p['id'];
            $p['id'] = $pid;
            $p['models'] = $byProvider[$pid] ?? [];
            if ($p['models'] === [] && $p['default_model'] !== '') {
                $p['models'][] = [
                    'model_id' => $p['default_model'],
                    'display_name' => $p['default_model'],
                ];
            }
        }

        return $providers;
    }

    /**
     * Admin-only list of all providers with masked key indicator (never raw secret).
     */
    public function listAllForAdmin(): array
    {
        $providers = $this->pdo->query(
            'SELECT id, slug, name, driver, api_endpoint, api_key_encrypted, default_model, timeout_seconds, is_active, capabilities, updated_at
             FROM providers
             ORDER BY id ASC'
        )->fetchAll();

        $models = $this->pdo->query(
            'SELECT provider_id, model_id, display_name, is_active FROM models ORDER BY id ASC'
        )->fetchAll();

        $byProvider = [];
        foreach ($models as $m) {
            $byProvider[(int) $m['provider_id']][] = $m['model_id'];
        }

        foreach ($providers as &$p) {
            $pid = (int) $p['id'];
            $hasKey = $p['api_key_encrypted'] !== '';
            $masked = '';
            if ($hasKey) {
                try {
                    $masked = CryptoService::maskSecret($this->crypto->decrypt((string) $p['api_key_encrypted']));
                } catch (\Throwable) {
                    $masked = '********';
                }
            }
            unset($p['api_key_encrypted']);
            $p['id'] = $pid;
            $p['is_active'] = (int) $p['is_active'];
            $p['timeout_seconds'] = (int) $p['timeout_seconds'];
            $p['has_key'] = $hasKey;
            $p['masked_key'] = $masked;
            $p['capabilities'] = array_values(array_filter(array_map(
                'trim',
                explode(',', (string) ($p['capabilities'] ?? 'chat'))
            )));
            $p['models'] = $byProvider[$pid] ?? [];
        }

        return $providers;
    }

    public function findWithDecryptedKey(int $providerId): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM providers WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $providerId]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }
        $row['api_key'] = $row['api_key_encrypted'] !== ''
            ? $this->crypto->decrypt((string) $row['api_key_encrypted'])
            : '';
        return $row;
    }

    public function findFirstActiveWithKey(): ?array
    {
        $stmt = $this->pdo->query(
            "SELECT * FROM providers
             WHERE is_active = 1 AND api_key_encrypted != ''
               AND instr(',' || capabilities || ',', ',chat,') > 0
             ORDER BY id ASC LIMIT 1"
        );
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }
        $row['api_key'] = $this->crypto->decrypt((string) $row['api_key_encrypted']);
        return $row;
    }

    public function saveProvider(
        ?int $id,
        string $name,
        string $driver,
        string $endpoint,
        ?string $plainApiKey,
        string $defaultModel,
        array $modelIds,
        int $timeoutSeconds,
        bool $isActive,
        string $capabilities = 'chat'
    ): int {
        $this->pdo->beginTransaction();
        try {
            if ($id !== null && $id > 0) {
                $existingStmt = $this->pdo->prepare('SELECT api_key_encrypted FROM providers WHERE id = :id LIMIT 1');
                $existingStmt->execute([':id' => $id]);
                $existing = $existingStmt->fetch();
                if (!$existing) {
                    throw new \RuntimeException('Provider not found.');
                }

                $encryptedKey = ($plainApiKey !== null && $plainApiKey !== '')
                    ? $this->crypto->encrypt($plainApiKey)
                    : (string) $existing['api_key_encrypted'];

                $upd = $this->pdo->prepare(
                    'UPDATE providers
                     SET name = :name, driver = :driver, api_endpoint = :endpoint,
                         api_key_encrypted = :key, default_model = :dmodel,
                         timeout_seconds = :timeout, is_active = :active,
                         capabilities = :capabilities, updated_at = CURRENT_TIMESTAMP
                     WHERE id = :id'
                );
                $upd->execute([
                    ':name' => $name,
                    ':driver' => $driver,
                    ':endpoint' => $endpoint,
                    ':key' => $encryptedKey,
                    ':dmodel' => $defaultModel,
                    ':timeout' => $timeoutSeconds,
                    ':active' => $isActive ? 1 : 0,
                    ':capabilities' => $capabilities,
                    ':id' => $id,
                ]);
                $providerId = $id;
            } else {
                $slugBase = preg_replace('/[^a-z0-9]+/', '-', strtolower($name)) ?: 'custom';
                $slug = trim($slugBase, '-') . '-' . bin2hex(random_bytes(3));
                $encryptedKey = ($plainApiKey !== null && $plainApiKey !== '')
                    ? $this->crypto->encrypt($plainApiKey)
                    : '';

                $ins = $this->pdo->prepare(
                    'INSERT INTO providers (slug, name, driver, api_endpoint, api_key_encrypted, default_model, timeout_seconds, is_active, capabilities)
                     VALUES (:slug, :name, :driver, :endpoint, :key, :dmodel, :timeout, :active, :capabilities)'
                );
                $ins->execute([
                    ':slug' => $slug,
                    ':name' => $name,
                    ':driver' => $driver,
                    ':endpoint' => $endpoint,
                    ':key' => $encryptedKey,
                    ':dmodel' => $defaultModel,
                    ':timeout' => $timeoutSeconds,
                    ':active' => $isActive ? 1 : 0,
                    ':capabilities' => $capabilities,
                ]);
                $providerId = (int) $this->pdo->lastInsertId();
            }

            // Replace provider models
            $delModels = $this->pdo->prepare('DELETE FROM models WHERE provider_id = :pid');
            $delModels->execute([':pid' => $providerId]);

            $cleanModels = array_values(array_unique(array_filter(array_map('trim', $modelIds), static fn (string $m): bool => $m !== '')));
            if ($defaultModel !== '' && !in_array($defaultModel, $cleanModels, true)) {
                array_unshift($cleanModels, $defaultModel);
            }

            $insModel = $this->pdo->prepare(
                'INSERT INTO models (provider_id, model_id, display_name, is_active) VALUES (:pid, :mid, :dname, 1)'
            );
            foreach ($cleanModels as $mid) {
                $insModel->execute([
                    ':pid' => $providerId,
                    ':mid' => $mid,
                    ':dname' => $mid,
                ]);
            }

            $this->pdo->commit();
            return $providerId;
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function deleteProvider(int $providerId): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM providers WHERE id = :id');
        $stmt->execute([':id' => $providerId]);
        return $stmt->rowCount() > 0;
    }

    public function listModes(): array
    {
        return $this->pdo->query(
            'SELECT m.mode_key, m.label, m.provider_id, m.model_name, m.temperature, m.system_prompt, m.sort_order,
                    p.name AS provider_name
             FROM modes m
             LEFT JOIN providers p ON p.id = m.provider_id
             ORDER BY m.sort_order ASC'
        )->fetchAll();
    }

    public function findMode(string $modeKey): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM modes WHERE mode_key = :key LIMIT 1');
        $stmt->execute([':key' => $modeKey]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function updateMode(string $modeKey, ?int $providerId, string $modelName, float $temperature, string $systemPrompt): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE modes
             SET provider_id = :pid, model_name = :model, temperature = :temp, system_prompt = :sys, updated_at = CURRENT_TIMESTAMP
             WHERE mode_key = :key'
        );
        $stmt->execute([
            ':pid' => $providerId,
            ':model' => $modelName,
            ':temp' => max(0.0, min(2.0, $temperature)),
            ':sys' => $systemPrompt,
            ':key' => $modeKey,
        ]);
    }
}
