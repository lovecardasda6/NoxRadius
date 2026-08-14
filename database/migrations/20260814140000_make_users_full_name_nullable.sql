-- Migration: 20260814140000_make_users_full_name_nullable
-- Purpose: Make users.full_name optional (nullable). The Full Name field is
--          still auto-filled and read-only when the user is linked to an
--          employee, but standalone users may leave it blank. Idempotent.
-- Safe: YES
-- Destructive: NO

SET @col = (SELECT COUNT(*) FROM information_schema.columns
            WHERE table_schema = DATABASE() AND table_name = 'users'
              AND column_name = 'full_name' AND IS_NULLABLE = 'YES');
SET @sql = IF(@col = 0,
    'ALTER TABLE users MODIFY COLUMN full_name VARCHAR(100) NULL DEFAULT NULL',
    'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
