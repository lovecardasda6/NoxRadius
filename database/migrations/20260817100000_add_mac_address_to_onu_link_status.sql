-- Migration: 20260817100000_add_mac_address_to_onu_link_status
-- Purpose: Add MAC address column to onu_link_status for IPoE subscriber tagging
-- Safe: YES
-- Destructive: NO

ALTER TABLE onu_link_status
    ADD COLUMN mac_address VARCHAR(17) NULL AFTER ont_serial;
