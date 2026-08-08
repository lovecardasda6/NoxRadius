-- Migration: 20260809080000_add_node_approval
-- Purpose: Support node approval workflow on the Nodes page. Nodes created by an
--          admin default to approved; nodes created by field leaders / staff
--          default to unapproved and appear under the Unconfirmed tab until an
--          admin approves them.
-- Safe: YES
-- Destructive: NO

SET @is_approved = (SELECT COUNT(*) FROM information_schema.columns
                    WHERE table_schema = DATABASE() AND table_name = 'nodes' AND column_name = 'is_approved');
SET @sql = IF(@is_approved = 0, '
    ALTER TABLE nodes
        ADD COLUMN is_approved TINYINT(1) NOT NULL DEFAULT 1 AFTER is_active',
    'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
