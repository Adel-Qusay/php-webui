<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\Logger;
use App\Helpers\Response;
use App\Middleware\AuthMiddleware;
use App\Models\KnowledgeModel;
use App\Services\Rag\KnowledgeService;
use App\Services\Security\InputValidator;
use RuntimeException;

final class KnowledgeController
{
    public function __construct(
        private AuthMiddleware $auth,
        private KnowledgeModel $knowledgeModel,
        private KnowledgeService $knowledgeService,
        private Logger $logger,
        private array $config
    ) {
    }

    public function list(): void
    {
        $user = $this->auth->requireUser();
        if (!$user) {
            return;
        }

        $isAdmin = ($user['role'] ?? '') === 'admin';
        $bases = $this->knowledgeService->listBases((int) $user['id'], $isAdmin);

        foreach ($bases as &$base) {
            unset($base['documents']);
        }
        unset($base);

        Response::json([
            'ok' => true,
            'bases' => $bases,
            'rag_enabled' => $this->knowledgeService->isEnabled(),
            'embedding_ready' => $this->knowledgeService->embeddingConfigured(),
            'ocr_ready' => $this->knowledgeService->ocrConfigured(),
            'top_k' => $this->knowledgeService->topK(),
        ]);
    }

    public function createBase(): void
    {
        $user = $this->auth->requireUser();
        if (!$user || !$this->auth->requireCsrf()) {
            return;
        }

        $body = $this->readJsonBody();
        try {
            $name = InputValidator::cleanString($body['name'] ?? '', 60, false, 'knowledge base name');
        } catch (\InvalidArgumentException $e) {
            Response::error($e->getMessage(), 422);
            return;
        }

        $isAdmin = ($user['role'] ?? '') === 'admin';
        $shared = !empty($body['is_shared']) && $isAdmin;

        $base = $this->knowledgeModel->createBase((int) $user['id'], $name, $shared);
        $base['is_shared'] = (int) $base['is_shared'] === 1;

        Response::json(['ok' => true, 'base' => $base], 201);
    }

    public function updateBase(int $id): void
    {
        $user = $this->auth->requireUser();
        if (!$user || !$this->auth->requireCsrf()) {
            return;
        }

        $isAdmin = ($user['role'] ?? '') === 'admin';
        $base = $this->knowledgeService->findBaseForUser($id, (int) $user['id'], $isAdmin, true);
        if ($base === null) {
            Response::error('Knowledge base not found.', 404);
            return;
        }
        if ((string) ($base['vector_backend'] ?? 'local') === 'qdrant') {
            Response::error('This knowledge base is external and read-only.', 422);
            return;
        }

        $body = $this->readJsonBody();
        if (isset($body['name'])) {
            try {
                $name = InputValidator::cleanString($body['name'], 60, false, 'knowledge base name');
                $this->knowledgeModel->renameBase($id, $name);
            } catch (\InvalidArgumentException $e) {
                Response::error($e->getMessage(), 422);
                return;
            }
        }

        Response::json(['ok' => true]);
    }

    public function deleteBase(int $id): void
    {
        $user = $this->auth->requireUser();
        if (!$user || !$this->auth->requireCsrf()) {
            return;
        }

        $isAdmin = ($user['role'] ?? '') === 'admin';
        $base = $this->knowledgeService->findBaseForUser($id, (int) $user['id'], $isAdmin, true);
        if ($base === null) {
            Response::error('Knowledge base not found.', 404);
            return;
        }
        if ((string) ($base['vector_backend'] ?? 'local') === 'qdrant') {
            Response::error('This knowledge base is external and read-only.', 422);
            return;
        }

        foreach ($this->knowledgeModel->listDocuments($id) as $doc) {
            $full = $this->knowledgeModel->findDocument((int) $doc['id']);
            if ($full !== null) {
                $this->knowledgeService->deleteDocument($full);
            }
        }
        $this->knowledgeModel->deleteBase($id);

        Response::json(['ok' => true]);
    }

    public function uploadDocument(): void
    {
        $user = $this->auth->requireUser();
        if (!$user || !$this->auth->requireCsrf() || !$this->auth->enforceRateLimit('api', (int) $user['id'])) {
            return;
        }

        $isAdmin = ($user['role'] ?? '') === 'admin';
        $kbId = isset($_POST['kb_id']) && ctype_digit((string) $_POST['kb_id']) ? (int) $_POST['kb_id'] : 0;
        $base = $this->knowledgeService->findBaseForUser($kbId, (int) $user['id'], $isAdmin, true);
        if ($base === null) {
            Response::error('Knowledge base not found.', 404);
            return;
        }

        if (empty($_FILES['file']) || !is_array($_FILES['file'])) {
            Response::error('No file uploaded.', 422);
            return;
        }

        try {
            $doc = $this->knowledgeService->createDocument($base, (int) $user['id'], $_FILES['file']);
        } catch (RuntimeException $e) {
            Response::error($e->getMessage(), 422);
            return;
        }

        Response::json(['ok' => true, 'document' => $doc], 201);
    }

    public function indexDocument(int $id): void
    {
        $user = $this->auth->requireUser();
        if (!$user || !$this->auth->requireCsrf()) {
            return;
        }

        $isAdmin = ($user['role'] ?? '') === 'admin';
        $doc = $this->knowledgeModel->findDocument($id);
        if ($doc === null) {
            Response::error('Document not found.', 404);
            return;
        }

        $base = $this->knowledgeService->findBaseForUser((int) $doc['kb_id'], (int) $user['id'], $isAdmin, true);
        if ($base === null) {
            Response::error('You cannot index this document.', 403);
            return;
        }
        if ((string) ($base['vector_backend'] ?? 'local') === 'qdrant') {
            Response::error('This knowledge base is external and read-only.', 422);
            return;
        }

        $this->knowledgeModel->updateDocument($id, [
            'status' => 'queued',
            'attempts' => 0,
            'error' => '',
            'queued_at' => gmdate('Y-m-d H:i:s'),
        ]);

        Response::json([
            'ok' => true,
            'queued' => true,
            'document' => $this->knowledgeModel->findDocument($id),
        ], 202);
    }

    public function processQueue(): void
    {
        $admin = $this->auth->requireAdmin();
        if (!$admin || !$this->auth->requireCsrf()) {
            return;
        }

        $job = $this->knowledgeModel->claimNextQueued();
        if ($job === null) {
            Response::json(['ok' => true, 'processed' => 0]);
            return;
        }

        @set_time_limit(300);
        @ignore_user_abort(true);

        try {
            $doc = $this->knowledgeService->indexDocument((int) $job['id'], (int) $job['user_id'], true);
            Response::json(['ok' => true, 'processed' => 1, 'document' => $doc]);
        } catch (\Throwable $e) {
            $attempts = (int) $job['attempts'];
            $status = $attempts >= 3 ? 'failed' : 'queued';
            $this->knowledgeModel->updateDocument((int) $job['id'], [
                'status' => $status,
                'error' => mb_substr($e->getMessage(), 0, 900, 'UTF-8'),
            ]);
            $this->logger->error('Manual knowledge indexing failed', [
                'document_id' => (int) $job['id'],
                'attempts' => $attempts,
                'error' => $e->getMessage(),
            ]);
            Response::error($e->getMessage(), 422);
        }
    }

    public function listDocuments(int $baseId): void
    {        $user = $this->auth->requireUser();
        if (!$user) {
            return;
        }

        $isAdmin = ($user['role'] ?? '') === 'admin';
        $base = $this->knowledgeService->findBaseForUser($baseId, (int) $user['id'], $isAdmin);
        if ($base === null) {
            Response::error('Knowledge base not found.', 404);
            return;
        }

        $limit = isset($_GET['limit']) ? max(1, min(100, (int) $_GET['limit'])) : 20;
        $offset = isset($_GET['offset']) ? max(0, (int) $_GET['offset']) : 0;
        $q = isset($_GET['q']) ? mb_substr(trim((string) $_GET['q']), 0, 160, 'UTF-8') : '';

        $res = $this->knowledgeModel->listDocumentsPaged($baseId, $limit, $offset, $q);

        Response::json([
            'ok' => true,
            'items' => $res['items'],
            'total' => $res['total'],
            'limit' => $limit,
            'offset' => $offset,
        ]);
    }

    public function deleteDocument(int $id): void
    {
        $user = $this->auth->requireUser();
        if (!$user || !$this->auth->requireCsrf()) {
            return;
        }

        $isAdmin = ($user['role'] ?? '') === 'admin';
        $doc = $this->knowledgeModel->findDocument($id);
        if ($doc === null) {
            Response::error('Document not found.', 404);
            return;
        }

        $base = $this->knowledgeService->findBaseForUser((int) $doc['kb_id'], (int) $user['id'], $isAdmin, true);
        if ($base === null) {
            Response::error('You cannot delete this document.', 403);
            return;
        }

        $this->knowledgeService->deleteDocument($doc);

        Response::json(['ok' => true]);
    }

    public function previewDocument(int $id): void
    {
        $user = $this->auth->requireUser();
        if (!$user) {
            return;
        }

        $doc = $this->knowledgeModel->findDocument($id);
        if ($doc === null) {
            Response::error('Document not found.', 404);
            return;
        }

        $isAdmin = ($user['role'] ?? '') === 'admin';
        $base = $this->knowledgeService->findBaseForUser((int) $doc['kb_id'], (int) $user['id'], $isAdmin);
        if ($base === null) {
            Response::error('Document not found.', 404);
            return;
        }

        $limit = isset($_GET['limit']) ? max(1, min(50, (int) $_GET['limit'])) : 20;
        $offset = isset($_GET['offset']) ? max(0, (int) $_GET['offset']) : 0;
        $q = isset($_GET['q']) ? mb_substr(trim((string) $_GET['q']), 0, 160, 'UTF-8') : '';

        $res = $this->knowledgeModel->previewChunks($id, $limit, $offset, $q);

        Response::json([
            'ok' => true,
            'document' => [
                'id' => (int) $doc['id'],
                'name' => (string) $doc['original_name'],
                'mime_type' => (string) $doc['mime_type'],
                'size_bytes' => (int) $doc['size_bytes'],
                'pages' => (int) $doc['pages'],
                'chunks_count' => (int) $doc['chunks_count'],
                'status' => (string) $doc['status'],
                'error' => (string) $doc['error'],
                'ocr_purpose' => (string) $doc['ocr_purpose'],
                'created_at' => (string) $doc['created_at'],
                'indexed_at' => (string) ($doc['indexed_at'] ?? ''),
            ],
            'chunks' => $res['items'],
            'total' => $res['total'],
            'limit' => $limit,
            'offset' => $offset,
        ]);
    }

    public function downloadDocument(int $id): void
    {
        $user = $this->auth->requireUser();
        if (!$user) {
            return;
        }

        $isAdmin = ($user['role'] ?? '') === 'admin';
        $doc = $this->knowledgeModel->findDocument($id);
        if ($doc === null) {
            Response::error('Document not found.', 404);
            return;
        }

        $base = $this->knowledgeService->findBaseForUser((int) $doc['kb_id'], (int) $user['id'], $isAdmin);
        if ($base === null) {
            Response::error('Document not found.', 404);
            return;
        }

        $path = $this->knowledgeService->documentPath($doc);
        if (!is_file($path) || !is_readable($path)) {
            Response::error('File missing on disk.', 404);
            return;
        }

        Response::applySecurityHeaders(false);
        $mime = (string) ($doc['mime_type'] ?: 'application/octet-stream');
        $safeName = str_replace(['"', "\r", "\n"], '', (string) $doc['original_name']);
        $disposition = str_starts_with($mime, 'image/') ? 'inline' : 'attachment';

        header('Content-Type: ' . $mime);
        header('Content-Length: ' . (string) filesize($path));
        header('Content-Disposition: ' . $disposition . '; filename="' . $safeName . '"');
        header('Cache-Control: private, max-age=600');
        readfile($path);
    }

    public function search(): void
    {
        $user = $this->auth->requireUser();
        if (!$user || !$this->auth->requireCsrf()) {
            return;
        }

        $body = $this->readJsonBody();
        $query = InputValidator::cleanString($body['query'] ?? '', 500, true, 'query');
        $kbIds = is_array($body['kb_ids'] ?? null) ? $body['kb_ids'] : [];

        $isAdmin = ($user['role'] ?? '') === 'admin';
        $allowed = $this->knowledgeService->filterAccessibleIds($kbIds, (int) $user['id'], $isAdmin);

        $result = $this->knowledgeService->retrieve($allowed, $query);

        Response::json([
            'ok' => true,
            'sources' => $result['sources'],
        ]);
    }

    public function getSettings(): void
    {
        $admin = $this->auth->requireAdmin();
        if (!$admin) {
            return;
        }

        Response::json([
            'ok' => true,
            'settings' => $this->knowledgeService->adminSettings(),
        ]);
    }

    public function saveSettings(): void
    {
        $admin = $this->auth->requireAdmin();
        if (!$admin || !$this->auth->requireCsrf()) {
            return;
        }

        $this->knowledgeService->saveAdminSettings($this->readJsonBody());

        Response::json([
            'ok' => true,
            'settings' => $this->knowledgeService->adminSettings(),
        ]);
    }

    public function saveQdrantSettings(): void
    {
        $admin = $this->auth->requireAdmin();
        if (!$admin || !$this->auth->requireCsrf()) {
            return;
        }

        try {
            $settings = $this->knowledgeService->saveQdrantSettings($this->readJsonBody());
        } catch (RuntimeException $e) {
            Response::error($e->getMessage(), 422);
            return;
        }

        Response::json([
            'ok' => true,
            'settings' => $this->knowledgeService->adminSettings(),
            'qdrant' => $settings,
        ]);
    }

    public function testQdrant(): void
    {
        $admin = $this->auth->requireAdmin();
        if (!$admin || !$this->auth->requireCsrf()) {
            return;
        }

        try {
            $result = $this->knowledgeService->testQdrant();
        } catch (RuntimeException $e) {
            Response::error($e->getMessage(), 422);
            return;
        }

        Response::json(['ok' => true] + $result);
    }

    public function qdrantCollections(): void
    {
        $admin = $this->auth->requireAdmin();
        if (!$admin) {
            return;
        }

        try {
            $collections = $this->knowledgeService->qdrantCollections();
        } catch (RuntimeException $e) {
            Response::error($e->getMessage(), 422);
            return;
        }

        Response::json(['ok' => true, 'collections' => $collections]);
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
