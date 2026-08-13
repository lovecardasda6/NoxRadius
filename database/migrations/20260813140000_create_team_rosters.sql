-- Migration: 20260813140000_create_team_rosters
-- Purpose: Daily team composition for the field leader portal. Unlike
--          team_members (a fixed, long-lived membership), team_rosters records
--          WHO leads and WHO are the members ON A GIVEN DAY, so the composition
--          can change every day. The field leader picks the leader + members
--          for a date from the technician dashboard and the roster is stored here.
-- Safe: YES
-- Destructive: NO

CREATE TABLE IF NOT EXISTS team_rosters (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    roster_date DATE NOT NULL,
    team_id INT UNSIGNED NULL,
    employee_id INT UNSIGNED NOT NULL,
    team_role ENUM('team_leader', 'team_member') NOT NULL,
    created_by INT UNSIGNED NULL,
    updated_by INT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_by INT UNSIGNED NULL,
    deleted_at DATETIME NULL,
    deleted_remarks VARCHAR(255) NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_roster_date_employee (roster_date, employee_id),
    KEY idx_roster_date (roster_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;