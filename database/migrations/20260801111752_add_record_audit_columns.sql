-- Migration: 20260801111752_add_record_audit_columns
-- Purpose: Add audit columns (created_by, updated_by, created_at, updated_at,
--          deleted_by, deleted_at, deleted_remarks) to all business and
--          FreeRADIUS tables, enabling soft delete.
-- Safe: YES
-- Destructive: NO (additive columns only)
-- Note: audit_logs and migrations tables are intentionally excluded
--       (audit trail is append-only per Section 15 of the guidelines).
-- Note: idempotent; uses information_schema guards so it can be re-run safely.

-- ============ users (has created_at/updated_at) ============
SET @col = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'users' AND column_name = 'created_by');
SET @sql = IF(@col = 0, 'ALTER TABLE users ADD COLUMN created_by INT UNSIGNED NULL AFTER updated_at', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'users' AND column_name = 'updated_by');
SET @sql = IF(@col = 0, 'ALTER TABLE users ADD COLUMN updated_by INT UNSIGNED NULL AFTER created_by', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'users' AND column_name = 'deleted_by');
SET @sql = IF(@col = 0, 'ALTER TABLE users ADD COLUMN deleted_by INT UNSIGNED NULL AFTER updated_by', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'users' AND column_name = 'deleted_at');
SET @sql = IF(@col = 0, 'ALTER TABLE users ADD COLUMN deleted_at DATETIME NULL AFTER deleted_by', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'users' AND column_name = 'deleted_remarks');
SET @sql = IF(@col = 0, 'ALTER TABLE users ADD COLUMN deleted_remarks VARCHAR(255) NULL AFTER deleted_at', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ============ branches (has created_at/updated_at) ============
SET @col = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'branches' AND column_name = 'created_by');
SET @sql = IF(@col = 0, 'ALTER TABLE branches ADD COLUMN created_by INT UNSIGNED NULL AFTER updated_at', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'branches' AND column_name = 'updated_by');
SET @sql = IF(@col = 0, 'ALTER TABLE branches ADD COLUMN updated_by INT UNSIGNED NULL AFTER created_by', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'branches' AND column_name = 'deleted_by');
SET @sql = IF(@col = 0, 'ALTER TABLE branches ADD COLUMN deleted_by INT UNSIGNED NULL AFTER updated_by', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'branches' AND column_name = 'deleted_at');
SET @sql = IF(@col = 0, 'ALTER TABLE branches ADD COLUMN deleted_at DATETIME NULL AFTER deleted_by', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'branches' AND column_name = 'deleted_remarks');
SET @sql = IF(@col = 0, 'ALTER TABLE branches ADD COLUMN deleted_remarks VARCHAR(255) NULL AFTER deleted_at', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ============ employees (has created_at/updated_at) ============
SET @col = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'employees' AND column_name = 'created_by');
SET @sql = IF(@col = 0, 'ALTER TABLE employees ADD COLUMN created_by INT UNSIGNED NULL AFTER updated_at', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'employees' AND column_name = 'updated_by');
SET @sql = IF(@col = 0, 'ALTER TABLE employees ADD COLUMN updated_by INT UNSIGNED NULL AFTER created_by', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'employees' AND column_name = 'deleted_by');
SET @sql = IF(@col = 0, 'ALTER TABLE employees ADD COLUMN deleted_by INT UNSIGNED NULL AFTER updated_by', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'employees' AND column_name = 'deleted_at');
SET @sql = IF(@col = 0, 'ALTER TABLE employees ADD COLUMN deleted_at DATETIME NULL AFTER deleted_by', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'employees' AND column_name = 'deleted_remarks');
SET @sql = IF(@col = 0, 'ALTER TABLE employees ADD COLUMN deleted_remarks VARCHAR(255) NULL AFTER deleted_at', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ============ nodes (has created_at/updated_at) ============
SET @col = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'nodes' AND column_name = 'created_by');
SET @sql = IF(@col = 0, 'ALTER TABLE nodes ADD COLUMN created_by INT UNSIGNED NULL AFTER updated_at', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'nodes' AND column_name = 'updated_by');
SET @sql = IF(@col = 0, 'ALTER TABLE nodes ADD COLUMN updated_by INT UNSIGNED NULL AFTER created_by', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'nodes' AND column_name = 'deleted_by');
SET @sql = IF(@col = 0, 'ALTER TABLE nodes ADD COLUMN deleted_by INT UNSIGNED NULL AFTER updated_by', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'nodes' AND column_name = 'deleted_at');
SET @sql = IF(@col = 0, 'ALTER TABLE nodes ADD COLUMN deleted_at DATETIME NULL AFTER deleted_by', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'nodes' AND column_name = 'deleted_remarks');
SET @sql = IF(@col = 0, 'ALTER TABLE nodes ADD COLUMN deleted_remarks VARCHAR(255) NULL AFTER deleted_at', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ============ nas (no timestamps) ============
SET @col = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'nas' AND column_name = 'created_at');
SET @sql = IF(@col = 0, 'ALTER TABLE nas ADD COLUMN created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'nas' AND column_name = 'updated_at');
SET @sql = IF(@col = 0, 'ALTER TABLE nas ADD COLUMN updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER created_at', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'nas' AND column_name = 'created_by');
SET @sql = IF(@col = 0, 'ALTER TABLE nas ADD COLUMN created_by INT UNSIGNED NULL AFTER updated_at', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'nas' AND column_name = 'updated_by');
SET @sql = IF(@col = 0, 'ALTER TABLE nas ADD COLUMN updated_by INT UNSIGNED NULL AFTER created_by', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'nas' AND column_name = 'deleted_by');
SET @sql = IF(@col = 0, 'ALTER TABLE nas ADD COLUMN deleted_by INT UNSIGNED NULL AFTER updated_by', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'nas' AND column_name = 'deleted_at');
SET @sql = IF(@col = 0, 'ALTER TABLE nas ADD COLUMN deleted_at DATETIME NULL AFTER deleted_by', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'nas' AND column_name = 'deleted_remarks');
SET @sql = IF(@col = 0, 'ALTER TABLE nas ADD COLUMN deleted_remarks VARCHAR(255) NULL AFTER deleted_at', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ============ radacct ============
SET @col = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'radacct' AND column_name = 'created_at');
SET @sql = IF(@col = 0, 'ALTER TABLE radacct ADD COLUMN created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'radacct' AND column_name = 'updated_at');
SET @sql = IF(@col = 0, 'ALTER TABLE radacct ADD COLUMN updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER created_at', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'radacct' AND column_name = 'created_by');
SET @sql = IF(@col = 0, 'ALTER TABLE radacct ADD COLUMN created_by INT UNSIGNED NULL AFTER updated_at', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'radacct' AND column_name = 'updated_by');
SET @sql = IF(@col = 0, 'ALTER TABLE radacct ADD COLUMN updated_by INT UNSIGNED NULL AFTER created_by', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'radacct' AND column_name = 'deleted_by');
SET @sql = IF(@col = 0, 'ALTER TABLE radacct ADD COLUMN deleted_by INT UNSIGNED NULL AFTER updated_by', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'radacct' AND column_name = 'deleted_at');
SET @sql = IF(@col = 0, 'ALTER TABLE radacct ADD COLUMN deleted_at DATETIME NULL AFTER deleted_by', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'radacct' AND column_name = 'deleted_remarks');
SET @sql = IF(@col = 0, 'ALTER TABLE radacct ADD COLUMN deleted_remarks VARCHAR(255) NULL AFTER deleted_at', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ============ radcheck ============
SET @col = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'radcheck' AND column_name = 'created_at');
SET @sql = IF(@col = 0, 'ALTER TABLE radcheck ADD COLUMN created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'radcheck' AND column_name = 'updated_at');
SET @sql = IF(@col = 0, 'ALTER TABLE radcheck ADD COLUMN updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER created_at', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'radcheck' AND column_name = 'created_by');
SET @sql = IF(@col = 0, 'ALTER TABLE radcheck ADD COLUMN created_by INT UNSIGNED NULL AFTER updated_at', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'radcheck' AND column_name = 'updated_by');
SET @sql = IF(@col = 0, 'ALTER TABLE radcheck ADD COLUMN updated_by INT UNSIGNED NULL AFTER created_by', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'radcheck' AND column_name = 'deleted_by');
SET @sql = IF(@col = 0, 'ALTER TABLE radcheck ADD COLUMN deleted_by INT UNSIGNED NULL AFTER updated_by', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'radcheck' AND column_name = 'deleted_at');
SET @sql = IF(@col = 0, 'ALTER TABLE radcheck ADD COLUMN deleted_at DATETIME NULL AFTER deleted_by', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'radcheck' AND column_name = 'deleted_remarks');
SET @sql = IF(@col = 0, 'ALTER TABLE radcheck ADD COLUMN deleted_remarks VARCHAR(255) NULL AFTER deleted_at', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ============ radgroupcheck ============
SET @col = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'radgroupcheck' AND column_name = 'created_at');
SET @sql = IF(@col = 0, 'ALTER TABLE radgroupcheck ADD COLUMN created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'radgroupcheck' AND column_name = 'updated_at');
SET @sql = IF(@col = 0, 'ALTER TABLE radgroupcheck ADD COLUMN updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER created_at', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'radgroupcheck' AND column_name = 'created_by');
SET @sql = IF(@col = 0, 'ALTER TABLE radgroupcheck ADD COLUMN created_by INT UNSIGNED NULL AFTER updated_at', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'radgroupcheck' AND column_name = 'updated_by');
SET @sql = IF(@col = 0, 'ALTER TABLE radgroupcheck ADD COLUMN updated_by INT UNSIGNED NULL AFTER created_by', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'radgroupcheck' AND column_name = 'deleted_by');
SET @sql = IF(@col = 0, 'ALTER TABLE radgroupcheck ADD COLUMN deleted_by INT UNSIGNED NULL AFTER updated_by', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'radgroupcheck' AND column_name = 'deleted_at');
SET @sql = IF(@col = 0, 'ALTER TABLE radgroupcheck ADD COLUMN deleted_at DATETIME NULL AFTER deleted_by', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'radgroupcheck' AND column_name = 'deleted_remarks');
SET @sql = IF(@col = 0, 'ALTER TABLE radgroupcheck ADD COLUMN deleted_remarks VARCHAR(255) NULL AFTER deleted_at', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ============ radgroupreply ============
SET @col = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'radgroupreply' AND column_name = 'created_at');
SET @sql = IF(@col = 0, 'ALTER TABLE radgroupreply ADD COLUMN created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'radgroupreply' AND column_name = 'updated_at');
SET @sql = IF(@col = 0, 'ALTER TABLE radgroupreply ADD COLUMN updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER created_at', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'radgroupreply' AND column_name = 'created_by');
SET @sql = IF(@col = 0, 'ALTER TABLE radgroupreply ADD COLUMN created_by INT UNSIGNED NULL AFTER updated_at', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'radgroupreply' AND column_name = 'updated_by');
SET @sql = IF(@col = 0, 'ALTER TABLE radgroupreply ADD COLUMN updated_by INT UNSIGNED NULL AFTER created_by', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'radgroupreply' AND column_name = 'deleted_by');
SET @sql = IF(@col = 0, 'ALTER TABLE radgroupreply ADD COLUMN deleted_by INT UNSIGNED NULL AFTER updated_by', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'radgroupreply' AND column_name = 'deleted_at');
SET @sql = IF(@col = 0, 'ALTER TABLE radgroupreply ADD COLUMN deleted_at DATETIME NULL AFTER deleted_by', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'radgroupreply' AND column_name = 'deleted_remarks');
SET @sql = IF(@col = 0, 'ALTER TABLE radgroupreply ADD COLUMN deleted_remarks VARCHAR(255) NULL AFTER deleted_at', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ============ radreply ============
SET @col = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'radreply' AND column_name = 'created_at');
SET @sql = IF(@col = 0, 'ALTER TABLE radreply ADD COLUMN created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'radreply' AND column_name = 'updated_at');
SET @sql = IF(@col = 0, 'ALTER TABLE radreply ADD COLUMN updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER created_at', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'radreply' AND column_name = 'created_by');
SET @sql = IF(@col = 0, 'ALTER TABLE radreply ADD COLUMN created_by INT UNSIGNED NULL AFTER updated_at', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'radreply' AND column_name = 'updated_by');
SET @sql = IF(@col = 0, 'ALTER TABLE radreply ADD COLUMN updated_by INT UNSIGNED NULL AFTER created_by', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'radreply' AND column_name = 'deleted_by');
SET @sql = IF(@col = 0, 'ALTER TABLE radreply ADD COLUMN deleted_by INT UNSIGNED NULL AFTER updated_by', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'radreply' AND column_name = 'deleted_at');
SET @sql = IF(@col = 0, 'ALTER TABLE radreply ADD COLUMN deleted_at DATETIME NULL AFTER deleted_by', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'radreply' AND column_name = 'deleted_remarks');
SET @sql = IF(@col = 0, 'ALTER TABLE radreply ADD COLUMN deleted_remarks VARCHAR(255) NULL AFTER deleted_at', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ============ radusergroup ============
SET @col = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'radusergroup' AND column_name = 'created_at');
SET @sql = IF(@col = 0, 'ALTER TABLE radusergroup ADD COLUMN created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'radusergroup' AND column_name = 'updated_at');
SET @sql = IF(@col = 0, 'ALTER TABLE radusergroup ADD COLUMN updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER created_at', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'radusergroup' AND column_name = 'created_by');
SET @sql = IF(@col = 0, 'ALTER TABLE radusergroup ADD COLUMN created_by INT UNSIGNED NULL AFTER updated_at', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'radusergroup' AND column_name = 'updated_by');
SET @sql = IF(@col = 0, 'ALTER TABLE radusergroup ADD COLUMN updated_by INT UNSIGNED NULL AFTER created_by', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'radusergroup' AND column_name = 'deleted_by');
SET @sql = IF(@col = 0, 'ALTER TABLE radusergroup ADD COLUMN deleted_by INT UNSIGNED NULL AFTER updated_by', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'radusergroup' AND column_name = 'deleted_at');
SET @sql = IF(@col = 0, 'ALTER TABLE radusergroup ADD COLUMN deleted_at DATETIME NULL AFTER deleted_by', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'radusergroup' AND column_name = 'deleted_remarks');
SET @sql = IF(@col = 0, 'ALTER TABLE radusergroup ADD COLUMN deleted_remarks VARCHAR(255) NULL AFTER deleted_at', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ============ radpostauth ============
SET @col = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'radpostauth' AND column_name = 'created_at');
SET @sql = IF(@col = 0, 'ALTER TABLE radpostauth ADD COLUMN created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'radpostauth' AND column_name = 'updated_at');
SET @sql = IF(@col = 0, 'ALTER TABLE radpostauth ADD COLUMN updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER created_at', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'radpostauth' AND column_name = 'created_by');
SET @sql = IF(@col = 0, 'ALTER TABLE radpostauth ADD COLUMN created_by INT UNSIGNED NULL AFTER updated_at', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'radpostauth' AND column_name = 'updated_by');
SET @sql = IF(@col = 0, 'ALTER TABLE radpostauth ADD COLUMN updated_by INT UNSIGNED NULL AFTER created_by', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'radpostauth' AND column_name = 'deleted_by');
SET @sql = IF(@col = 0, 'ALTER TABLE radpostauth ADD COLUMN deleted_by INT UNSIGNED NULL AFTER updated_by', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'radpostauth' AND column_name = 'deleted_at');
SET @sql = IF(@col = 0, 'ALTER TABLE radpostauth ADD COLUMN deleted_at DATETIME NULL AFTER deleted_by', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'radpostauth' AND column_name = 'deleted_remarks');
SET @sql = IF(@col = 0, 'ALTER TABLE radpostauth ADD COLUMN deleted_remarks VARCHAR(255) NULL AFTER deleted_at', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ============ radgroupmember ============
SET @col = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'radgroupmember' AND column_name = 'created_at');
SET @sql = IF(@col = 0, 'ALTER TABLE radgroupmember ADD COLUMN created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'radgroupmember' AND column_name = 'updated_at');
SET @sql = IF(@col = 0, 'ALTER TABLE radgroupmember ADD COLUMN updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER created_at', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'radgroupmember' AND column_name = 'created_by');
SET @sql = IF(@col = 0, 'ALTER TABLE radgroupmember ADD COLUMN created_by INT UNSIGNED NULL AFTER updated_at', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'radgroupmember' AND column_name = 'updated_by');
SET @sql = IF(@col = 0, 'ALTER TABLE radgroupmember ADD COLUMN updated_by INT UNSIGNED NULL AFTER created_by', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'radgroupmember' AND column_name = 'deleted_by');
SET @sql = IF(@col = 0, 'ALTER TABLE radgroupmember ADD COLUMN deleted_by INT UNSIGNED NULL AFTER updated_by', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'radgroupmember' AND column_name = 'deleted_at');
SET @sql = IF(@col = 0, 'ALTER TABLE radgroupmember ADD COLUMN deleted_at DATETIME NULL AFTER deleted_by', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'radgroupmember' AND column_name = 'deleted_remarks');
SET @sql = IF(@col = 0, 'ALTER TABLE radgroupmember ADD COLUMN deleted_remarks VARCHAR(255) NULL AFTER deleted_at', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ============ radippool ============
SET @col = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'radippool' AND column_name = 'created_at');
SET @sql = IF(@col = 0, 'ALTER TABLE radippool ADD COLUMN created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'radippool' AND column_name = 'updated_at');
SET @sql = IF(@col = 0, 'ALTER TABLE radippool ADD COLUMN updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER created_at', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'radippool' AND column_name = 'created_by');
SET @sql = IF(@col = 0, 'ALTER TABLE radippool ADD COLUMN created_by INT UNSIGNED NULL AFTER updated_at', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'radippool' AND column_name = 'updated_by');
SET @sql = IF(@col = 0, 'ALTER TABLE radippool ADD COLUMN updated_by INT UNSIGNED NULL AFTER created_by', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'radippool' AND column_name = 'deleted_by');
SET @sql = IF(@col = 0, 'ALTER TABLE radippool ADD COLUMN deleted_by INT UNSIGNED NULL AFTER updated_by', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'radippool' AND column_name = 'deleted_at');
SET @sql = IF(@col = 0, 'ALTER TABLE radippool ADD COLUMN deleted_at DATETIME NULL AFTER deleted_by', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'radippool' AND column_name = 'deleted_remarks');
SET @sql = IF(@col = 0, 'ALTER TABLE radippool ADD COLUMN deleted_remarks VARCHAR(255) NULL AFTER deleted_at', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
