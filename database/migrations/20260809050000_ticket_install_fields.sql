-- Migration: 20260809050000_ticket_install_fields
-- Purpose: Support the New Ticket Install tab's "Remarks" and "Agent Name" fields.
--          Both are nullable and only populated for install tickets; repair rows
--          store NULL.
-- Safe: YES
-- Destructive: NO

SET @remarks = (SELECT COUNT(*) FROM information_schema.columns
                WHERE table_schema = DATABASE() AND table_name = 'tickets' AND column_name = 'remarks');
SET @sql = IF(@remarks = 0, '
    ALTER TABLE tickets
        ADD COLUMN remarks TEXT NULL AFTER plan_id',
    'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @agent_name = (SELECT COUNT(*) FROM information_schema.columns
                   WHERE table_schema = DATABASE() AND table_name = 'tickets' AND column_name = 'agent_name');
SET @sql = IF(@agent_name = 0, '
    ALTER TABLE tickets
        ADD COLUMN agent_name VARCHAR(150) NULL AFTER remarks',
    'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
