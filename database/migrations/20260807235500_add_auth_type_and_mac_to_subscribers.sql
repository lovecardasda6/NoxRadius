-- Migration: 20260807235500_add_auth_type_and_mac_to_subscribers
-- Purpose: Add authentication type (PPPoE / IPoE) and device MAC address to
--          subscribers. PPPoE authenticates with username + radius password;
--          IPoE authenticates with the subscriber's device MAC address, so
--          the PPPoE credential fields are not required for IPoE accounts.
-- Safe: YES
-- Destructive: NO

ALTER TABLE subscribers
    ADD COLUMN auth_type VARCHAR(10) NOT NULL DEFAULT 'pppoe' AFTER simultaneous_use,
    ADD COLUMN mac_address VARCHAR(17) NULL AFTER auth_type;
