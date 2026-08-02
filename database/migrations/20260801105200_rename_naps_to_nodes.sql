-- Migration: 20260801105200_rename_naps_to_nodes
-- Purpose: Revert rename_nodes_to_naps (restore nodes table name)
-- Safe: YES
-- Destructive: NO (data preserved; table renamed back)
-- Note: idempotent; uses information_schema guards so it can be re-run safely.

SET @old_table = (SELECT COUNT(*) FROM information_schema.tables
                  WHERE table_schema = DATABASE() AND table_name = 'naps');
SET @sql = IF(@old_table > 0, 'ALTER TABLE naps RENAME TO nodes', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @old_idx = (SELECT COUNT(*) FROM information_schema.statistics
                WHERE table_schema = DATABASE() AND table_name = 'nodes' AND index_name = 'idx_naps_parent');
SET @sql = IF(@old_idx > 0, 'ALTER TABLE nodes RENAME INDEX idx_naps_parent TO idx_nodes_parent', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @old_fk = (SELECT COUNT(*) FROM information_schema.table_constraints
               WHERE constraint_schema = DATABASE() AND table_name = 'nodes' AND constraint_name = 'fk_naps_parent');
SET @sql = IF(@old_fk > 0,
    'ALTER TABLE nodes DROP FOREIGN KEY fk_naps_parent, ADD CONSTRAINT fk_nodes_parent FOREIGN KEY (parent_id) REFERENCES nodes(id) ON DELETE SET NULL',
    'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
