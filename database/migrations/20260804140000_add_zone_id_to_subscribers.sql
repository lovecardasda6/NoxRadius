-- Migration: 20260804140000_add_zone_id_to_subscribers
-- Purpose: Link subscribers to the Zones module (Networks > Zones) via a zone_id foreign key.
-- Safe: YES
-- Destructive: NO

ALTER TABLE subscribers
    ADD COLUMN zone_id INT UNSIGNED NULL AFTER plan_id,
    ADD KEY idx_subscribers_zone (zone_id),
    ADD CONSTRAINT fk_subscribers_zone FOREIGN KEY (zone_id) REFERENCES zones(id) ON DELETE SET NULL;
