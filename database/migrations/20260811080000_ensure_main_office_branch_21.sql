-- Migration: 20260811080000_ensure_main_office_branch_21
-- Purpose: The teams migration (20260811090000_create_teams_technician_role) hard-codes
--          branch id 21 ("Main Office") when seeding the Main Office team and its
--          technician employees. On a fresh install the seed_branches migration assigns
--          auto-increment ids (MAIN=1, NORTH=2, SOUTH=3), so branch 21 does not exist and
--          the employees insert fails its FK constraint. This migration guarantees a
--          branch with id 21 exists BEFORE that migration runs.
--          Idempotent: no-op when branch 21 already exists.
-- Safe: YES
-- Destructive: NO

-- If branch 21 is free and the seeded "Main Office" branch (code 'MAIN') lives at a
-- different id, renumber it to 21. On a fresh install the employees table is still
-- empty, so the fk_employees_branch (RESTRICT on update) will not block the change.
SET @existing21 = (SELECT COUNT(*) FROM branches WHERE id = 21);

SET @sql = IF(@existing21 = 0 AND EXISTS (
        SELECT 1 FROM branches WHERE code = 'MAIN' AND id <> 21 AND deleted_at IS NULL
    ),
    'UPDATE branches SET id = 21 WHERE code = ''MAIN'' AND id <> 21 AND deleted_at IS NULL ORDER BY id LIMIT 1',
    'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- No "Main Office" branch at all? Insert branch 21 directly.
SET @existing21 = (SELECT COUNT(*) FROM branches WHERE id = 21);

SET @sql = IF(@existing21 = 0,
    'INSERT INTO branches (id, code, name, address, city, status, created_at, updated_at)
     VALUES (21, ''MAIN'', ''Main Office'', ''123 National Highway'', ''Cagayan de Oro City'', ''active'', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)',
    'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
