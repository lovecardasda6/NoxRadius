-- Migration: 20260810120000_create_ticket_subscribers
-- Purpose: Track every subscriber affected by a support ticket (e.g. a fiber / LOS
--          outage that hits multiple accounts). One ticket -> many subscribers.
--          Each row also stores the latest post-repair health snapshot taken by a
--          technician ("Check Health"): the observed ONU link state, the last seen
--          timestamp from the OLT poller, and when the snapshot was recorded.
-- Safe: YES
-- Destructive: NO

CREATE TABLE ticket_subscribers (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    ticket_id INT UNSIGNED NOT NULL,
    subscriber_id INT UNSIGNED NOT NULL,
    link_state VARCHAR(24) NULL,
    link_last_seen DATETIME NULL,
    link_checked_at DATETIME NULL,
    checked_by INT UNSIGNED NULL,
    notes VARCHAR(255) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    created_by INT NULL,
    updated_by INT NULL,
    deleted_at DATETIME NULL,
    deleted_by INT NULL,
    deleted_remarks VARCHAR(500) NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_ticket_sub_subscriber (ticket_id, subscriber_id),
    KEY idx_ticket_sub_ticket (ticket_id),
    KEY idx_ticket_sub_subscriber (subscriber_id),
    CONSTRAINT fk_ticket_sub_ticket FOREIGN KEY (ticket_id) REFERENCES tickets(id) ON DELETE CASCADE,
    CONSTRAINT fk_ticket_sub_subscriber FOREIGN KEY (subscriber_id) REFERENCES subscribers(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
