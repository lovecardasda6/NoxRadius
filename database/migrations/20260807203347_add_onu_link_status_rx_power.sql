-- Migration: 20260807203347_add_onu_link_status_rx_power
-- Purpose: Store the ONU RX power and OLT RX power (dBm) reported by `show onu rx-power` on the VSOL OLT.
-- Safe: YES
-- Destructive: NO

ALTER TABLE onu_link_status
    ADD COLUMN onu_rx VARCHAR(16) NULL AFTER alive_time,
    ADD COLUMN olt_rx VARCHAR(16) NULL AFTER onu_rx;
