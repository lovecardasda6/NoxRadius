-- Migration: 20260803122703_create_internet_plans_and_subscribers
-- Purpose: Create internet_plans (with seed data) and subscribers tables for the CRM Subscribers module
-- Safe: YES
-- Destructive: NO
-- Notes: Includes the record-audit/soft-delete columns per Section 17 of _appendable_guidelines.md.
--        Seed rows for internet_plans are inserted here (runs exactly once via the migrations runner).

CREATE TABLE internet_plans (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    speed VARCHAR(50) NOT NULL DEFAULT '',
    monthly_fee DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    description VARCHAR(255) NOT NULL DEFAULT '',
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_by INT UNSIGNED NULL,
    updated_by INT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_by INT UNSIGNED NULL,
    deleted_at DATETIME NULL,
    deleted_remarks VARCHAR(255) NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_internet_plans_name (name),
    KEY idx_internet_plans_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO internet_plans (name, speed, monthly_fee, description, is_active) VALUES
('Fiber 25', '25 Mbps', 1299.00, '25 Mbps fiber broadband', 1),
('Fiber 50', '50 Mbps', 1699.00, '50 Mbps fiber broadband', 1),
('Fiber 100', '100 Mbps', 2299.00, '100 Mbps fiber broadband', 1),
('Fiber 200', '200 Mbps', 3299.00, '200 Mbps fiber broadband', 1);

CREATE TABLE subscribers (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    first_name VARCHAR(100) NOT NULL,
    middle_name VARCHAR(100) NOT NULL DEFAULT '',
    last_name VARCHAR(100) NOT NULL,
    suffix VARCHAR(20) NOT NULL DEFAULT '',
    gender VARCHAR(20) NULL,
    country VARCHAR(100) NOT NULL DEFAULT 'Philippines',
    email VARCHAR(150) NOT NULL DEFAULT '',
    phone VARCHAR(30) NOT NULL DEFAULT '',
    house_no VARCHAR(50) NOT NULL DEFAULT '',
    street VARCHAR(150) NOT NULL DEFAULT '',
    subdivision VARCHAR(150) NOT NULL DEFAULT '',
    barangay VARCHAR(150) NOT NULL,
    city VARCHAR(150) NOT NULL,
    province VARCHAR(150) NOT NULL,
    date_of_birth DATE NULL,
    place_of_birth VARCHAR(150) NOT NULL DEFAULT '',
    latitude DECIMAL(10,7) NULL,
    longitude DECIMAL(10,7) NULL,
    client_type VARCHAR(50) NOT NULL DEFAULT 'Residential',
    branch_id INT UNSIGNED NULL,
    plan_id INT UNSIGNED NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'pending',
    notes TEXT NULL,
    pppoe_username VARCHAR(64) NOT NULL,
    radius_password VARCHAR(64) NOT NULL,
    simultaneous_use INT NOT NULL DEFAULT 1,
    created_by INT UNSIGNED NULL,
    updated_by INT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_by INT UNSIGNED NULL,
    deleted_at DATETIME NULL,
    deleted_remarks VARCHAR(255) NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_subscribers_pppoe_username (pppoe_username),
    KEY idx_subscribers_name (last_name, first_name),
    KEY idx_subscribers_status (status),
    KEY idx_subscribers_branch (branch_id),
    KEY idx_subscribers_plan (plan_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
