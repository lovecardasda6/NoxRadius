-- Migration: 20260803155453_create_subscriber_onu
-- Purpose: Map a subscriber to an OLT PON port / ONU index and optional ONT serial so OLT
--          dying-gasp / LOS alarms can be attributed to the right subscriber.
-- Safe: YES
-- Destructive: NO

CREATE TABLE subscriber_onu (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    subscriber_id INT UNSIGNED NOT NULL,
    olt_id INT UNSIGNED NULL,
    pon_port INT UNSIGNED NULL,
    onu_index INT UNSIGNED NULL,
    ont_serial VARCHAR(32) NULL,
    note TEXT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    created_by INT NULL,
    updated_by INT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_sub_onu_subscriber (subscriber_id),
    KEY idx_sub_onu_olt (olt_id, pon_port, onu_index),
    CONSTRAINT fk_sub_onu_sub FOREIGN KEY (subscriber_id) REFERENCES subscribers(id) ON DELETE CASCADE,
    CONSTRAINT fk_sub_onu_olt FOREIGN KEY (olt_id) REFERENCES olt_devices(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
