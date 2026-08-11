<?php

declare(strict_types=1);

error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);

session_start();

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/auth.php';
require_once __DIR__ . '/../helpers/permissions.php';
require_once __DIR__ . '/../helpers/audit.php';

$pass = 0;
$fail = 0;

function check(string $name, bool $ok): void
{
    global $pass, $fail;
    if ($ok) {
        $pass++;
        echo "PASS: $name\n";
    } else {
        $fail++;
        echo "FAIL: $name\n";
    }
}

$root = dirname(__DIR__);

$_SESSION['user'] = ['id' => 1, 'username' => 'admin', 'full_name' => 'Administrator', 'role' => 'admin'];
$_SESSION['user_id'] = 1;

// ---------------------------------------------------------------- migration
$migration = file_get_contents($root . '/database/migrations/20260811090000_create_teams_technician_role.sql');
check('teams migration exists', $migration !== false);
check('migration creates teams table', strpos((string) $migration, 'CREATE TABLE teams') !== false);
check('migration creates team_members table', strpos((string) $migration, 'CREATE TABLE team_members') !== false);
check('migration links team to branch', strpos((string) $migration, 'branch_id') !== false && strpos((string) $migration, 'fk_teams_branch') !== false);
check('team roles are team_leader/team_member', strpos((string) $migration, "team_role ENUM('team_leader', 'team_member')") !== false);
check('team_members unique per team+employee', strpos((string) $migration, 'UNIQUE KEY uq_team_members_team_employee') !== false);
check('migration creates technician role', strpos((string) $migration, "VALUES (''technician''") !== false);
check('migration copies staff perms to technician', strpos((string) $migration, 'FROM role_permissions rp') !== false && strpos((string) $migration, "rp.role_id = @staffId") !== false);
check('migration seeds team leader', strpos((string) $migration, 'Ramon') !== false && strpos((string) $migration, 'team_leader') !== false);
check('migration seeds team member', strpos((string) $migration, 'Carlo') !== false && strpos((string) $migration, 'team_member') !== false);

// ------------------------------------------------------------------ tables
$tables = array_map(fn($r) => array_values($r)[0], db_fetch_all('SHOW TABLES'));
check('teams table exists', in_array('teams', $tables, true));
check('team_members table exists', in_array('team_members', $tables, true));

$teamCols = array_map(fn($r) => $r['Field'], db_fetch_all('SHOW COLUMNS FROM teams'));
foreach (['id', 'branch_id', 'name', 'description', 'is_active', 'created_at', 'updated_at', 'deleted_at'] as $col) {
    check("teams column $col present", in_array($col, $teamCols, true));
}

$memberCols = array_map(fn($r) => $r['Field'], db_fetch_all('SHOW COLUMNS FROM team_members'));
foreach (['id', 'team_id', 'employee_id', 'team_role', 'created_at', 'updated_at', 'deleted_at'] as $col) {
    check("team_members column $col present", in_array($col, $memberCols, true));
}

// -------------------------------------------------------------------- role
$roleRows = db_fetch_all('SELECT name FROM roles WHERE deleted_at IS NULL');
$roleNames = array_column($roleRows, 'name');
check('technician role seeded', in_array('technician', $roleNames, true));
check('field_leader role preserved', in_array('field_leader', $roleNames, true));

$techRoleId = (int) db_fetch_one('SELECT id FROM roles WHERE name = "technician" AND deleted_at IS NULL')['id'];
$staffRoleId = (int) db_fetch_one('SELECT id FROM roles WHERE name = "staff" AND deleted_at IS NULL')['id'];

$techPerms = array_column(db_fetch_all('SELECT permission FROM role_permissions WHERE role_id = :id', ['id' => $techRoleId]), 'permission');
$staffPerms = array_column(db_fetch_all('SELECT permission FROM role_permissions WHERE role_id = :id', ['id' => $staffRoleId]), 'permission');
sort($techPerms);
sort($staffPerms);
// technician mirrors staff except teams.manage, which is admin/staff only by design.
$missingFromTech = array_values(array_diff($staffPerms, $techPerms));
$extraInTech = array_values(array_diff($techPerms, $staffPerms));
check('technician perms mirror staff (except teams.manage)', $missingFromTech === ['teams.manage'] && $extraInTech === []);
check('technician has tickets.view', in_array('tickets.view', $techPerms, true));
check('technician has tickets.process', in_array('tickets.process', $techPerms, true));
check('technician lacks tickets.create', !in_array('tickets.create', $techPerms, true));
check('technician lacks tickets.manage', !in_array('tickets.manage', $techPerms, true));

// ---------------------------------------------------------- seeded team data
$team = db_fetch_one('SELECT * FROM teams WHERE name = "Main Office Team" AND deleted_at IS NULL');
check('Main Office Team seeded', $team !== null);
check('Main Office Team on branch 21', $team !== null && (int) $team['branch_id'] === 21);

$members = db_fetch_all(
    'SELECT tm.team_role, e.first_name, e.last_name
     FROM team_members tm
     JOIN employees e ON e.id = tm.employee_id
     WHERE tm.team_id = :id AND tm.deleted_at IS NULL',
    ['id' => (int) $team['id']]
);
check('team has members', count($members) >= 2);
$leaders = array_values(array_filter($members, fn($m) => $m['team_role'] === 'team_leader'));
$followers = array_values(array_filter($members, fn($m) => $m['team_role'] === 'team_member'));
check('team has exactly one leader', count($leaders) === 1);
check('team has one or more members', count($followers) >= 1);
check('team leader is Ramon Bautista', isset($leaders[0]) && $leaders[0]['first_name'] === 'Ramon' && $leaders[0]['last_name'] === 'Bautista');
check('team member is Carlo Reyes', isset($followers[0]) && $followers[0]['first_name'] === 'Carlo' && $followers[0]['last_name'] === 'Reyes');

$empCount = (int) db_fetch_one('SELECT COUNT(*) AS c FROM employees WHERE deleted_at IS NULL')['c'];
check('new employees created (total >= 3)', $empCount >= 3);

// ------------------------------------------------------ role permission check
$_SESSION['user'] = ['id' => 1, 'username' => 'tech', 'full_name' => 'Tech', 'role' => 'technician'];
unset($GLOBALS['__nx_role_perms']);
check('technician can tickets.view', auth_can('tickets.view'));
check('technician can tickets.process', auth_can('tickets.process'));
check('technician cannot tickets.create', !auth_can('tickets.create'));
check('technician cannot tickets.manage', !auth_can('tickets.manage'));
$_SESSION['user'] = ['id' => 1, 'username' => 'admin', 'full_name' => 'Administrator', 'role' => 'admin'];
unset($GLOBALS['__nx_role_perms']);

// --------------------------------------------------------- DB behaviour test
$pdo = DatabaseFactory::get_db_connection();
$pdo->beginTransaction();
register_shutdown_function(function () use ($pdo) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
});

$uniq = getmypid();
$tempEmpId = db_insert('employees', audit_add_columns([
    'first_name' => 'Test', 'last_name' => 'Tech' . $uniq,
    'email' => 'test.tech.' . $uniq . '@noxradius.test',
    'position' => 'Technician', 'status' => 'active',
]));
$dupeThrown = false;
try {
    db_insert('team_members', ['team_id' => (int) $team['id'], 'employee_id' => $tempEmpId, 'team_role' => 'team_member']);
    db_insert('team_members', ['team_id' => (int) $team['id'], 'employee_id' => $tempEmpId, 'team_role' => 'team_member']);
} catch (Throwable $e) {
    $dupeThrown = true;
}
check('duplicate team+employee membership rejected', $dupeThrown);

// soft-delete hides a team member but keeps the row
$memberRow = db_fetch_one('SELECT id FROM team_members WHERE team_id = :t AND employee_id = :e', ['t' => (int) $team['id'], 'e' => $tempEmpId]);
if ($memberRow !== null) {
    db_update('team_members', ['deleted_at' => date('Y-m-d H:i:s'), 'deleted_by' => 1, 'updated_by' => 1], 'id = :id', ['id' => (int) $memberRow['id']]);
    $active = db_fetch_all('SELECT id FROM team_members WHERE team_id = :t AND employee_id = :e AND deleted_at IS NULL', ['t' => (int) $team['id'], 'e' => $tempEmpId]);
    check('soft-deleted member hidden from active query', count($active) === 0);
}

$pdo->rollBack();

echo "\nResult: {$pass} passed, {$fail} failed\n";
exit($fail > 0 ? 1 : 0);
