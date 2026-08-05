-- Migration: 20260805110000_add_vlan_id_to_olt_devices
-- Purpose: Store the management/user VLAN ID configured on each OLT device.
-- Safe: YES
-- Destructive: NO

ALTER TABLE olt_devices
    ADD COLUMN vlan_id INT UNSIGNED NULL AFTER onu_max;
