ALTER TABLE tickets
    ADD COLUMN location_longitude DECIMAL(10,7) NULL AFTER address,
    ADD COLUMN location_latitude DECIMAL(10,7) NULL AFTER location_longitude;
