-- Migration: 20260809010000_add_onu_link_status_serial_index
-- Purpose: Index onu_link_status by (olt_id, ont_serial). ONU identity is the fixed
--          ONT serial (VSOL PON port / ONU index can change dynamically), so serial-first
--          lookups in subscribers/monitoring pages and live-fetch resolution stay fast.
-- Safe: YES
-- Destructive: NO

ALTER TABLE onu_link_status ADD INDEX idx_link_serial (olt_id, ont_serial);
