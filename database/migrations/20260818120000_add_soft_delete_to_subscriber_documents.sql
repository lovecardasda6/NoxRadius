ALTER TABLE subscriber_documents
    ADD COLUMN deleted_at DATETIME NULL DEFAULT NULL AFTER created_at,
    ADD COLUMN deleted_by INT UNSIGNED NULL DEFAULT NULL AFTER deleted_at,
    ADD COLUMN deleted_remarks VARCHAR(500) NULL DEFAULT NULL AFTER deleted_by;
