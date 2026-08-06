-- Migration: 20260806160000_employee_user_account
-- Purpose: Link an employee record to its login account. The unified "Add/Edit Employee"
--          UI creates an employee AND a user (login) in one form, so employees carry an
--          optional user_id reference. Conditional / idempotent; safe to re-run.
-- Safe: YES
-- Destructive: NO

SET @col = (SELECT COUNT(*) FROM information_schema.columns
            WHERE table_schema = DATABASE() AND table_name = 'employees' AND column_name = 'user_id');
SET @sql = IF(@col = 0,
    'ALTER TABLE employees
        ADD COLUMN user_id INT UNSIGNED NULL AFTER branch_id,
        ADD CONSTRAINT fk_employees_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL',
    'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;