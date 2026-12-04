#!/usr/bin/env php
<?php

declare(strict_types=1);

/**
 * Knowledge base indexing worker.
 *
 * Usage:
 *   php bin/kb-worker.php --once          # process at most one queued document
 *   php bin/kb-worker.php                 # loop forever (sleep 5s between runs)
 *   php bin/kb-worker.php --sleep=10      # custom sleep
 *
 * Recommended cron entry:
 *   * * * * * php /path/to/php-webui/bin/kb-worker.php --once >/dev/null 2>&1
 */

$root = dirname(__DIR__);
require $root . '/vendor/autoload.php';

use App\Helpers\Database;
use App\Helpers\Env;
use App\Helpers\Logger;
use App\Models\AppSettingsModel;
use App\Models\KnowledgeModel;
use App\Models\ProviderModel;
use App\Services\Rag\EmbeddingService;
use App\Services\Rag\KnowledgeService;
use App\Services\Rag\OcrService;
use App\Services\Rag\QdrantService;
use App\Services\Security\CryptoService;
use App\Services\Security\SsrfGuard;

Env::load($root . '/.env');
$config = require $root . '/config/app.php';

$options = getopt('', ['once', 'sleep::']);
$once = isset($options['once']);
$sleep = isset($options['sleep']) ? max(1, (int) $options['sleep']) : 5;

@set_time_limit(0);
@ini_set('memory_limit', '512M');

$logger = new Logger($config['logs_path']);
$pdo = Database::connection($config['db_path'], $config['migrations_path']);
$crypto = new CryptoService($config['storage_path'], (string) Env::get('APP_KEY', ''));
SsrfGuard::setAllowedHosts($config['ssrf_allowed_hosts'] ?? []);

$knowledgeModel = new KnowledgeModel($pdo);
$providerModel = new ProviderModel($pdo, $crypto);
$appSettings = new AppSettingsModel($pdo);
$ocrService = new OcrService($providerModel, $appSettings);
$embeddingService = new EmbeddingService($providerModel, $appSettings);
$qdrantService = new QdrantService($appSettings, $crypto, $knowledgeModel, $logger, $config);
$knowledgeService = new KnowledgeService(
    $knowledgeModel,
    $providerModel,
    $appSettings,
    $ocrService,
    $embeddingService,
    $qdrantService,
    $logger,
    $config
);

/**
 * @return array{id:int,user_id:int}|null
 */
function claimNextDocument(PDO $pdo): ?array
{
    $pdo->beginTransaction();
    try {
        $row = $pdo->query("SELECT id, user_id FROM kb_documents WHERE status = 'queued' ORDER BY id ASC LIMIT 1")->fetch();
        if ($row === false) {
            $pdo->commit();
            return null;
        }

        $upd = $pdo->prepare(
            "UPDATE kb_documents
             SET status = 'indexing', attempts = attempts + 1, queued_at = CURRENT_TIMESTAMP
             WHERE id = :id AND status = 'queued'"
        );
        $upd->execute([':id' => (int) $row['id']]);

        if ($upd->rowCount() === 0) {
            $pdo->rollBack();
            return null;
        }

        $pdo->commit();
        return ['id' => (int) $row['id'], 'user_id' => (int) $row['user_id']];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

// Recover documents stuck in "indexing" (crashed worker)
$pdo->exec(
    "UPDATE kb_documents
     SET status = 'queued'
     WHERE status = 'indexing'
       AND (queued_at IS NULL OR queued_at < datetime('now', '-60 minutes'))"
);

fwrite(STDOUT, "KB worker started (once=" . ($once ? '1' : '0') . ", sleep={$sleep}s)\n");

while (true) {
    $job = claimNextDocument($pdo);

    if ($job === null) {
        if ($once) {
            break;
        }
        sleep($sleep);
        continue;
    }

    $documentId = $job['id'];
    fwrite(STDOUT, '[job] indexing document #' . $documentId . "\n");

    try {
        $doc = $knowledgeService->indexDocument($documentId, $job['user_id'], true);
        fwrite(STDOUT, '[ok] document #' . $documentId . ' status=' . (string) ($doc['status'] ?? '?') . "\n");
    } catch (Throwable $e) {
        $attempts = (int) $pdo->query('SELECT attempts FROM kb_documents WHERE id = ' . $documentId)->fetchColumn();
        $status = $attempts >= 3 ? 'failed' : 'queued';

        $upd = $pdo->prepare('UPDATE kb_documents SET status = :s, error = :e WHERE id = :id');
        $upd->execute([
            ':s' => $status,
            ':e' => mb_substr($e->getMessage(), 0, 900, 'UTF-8'),
            ':id' => $documentId,
        ]);

        $logger->error('KB worker indexing failed', [
            'document_id' => $documentId,
            'attempts' => $attempts,
            'status' => $status,
            'error' => $e->getMessage(),
        ]);

        fwrite(STDERR, '[fail] document #' . $documentId . ' (attempt ' . $attempts . ') -> ' . $status . ': ' . $e->getMessage() . "\n");
    }

    if ($once) {
        break;
    }
}

fwrite(STDOUT, "KB worker finished\n");
