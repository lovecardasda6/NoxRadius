-- Migration: 20260815130000_add_category_to_internet_plans
-- Purpose: Categorize internet plans as Postpaid (recurring monthly billing)
--          or Prepaid (upfront / load-based billing). Existing plans are
--          backfilled to 'Postpaid'. Conditional / idempotent; safe to re-run.
-- Safe: YES
-- Destructive: NO

SET @col = (SELECT COUNT(*) FROM information_schema.columns
            WHERE table_schema = DATABASE() AND table_name = 'internet_plans' AND column_name = 'category');
SET @sql = IF(@col = 0,
    'ALTER TABLE internet_plans ADD COLUMN category VARCHAR(20) NOT NULL DEFAULT ''Postpaid'' AFTER monthly_fee',
    'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
