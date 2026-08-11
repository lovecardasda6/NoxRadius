-- Migration: 20260811130000_add_login_credentials_to_nas
-- Purpose: Add optional direct-device login credentials to the nas table so the
--          system can later inject PPP secrets straight into MikroTik devices
--          (via SNMP / SSH / Telnet / API) instead of relying solely on RADIUS.
--          All columns are nullable; login_username and login_password are
--          free-text while login_protocol is constrained by the application to
--          one of: snmp, ssh, telnet, api.
-- Safe: YES
-- Destructive: NO

SET @login_protocol = (SELECT COUNT(*) FROM information_schema.columns
                       WHERE table_schema = DATABASE() AND table_name = 'nas' AND column_name = 'login_protocol');
SET @sql = IF(@login_protocol = 0, '
    ALTER TABLE nas
        ADD COLUMN login_protocol VARCHAR(20) NULL AFTER community',
    'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @login_username = (SELECT COUNT(*) FROM information_schema.columns
                       WHERE table_schema = DATABASE() AND table_name = 'nas' AND column_name = 'login_username');
SET @sql = IF(@login_username = 0, '
    ALTER TABLE nas
        ADD COLUMN login_username VARCHAR(128) NULL AFTER login_protocol',
    'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @login_password = (SELECT COUNT(*) FROM information_schema.columns
                       WHERE table_schema = DATABASE() AND table_name = 'nas' AND column_name = 'login_password');
SET @sql = IF(@login_password = 0, '
    ALTER TABLE nas
        ADD COLUMN login_password VARCHAR(255) NULL AFTER login_username',
    'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
