-- Migration: 20260824090000_create_subscriber_portal_tables
-- Purpose: Create tables for the Subscriber self-service Portal:
--          1. subscriber_portal_users     : portal login accounts (email + password) created by subscribers themselves.
--          2. subscriber_portal_accounts  : links a portal user to one or more subscriber records
--                                           via the subscriber Account ID (ACCT-100000+id).
--
-- A portal user signs up, then adds their internet accounts by entering the
-- Account ID; each link row stores which portal user linked it.
--
-- Safe: YES
-- Destructive: NO

CREATE TABLE IF NOT EXISTS subscriber_portal_users (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    email VARCHAR(190) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(150) NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    last_login_at DATETIME NULL,
    created_by INT UNSIGNED NULL,
    updated_by INT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_by INT UNSIGNED NULL,
    deleted_at DATETIME NULL,
    deleted_remarks VARCHAR(255) NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_subscriber_portal_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS subscriber_portal_accounts (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    portal_user_id INT UNSIGNED NOT NULL,
    subscriber_id INT UNSIGNED NOT NULL,
    created_by INT UNSIGNED NULL COMMENT 'Portal user id who linked the account',
    updated_by INT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_by INT UNSIGNED NULL,
    deleted_at DATETIME NULL,
    deleted_remarks VARCHAR(255) NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_subscriber_portal_accounts_pair (portal_user_id, subscriber_id),
    KEY idx_subscriber_portal_accounts_subscriber (subscriber_id),
    CONSTRAINT fk_spa_portal_user FOREIGN KEY (portal_user_id) REFERENCES subscriber_portal_users (id),
    CONSTRAINT fk_spa_subscriber FOREIGN KEY (subscriber_id) REFERENCES subscribers (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
