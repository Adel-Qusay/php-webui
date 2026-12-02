<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\Logger;
use App\Helpers\Response;
use App\Middleware\AuthMiddleware;
use App\Models\AnnouncementModel;
use App\Services\Security\GuestQuota;
use App\Services\Security\InputValidator;

final class AnnouncementController
{
    public function __construct(
        private AuthMiddleware $auth,
        private AnnouncementModel $announcementModel,
        private Logger $logger
    ) {
    }

    public function list(): void
    {
        $viewer = $this->viewer();
        if ($viewer === null) {
            Response::json(['ok' => true, 'items' => [], 'history' => [], 'unread' => 0]);
            return;
        }

        $unseen = $this->announcementModel->unseenForViewer($viewer['audience'], $viewer['key']);
        $history = $this->announcementModel->activeForAudience($viewer['audience']);

        Response::json([
            'ok' => true,
            'items' => $unseen,
            'history' => $history,
            'unread' => count($unseen),
        ]);
    }

    public function view(int $id): void
    {
        if (!$this->auth->requireCsrf()) {
            return;
        }

        $viewer = $this->viewer();
        if ($viewer === null) {
            Response::error('Not available.', 403);
            return;
        }

        $announcement = $this->announcementModel->find($id);
        if ($announcement === null) {
            Response::error('Announcement not found.', 404);
            return;
        }

        $audience = (string) $announcement['audience'];
        if ($audience !== 'all' && $audience !== $viewer['audience']) {
            Response::error('Announcement not found.', 404);
            return;
        }

        $this->announcementModel->markViewed($id, $viewer['key']);
        Response::json(['ok' => true]);
    }

    public function listAdmin(): void
    {
        $admin = $this->auth->requireAdmin();
        if (!$admin) {
            return;
        }

        Response::json(['ok' => true, 'items' => $this->announcementModel->listAll()]);
    }

    public function create(): void
    {
        $admin = $this->auth->requireAdmin();
        if (!$admin || !$this->auth->requireCsrf()) {
            return;
        }

        try {
            $data = $this->payload($this->readJsonBody());
            $data['created_by'] = (int) $admin['id'];
            $id = $this->announcementModel->create($data);
        } catch (\InvalidArgumentException $e) {
            Response::error($e->getMessage(), 422);
            return;
        }

        $this->logger->info('Announcement created', ['admin_id' => (int) $admin['id'], 'announcement_id' => $id]);
        Response::json(['ok' => true, 'item' => $this->announcementModel->find($id)], 201);
    }

    public function update(int $id): void
    {
        $admin = $this->auth->requireAdmin();
        if (!$admin || !$this->auth->requireCsrf()) {
            return;
        }

        if ($this->announcementModel->find($id) === null) {
            Response::error('Announcement not found.', 404);
            return;
        }

        try {
            $data = $this->payload($this->readJsonBody());
            $this->announcementModel->update($id, $data);
        } catch (\InvalidArgumentException $e) {
            Response::error($e->getMessage(), 422);
            return;
        }

        Response::json(['ok' => true, 'item' => $this->announcementModel->find($id)]);
    }

    public function delete(int $id): void
    {
        $admin = $this->auth->requireAdmin();
        if (!$admin || !$this->auth->requireCsrf()) {
            return;
        }

        if ($this->announcementModel->find($id) === null) {
            Response::error('Announcement not found.', 404);
            return;
        }

        $this->announcementModel->delete($id);
        $this->logger->info('Announcement deleted', [
            'admin_id' => (int) $admin['id'],
            'announcement_id' => $id,
        ]);

        Response::json(['ok' => true]);
    }

    /**
     * @return array{audience:string,key:string}|null
     */
    private function viewer(): ?array
    {
        $user = $this->auth->currentUser();
        if ($user !== null) {
            return ['audience' => 'users', 'key' => 'u:' . (int) $user['id']];
        }

        $guestId = GuestQuota::ensureGuestId();

        return ['audience' => 'guests', 'key' => 'g:' . hash('sha256', $guestId)];
    }

    private function payload(array $body): array
    {
        $title = InputValidator::cleanString($body['title'] ?? '', 140, false, 'title');
        $bodyText = InputValidator::cleanString($body['body'] ?? '', 4000, false, 'body');
        $type = in_array(($body['type'] ?? 'info'), ['info', 'success', 'warning'], true) ? (string) $body['type'] : 'info';
        $audience = in_array(($body['audience'] ?? 'all'), ['all', 'users', 'guests'], true) ? (string) $body['audience'] : 'all';

        return [
            'title' => $title,
            'body' => $bodyText,
            'type' => $type,
            'audience' => $audience,
            'dismissible' => !empty($body['dismissible']),
            'is_active' => !empty($body['is_active']),
            'starts_at' => $this->normalizeDate($body['starts_at'] ?? ''),
            'ends_at' => $this->normalizeDate($body['ends_at'] ?? ''),
        ];
    }

    private function normalizeDate(mixed $value): ?string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }

        $value = str_replace('T', ' ', $value);
        if (strlen($value) === 16) {
            $value .= ':00';
        }

        return preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $value) ? $value : null;
    }

    private function readJsonBody(): array
    {
        $raw = file_get_contents('php://input');
        if (!is_string($raw) || $raw === '') {
            return $_POST;
        }

        $decoded = json_decode($raw, true);

        return is_array($decoded) ? $decoded : [];
    }
}
