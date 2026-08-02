-- Migration: 20260801104711_rename_nodes_to_naps
-- Purpose: Rename nodes table to naps (user-facing NAP terminology)
-- Safe: YES
-- Destructive: NO (data preserved; table renamed)
-- Note: idempotent; uses information_schema guards so it can be re-run safely.

SET @old_table = (SELECT COUNT(*) FROM information_schema.tables
                  WHERE table_schema = DATABASE() AND table_name = 'nodes');
SET @sql = IF(@old_table > 0, 'ALTER TABLE nodes RENAME TO naps', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @old_idx = (SELECT COUNT(*) FROM information_schema.statistics
                WHERE table_schema = DATABASE() AND table_name = 'naps' AND index_name = 'idx_nodes_parent');
SET @sql = IF(@old_idx > 0, 'ALTER TABLE naps RENAME INDEX idx_nodes_parent TO idx_naps_parent', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @old_fk = (SELECT COUNT(*) FROM information_schema.table_constraints
               WHERE constraint_schema = DATABASE() AND table_name = 'naps' AND constraint_name = 'fk_nodes_parent');
SET @sql = IF(@old_fk > 0,
    'ALTER TABLE naps DROP FOREIGN KEY fk_nodes_parent, ADD CONSTRAINT fk_naps_parent FOREIGN KEY (parent_id) REFERENCES naps(id) ON DELETE SET NULL',
    'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
