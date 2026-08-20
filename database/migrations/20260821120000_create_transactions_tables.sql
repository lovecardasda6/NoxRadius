-- Migration: 20260821120000_create_transactions_tables
-- Purpose: Merge all payment transactions (technician_payments + office_payments)
--          into a single unified `transactions` table, with child tables for
--          mode information and proof images.
--
--  1. transactions                  : one row per payment (office or technician).
--  2. transaction_mode_information  : payment mode details (reference, provider, cardholder).
--  3. transaction_proof             : optional proof images attached to a transaction.
--
-- Lifecycle:
--   - Technician: source='technician', is_remitted=0. After shift handover,
--     admin acknowledges and sets is_remitted=1.
--   - Office: source='office', is_remitted=0 (no remittance step needed).
--
-- The `created_by` column stores a JSON array of technician team compositions
-- when source='technician' (e.g. [{"name":"First Last","position":"team_leader"}]),
-- or NULL for office payments.
--
-- Data is migrated from technician_payments and office_payments, old tables are
-- dropped, and the team composition extension table is also dropped.
--
-- Safe: YES (creates new tables, migrates data, then drops old)
-- Destructive: YES (drops old tables after migration)

-- ─────────────────────────────────────────────────────────────────────
-- 1. Create the new unified transactions table
-- ─────────────────────────────────────────────────────────────────────

CREATE TABLE IF NOT EXISTS transactions (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    subscriber_id INT UNSIGNED NOT NULL,
    plan_id INT UNSIGNED NULL,
    amount DECIMAL(12,2) NOT NULL,
    date_time DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    status VARCHAR(20) NOT NULL DEFAULT 'paid' COMMENT 'paid, cancelled',
    period_from DATE NULL,
    period_to DATE NULL,
    source VARCHAR(20) NOT NULL COMMENT 'office, technician',
    created_by JSON NULL COMMENT 'Team composition JSON when source=technician',
    deleted_by INT UNSIGNED NULL,
    updated_by INT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at DATETIME NULL,
    deleted_remarks VARCHAR(255) NULL,
    payment_mode VARCHAR(20) NOT NULL DEFAULT 'cash' COMMENT 'cash, ecash, card, other',
    notes VARCHAR(255) NULL,
    is_remitted TINYINT(1) NOT NULL DEFAULT 0,
    signature_data LONGTEXT NULL,
    PRIMARY KEY (id),
    KEY idx_tx_subscriber (subscriber_id),
    KEY idx_tx_date (date_time),
    KEY idx_tx_status (status),
    KEY idx_tx_source (source),
    KEY idx_tx_remitted (is_remitted),
    KEY idx_tx_collector_date (date_time, source),
    CONSTRAINT fk_tx_subscriber FOREIGN KEY (subscriber_id) REFERENCES subscribers (id),
    CONSTRAINT fk_tx_plan FOREIGN KEY (plan_id) REFERENCES internet_plans (id) ON DELETE SET NULL,
    CONSTRAINT fk_tx_deleted_by FOREIGN KEY (deleted_by) REFERENCES users (id) ON DELETE SET NULL,
    CONSTRAINT fk_tx_updated_by FOREIGN KEY (updated_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─────────────────────────────────────────────────────────────────────
-- 2. Create the transaction mode information table
-- ─────────────────────────────────────────────────────────────────────

CREATE TABLE IF NOT EXISTS transaction_mode_information (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    transaction_id INT UNSIGNED NOT NULL,
    payment_reference VARCHAR(100) NULL,
    provider VARCHAR(100) NULL,
    cardholder_name VARCHAR(100) NULL,
    PRIMARY KEY (id),
    KEY idx_tmi_transaction (transaction_id),
    CONSTRAINT fk_tmi_transaction FOREIGN KEY (transaction_id)
        REFERENCES transactions (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─────────────────────────────────────────────────────────────────────
-- 3. Create the transaction proof table
-- ─────────────────────────────────────────────────────────────────────

CREATE TABLE IF NOT EXISTS transaction_proof (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    transaction_id INT UNSIGNED NOT NULL,
    image LONGTEXT NOT NULL,
    PRIMARY KEY (id),
    KEY idx_tp_transaction (transaction_id),
    CONSTRAINT fk_tp_transaction FOREIGN KEY (transaction_id)
        REFERENCES transactions (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─────────────────────────────────────────────────────────────────────
-- 4. Migrate data from office_payments into transactions
-- ─────────────────────────────────────────────────────────────────────

INSERT INTO transactions (
    subscriber_id, plan_id, amount, date_time, status, source,
    created_by, deleted_by, updated_by, created_at, updated_at,
    deleted_at, deleted_remarks, payment_mode, notes, is_remitted,
    signature_data
)
SELECT
    o.subscriber_id,
    o.plan_id,
    o.amount,
    o.payment_date,
    'paid',
    'office',
    NULL,
    o.deleted_by,
    o.updated_by,
    o.created_at,
    o.updated_at,
    o.deleted_at,
    o.deleted_remarks,
    o.payment_mode,
    o.notes,
    0,
    NULL
FROM office_payments o;

-- Migrate office payment mode information
INSERT INTO transaction_mode_information (transaction_id, payment_reference, provider, cardholder_name)
SELECT
    t.id,
    o.payment_reference,
    o.provider_name,
    o.card_holder
FROM office_payments o
INNER JOIN transactions t
    ON t.subscriber_id = o.subscriber_id
    AND t.amount = o.amount
    AND t.date_time = o.payment_date
    AND t.source = 'office'
    AND t.created_at = o.created_at
WHERE o.payment_reference IS NOT NULL
   OR o.provider_name IS NOT NULL
   OR o.card_holder IS NOT NULL;

-- ─────────────────────────────────────────────────────────────────────
-- 5. Migrate data from technician_payments into transactions
--    created_by stores team composition as JSON array of objects:
--    [{"name":"First Last","position":"team_leader"}, ...]
-- ─────────────────────────────────────────────────────────────────────

INSERT INTO transactions (
    subscriber_id, plan_id, amount, date_time, status, source,
    created_by, deleted_by, updated_by, created_at, updated_at,
    deleted_at, deleted_remarks, payment_mode, notes, is_remitted,
    signature_data
)
SELECT
    tp.subscriber_id,
    tp.plan_id,
    tp.amount,
    tp.payment_date,
    'paid',
    'technician',
    NULL,
    tp.deleted_by,
    tp.updated_by,
    tp.created_at,
    tp.updated_at,
    tp.deleted_at,
    tp.deleted_remarks,
    'cash',
    tp.notes,
    CASE WHEN tp.status = 'remitted' THEN 1 ELSE 0 END,
    tp.signature_data
FROM technician_payments tp;

-- Now build and set the created_by JSON from team_leader_id + team_member_ids
UPDATE transactions t
INNER JOIN technician_payments tp
    ON tp.subscriber_id = t.subscriber_id
    AND tp.amount = t.amount
    AND tp.payment_date = t.date_time
    AND t.source = 'technician'
    AND t.created_at = tp.created_at
SET t.created_by = (
    SELECT IF(
        JSON_LENGTH(team_list) > 0,
        team_list,
        NULL
    )
    FROM (
        SELECT JSON_ARRAYAGG(
            JSON_OBJECT('name', CONCAT(e.first_name, ' ', e.last_name), 'position', tc.team_role)
        ) AS team_list
        FROM team_compositions tc
        INNER JOIN employees e ON e.id = tc.employee_id AND e.deleted_at IS NULL
        WHERE tc.deleted_at IS NULL
          AND tc.employee_id IN (
              SELECT tp2.team_leader_id FROM technician_payments tp2 WHERE tp2.id = tp.id AND tp2.team_leader_id IS NOT NULL
              UNION
              SELECT CAST(j.val AS UNSIGNED)
              FROM technician_payments tp3,
                   JSON_TABLE(
                       COALESCE(tp3.team_member_ids, '[]'),
                       '$[*]' COLUMNS (val VARCHAR(20) PATH '$')
                   ) j
              WHERE tp3.id = tp.id
          )
    ) sub
)
WHERE tp.team_leader_id IS NOT NULL
   OR (tp.team_member_ids IS NOT NULL AND tp.team_member_ids != '[]');

-- Migrate technician payment proofs into transaction_proof
INSERT INTO transaction_proof (transaction_id, image)
SELECT
    t.id,
    pp.image_data
FROM technician_payment_proofs pp
INNER JOIN technician_payments tp ON tp.id = pp.payment_id
INNER JOIN transactions t
    ON t.subscriber_id = tp.subscriber_id
    AND t.amount = tp.amount
    AND t.date_time = tp.payment_date
    AND t.source = 'technician'
    AND t.created_at = tp.created_at;

-- ─────────────────────────────────────────────────────────────────────
-- 6. Drop old tables (safe now that data is migrated)
-- ─────────────────────────────────────────────────────────────────────

DROP TABLE IF EXISTS technician_payment_proofs;
DROP TABLE IF EXISTS technician_payments;
DROP TABLE IF EXISTS office_payments;
