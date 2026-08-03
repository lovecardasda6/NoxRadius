-- NXR-20260803-135816
-- Add mobile_number and secondary_mobile_number to subscribers.
-- Additive schema change only. See docs/feature/changelog/subscribers/change_log_2026-08-03_135816.md

ALTER TABLE subscribers
    ADD COLUMN mobile_number VARCHAR(20) NOT NULL DEFAULT '' AFTER phone,
    ADD COLUMN secondary_mobile_number VARCHAR(20) NOT NULL DEFAULT '' AFTER mobile_number;
