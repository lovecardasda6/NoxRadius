-- Migration: 20260814150000_create_technicians_tracking
-- Purpose: Daily field-team composition + GPS tracking for the technician
--          (field leader) portal, and ticket-to-team assignment.
--
-- 1. technicians          : one row per employee assigned for a work date by
--                           a logged-in field leader (by_user_id). team_role
--                           is 'leader' or 'member'. gps_coordinate stores the
--                           initial fix as "latitude,longitude".
-- 2. technician_locations : periodic GPS broadcasts (every ~3 minutes) made
--                           from the team's device.
-- 3. tickets.team_id      : lets dispatchers assign a ticket to a team that is
--                           assigned to the ticket's branch.
-- Safe: YES
-- Destructive: NO

CREATE TABLE IF NOT EXISTS technicians (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    employee_id INT UNSIGNED NULL,
    gps_coordinate VARCHAR(64) NULL,
    team_role VARCHAR(10) NOT NULL DEFAULT 'member',
    by_user_id INT UNSIGNED NOT NULL,
    work_date DATE NOT NULL,
    created_by INT UNSIGNED NULL,
    updated_by INT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_by INT UNSIGNED NULL,
    deleted_at DATETIME NULL,
    deleted_remarks VARCHAR(255) NULL,
    PRIMARY KEY (id),
    KEY idx_technicians_by_user_date (by_user_id, work_date),
    KEY idx_technicians_employee (employee_id),
    KEY idx_technicians_role (team_role),
    CONSTRAINT fk_technicians_employee FOREIGN KEY (employee_id) REFERENCES employees (id) ON DELETE SET NULL,
    CONSTRAINT fk_technicians_by_user FOREIGN KEY (by_user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS technician_locations (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    technician_id INT UNSIGNED NULL,
    employee_id INT UNSIGNED NULL,
    team_role VARCHAR(10) NULL,
    latitude DECIMAL(10,7) NOT NULL,
    longitude DECIMAL(11,7) NOT NULL,
    by_user_id INT UNSIGNED NOT NULL,
    recorded_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_tech_locations_by_user (by_user_id, recorded_at),
    KEY idx_tech_locations_employee (employee_id),
    CONSTRAINT fk_tech_locations_employee FOREIGN KEY (employee_id) REFERENCES employees (id) ON DELETE SET NULL,
    CONSTRAINT fk_tech_locations_by_user FOREIGN KEY (by_user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @col = (SELECT COUNT(*) FROM information_schema.columns
            WHERE table_schema = DATABASE() AND table_name = 'tickets' AND column_name = 'team_id');
SET @sql = IF(@col = 0,
    'ALTER TABLE tickets
        ADD COLUMN team_id INT UNSIGNED NULL AFTER assigned_to,
        ADD KEY idx_tickets_team (team_id),
        ADD CONSTRAINT fk_tickets_team FOREIGN KEY (team_id) REFERENCES teams (id) ON DELETE SET NULL',
    'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
