-- 20260803141407_add_additional_notes_to_subscribers.sql
-- Add additional_notes to subscribers (free-text additional notes on the profile).

ALTER TABLE subscribers
    ADD COLUMN additional_notes TEXT NULL DEFAULT NULL AFTER notes;
