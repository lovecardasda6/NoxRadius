-- Migration: 20260821160000_add_or_number_fields
-- Purpose: Add Official Receipt (OR) number to transactions and OR config to company_info
-- Safe: YES (additive, nullable columns)
-- Destructive: NO

-- OR number stored on each transaction (e.g. "OR-1001")
ALTER TABLE `transactions`
    ADD COLUMN `or_number` VARCHAR(30) NULL DEFAULT NULL AFTER `is_remitted`;

-- OR configuration on the singleton company_info row
ALTER TABLE `company_info`
    ADD COLUMN `or_enabled` TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'When true, new transactions get an auto-generated OR number' AFTER `company_logo`,
    ADD COLUMN `or_prefix` VARCHAR(20) NOT NULL DEFAULT 'OR' COMMENT 'Prefix before the OR number, e.g. OR, ORA, ORB' AFTER `or_enabled`,
    ADD COLUMN `or_from` INT UNSIGNED NOT NULL DEFAULT 1000 COMMENT 'Starting OR number' AFTER `or_prefix`,
    ADD COLUMN `or_to` INT UNSIGNED NOT NULL DEFAULT 9999 COMMENT 'Ending OR number (max allowed)' AFTER `or_from`,
    ADD COLUMN `or_current` INT UNSIGNED NOT NULL DEFAULT 1000 COMMENT 'Next OR number to assign' AFTER `or_to`;
