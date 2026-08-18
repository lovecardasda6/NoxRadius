CREATE TABLE IF NOT EXISTS subscriber_documents (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    subscriber_id INT UNSIGNED NOT NULL,
    ticket_id INT UNSIGNED NULL,
    document_type VARCHAR(50) NOT NULL DEFAULT 'image',
    image_data LONGTEXT NOT NULL,
    file_name VARCHAR(255) NOT NULL DEFAULT '',
    mime_type VARCHAR(50) NOT NULL DEFAULT 'image/jpeg',
    created_by INT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_subscriber_documents_subscriber (subscriber_id),
    KEY idx_subscriber_documents_ticket (ticket_id),
    CONSTRAINT fk_sd_subscriber FOREIGN KEY (subscriber_id) REFERENCES subscribers(id) ON DELETE CASCADE,
    CONSTRAINT fk_sd_ticket FOREIGN KEY (ticket_id) REFERENCES tickets(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
