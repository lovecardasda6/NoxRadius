-- Migration: 20260809070000_add_reading_fields_to_nodes
-- Purpose: Support the Nodes form's optional reading fields when adding/creating
--          a node: In-Reading, Out-Reading (meter-style decimal readings) and
--          Port Reading (integer). All are optional / nullable.
-- Safe: YES
-- Destructive: NO

SET @in_reading = (SELECT COUNT(*) FROM information_schema.columns
                   WHERE table_schema = DATABASE() AND table_name = 'nodes' AND column_name = 'in_reading');
SET @sql = IF(@in_reading = 0, '
    ALTER TABLE nodes
        ADD COLUMN in_reading DECIMAL(12, 2) NULL AFTER ports',
    'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @out_reading = (SELECT COUNT(*) FROM information_schema.columns
                    WHERE table_schema = DATABASE() AND table_name = 'nodes' AND column_name = 'out_reading');
SET @sql = IF(@out_reading = 0, '
    ALTER TABLE nodes
        ADD COLUMN out_reading DECIMAL(12, 2) NULL AFTER in_reading',
    'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @port_reading = (SELECT COUNT(*) FROM information_schema.columns
                     WHERE table_schema = DATABASE() AND table_name = 'nodes' AND column_name = 'port_reading');
SET @sql = IF(@port_reading = 0, '
    ALTER TABLE nodes
        ADD COLUMN port_reading INT UNSIGNED NULL AFTER out_reading',
    'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
