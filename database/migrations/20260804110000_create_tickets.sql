-- Migration: 20260804110000_create_tickets
-- Purpose: Support tickets linked to subscribers — tracks subject, status, priority, category, assignment, and resolution.
-- Safe: YES
-- Destructive: NO

CREATE TABLE tickets (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    subscriber_id INT UNSIGNED NULL,
    subject VARCHAR(255) NOT NULL DEFAULT '',
    description TEXT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'open',
    priority VARCHAR(20) NOT NULL DEFAULT 'medium',
    category VARCHAR(50) NOT NULL DEFAULT '',
    assigned_to INT UNSIGNED NULL,
    resolved_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    created_by INT NULL,
    updated_by INT NULL,
    deleted_at DATETIME NULL,
    deleted_by INT NULL,
    deleted_remarks VARCHAR(500) NULL,
    PRIMARY KEY (id),
    KEY idx_tickets_subscriber (subscriber_id),
    KEY idx_tickets_status (status),
    KEY idx_tickets_priority (priority),
    KEY idx_tickets_deleted (deleted_at),
    CONSTRAINT fk_tickets_subscriber FOREIGN KEY (subscriber_id) REFERENCES subscribers(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
