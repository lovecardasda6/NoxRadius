-- Migration: 20260805120000_drop_vlan_id_from_olt_devices
-- Purpose: Remove the vlan_id column added to olt_devices; VLANs will be managed in a dedicated vlans table instead.
-- Safe: NO (destructive)
-- Destructive: YES (drops a column) — user approved
-- Notes: VLAN data is managed in a separate vlans table (see 20260805130000_create_vlans_table.sql).

ALTER TABLE olt_devices
    DROP COLUMN vlan_id;
