-- Migration: 20260815120000_create_office_payments
-- Purpose: Record walk-in payments taken at the office counter (client pays
--          in person), including the payment mode (on-cash, e-cash, card
--          payment, other) and the fields needed for e-cash / card transfers.
--
--  1. office_payments : one row per counter payment.
--
-- Lifecycle: a counter payment is 'confirmed' immediately (the money is
--            received at the office). Unlike technician-collected cash there
--            is no remittance step.
-- Safe: YES
-- Destructive: NO

CREATE TABLE IF NOT EXISTS office_payments (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    subscriber_id INT UNSIGNED NOT NULL,
    plan_id INT UNSIGNED NULL,
    amount DECIMAL(12,2) NOT NULL,
    payment_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    payment_mode VARCHAR(20) NOT NULL DEFAULT 'cash',
    payment_reference VARCHAR(100) NULL,
    provider_name VARCHAR(100) NULL,
    card_holder VARCHAR(100) NULL,
    notes VARCHAR(255) NULL,
    received_by INT UNSIGNED NOT NULL,
    branch_id INT UNSIGNED NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'confirmed',
    created_by INT UNSIGNED NULL,
    updated_by INT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_by INT UNSIGNED NULL,
    deleted_at DATETIME NULL,
    deleted_remarks VARCHAR(255) NULL,
    PRIMARY KEY (id),
    KEY idx_office_payments_date (payment_date),
    KEY idx_office_payments_mode (payment_mode),
    KEY idx_office_payments_subscriber (subscriber_id),
    CONSTRAINT fk_office_payments_subscriber FOREIGN KEY (subscriber_id) REFERENCES subscribers (id),
    CONSTRAINT fk_office_payments_plan FOREIGN KEY (plan_id) REFERENCES internet_plans (id) ON DELETE SET NULL,
    CONSTRAINT fk_office_payments_received_by FOREIGN KEY (received_by) REFERENCES users (id),
    CONSTRAINT fk_office_payments_branch FOREIGN KEY (branch_id) REFERENCES branches (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
