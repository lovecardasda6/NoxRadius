-- Migration: 20260807202523_add_onu_link_status_time_fields
-- Purpose: Store the last regist / deregist timestamps and deregister reason reported by `show onu time` on the VSOL OLT, plus the latest phase state.
-- Safe: YES
-- Destructive: NO

ALTER TABLE onu_link_status
    ADD COLUMN last_regist_at DATETIME NULL AFTER raw_state,
    ADD COLUMN last_deregist_at DATETIME NULL AFTER last_regist_at,
    ADD COLUMN last_deregist_reason VARCHAR(40) NULL AFTER last_deregist_at,
    ADD COLUMN alive_time VARCHAR(20) NULL AFTER last_deregist_reason;
