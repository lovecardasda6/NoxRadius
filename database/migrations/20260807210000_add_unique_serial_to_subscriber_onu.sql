-- Migration: 20260807210000_add_unique_serial_to_subscriber_onu
-- Purpose: Make the ONT serial number the stable identity for a subscriber-ONU mapping so
--          the mapping survives a wipe of onu_link_status. A serial maps to at most one
--          subscriber, and the serial can be used to re-tag an ONU even when its current
--          PON / ONU index is unknown (e.g. after the ONU list has been cleared).
-- Safe: YES
-- Destructive: NO

ALTER TABLE subscriber_onu
    ADD UNIQUE KEY uq_sub_onu_serial (ont_serial);
