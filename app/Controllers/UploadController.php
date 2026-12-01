<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\Response;
use App\Middleware\AuthMiddleware;
use App\Models\AttachmentModel;
use App\Models\ConversationModel;
use App\Services\Security\InputValidator;

final class UploadController
{
    public function __construct(
        private AuthMiddleware $auth,
        private AttachmentModel $attachmentModel,
        private ConversationModel $conversationModel,
        private array $config
    ) {
    }

    public function listLibrary(): void
    {
        $user = $this->auth->requireUser();
        if (!$user) {
            return;
        }

        $limit = isset($_GET['limit']) ? max(1, min(100, (int) $_GET['limit'])) : 25;
        $offset = isset($_GET['offset']) ? max(0, (int) $_GET['offset']) : 0;
        $q = isset($_GET['q']) ? mb_substr(trim((string) $_GET['q']), 0, 120, 'UTF-8') : '';

        $res = $this->attachmentModel->listForUserPaged((int) $user['id'], $limit, $offset, $q);

        Response::json([
            'ok' => true,
            'items' => $res['items'],
            'total' => $res['total'],
            'limit' => $limit,
            'offset' => $offset,
        ]);
    }

    public function upload(): void
    {
        $user = $this->auth->requireUser();
        if (!$user || !$this->auth->requireCsrf() || !$this->auth->enforceRateLimit('api', (int) $user['id'])) {
            return;
        }

        if (empty($_FILES['file']) || !is_array($_FILES['file'])) {
            Response::error('No file uploaded.', 422);
            return;
        }

        $file = $_FILES['file'];
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            Response::error('File upload failed.', 422);
            return;
        }

        $size = (int) ($file['size'] ?? 0);
        $maxBytes = (int) $this->config['max_upload_bytes'];
        if ($size <= 0 || $size > $maxBytes) {
            Response::error('File size exceeds allowed limit.', 422);
            return;
        }

        $tmpPath = (string) ($file['tmp_name'] ?? '');
        if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
            Response::error('Invalid uploaded file.', 422);
            return;
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $realMime = $finfo ? (string) finfo_file($finfo, $tmpPath) : '';
        if ($finfo) {
            finfo_close($finfo);
        }

        // Normalize text/x-* or application/octet-stream fallback only for known safe plain text if extension is .md/.json/.csv
        $allowedMimes = $this->config['allowed_upload_mimes'];
        if (!isset($allowedMimes[$realMime])) {
            Response::error('Unsupported file type: ' . InputValidator::esc($realMime), 422);
            return;
        }

        if (str_starts_with($realMime, 'image/') && @getimagesize($tmpPath) === false) {
            Response::error('Invalid image file.', 422);
            return;
        }

        $convId = null;
        if (!empty($_POST['conversation_id']) && ctype_digit((string) $_POST['conversation_id'])) {
            $cid = (int) $_POST['conversation_id'];
            if (!$this->conversationModel->findOwned($cid, (int) $user['id'])) {
                Response::error('Conversation not found.', 404);
                return;
            }
            $convId = $cid;
        }

        $uploadsDir = (string) $this->config['uploads_path'];
        if (!is_dir($uploadsDir) && !mkdir($uploadsDir, 0750, true) && !is_dir($uploadsDir)) {
            Response::error('Unable to prepare upload storage.', 500);
            return;
        }

        $ext = $allowedMimes[$realMime];
        $storedName = bin2hex(random_bytes(16)) . '.' . $ext;
        $destPath = $uploadsDir . DIRECTORY_SEPARATOR . $storedName;

        if (!move_uploaded_file($tmpPath, $destPath)) {
            Response::error('Failed to store uploaded file.', 500);
            return;
        }
        @chmod($destPath, 0640);

        $origName = basename((string) ($file['name'] ?? 'file.' . $ext));
        $origName = mb_substr(preg_replace('/[\x00-\x1F\x7F]/u', '', $origName) ?: ('file.' . $ext), 0, 160, 'UTF-8');

        $record = $this->attachmentModel->create(
            (int) $user['id'],
            $convId,
            $origName,
            $storedName,
            $realMime,
            $size
        );

        Response::json(['ok' => true, 'attachment' => $record], 201);
    }

    public function download(int $id): void
    {
        $user = $this->auth->requireUser();
        if (!$user) {
            return;
        }

        $row = $this->attachmentModel->findOwned($id, (int) $user['id']);
        if (!$row) {
            Response::error('File not found.', 404);
            return;
        }

        $filePath = (string) $this->config['uploads_path'] . DIRECTORY_SEPARATOR . basename((string) $row['stored_name']);
        if (!is_file($filePath) || !is_readable($filePath)) {
            Response::error('File missing on disk.', 404);
            return;
        }

        Response::applySecurityHeaders(false);
        $mime = (string) $row['mime_type'];
        $safeName = str_replace(['"', "\r", "\n"], '', (string) $row['original_name']);
        $disposition = str_starts_with($mime, 'image/') ? 'inline' : 'attachment';

        if (class_exists(\Flight::class, false)) {
            \Flight::response()
                ->header('Content-Type', $mime)
                ->header('Content-Length', (string) filesize($filePath))
                ->header('Content-Disposition', $disposition . '; filename="' . $safeName . '"')
                ->header('Cache-Control', 'private, max-age=3600');
        }
        header('Content-Type: ' . $mime);
        header('Content-Length: ' . (string) filesize($filePath));
        header('Content-Disposition: ' . $disposition . '; filename="' . $safeName . '"');
        header('Cache-Control: private, max-age=3600');
        readfile($filePath);
    }

    public function delete(int $id): void
    {
        $user = $this->auth->requireUser();
        if (!$user || !$this->auth->requireCsrf()) {
            return;
        }

        if (!$this->attachmentModel->deleteOwned($id, (int) $user['id'], (string) $this->config['uploads_path'])) {
            Response::error('File not found.', 404);
            return;
        }

        Response::json(['ok' => true]);
    }
}
