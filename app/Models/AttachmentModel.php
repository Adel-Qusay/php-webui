<?php

declare(strict_types=1);

namespace App\Models;

use PDO;

final class AttachmentModel
{
    public function __construct(private PDO $pdo)
    {
    }

    public function create(
        int $userId,
        ?int $conversationId,
        string $originalName,
        string $storedName,
        string $mimeType,
        int $sizeBytes
    ): array {
        $stmt = $this->pdo->prepare(
            'INSERT INTO attachments (user_id, conversation_id, original_name, stored_name, mime_type, size_bytes)
             VALUES (:uid, :cid, :orig, :stored, :mime, :size)'
        );
        $stmt->execute([
            ':uid' => $userId,
            ':cid' => $conversationId,
            ':orig' => $originalName,
            ':stored' => $storedName,
            ':mime' => $mimeType,
            ':size' => $sizeBytes,
        ]);
        $id = (int) $this->pdo->lastInsertId();
        return $this->findOwned($id, $userId) ?? [];
    }

    public function listForUser(int $userId, int $limit = 50): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, conversation_id, original_name, mime_type, size_bytes, created_at
             FROM attachments
             WHERE user_id = :uid
             ORDER BY id DESC
             LIMIT :lim'
        );
        $stmt->bindValue(':uid', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':lim', max(1, min(200, $limit)), PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function findOwned(int $id, int $userId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, user_id, conversation_id, original_name, stored_name, mime_type, size_bytes, created_at
             FROM attachments
             WHERE id = :id AND user_id = :uid
             LIMIT 1'
        );
        $stmt->execute([':id' => $id, ':uid' => $userId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findManyOwned(array $ids, int $userId): array
    {
        $cleanIds = array_values(array_unique(array_filter(array_map('intval', $ids), static fn (int $v): bool => $v > 0)));
        if ($cleanIds === []) {
            return [];
        }
        $placeholders = implode(',', array_fill(0, count($cleanIds), '?'));
        $stmt = $this->pdo->prepare(
            "SELECT id, original_name, stored_name, mime_type, size_bytes
             FROM attachments
             WHERE user_id = ? AND id IN ({$placeholders})"
        );
        $stmt->execute(array_merge([$userId], $cleanIds));
        return $stmt->fetchAll();
    }

    public function deleteOwned(int $id, int $userId, string $uploadsPath): bool
    {
        $row = $this->findOwned($id, $userId);
        if (!$row) {
            return false;
        }
        $stmt = $this->pdo->prepare('DELETE FROM attachments WHERE id = :id AND user_id = :uid');
        $stmt->execute([':id' => $id, ':uid' => $userId]);
        if ($stmt->rowCount() > 0) {
            $path = $uploadsPath . DIRECTORY_SEPARATOR . basename((string) $row['stored_name']);
            if (is_file($path)) {
                @unlink($path);
            }
            return true;
        }
        return false;
    }
}
