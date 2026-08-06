-- Migration: 20260806170000_ticket_service_tabs
-- Purpose: Support the New Ticket page's "Repair" vs "Install" tabs. Adds a ticket
--          type and the service-specific fields each tab collects:
--          - Repair:      scheduled_at (date & time of repair), plan_id (subscription),
--                         description (already exists), subscriber (already exists).
--          - Installation: contact_person, contact_number, address (full address + landmark),
--                         subject (already exists), plan_id (subscription),
--                         branch_id (assigned branch), assigned_to (already exists).
-- Safe: YES
-- Destructive: NO

SET @type = (SELECT COUNT(*) FROM information_schema.columns
             WHERE table_schema = DATABASE() AND table_name = 'tickets' AND column_name = 'type');
SET @sql = IF(@type = 0, '
    ALTER TABLE tickets
        ADD COLUMN type VARCHAR(20) NOT NULL DEFAULT ''repair'' AFTER category,
        ADD COLUMN scheduled_at DATETIME NULL AFTER type,
        ADD COLUMN contact_person VARCHAR(150) NULL AFTER scheduled_at,
        ADD COLUMN contact_number VARCHAR(30) NULL AFTER contact_person,
        ADD COLUMN address VARCHAR(255) NULL AFTER contact_number,
        ADD COLUMN branch_id INT UNSIGNED NULL AFTER address,
        ADD COLUMN plan_id INT UNSIGNED NULL AFTER branch_id',
    'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;