-- Add attachments column to message_queue for email file attachments.
-- Stores a JSON array of relative file paths, e.g. ["resources/uploads/soa/SOA-ACCT-100001-20260820.pdf"]
ALTER TABLE message_queue
    ADD COLUMN attachments TEXT DEFAULT NULL AFTER body;
