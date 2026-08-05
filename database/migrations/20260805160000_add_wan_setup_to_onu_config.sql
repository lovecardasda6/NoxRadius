-- Migration: 20260805160000_add_wan_setup_to_onu_config
-- Purpose: Extend onu_config with WAN setup for the ONU Information page
--          (Networks > ONU Information). Adds a Router/Bridge ONU-mode selector plus
--          editable WAN settings (WAN mode, VLAN, PPPoE credentials) that are pushed
--          together with the rest of the ONU configuration.
-- Safe: YES
-- Destructive: NO

ALTER TABLE onu_config
    ADD COLUMN wan_mode VARCHAR(20) NULL AFTER onu_mode,
    ADD COLUMN wan_vlan INT UNSIGNED NULL AFTER wan_mode,
    ADD COLUMN wan_username VARCHAR(64) NULL AFTER wan_vlan,
    ADD COLUMN wan_password VARCHAR(128) NULL AFTER wan_username;