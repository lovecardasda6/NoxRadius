-- Migration: 20260818100000_create_ticket_images
-- Purpose: Store images uploaded when completing a ticket (base64, same pattern as technician_payment_proofs)
-- Safe: YES
-- Destructive: NO

CREATE TABLE ticket_images (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    ticket_id INT UNSIGNED NOT NULL,
    image_data LONGTEXT NOT NULL,
    file_name VARCHAR(255) NOT NULL DEFAULT '',
    mime_type VARCHAR(50) NOT NULL DEFAULT 'image/jpeg',
    created_by INT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_ticket_images_ticket (ticket_id),
    CONSTRAINT fk_ticket_images_ticket FOREIGN KEY (ticket_id) REFERENCES tickets(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
