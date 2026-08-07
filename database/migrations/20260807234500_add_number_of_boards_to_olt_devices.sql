-- Migration: 20260807234500_add_number_of_boards_to_olt_devices
-- Purpose: Add number_of_boards to olt_devices. This is the COUNT of GPON boards
--          on the OLT (VSOL boards always start at 0), so the poller loops
--          board 0..number_of_boards-1 and ports 1..pon_port_count to build
--          `interface gpon <board>/<pon>`. board_index remains as the legacy
--          starting board (always 0 for VSOL) and is kept for backward
--          compatibility with existing rows and consumers.
-- Safe: YES
-- Destructive: NO

ALTER TABLE olt_devices
    ADD COLUMN number_of_boards INT UNSIGNED NOT NULL DEFAULT 1 AFTER board_index;
