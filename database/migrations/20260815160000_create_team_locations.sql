-- Migration: 20260815160000_create_team_locations
-- Purpose: Live GPS positions of the field team, consumed by the ticket-new
--          "Locate Field Leader" map.
--          1. team             : one row per GPS broadcast from a field user's
--                                device (longitude, latitude, user_id). The
--                                latest row per user is that user's current
--                                position. This is telemetry; older broadcasts
--                                are kept so a history can be replayed later.
--          2. team_composition : who belongs to the field team and their role
--                                (leader or member). Only users with position
--                                = 'leader' are shown on the locate map.
--          NOTE: distinct from the pre-existing `teams` (branch teams) and
--          `team_compositions` (employee-based roster) tables.
-- Safe: YES
-- Destructive: NO

CREATE TABLE IF NOT EXISTS team (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NOT NULL,
    longitude DECIMAL(11,7) NOT NULL,
    latitude DECIMAL(10,7) NOT NULL,
    recorded_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_team_user_recorded (user_id, recorded_at),
    CONSTRAINT fk_team_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS team_composition (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NOT NULL,
    position ENUM('leader', 'member') NOT NULL DEFAULT 'member',
    created_by INT UNSIGNED NULL,
    updated_by INT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_by INT UNSIGNED NULL,
    deleted_at DATETIME NULL,
    deleted_remarks VARCHAR(255) NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_team_composition_user (user_id),
    CONSTRAINT fk_team_composition_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
