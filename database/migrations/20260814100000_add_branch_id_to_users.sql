-- Migration: 20260814100000_add_branch_id_to_users
-- Purpose: Allow a user to be assigned to a branch. When a user is linked to an
--          employee the branch is auto-filled from the employee's branch; for
--          standalone users the branch is required. Conditional / idempotent.
-- Safe: YES
-- Destructive: NO

SET @col = (SELECT COUNT(*) FROM information_schema.columns
            WHERE table_schema = DATABASE() AND table_name = 'users' AND column_name = 'branch_id');
SET @sql = IF(@col = 0,
    'ALTER TABLE users
        ADD COLUMN branch_id INT UNSIGNED NULL AFTER email,
        ADD KEY idx_users_branch (branch_id),
        ADD CONSTRAINT fk_users_branch FOREIGN KEY (branch_id) REFERENCES branches (id) ON DELETE SET NULL',
    'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
