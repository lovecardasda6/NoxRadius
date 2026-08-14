-- Migration: 20260814160000_create_technician_payments
-- Purpose: Record cash payments collected by field technicians (field leaders)
--          in the field, together with the client's signature (canvas capture,
--          stored as a base64 data URI) and optional proof images.
--
--  1. technician_payments        : one row per collected payment.
--  2. technician_payment_proofs  : multiple optional proof images per payment.
--
-- Lifecycle: a payment is recorded with status 'collected'; the admin
--            acknowledges the cash hand-over ("Payment Received") which flips
--            the rows in scope to 'remitted' and stamps remitted_by/at and the
--            actually turned-over amount (remitted_amount).
-- Safe: YES
-- Destructive: NO

CREATE TABLE IF NOT EXISTS technician_payments (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    subscriber_id INT UNSIGNED NOT NULL,
    plan_id INT UNSIGNED NULL,
    amount DECIMAL(12,2) NOT NULL,
    payment_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    collected_by INT UNSIGNED NOT NULL,
    branch_id INT UNSIGNED NULL,
    signature_data LONGTEXT NULL,
    notes VARCHAR(255) NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'collected',
    remitted_amount DECIMAL(12,2) NULL,
    remitted_by INT UNSIGNED NULL,
    remitted_at DATETIME NULL,
    remittance_ref VARCHAR(100) NULL,
    remittance_note VARCHAR(255) NULL,
    created_by INT UNSIGNED NULL,
    updated_by INT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_by INT UNSIGNED NULL,
    deleted_at DATETIME NULL,
    deleted_remarks VARCHAR(255) NULL,
    PRIMARY KEY (id),
    KEY idx_payments_collector_date (collected_by, payment_date),
    KEY idx_payments_status (status),
    KEY idx_payments_date (payment_date),
    KEY idx_payments_subscriber (subscriber_id),
    CONSTRAINT fk_payments_subscriber FOREIGN KEY (subscriber_id) REFERENCES subscribers (id),
    CONSTRAINT fk_payments_plan FOREIGN KEY (plan_id) REFERENCES internet_plans (id) ON DELETE SET NULL,
    CONSTRAINT fk_payments_collected_by FOREIGN KEY (collected_by) REFERENCES users (id),
    CONSTRAINT fk_payments_branch FOREIGN KEY (branch_id) REFERENCES branches (id) ON DELETE SET NULL,
    CONSTRAINT fk_payments_remitted_by FOREIGN KEY (remitted_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS technician_payment_proofs (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    payment_id INT UNSIGNED NOT NULL,
    image_data LONGTEXT NOT NULL,
    file_name VARCHAR(255) NULL,
    mime_type VARCHAR(60) NULL,
    created_by INT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_payment_proofs_payment (payment_id),
    CONSTRAINT fk_payment_proofs_payment FOREIGN KEY (payment_id)
        REFERENCES technician_payments (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
