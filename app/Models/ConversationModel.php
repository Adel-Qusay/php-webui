<?php

declare(strict_types=1);

namespace App\Models;

use PDO;

final class ConversationModel
{
    public function __construct(private PDO $pdo)
    {
    }

    public function listForUser(int $userId, int $limit = 15, int $offset = 0, string $search = ''): array
    {
        $limit = max(1, min(100, $limit));
        $offset = max(0, $offset);

        if ($search !== '') {
            $stmt = $this->pdo->prepare(
                'SELECT id, title, mode_key, provider_id, model_name, is_private, is_pinned, created_at, updated_at
                 FROM conversations
                 WHERE user_id = :uid AND title LIKE :q
                 ORDER BY is_pinned DESC, created_at DESC, id DESC
                 LIMIT :lim OFFSET :off'
            );
            $stmt->bindValue(':uid', $userId, PDO::PARAM_INT);
            $stmt->bindValue(':q', '%' . str_replace(['%', '_'], ['\\%', '\\_'], $search) . '%', PDO::PARAM_STR);
            $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
            $stmt->bindValue(':off', $offset, PDO::PARAM_INT);
            $stmt->execute();
            $items = $stmt->fetchAll();

            $countStmt = $this->pdo->prepare(
                'SELECT COUNT(*) FROM conversations WHERE user_id = :uid AND title LIKE :q'
            );
            $countStmt->execute([
                ':uid' => $userId,
                ':q' => '%' . str_replace(['%', '_'], ['\\%', '\\_'], $search) . '%',
            ]);
            $total = (int) $countStmt->fetchColumn();
        } else {
            $stmt = $this->pdo->prepare(
                'SELECT id, title, mode_key, provider_id, model_name, is_private, is_pinned, created_at, updated_at
                 FROM conversations
                 WHERE user_id = :uid
                 ORDER BY is_pinned DESC, created_at DESC, id DESC
                 LIMIT :lim OFFSET :off'
            );
            $stmt->bindValue(':uid', $userId, PDO::PARAM_INT);
            $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
            $stmt->bindValue(':off', $offset, PDO::PARAM_INT);
            $stmt->execute();
            $items = $stmt->fetchAll();

            $countStmt = $this->pdo->prepare('SELECT COUNT(*) FROM conversations WHERE user_id = :uid');
            $countStmt->execute([':uid' => $userId]);
            $total = (int) $countStmt->fetchColumn();
        }

        return ['items' => $items, 'total' => $total];
    }

    public function findOwned(int $conversationId, int $userId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, user_id, title, mode_key, provider_id, model_name, is_private, is_pinned, created_at, updated_at
             FROM conversations WHERE id = :id AND user_id = :uid LIMIT 1'
        );
        $stmt->execute([':id' => $conversationId, ':uid' => $userId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function setPinnedOwned(int $conversationId, int $userId, bool $pinned): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE conversations SET is_pinned = :p WHERE id = :id AND user_id = :uid'
        );
        $stmt->execute([
            ':p' => $pinned ? 1 : 0,
            ':id' => $conversationId,
            ':uid' => $userId,
        ]);

        return $stmt->rowCount() > 0;
    }

    public function create(
        int $userId,
        string $title = 'New Chat',
        string $modeKey = 'fast',
        ?int $providerId = null,
        string $modelName = '',
        int $isPrivate = 0
    ): array {
        $stmt = $this->pdo->prepare(
            'INSERT INTO conversations (user_id, title, mode_key, provider_id, model_name, is_private)
             VALUES (:uid, :title, :mode, :pid, :model, :priv)'
        );
        $stmt->execute([
            ':uid' => $userId,
            ':title' => $title,
            ':mode' => $modeKey,
            ':pid' => $providerId,
            ':model' => $modelName,
            ':priv' => $isPrivate ? 1 : 0,
        ]);
        $id = (int) $this->pdo->lastInsertId();
        return $this->findOwned($id, $userId) ?? [];
    }

    public function renameOwned(int $conversationId, int $userId, string $title): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE conversations SET title = :title, updated_at = CURRENT_TIMESTAMP WHERE id = :id AND user_id = :uid'
        );
        $stmt->execute([':title' => $title, ':id' => $conversationId, ':uid' => $userId]);
        return $stmt->rowCount() > 0;
    }

    public function updateSelectionOwned(int $conversationId, int $userId, string $modeKey, ?int $providerId, string $modelName): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE conversations
             SET mode_key = :mode, provider_id = :pid, model_name = :model, updated_at = CURRENT_TIMESTAMP
             WHERE id = :id AND user_id = :uid'
        );
        $stmt->execute([
            ':mode' => $modeKey,
            ':pid' => $providerId,
            ':model' => $modelName,
            ':id' => $conversationId,
            ':uid' => $userId,
        ]);
    }

    public function touchOwned(int $conversationId, int $userId): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE conversations SET updated_at = CURRENT_TIMESTAMP WHERE id = :id AND user_id = :uid'
        );
        $stmt->execute([':id' => $conversationId, ':uid' => $userId]);
    }

    public function deleteOwned(int $conversationId, int $userId): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM conversations WHERE id = :id AND user_id = :uid');
        $stmt->execute([':id' => $conversationId, ':uid' => $userId]);
        return $stmt->rowCount() > 0;
    }
}
