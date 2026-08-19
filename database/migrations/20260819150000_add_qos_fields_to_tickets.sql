-- QoS: add close/rating fields to tickets
ALTER TABLE tickets
    ADD COLUMN technician_rating TINYINT UNSIGNED NULL AFTER resolved_at,
    ADD COLUMN close_notes TEXT NULL AFTER technician_rating,
    ADD COLUMN closed_at TIMESTAMP NULL AFTER close_notes,
    ADD COLUMN closed_by INT UNSIGNED NULL AFTER closed_at;

-- QoS images table
CREATE TABLE IF NOT EXISTS ticket_qos_images (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ticket_id INT UNSIGNED NOT NULL,
    image_data MEDIUMBLOB NOT NULL,
    file_name VARCHAR(255) NOT NULL DEFAULT '',
    mime_type VARCHAR(100) NOT NULL DEFAULT 'image/jpeg',
    created_by INT UNSIGNED NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL DEFAULT NULL,
    INDEX idx_ticket (ticket_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
