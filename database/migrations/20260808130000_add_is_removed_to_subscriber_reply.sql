-- Migration: 20260808130000_add_is_removed_to_subscriber_reply
-- Purpose: Track which inherited internet plan reply attributes are removed for a specific subscriber.
-- Safe: YES
-- Destructive: NO

ALTER TABLE subscriber_reply
    ADD COLUMN is_removed TINYINT(1) NOT NULL DEFAULT 0 AFTER value;
