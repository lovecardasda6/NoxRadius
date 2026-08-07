-- Migration: 20260807223000_add_board_index_to_olt_devices
-- Purpose: Add board_index to olt_devices. VSOL boards start at 0; the board
--          number is used in the telnet CLI path `interface gpon <board>/<pon>`
--          and in the ONU identifier gpon-onu_1/<board>/<pon>:<onu>.
-- Safe: YES
-- Destructive: NO

ALTER TABLE olt_devices
    ADD COLUMN board_index INT UNSIGNED NOT NULL DEFAULT 0 AFTER pon_port_count;
