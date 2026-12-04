<?php

declare(strict_types=1);

namespace App\Models;

use PDO;

final class KnowledgeModel
{
    public function __construct(private PDO $pdo)
    {
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listBases(int $userId, bool $isAdmin): array
    {
        $sql = 'SELECT kb.*, u.name AS owner_name,
                       (SELECT COUNT(*) FROM kb_documents d WHERE d.kb_id = kb.id) AS documents_count
                FROM knowledge_bases kb
                LEFT JOIN users u ON u.id = kb.user_id
                WHERE kb.user_id = :u OR kb.is_shared = 1
                ORDER BY kb.is_shared DESC, kb.name COLLATE NOCASE';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':u' => $userId]);

        return $stmt->fetchAll();
    }

    public function findBase(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT kb.*, u.name AS owner_name FROM knowledge_bases kb LEFT JOIN users u ON u.id = kb.user_id WHERE kb.id = :id');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    public function createBase(int $userId, string $name, bool $isShared): array
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO knowledge_bases (user_id, name, is_shared) VALUES (:u, :n, :s)'
        );
        $stmt->execute([':u' => $userId, ':n' => $name, ':s' => $isShared ? 1 : 0]);

        $row = $this->findBase((int) $this->pdo->lastInsertId());
        return $row ?? [];
    }

    public function renameBase(int $id, string $name): void
    {
        $stmt = $this->pdo->prepare('UPDATE knowledge_bases SET name = :n WHERE id = :id');
        $stmt->execute([':n' => $name, ':id' => $id]);
    }

    public function deleteBase(int $id): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM knowledge_bases WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }

    /**
     * @param array<int, int> $ids
     * @return array<int, array<string, mixed>>
     */
    public function basesByIds(array $ids): array
    {
        $ids = array_values(array_filter(array_map('intval', $ids), static fn (int $id): bool => $id > 0));
        if ($ids === []) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $this->pdo->prepare('SELECT * FROM knowledge_bases WHERE id IN (' . $placeholders . ')');
        $stmt->execute($ids);

        return $stmt->fetchAll();
    }

    public function findExternalBase(): ?array
    {
        $row = $this->pdo->query(
            "SELECT * FROM knowledge_bases WHERE vector_backend = 'qdrant' ORDER BY id ASC LIMIT 1"
        )->fetch();

        return $row === false ? null : $row;
    }

    public function upsertExternalBase(string $collection): array
    {
        $existing = $this->findExternalBase();
        $name = 'Qdrant: ' . $collection;

        if ($existing !== null) {
            $stmt = $this->pdo->prepare(
                "UPDATE knowledge_bases
                 SET name = :name, vector_collection = :collection, is_shared = 1, user_id = NULL
                 WHERE id = :id"
            );
            $stmt->execute([
                ':name' => $name,
                ':collection' => $collection,
                ':id' => (int) $existing['id'],
            ]);

            return $this->findBase((int) $existing['id']) ?? [];
        }

        $stmt = $this->pdo->prepare(
            "INSERT INTO knowledge_bases (user_id, name, is_shared, vector_backend, vector_collection)
             VALUES (NULL, :name, 1, 'qdrant', :collection)"
        );
        $stmt->execute([':name' => $name, ':collection' => $collection]);

        return $this->findBase((int) $this->pdo->lastInsertId()) ?? [];
    }

    public function deleteExternalBases(): void
    {
        $this->pdo->exec("DELETE FROM knowledge_bases WHERE vector_backend = 'qdrant'");
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listDocuments(int $kbId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, kb_id, original_name, mime_type, size_bytes, pages, status, ocr_purpose,
                    chunks_count, error, created_at, indexed_at
             FROM kb_documents WHERE kb_id = :kb ORDER BY created_at DESC, id DESC'
        );
        $stmt->execute([':kb' => $kbId]);

        return $stmt->fetchAll();
    }

    /**
     * @return array{items: array<int, array<string, mixed>>, total: int}
     */
    public function listDocumentsPaged(int $kbId, int $limit, int $offset, string $query = ''): array
    {
        $limit = max(1, min(100, $limit));
        $offset = max(0, $offset);

        $where = 'WHERE kb_id = :kb';
        $params = [':kb' => $kbId];
        if ($query !== '') {
            $where .= ' AND original_name LIKE :q';
            $params[':q'] = '%' . $query . '%';
        }

        $countStmt = $this->pdo->prepare('SELECT COUNT(*) FROM kb_documents ' . $where);
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $stmt = $this->pdo->prepare(
            'SELECT id, kb_id, original_name, mime_type, size_bytes, pages, status, ocr_purpose,
                    chunks_count, error, created_at, indexed_at, attempts, queued_at
             FROM kb_documents ' . $where . '
             ORDER BY created_at DESC, id DESC
             LIMIT ' . $limit . ' OFFSET ' . $offset
        );
        $stmt->execute($params);

        return ['items' => $stmt->fetchAll(), 'total' => $total];
    }

    public function claimNextQueued(): ?array
    {
        $this->pdo->beginTransaction();
        try {
            $row = $this->pdo->query("SELECT id, user_id, attempts FROM kb_documents WHERE status = 'queued' ORDER BY id ASC LIMIT 1")->fetch();
            if ($row === false) {
                $this->pdo->commit();
                return null;
            }

            $upd = $this->pdo->prepare(
                "UPDATE kb_documents
                 SET status = 'indexing', attempts = attempts + 1, queued_at = CURRENT_TIMESTAMP
                 WHERE id = :id AND status = 'queued'"
            );
            $upd->execute([':id' => (int) $row['id']]);

            if ($upd->rowCount() === 0) {
                $this->pdo->rollBack();
                return null;
            }

            $this->pdo->commit();

            return [
                'id' => (int) $row['id'],
                'user_id' => (int) $row['user_id'],
                'attempts' => (int) $row['attempts'] + 1,
            ];
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function findDocument(int $id): ?array
    {        $stmt = $this->pdo->prepare('SELECT * FROM kb_documents WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    public function createDocument(
        int $kbId,
        int $userId,
        string $originalName,
        string $storedName,
        string $mimeType,
        int $sizeBytes,
        string $ocrPurpose
    ): array {
        $stmt = $this->pdo->prepare(
            'INSERT INTO kb_documents (kb_id, user_id, original_name, stored_name, mime_type, size_bytes, ocr_purpose, status, queued_at)
             VALUES (:kb, :u, :on, :sn, :m, :s, :p, :st, CURRENT_TIMESTAMP)'
        );
        $stmt->execute([
            ':kb' => $kbId,
            ':u' => $userId,
            ':on' => $originalName,
            ':sn' => $storedName,
            ':m' => $mimeType,
            ':s' => $sizeBytes,
            ':p' => $ocrPurpose,
            ':st' => 'queued',
        ]);

        return $this->findDocument((int) $this->pdo->lastInsertId()) ?? [];
    }

    public function updateDocument(int $id, array $fields): void
    {
        if ($fields === []) {
            return;
        }

        $sets = [];
        $params = [':id' => $id];
        foreach ($fields as $key => $value) {
            $sets[] = "{$key} = :{$key}";
            $params[':' . $key] = $value;
        }

        $stmt = $this->pdo->prepare('UPDATE kb_documents SET ' . implode(', ', $sets) . ' WHERE id = :id');
        $stmt->execute($params);
    }

    public function deleteDocument(int $id): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM kb_documents WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }

    public function deleteDocumentChunks(int $documentId): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM kb_chunks WHERE document_id = :d');
        $stmt->execute([':d' => $documentId]);

        return true;
    }

    /**
     * @return array{items: array<int, array<string, mixed>>, total: int}
     */
    public function previewChunks(int $documentId, int $limit, int $offset, string $query = ''): array
    {
        $limit = max(1, min(50, $limit));
        $offset = max(0, $offset);

        $where = 'WHERE document_id = :d';
        $params = [':d' => $documentId];
        if ($query !== '') {
            $where .= ' AND content LIKE :q';
            $params[':q'] = '%' . $query . '%';
        }

        $countStmt = $this->pdo->prepare('SELECT COUNT(*) FROM kb_chunks ' . $where);
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $stmt = $this->pdo->prepare(
            'SELECT id, page, chunk_index, content, tokens, embedding_model, embedding_dim
             FROM kb_chunks ' . $where . '
             ORDER BY chunk_index ASC
             LIMIT ' . $limit . ' OFFSET ' . $offset
        );
        $stmt->execute($params);

        return ['items' => $stmt->fetchAll(), 'total' => $total];
    }

    /**
     * @param array<int, array{page:int, content:string, tokens:int}> $chunks
     * @param array<int, array<int, float>>|null $embeddings
     */
    public function insertChunks(
        int $documentId,
        int $kbId,
        array $chunks,
        ?array $embeddings,
        string $embeddingModel,
        int $embeddingDim
    ): int {
        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare(
                'INSERT INTO kb_chunks (document_id, kb_id, page, chunk_index, content, tokens, embedding, embedding_model, embedding_dim)
                 VALUES (:d, :k, :p, :i, :c, :t, :e, :m, :dim)'
            );

            $count = 0;
            foreach ($chunks as $index => $chunk) {
                $vector = $embeddings[$index] ?? null;
                $blob = null;
                if (is_array($vector) && $vector !== []) {
                    $blob = pack('g*', ...array_map('floatval', $vector));
                }

                $stmt->bindValue(':d', $documentId, PDO::PARAM_INT);
                $stmt->bindValue(':k', $kbId, PDO::PARAM_INT);
                $stmt->bindValue(':p', (int) $chunk['page'], PDO::PARAM_INT);
                $stmt->bindValue(':i', (int) $index, PDO::PARAM_INT);
                $stmt->bindValue(':c', (string) $chunk['content'], PDO::PARAM_STR);
                $stmt->bindValue(':t', (int) $chunk['tokens'], PDO::PARAM_INT);
                if ($blob === null) {
                    $stmt->bindValue(':e', null, PDO::PARAM_NULL);
                } else {
                    $stmt->bindValue(':e', $blob, PDO::PARAM_LOB);
                }
                $stmt->bindValue(':m', $embeddingModel, PDO::PARAM_STR);
                $stmt->bindValue(':dim', $embeddingDim, PDO::PARAM_INT);
                $stmt->execute();
                $count++;
            }

            $this->pdo->commit();
            return $count;
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * @param array<int, int> $kbIds
     * @return array<int, array<string, mixed>>
     */
    public function searchFts(array $kbIds, string $matchQuery, int $limit = 200): array
    {
        if ($kbIds === []) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($kbIds), '?'));
        $sql = "SELECT c.id, c.kb_id, c.document_id, c.page, c.content, d.original_name,
                       bm25(kb_fts) AS rank
                FROM kb_fts
                JOIN kb_chunks c ON c.id = kb_fts.rowid
                JOIN kb_documents d ON d.id = c.document_id
                WHERE kb_fts MATCH ? AND c.kb_id IN ({$placeholders})
                ORDER BY rank ASC
                LIMIT " . max(1, min(500, $limit));

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(array_merge([$matchQuery], $kbIds));

        return $stmt->fetchAll();
    }

    /**
     * @param array<int, int> $ids
     * @return array<int, array<string, mixed>>
     */
    public function chunksWithEmbeddingsByIds(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $this->pdo->prepare(
            "SELECT c.id, c.kb_id, c.document_id, c.page, c.content, c.embedding, c.embedding_dim, d.original_name
             FROM kb_chunks c JOIN kb_documents d ON d.id = c.document_id
             WHERE c.id IN ({$placeholders}) AND c.embedding IS NOT NULL"
        );
        $stmt->execute($ids);

        return $stmt->fetchAll();
    }

    /**
     * @param array<int, int> $kbIds
     * @return array<int, array<string, mixed>>
     */
    public function allChunksWithEmbeddings(array $kbIds, int $limit = 20000): array
    {
        if ($kbIds === []) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($kbIds), '?'));
        $stmt = $this->pdo->prepare(
            "SELECT c.id, c.kb_id, c.document_id, c.page, c.content, c.embedding, c.embedding_dim, d.original_name
             FROM kb_chunks c JOIN kb_documents d ON d.id = c.document_id
             WHERE c.embedding IS NOT NULL AND c.kb_id IN ({$placeholders})
             ORDER BY c.id DESC
             LIMIT " . max(1, min(50000, $limit))
        );
        $stmt->execute($kbIds);

        return $stmt->fetchAll();
    }

    /**
     * @return array<int, int>
     */
    public function conversationKbIds(int $conversationId): array
    {
        $stmt = $this->pdo->prepare('SELECT kb_id FROM conversation_kb WHERE conversation_id = :c');
        $stmt->execute([':c' => $conversationId]);

        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    /**
     * @param array<int, int> $kbIds
     */
    public function setConversationKbs(int $conversationId, array $kbIds): void
    {
        $this->pdo->beginTransaction();
        try {
            $del = $this->pdo->prepare('DELETE FROM conversation_kb WHERE conversation_id = :c');
            $del->execute([':c' => $conversationId]);

            $ins = $this->pdo->prepare('INSERT OR IGNORE INTO conversation_kb (conversation_id, kb_id) VALUES (:c, :k)');
            foreach (array_unique($kbIds) as $kbId) {
                $ins->execute([':c' => $conversationId, ':k' => (int) $kbId]);
            }

            $this->pdo->commit();
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * @param array<int, array{chunk_id:int, score:float}> $sources
     */
    public function storeSources(int $messageId, array $sources): void
    {
        if ($sources === []) {
            return;
        }

        $this->pdo->beginTransaction();
        try {
            $del = $this->pdo->prepare('DELETE FROM message_sources WHERE message_id = :m');
            $del->execute([':m' => $messageId]);
            $delExt = $this->pdo->prepare('DELETE FROM message_external_sources WHERE message_id = :m');
            $delExt->execute([':m' => $messageId]);

            $ins = $this->pdo->prepare(
                'INSERT INTO message_sources (message_id, chunk_id, ref_number, cited, score)
                 VALUES (:m, :c, :r, :cited, :s)'
            );
            $insExt = $this->pdo->prepare(
                'INSERT INTO message_external_sources (message_id, source_ref, name, page, snippet, score, ref_number, cited)
                 VALUES (:m, :ref, :name, :page, :snippet, :score, :num, :cited)'
            );

            foreach ($sources as $source) {
                $chunkId = (int) ($source['chunk_id'] ?? 0);
                if ($chunkId > 0) {
                    $ins->execute([
                        ':m' => $messageId,
                        ':c' => $chunkId,
                        ':r' => (int) ($source['number'] ?? 0),
                        ':cited' => !empty($source['cited']) ? 1 : 0,
                        ':s' => (float) $source['score'],
                    ]);
                    continue;
                }

                $insExt->execute([
                    ':m' => $messageId,
                    ':ref' => (string) ($source['external_ref'] ?? ''),
                    ':name' => mb_substr((string) ($source['name'] ?? 'external source'), 0, 200, 'UTF-8'),
                    ':page' => (int) ($source['page'] ?? 0),
                    ':snippet' => mb_substr((string) ($source['snippet'] ?? $source['content'] ?? ''), 0, 400, 'UTF-8'),
                    ':score' => (float) ($source['score'] ?? 0),
                    ':num' => (int) ($source['number'] ?? 0),
                    ':cited' => !empty($source['cited']) ? 1 : 0,
                ]);
            }

            $this->pdo->commit();
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * @param array<int, int> $messageIds
     * @return array<int, array<int, array<string, mixed>>>
     */
    public function sourcesForMessages(array $messageIds): array
    {
        if ($messageIds === []) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($messageIds), '?'));
        $stmt = $this->pdo->prepare(
            "SELECT s.message_id, s.chunk_id, s.ref_number, s.cited, s.score, c.page, c.document_id, c.content, d.original_name
             FROM message_sources s
             JOIN kb_chunks c ON c.id = s.chunk_id
             JOIN kb_documents d ON d.id = c.document_id
             WHERE s.message_id IN ({$placeholders})
             ORDER BY s.message_id ASC,
                      CASE WHEN s.ref_number > 0 THEN 0 ELSE 1 END,
                      s.ref_number ASC,
                      s.score DESC"
        );
        $stmt->execute($messageIds);

        $grouped = [];
        foreach ($stmt->fetchAll() as $row) {
            $grouped[(int) $row['message_id']][] = [
                'chunk_id' => (int) $row['chunk_id'],
                'external_ref' => '',
                'document_id' => (int) $row['document_id'],
                'name' => (string) $row['original_name'],
                'page' => (int) $row['page'],
                'score' => (float) $row['score'],
                'number' => (int) ($row['ref_number'] ?? 0),
                'cited' => (int) ($row['cited'] ?? 0) === 1,
                'snippet' => mb_substr(trim((string) ($row['content'] ?? '')), 0, 220, 'UTF-8'),
            ];
        }

        $extStmt = $this->pdo->prepare(
            "SELECT message_id, source_ref, name, page, snippet, score, ref_number, cited
             FROM message_external_sources
             WHERE message_id IN ({$placeholders})"
        );
        $extStmt->execute($messageIds);
        foreach ($extStmt->fetchAll() as $row) {
            $grouped[(int) $row['message_id']][] = [
                'chunk_id' => 0,
                'external_ref' => (string) ($row['source_ref'] ?? ''),
                'document_id' => 0,
                'name' => (string) ($row['name'] ?? ''),
                'page' => (int) ($row['page'] ?? 0),
                'score' => (float) ($row['score'] ?? 0),
                'number' => (int) ($row['ref_number'] ?? 0),
                'cited' => (int) ($row['cited'] ?? 0) === 1,
                'snippet' => (string) ($row['snippet'] ?? ''),
            ];
        }

        foreach ($grouped as &$sources) {
            usort($sources, static function (array $a, array $b): int {
                $an = (int) ($a['number'] ?? 0);
                $bn = (int) ($b['number'] ?? 0);
                if ($an !== $bn) {
                    if ($an === 0) {
                        return 1;
                    }
                    if ($bn === 0) {
                        return -1;
                    }
                    return $an <=> $bn;
                }

                return (float) $b['score'] <=> (float) $a['score'];
            });
        }
        unset($sources);

        return $grouped;
    }
}
