-- Migration: 20260811170000_add_ppp_profile_id_to_subscribers
-- Purpose: Store the selected PPP profile (from nas_ppp_profiles) for a
--          subscriber when In-Device Secret authentication is used. The profile
--          belongs to the NAS chosen in device_nas_id and is used by the future
--          direct-injection worker to push the PPP secret with the right profile.
-- Safe: YES
-- Destructive: NO

SET @ppp_profile_id = (SELECT COUNT(*) FROM information_schema.columns
                       WHERE table_schema = DATABASE() AND table_name = 'subscribers' AND column_name = 'ppp_profile_id');
SET @sql = IF(@ppp_profile_id = 0, '
    ALTER TABLE subscribers
        ADD COLUMN ppp_profile_id INT UNSIGNED NULL AFTER device_nas_id',
    'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
