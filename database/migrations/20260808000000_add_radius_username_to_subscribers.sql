-- Migration: 20260808000000_add_radius_username_to_subscribers
-- Purpose: Track the FreeRADIUS username last pushed to radcheck/radreply for a
--          subscriber. On every push the previously pushed rows are removed first,
--          so switching between PPPoE (pppoe_username) and IPoE (device MAC)
--          never leaves orphaned configuration behind.
-- Safe: YES
-- Destructive: NO

ALTER TABLE subscribers
    ADD COLUMN radius_username VARCHAR(64) NULL AFTER mac_address;
