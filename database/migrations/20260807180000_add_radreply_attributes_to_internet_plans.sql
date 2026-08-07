-- Migration: 20260807180000_add_radreply_attributes_to_internet_plans
-- Purpose: Allow an internet plan to carry custom FreeRADIUS reply attributes
--          typed by the operator (e.g. Mikrotik-Rate-Limit, Acct-Interim-Interval).
--          These are pushed into radreply for subscribers assigned to the plan.
--          Conditional / idempotent; safe to re-run.
-- Safe: YES
-- Destructive: NO

SET @col = (SELECT COUNT(*) FROM information_schema.columns
            WHERE table_schema = DATABASE() AND table_name = 'internet_plans' AND column_name = 'radreply_attributes');
SET @sql = IF(@col = 0,
    'ALTER TABLE internet_plans ADD COLUMN radreply_attributes TEXT NULL AFTER description',
    'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
