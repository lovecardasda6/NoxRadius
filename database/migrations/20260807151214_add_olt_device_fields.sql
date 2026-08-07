-- Migration: 20260807151214_add_olt_device_fields
-- Purpose: Add device_type (ZTE/Huawei/VSOL/HIOSO), device_code, management_protocol
--          (telnet/ssh/snmp/api), and is_active to olt_devices so the OLT Management
--          form can capture vendor, code, protocol, and active status.
-- Safe: YES
-- Destructive: NO

ALTER TABLE olt_devices
    ADD COLUMN device_type VARCHAR(20) NOT NULL DEFAULT 'VSOL' AFTER model,
    ADD COLUMN device_code VARCHAR(50) NOT NULL DEFAULT '' AFTER device_type,
    ADD COLUMN management_protocol VARCHAR(10) NOT NULL DEFAULT 'telnet' AFTER management_port,
    ADD COLUMN is_active TINYINT(1) NOT NULL DEFAULT 1 AFTER onu_max;

-- Backfill: the existing VSOL row is telnet-only and was poller-enabled.
UPDATE olt_devices
SET device_type = 'VSOL',
    management_protocol = 'telnet',
    is_active = poller_enabled
WHERE deleted_at IS NULL;
