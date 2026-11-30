<?php

declare(strict_types=1);

namespace App\Models;

use PDO;

final class MessageModel
{
    public function __construct(private PDO $pdo)
    {
    }

    public function listByConversation(int $conversationId, int $userId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT m.id, m.conversation_id, m.role, m.content, m.attachments_json, m.provider_id, m.model_name, m.mode_key, m.tokens_used, m.duration_ms, m.created_at, m.updated_at
             FROM messages m
             INNER JOIN conversations c ON c.id = m.conversation_id
             WHERE m.conversation_id = :cid AND c.user_id = :uid
             ORDER BY m.id ASC'
        );
        $stmt->execute([':cid' => $conversationId, ':uid' => $userId]);
        return $stmt->fetchAll();
    }

    public function findOwned(int $messageId, int $userId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT m.id, m.conversation_id, m.role, m.content, m.attachments_json, m.provider_id, m.model_name, m.mode_key, m.tokens_used, m.created_at, m.updated_at
             FROM messages m
             INNER JOIN conversations c ON c.id = m.conversation_id
             WHERE m.id = :mid AND c.user_id = :uid
             LIMIT 1'
        );
        $stmt->execute([':mid' => $messageId, ':uid' => $userId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function create(
        int $conversationId,
        string $role,
        string $content,
        array $attachments = [],
        ?int $providerId = null,
        string $modelName = '',
        string $modeKey = 'fast',
        int $tokensUsed = 0,
        int $durationMs = 0
    ): array {
        $stmt = $this->pdo->prepare(
            'INSERT INTO messages (conversation_id, role, content, attachments_json, provider_id, model_name, mode_key, tokens_used, duration_ms)
             VALUES (:cid, :role, :content, :att, :pid, :model, :mode, :tokens, :dur)'
        );
        $stmt->execute([
            ':cid' => $conversationId,
            ':role' => $role,
            ':content' => $content,
            ':att' => json_encode($attachments, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '[]',
            ':pid' => $providerId,
            ':model' => $modelName,
            ':mode' => $modeKey,
            ':tokens' => $tokensUsed,
            ':dur' => max(0, $durationMs),
        ]);
        $id = (int) $this->pdo->lastInsertId();

        $fetch = $this->pdo->prepare('SELECT * FROM messages WHERE id = :id LIMIT 1');
        $fetch->execute([':id' => $id]);
        return $fetch->fetch() ?: [];
    }

    public function updateAndTruncateAfter(int $messageId, int $conversationId, string $newContent): void
    {
        $this->pdo->beginTransaction();
        try {
            $upd = $this->pdo->prepare(
                'UPDATE messages SET content = :content, updated_at = CURRENT_TIMESTAMP
                 WHERE id = :mid AND conversation_id = :cid'
            );
            $upd->execute([':content' => $newContent, ':mid' => $messageId, ':cid' => $conversationId]);

            $del = $this->pdo->prepare(
                'DELETE FROM messages WHERE conversation_id = :cid AND id > :mid'
            );
            $del->execute([':cid' => $conversationId, ':mid' => $messageId]);

            $this->pdo->commit();
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function deleteFromMessage(int $messageId, int $conversationId): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM messages WHERE conversation_id = :cid AND id >= :mid');
        $stmt->execute([':cid' => $conversationId, ':mid' => $messageId]);
    }

    public function deleteOwned(int $messageId, int $userId): bool
    {
        $owned = $this->findOwned($messageId, $userId);
        if (!$owned) {
            return false;
        }
        $stmt = $this->pdo->prepare('DELETE FROM messages WHERE id = :mid');
        $stmt->execute([':mid' => $messageId]);
        return $stmt->rowCount() > 0;
    }
}
