-- Migration: 20260821150000_truncate_transactions_tables
-- Purpose: Clear all data from unified transactions tables
-- Safe: YES (data only, schema preserved)
-- Destructive: YES (data loss)

SET FOREIGN_KEY_CHECKS = 0;

TRUNCATE TABLE `transaction_proof`;
TRUNCATE TABLE `transaction_mode_information`;
TRUNCATE TABLE `transactions`;

SET FOREIGN_KEY_CHECKS = 1;
