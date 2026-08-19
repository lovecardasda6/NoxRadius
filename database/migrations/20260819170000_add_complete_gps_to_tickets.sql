-- GPS coordinates captured at ticket completion
ALTER TABLE tickets
    ADD COLUMN complete_latitude DECIMAL(10, 7) NULL AFTER team_composition,
    ADD COLUMN complete_longitude DECIMAL(10, 7) NULL AFTER complete_latitude;
