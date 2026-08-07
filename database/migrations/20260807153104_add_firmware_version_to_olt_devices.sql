-- Migration: 20260807153104_add_firmware_version_to_olt_devices
-- Purpose: Store the firmware version of each OLT device (required in the OLT Management form).
-- Safe: YES
-- Destructive: NO

ALTER TABLE olt_devices
    ADD COLUMN firmware_version VARCHAR(100) NOT NULL DEFAULT '' AFTER model;
