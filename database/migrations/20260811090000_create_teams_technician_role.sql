-- Migration: 20260811090000_create_teams_technician_role
-- Purpose: Model field-technician teams and introduce the "technician" role.
--          - teams: one team per branch.
--          - team_members: links a technician employee to a team, each holding a
--            team_role of team_leader (exactly one per team, enforced in app code)
--            or team_member (one or more).
--          - "technician" role: carries the same capabilities as the technician
--            (staff) role — tickets.view + tickets.process, no create/manage.
--          Seeds a Main Office team with one team leader and one team member.
-- Safe: YES
-- Destructive: NO

CREATE TABLE teams (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    branch_id INT UNSIGNED NULL,
    name VARCHAR(100) NOT NULL DEFAULT '',
    description VARCHAR(255) NOT NULL DEFAULT '',
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_by INT UNSIGNED NULL,
    updated_by INT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_by INT UNSIGNED NULL,
    deleted_at DATETIME NULL,
    deleted_remarks VARCHAR(255) NULL,
    PRIMARY KEY (id),
    KEY idx_teams_branch (branch_id),
    CONSTRAINT fk_teams_branch FOREIGN KEY (branch_id) REFERENCES branches (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE team_members (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    team_id INT UNSIGNED NOT NULL,
    employee_id INT UNSIGNED NOT NULL,
    team_role ENUM('team_leader', 'team_member') NOT NULL DEFAULT 'team_member',
    created_by INT UNSIGNED NULL,
    updated_by INT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_by INT UNSIGNED NULL,
    deleted_at DATETIME NULL,
    deleted_remarks VARCHAR(255) NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_team_members_team_employee (team_id, employee_id),
    KEY idx_team_members_employee (employee_id),
    CONSTRAINT fk_team_members_team FOREIGN KEY (team_id) REFERENCES teams (id) ON DELETE CASCADE,
    CONSTRAINT fk_team_members_employee FOREIGN KEY (employee_id) REFERENCES employees (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create the technician role if it does not exist (mirrors the field_leader pattern).
SET @roleId = (SELECT id FROM roles WHERE name = 'technician' AND deleted_at IS NULL LIMIT 1);
SET @sql = IF(@roleId IS NULL, '
    INSERT INTO roles (name, description, is_system, is_active, created_at, updated_at)
    VALUES (''technician'', ''Technician — executes assigned tickets'', 1, 1, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)',
    'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- The technician role carries the same permissions as the technician (staff) role.
SET @roleId = (SELECT id FROM roles WHERE name = 'technician' AND deleted_at IS NULL LIMIT 1);
SET @staffId = (SELECT id FROM roles WHERE name = 'staff' AND deleted_at IS NULL LIMIT 1);
INSERT INTO role_permissions (role_id, permission)
SELECT @roleId, rp.permission
FROM role_permissions rp
WHERE rp.role_id = @staffId
  AND @roleId IS NOT NULL
  AND NOT EXISTS (
      SELECT 1 FROM role_permissions rp2
      WHERE rp2.role_id = @roleId AND rp2.permission = rp.permission
  );

-- Seed the Main Office team (idempotent).
INSERT INTO teams (branch_id, name, description, is_active, created_at, updated_at)
SELECT b.id, 'Main Office Team', 'Field technicians assigned to the Main Office', 1, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP
FROM branches b
WHERE b.id = 21
  AND b.deleted_at IS NULL
  AND NOT EXISTS (SELECT 1 FROM teams t WHERE t.branch_id = b.id AND t.deleted_at IS NULL);

-- Seed the two technician employees (idempotent): one team leader, one team member.
INSERT INTO employees (branch_id, first_name, last_name, email, phone, position, status, created_at, updated_at)
SELECT 21, 'Ramon', 'Bautista', 'ramon.bautista@noxradius.test', '09171234501', 'Technician Team Leader', 'active', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP
WHERE NOT EXISTS (SELECT 1 FROM employees e WHERE e.email = 'ramon.bautista@noxradius.test' AND e.deleted_at IS NULL);

INSERT INTO employees (branch_id, first_name, last_name, email, phone, position, status, created_at, updated_at)
SELECT 21, 'Carlo', 'Reyes', 'carlo.reyes@noxradius.test', '09171234502', 'Technician', 'active', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP
WHERE NOT EXISTS (SELECT 1 FROM employees e WHERE e.email = 'carlo.reyes@noxradius.test' AND e.deleted_at IS NULL);

-- Link both technicians to the Main Office team (idempotent).
INSERT INTO team_members (team_id, employee_id, team_role, created_at, updated_at)
SELECT t.id, e.id, 'team_leader', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP
FROM teams t
JOIN employees e ON e.email = 'ramon.bautista@noxradius.test' AND e.deleted_at IS NULL
WHERE t.branch_id = 21 AND t.deleted_at IS NULL
  AND NOT EXISTS (
      SELECT 1 FROM team_members tm
      WHERE tm.team_id = t.id AND tm.employee_id = e.id AND tm.deleted_at IS NULL
  );

INSERT INTO team_members (team_id, employee_id, team_role, created_at, updated_at)
SELECT t.id, e.id, 'team_member', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP
FROM teams t
JOIN employees e ON e.email = 'carlo.reyes@noxradius.test' AND e.deleted_at IS NULL
WHERE t.branch_id = 21 AND t.deleted_at IS NULL
  AND NOT EXISTS (
      SELECT 1 FROM team_members tm
      WHERE tm.team_id = t.id AND tm.employee_id = e.id AND tm.deleted_at IS NULL
  );
