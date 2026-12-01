-- Backfill citation numbers for sources stored before ref_number existed.
-- Insert order matched the retrieval order, so row number per message is [n].
UPDATE message_sources
SET ref_number = (
    SELECT COUNT(*)
    FROM message_sources s2
    WHERE s2.message_id = message_sources.message_id
      AND s2.id <= message_sources.id
)
WHERE ref_number = 0;
