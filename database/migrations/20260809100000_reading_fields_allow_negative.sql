-- Migration: 20260809100000_reading_fields_allow_negative
-- Purpose: Optical fiber readings (In-Reading, Out-Reading, Port Reading) are
--          dBm values that may be negative. DECIMAL columns already accept
--          negatives, but port_reading was created as INT UNSIGNED; convert it
--          to a signed INT so negative dBm values can be stored.
-- Safe: YES
-- Destructive: NO

SET @port_reading_unsigned = (SELECT COUNT(*) FROM information_schema.columns
                              WHERE table_schema = DATABASE() AND table_name = 'nodes' AND column_name = 'port_reading'
                                AND (column_type LIKE 'int unsigned' OR column_type LIKE 'int(%) unsigned'));
SET @sql = IF(@port_reading_unsigned > 0, '
    ALTER TABLE nodes
        MODIFY COLUMN port_reading INT NULL',
    'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
