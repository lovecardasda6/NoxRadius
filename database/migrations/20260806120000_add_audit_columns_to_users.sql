-- Migration: 20260806120000_add_audit_columns_to_users
-- Purpose: Ensure the users table carries the standard record audit + soft delete
--          columns (Section 17 convention). The columns may already be present via the
--          earlier 20260801111752_add_record_audit_columns migration, so this migration
--          is conditional / idempotent and never fails on a second run.
-- Safe: YES
-- Destructive: NO

SET @col = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'users' AND column_name = 'created_by');
SET @sql = IF(@col = 0, 'ALTER TABLE users ADD COLUMN created_by INT UNSIGNED NULL AFTER email', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'users' AND column_name = 'updated_by');
SET @sql = IF(@col = 0, 'ALTER TABLE users ADD COLUMN updated_by INT UNSIGNED NULL AFTER created_by', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'users' AND column_name = 'deleted_by');
SET @sql = IF(@col = 0, 'ALTER TABLE users ADD COLUMN deleted_by INT UNSIGNED NULL AFTER updated_at', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'users' AND column_name = 'deleted_at');
SET @sql = IF(@col = 0, 'ALTER TABLE users ADD COLUMN deleted_at DATETIME NULL AFTER deleted_by', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'users' AND column_name = 'deleted_remarks');
SET @sql = IF(@col = 0, 'ALTER TABLE users ADD COLUMN deleted_remarks VARCHAR(255) NULL AFTER deleted_at', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;