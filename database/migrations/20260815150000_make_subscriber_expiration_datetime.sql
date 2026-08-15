-- Migration: 20260815150000_make_subscriber_expiration_datetime
-- Purpose: Let the subscriber expiration carry a time-of-day. Previously the
--          column was date-only; prepaid subscriptions now record datetimes
--          (e.g. expiration moved to 2026-08-18 14:30:00) and the profile
--          shows the full date + time. Idempotent.
-- Safe: YES
-- Destructive: NO

SET @col = (SELECT COUNT(*) FROM information_schema.columns
            WHERE table_schema = DATABASE() AND table_name = 'subscribers'
              AND column_name = 'expiration_date' AND DATA_TYPE = 'date');
SET @sql = IF(@col = 1,
    'ALTER TABLE subscribers MODIFY COLUMN expiration_date DATETIME NULL DEFAULT NULL',
    'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
