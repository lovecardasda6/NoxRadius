-- Migration: 20260821170000_create_retention_interactions
-- Purpose: Create retention_interactions table for the Finance Retention Pipeline module.
--          Logs admin call/email/text touchpoints with suspended subscribers so the
--          number of contacts per subscriber can be counted and reviewed.
-- Safe: YES
-- Destructive: NO
-- Notes: Includes the record-audit/soft-delete columns per Section 17 of _appendable_guidelines.md.

CREATE TABLE retention_interactions (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    subscriber_id INT UNSIGNED NOT NULL,
    interaction_type VARCHAR(20) NOT NULL DEFAULT 'call',
    contact_value VARCHAR(150) NOT NULL DEFAULT '',
    outcome VARCHAR(30) NOT NULL DEFAULT 'contacted',
    notes TEXT NULL,
    created_by INT UNSIGNED NULL,
    updated_by INT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_by INT UNSIGNED NULL,
    deleted_at DATETIME NULL,
    deleted_remarks VARCHAR(255) NULL,
    PRIMARY KEY (id),
    KEY idx_retention_interactions_subscriber (subscriber_id),
    KEY idx_retention_interactions_created (created_at),
    CONSTRAINT fk_ri_subscriber FOREIGN KEY (subscriber_id) REFERENCES subscribers (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
