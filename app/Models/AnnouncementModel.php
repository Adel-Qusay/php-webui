<?php

declare(strict_types=1);

namespace App\Models;

use PDO;

final class AnnouncementModel
{
    public function __construct(private PDO $pdo)
    {
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listAll(): array
    {
        return $this->pdo->query(
            'SELECT a.*, u.name AS author_name
             FROM announcements a
             LEFT JOIN users u ON u.id = a.created_by
             ORDER BY a.created_at DESC, a.id DESC'
        )->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM announcements WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    public function create(array $data): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO announcements (title, body, type, audience, dismissible, is_active, starts_at, ends_at, created_by)
             VALUES (:title, :body, :type, :audience, :dismissible, :active, :starts, :ends, :author)'
        );
        $stmt->execute([
            ':title' => $data['title'],
            ':body' => $data['body'],
            ':type' => $data['type'],
            ':audience' => $data['audience'],
            ':dismissible' => $data['dismissible'] ? 1 : 0,
            ':active' => $data['is_active'] ? 1 : 0,
            ':starts' => $data['starts_at'] ?: null,
            ':ends' => $data['ends_at'] ?: null,
            ':author' => $data['created_by'] ?? null,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function update(int $id, array $data): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE announcements
             SET title = :title, body = :body, type = :type, audience = :audience,
                 dismissible = :dismissible, is_active = :active,
                 starts_at = :starts, ends_at = :ends, updated_at = CURRENT_TIMESTAMP
             WHERE id = :id'
        );
        $stmt->execute([
            ':title' => $data['title'],
            ':body' => $data['body'],
            ':type' => $data['type'],
            ':audience' => $data['audience'],
            ':dismissible' => $data['dismissible'] ? 1 : 0,
            ':active' => $data['is_active'] ? 1 : 0,
            ':starts' => $data['starts_at'] ?: null,
            ':ends' => $data['ends_at'] ?: null,
            ':id' => $id,
        ]);
    }

    public function delete(int $id): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM announcements WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function activeForAudience(string $audience, int $limit = 20): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, title, body, type, audience, dismissible, starts_at, ends_at, created_at
             FROM announcements
             WHERE is_active = 1
               AND audience IN (\'all\', :audience)
               AND (starts_at IS NULL OR starts_at <= CURRENT_TIMESTAMP)
               AND (ends_at IS NULL OR ends_at >= CURRENT_TIMESTAMP)
             ORDER BY created_at DESC, id DESC
             LIMIT ' . max(1, min(50, $limit))
        );
        $stmt->execute([':audience' => $audience]);

        return $stmt->fetchAll();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function unseenForViewer(string $audience, string $viewerKey, int $limit = 20): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT a.id, a.title, a.body, a.type, a.audience, a.dismissible, a.created_at
             FROM announcements a
             LEFT JOIN announcement_views v
                    ON v.announcement_id = a.id AND v.viewer_key = :viewer
             WHERE a.is_active = 1
               AND a.audience IN (\'all\', :audience)
               AND (a.starts_at IS NULL OR a.starts_at <= CURRENT_TIMESTAMP)
               AND (a.ends_at IS NULL OR a.ends_at >= CURRENT_TIMESTAMP)
               AND v.announcement_id IS NULL
             ORDER BY a.created_at DESC, a.id DESC
             LIMIT ' . max(1, min(50, $limit))
        );
        $stmt->execute([':audience' => $audience, ':viewer' => $viewerKey]);

        return $stmt->fetchAll();
    }

    public function markViewed(int $announcementId, string $viewerKey): void
    {
        $stmt = $this->pdo->prepare(
            'INSERT OR IGNORE INTO announcement_views (announcement_id, viewer_key) VALUES (:id, :viewer)'
        );
        $stmt->execute([':id' => $announcementId, ':viewer' => $viewerKey]);
    }

    public function unreadCount(string $audience, string $viewerKey): int
    {
        return count($this->unseenForViewer($audience, $viewerKey, 50));
    }
}
