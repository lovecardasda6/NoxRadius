-- Migration: 20260804123000_add_audit_columns_to_zones
-- Purpose: Add audit columns (created_by, updated_by, deleted_by, deleted_remarks) required by the audit helper functions.
-- Safe: YES
-- Destructive: NO

ALTER TABLE zones
    ADD COLUMN created_by INT NULL AFTER updated_at,
    ADD COLUMN updated_by INT NULL AFTER created_by,
    ADD COLUMN deleted_by INT NULL AFTER deleted_at,
    ADD COLUMN deleted_remarks VARCHAR(500) NULL AFTER deleted_by;
