-- Migration: 20260813150000_create_team_compositions
-- Purpose: Persistent team composition for the technician (field leader) portal.
--          Unlike team_rosters (which recorded WHO leads/members ON A GIVEN DAY,
--          since teams changed daily), a team's composition is now considered
--          stable and NOT tied to a date. team_compositions holds the current
--          composition: exactly one team_leader row (optional) plus zero or more
--          team_member rows (optional). Empty composition is allowed (no one on
--          duty). The unique key is per employee, so an employee cannot hold two
--          roster rows at once.
-- Safe: YES
-- Destructive: NO

CREATE TABLE IF NOT EXISTS team_compositions (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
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
    UNIQUE KEY uq_team_compositions_employee (employee_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;