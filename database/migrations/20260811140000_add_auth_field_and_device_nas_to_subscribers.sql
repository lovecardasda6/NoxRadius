-- Migration: 20260811140000_add_auth_field_and_device_nas_to_subscribers
-- Purpose: Add an "Authentication Field" selector to subscribers used only when
--          Authentication Type is PPPoE. The field chooses between authenticating
--          via the RADIUS server (default) or injecting the PPP secret directly
--          into a NAS device (In-Device Secret). When In-Device Secret is chosen,
--          device_nas_id stores the selected NAS from the nas table so the future
--          direct-injection worker knows which device to connect to.
-- Safe: YES
-- Destructive: NO

SET @auth_field = (SELECT COUNT(*) FROM information_schema.columns
                   WHERE table_schema = DATABASE() AND table_name = 'subscribers' AND column_name = 'auth_field');
SET @sql = IF(@auth_field = 0, '
    ALTER TABLE subscribers
        ADD COLUMN auth_field VARCHAR(20) NOT NULL DEFAULT ''radius'' AFTER auth_type',
    'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @device_nas_id = (SELECT COUNT(*) FROM information_schema.columns
                      WHERE table_schema = DATABASE() AND table_name = 'subscribers' AND column_name = 'device_nas_id');
SET @sql = IF(@device_nas_id = 0, '
    ALTER TABLE subscribers
        ADD COLUMN device_nas_id INT UNSIGNED NULL AFTER auth_field',
    'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
