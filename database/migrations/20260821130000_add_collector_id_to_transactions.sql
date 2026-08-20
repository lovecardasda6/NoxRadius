-- Migration: 20260821130000_add_collector_id_to_transactions
-- Purpose: Add collector_id to track which user (technician) created a
--          transaction, separate from the created_by JSON field that stores
--          team composition data.
--
-- Safe: YES (ALTER TABLE ADD COLUMN with nullable default)

ALTER TABLE transactions
    ADD COLUMN collector_id INT UNSIGNED NULL AFTER created_by,
    ADD KEY idx_tx_collector (collector_id),
    ADD CONSTRAINT fk_tx_collector FOREIGN KEY (collector_id)
        REFERENCES users (id) ON DELETE SET NULL;
