-- Migration: 20260815140000_add_duration_days_to_internet_plans
-- Purpose: Let a prepaid internet plan carry the fixed number of service
--          days a single payment of that plan's price buys (e.g. Fiber 25
--          Prepaid 3-Day = 3 days). Only meaningful for category 'Prepaid'.
--          Conditional / idempotent; safe to re-run.
-- Safe: YES
-- Destructive: NO

SET @col = (SELECT COUNT(*) FROM information_schema.columns
            WHERE table_schema = DATABASE() AND table_name = 'internet_plans' AND column_name = 'duration_days');
SET @sql = IF(@col = 0,
    'ALTER TABLE internet_plans ADD COLUMN duration_days INT UNSIGNED NULL AFTER category',
    'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
