<?php

declare(strict_types=1);

namespace App\Models;

use PDO;

final class UserModel
{
    public function __construct(private PDO $pdo)
    {
    }

    public function countUsers(): int
    {
        return (int) $this->pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT id, name, email, role, is_active, created_at FROM users WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findByEmailWithPassword(string $email): ?array
    {
        $stmt = $this->pdo->prepare('SELECT id, name, email, password_hash, role, is_active, created_at FROM users WHERE email = :email LIMIT 1');
        $stmt->execute([':email' => $email]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function listAll(): array
    {
        return $this->pdo->query(
            'SELECT id, name, email, role, is_active, created_at FROM users ORDER BY id ASC'
        )->fetchAll();
    }

    public function updateStatusRole(int $userId, bool $isActive, string $role): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE users SET is_active = :active, role = :role, updated_at = CURRENT_TIMESTAMP WHERE id = :id'
        );
        $stmt->execute([
            ':active' => $isActive ? 1 : 0,
            ':role' => $role === 'admin' ? 'admin' : 'user',
            ':id' => $userId,
        ]);
        return $stmt->rowCount() > 0;
    }

    public function create(string $name, string $email, string $password): array
    {
        $hash = password_hash($password, PASSWORD_DEFAULT);

        $this->pdo->beginTransaction();
        try {
            $count = $this->countUsers();
            $role = $count === 0 ? 'admin' : 'user';

            $stmt = $this->pdo->prepare(
                'INSERT INTO users (name, email, password_hash, role) VALUES (:name, :email, :hash, :role)'
            );
            $stmt->execute([
                ':name' => $name,
                ':email' => $email,
                ':hash' => $hash,
                ':role' => $role,
            ]);
            $userId = (int) $this->pdo->lastInsertId();

            $settingsStmt = $this->pdo->prepare(
                'INSERT INTO user_settings (user_id, theme, language, font, sidebar_open, active_mode)
                 VALUES (:uid, :theme, :lang, :font, 1, :mode)'
            );
            $appearance = SettingsModel::defaultsFor($this->pdo);
            $settingsStmt->execute([
                ':uid' => $userId,
                ':theme' => $appearance['theme'],
                ':lang' => $appearance['language'],
                ':font' => $appearance['font'],
                ':mode' => 'fast',
            ]);

            $this->pdo->commit();
            return $this->findById($userId) ?? [];
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }
}
