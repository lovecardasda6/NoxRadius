-- NXR-20260803-134321
-- Add general_address to subscribers (free-text general address, separate from notes).
-- Additive schema change only. See docs/feature/changelog/subscribers/change_log_2026-08-03_134321.md

ALTER TABLE subscribers
    ADD COLUMN general_address VARCHAR(255) NOT NULL DEFAULT '' AFTER longitude;
