-- Preserve the citation number ([n]) and cited flag of each stored source
ALTER TABLE message_sources ADD COLUMN ref_number INTEGER NOT NULL DEFAULT 0;
ALTER TABLE message_sources ADD COLUMN cited INTEGER NOT NULL DEFAULT 0;
