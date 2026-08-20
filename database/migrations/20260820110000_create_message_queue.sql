-- Migration: 20260820110000_create_message_queue.sql
-- Purpose: Create message_queue table for async email/SMS delivery

CREATE TABLE IF NOT EXISTS message_queue (
    id            BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    type          ENUM('email', 'sms') NOT NULL,
    recipient     VARCHAR(255) NOT NULL,
    subject       VARCHAR(255) DEFAULT NULL,
    body          TEXT NOT NULL,
    status        ENUM('pending', 'sent', 'failed', 'cancelled') NOT NULL DEFAULT 'pending',
    priority      TINYINT UNSIGNED NOT NULL DEFAULT 10,
    max_retries   TINYINT UNSIGNED NOT NULL DEFAULT 3,
    retry_count   TINYINT UNSIGNED NOT NULL DEFAULT 0,
    next_retry_at DATETIME DEFAULT NULL,
    last_error    TEXT DEFAULT NULL,
    sent_at       DATETIME DEFAULT NULL,
    created_by    INT UNSIGNED DEFAULT NULL,
    created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at    DATETIME DEFAULT NULL,

    INDEX idx_mq_status_type (status, type),
    INDEX idx_mq_pending (status, next_retry_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
