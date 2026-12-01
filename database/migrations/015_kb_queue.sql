-- Background indexing queue for knowledge documents
ALTER TABLE kb_documents ADD COLUMN attempts INTEGER NOT NULL DEFAULT 0;
ALTER TABLE kb_documents ADD COLUMN queued_at TEXT NULL;

UPDATE kb_documents
SET status = 'queued',
    queued_at = CURRENT_TIMESTAMP
WHERE status IN ('pending', 'indexing');
