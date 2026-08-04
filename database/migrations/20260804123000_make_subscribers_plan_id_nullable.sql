-- Migration: 20260804123000_make_subscribers_plan_id_nullable
-- Purpose: Allow creating a subscriber without assigning an internet plan.
--          Plan assignment now happens on the subscriber profile (Network tab),
--          so plan_id must be nullable.
-- Safe: YES
-- Destructive: NO (only relaxes a NOT NULL constraint)

SET @col = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'subscribers' AND column_name = 'plan_id');
SET @sql = IF(@col > 0, 'ALTER TABLE subscribers MODIFY plan_id INT UNSIGNED NULL DEFAULT NULL', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
