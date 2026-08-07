-- Migration: 20260808120000_create_subscriber_reply
-- Purpose: Create subscriber_reply table (one-to-many subscriber-specific RADIUS reply attributes)
-- Safe: YES
-- Destructive: NO
-- Notes: Rows override the same-named attribute from the subscriber's internet plan when synced to radreply.

CREATE TABLE subscriber_reply (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    subscriber_id INT UNSIGNED NOT NULL,
    attribute_name VARCHAR(100) NOT NULL,
    op VARCHAR(5) NOT NULL DEFAULT '=',
    value VARCHAR(255) NOT NULL,
    created_by INT UNSIGNED NULL,
    updated_by INT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_by INT UNSIGNED NULL,
    deleted_at DATETIME NULL,
    deleted_remarks VARCHAR(255) NULL,
    PRIMARY KEY (id),
    KEY idx_subscriber_reply_subscriber (subscriber_id),
    CONSTRAINT fk_subscriber_reply_subscriber FOREIGN KEY (subscriber_id) REFERENCES subscribers (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
