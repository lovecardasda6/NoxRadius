<?php

declare(strict_types=1);

error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);

session_start();

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/auth.php';
require_once __DIR__ . '/../helpers/permissions.php';
require_once __DIR__ . '/../helpers/audit.php';
require_once __DIR__ . '/../helpers/teams.php';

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
$migration = file_get_contents($root . '/database/migrations/20260811120000_create_teams_permissions.sql');
check('teams permissions migration exists', $migration !== false);
check('migration grants teams.view', $migration !== false && strpos($migration, "'teams.view'") !== false);
check('migration grants teams.manage', $migration !== false && strpos($migration, "'teams.manage'") !== false);
check('migration targets staff/field_leader/technician', $migration !== false && strpos($migration, "r.name IN ('staff', 'field_leader', 'technician')") !== false);
check('migration grants idempotent', $migration !== false && strpos($migration, 'NOT EXISTS') !== false);
check('migration marked safe', $migration !== false && strpos($migration, 'Destructive: NO') !== false);

// ---------------------------------------------------------------- catalog
check('catalog has teams module', permissions_catalog()['teams'] === ['teams.view', 'teams.manage']);
$allPerms = permissions_all();
check('catalog flatten includes teams.view', in_array('teams.view', $allPerms, true));
check('catalog flatten includes teams.manage', in_array('teams.manage', $allPerms, true));
check('catalog flatten unique', count(array_unique($allPerms)) === count($allPerms));

// ------------------------------------------------------- role grants via DB
$roleExpectations = [
    'staff' => ['view' => true, 'manage' => true],
    'field_leader' => ['view' => true, 'manage' => false],
    'technician' => ['view' => true, 'manage' => false],
    'viewer' => ['view' => false, 'manage' => false],
];
foreach ($roleExpectations as $role => $expect) {
    $_SESSION['user'] = ['id' => 1, 'username' => $role, 'full_name' => $role, 'role' => $role];
    unset($GLOBALS['__nx_role_perms']);
    check("$role teams.view " . ($expect['view'] ? 'granted' : 'denied'), auth_can('teams.view') === $expect['view']);
    check("$role teams.manage " . ($expect['manage'] ? 'granted' : 'denied'), auth_can('teams.manage') === $expect['manage']);
}
$_SESSION['user'] = ['id' => 1, 'username' => 'admin', 'full_name' => 'Administrator', 'role' => 'admin'];
unset($GLOBALS['__nx_role_perms']);
check('admin can teams.view', auth_can('teams.view'));
check('admin can teams.manage', auth_can('teams.manage'));

// ---------------------------------------------------------------- auth map
$authFile = file_get_contents($root . '/helpers/auth.php');
check('auth map grants staff teams.view/manage', strpos($authFile, "'teams.view', 'teams.manage'") !== false);
check('auth map mirrors technician role', strpos($authFile, "\$map['technician'] = \$map['staff']") !== false);

// -------------------------------------------------------------------- page
$page = file_get_contents($root . '/pages/teams/leader-dashboard.php');
check('leader dashboard page exists', is_file($root . '/pages/teams/leader-dashboard.php'));
check('page guarded by teams.view', strpos($page, "auth_require_permission('teams.view')") !== false);
check('page uses teams helper', strpos($page, 'team_list_for_user(') !== false);
check('page sets activePage', strpos($page, "\$activePage = 'team-leader'") !== false);
check('page has # column', strpos($page, '<th style="width: 50px;">#</th>') !== false);
check('page has member table', strpos($page, 'teamMembersTable') !== false);
check('page has map container', strpos($page, 'id="teamMap"') !== false);
check('page embeds team map data', strpos($page, 'NX_TEAM_MAP') !== false);
check('page has team selector', strpos($page, 'teamSelector') !== false);
check('page renders role badges', strpos($page, 'team_leader') !== false);
check('page loads team map js', strpos($page, 'team-leader-dashboard.js') !== false);

// ----------------------------------------------------------------- sidebar
$side = file_get_contents($root . '/templates/partials/sidebar.php');
check('sidebar has Team section', strpos($side, "'section' => 'Team'") !== false);
check('sidebar has Team Leader menu item', strpos($side, "'label' => 'Team Leader'") !== false);
check('sidebar Team Leader item inside Team section', strpos($side, "'section' => 'Team'") < strpos($side, "'label' => 'Team Leader'"));
check('sidebar has leader dashboard link', strpos($side, 'leader-dashboard.php') !== false);
check('sidebar guards link by teams.view', strpos($side, "'permission' => 'teams.view'") !== false);

// -------------------------------------------------------------------- js
$js = file_get_contents($root . '/assets/js/team-leader-dashboard.js');
check('team map js exists', is_file($root . '/assets/js/team-leader-dashboard.js'));
check('js reads NX_TEAM_MAP', strpos($js, 'NX_TEAM_MAP') !== false);
check('js draws ticket markers', strpos($js, 'circleMarker') !== false);
check('js links to ticket view', strpos($js, 'pages/tickets/view.php') !== false);

// ------------------------------------------------------------- page render
function render_page_html(): string
{
    ob_start();
    require dirname(__DIR__) . '/pages/teams/leader-dashboard.php';
    return (string) ob_get_clean();
}

// admin (no employee link) falls back to all teams for oversight
$html = render_page_html();
check('admin render shows seeded team', strpos($html, 'Main Office Team') !== false);
check('admin render shows member table', strpos($html, 'teamMembersTable') !== false);
check('admin render shows map container', strpos($html, 'id="teamMap"') !== false);

// ------------------------------------------------------------- DB round trip
$pdo = DatabaseFactory::get_db_connection();
$pdo->beginTransaction();
register_shutdown_function(function () use ($pdo) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
});

$uniq = getmypid();

$newUserId = db_insert('users', audit_add_columns([
    'username' => 'leader_' . $uniq,
    'password_hash' => password_hash('Secret123', PASSWORD_DEFAULT),
    'full_name' => 'Test Leader',
    'email' => 'leader.' . $uniq . '@noxradius.test',
    'role' => 'technician',
    'is_active' => 1,
]));
$empId = db_insert('employees', audit_add_columns([
    'branch_id' => 21,
    'first_name' => 'Leader',
    'last_name' => 'Test' . $uniq,
    'email' => 'leader.emp.' . $uniq . '@noxradius.test',
    'position' => 'Technician Team Leader',
    'status' => 'active',
]));
db_update('employees', ['user_id' => $newUserId], 'id = :id', ['id' => $empId]);

$teamId = db_insert('teams', audit_add_columns([
    'branch_id' => 21,
    'name' => 'Test Team ' . $uniq,
    'description' => 'Temp team for tests',
    'is_active' => 1,
]));
$tmId = db_insert('team_members', [
    'team_id' => $teamId,
    'employee_id' => $empId,
    'team_role' => 'team_leader',
]);
check('temp team + leader created', $teamId > 0 && $tmId > 0);

$foundTeams = team_list_for_user($newUserId);
check('team_list_for_user finds own team', count($foundTeams) === 1 && (int) $foundTeams[0]['id'] === $teamId);
check('team_list_for_user returns my_role', isset($foundTeams[0]) && $foundTeams[0]['my_role'] === 'team_leader');

$allTeams = team_list_all_active();
check('team_list_all_active includes temp team', in_array($teamId, array_map(fn($t) => (int) $t['id'], $allTeams), true));

$countedMembers = team_members_with_counts($teamId);
check('member list returns the leader', count($countedMembers) === 1 && $countedMembers[0]['team_role'] === 'team_leader');
check('member counts start at zero', isset($countedMembers[0]) && (int) $countedMembers[0]['today'] === 0 && (int) $countedMembers[0]['overdue'] === 0);

// subscriber with coordinates for the map point fallback path
$planId = (int) db_fetch_one('SELECT id FROM internet_plans WHERE deleted_at IS NULL ORDER BY id LIMIT 1')['id'];
$subId = db_insert('subscribers', audit_add_columns([
    'first_name' => 'Test',
    'last_name' => 'Sub' . $uniq,
    'barangay' => 'Test',
    'city' => 'Test',
    'province' => 'Test',
    'plan_id' => $planId,
    'pppoe_username' => 'test_sub_' . $uniq,
    'radius_password' => 'secret',
    'latitude' => 14.6011,
    'longitude' => 120.9842,
]));
check('temp subscriber created', $subId > 0);

db_insert('tickets', [
    'subscriber_id' => $subId,
    'subject' => 'Today ticket',
    'status' => 'open',
    'priority' => 'medium',
    'type' => 'repair',
    'assigned_to' => $empId,
    'created_by' => 1,
]);
db_insert('tickets', [
    'subscriber_id' => $subId,
    'subject' => 'Overdue ticket',
    'status' => 'open',
    'priority' => 'high',
    'type' => 'repair',
    'assigned_to' => $empId,
    'scheduled_at' => date('Y-m-d H:i:s', strtotime('-1 day')),
    'created_by' => 1,
]);

$countedMembers = team_members_with_counts($teamId);
check('today count incremented (both tickets created today)', isset($countedMembers[0]) && (int) $countedMembers[0]['today'] === 2);
check('overdue count incremented', isset($countedMembers[0]) && (int) $countedMembers[0]['overdue'] === 1);

$countedPoints = team_tickets_with_coords($teamId);
check('team ticket map points found', count($countedPoints) === 2);
check('point assigned to member', isset($countedPoints[0]) && (int) $countedPoints[0]['assigned_to'] === $empId);
check('point coords come from subscriber', isset($countedPoints[0]) && (float) $countedPoints[0]['latitude'] === 14.6011);
check('point carries assigned name', isset($countedPoints[0]) && $countedPoints[0]['assigned_name'] !== '');

// a ticket without coordinates is excluded from the map
$noCoordSubId = db_insert('subscribers', audit_add_columns([
    'first_name' => 'No',
    'last_name' => 'Coords' . $uniq,
    'barangay' => 'Test',
    'city' => 'Test',
    'province' => 'Test',
    'plan_id' => $planId,
    'pppoe_username' => 'no_coord_' . $uniq,
    'radius_password' => 'secret',
]));
db_insert('tickets', [
    'subscriber_id' => $noCoordSubId,
    'subject' => 'No coords ticket',
    'status' => 'open',
    'priority' => 'low',
    'type' => 'repair',
    'assigned_to' => $empId,
    'created_by' => 1,
]);
check('map points exclude coordinate-less tickets', count(team_tickets_with_coords($teamId)) === 2);

// soft-deleting a membership hides the member
soft_delete('team_members', $tmId);
check('soft-deleted member hidden from member list', team_members_with_counts($teamId) === []);

// a user with no employee link has no team
$lonerId = db_insert('users', audit_add_columns([
    'username' => 'loner_' . $uniq,
    'password_hash' => password_hash('Secret123', PASSWORD_DEFAULT),
    'full_name' => 'Loner Tech',
    'email' => 'loner.' . $uniq . '@noxradius.test',
    'role' => 'technician',
    'is_active' => 1,
]));
check('unlinked user has no teams', team_list_for_user($lonerId) === []);

// technician without a team sees the empty state (not an oversight fallback)
$_SESSION['user'] = ['id' => $lonerId, 'username' => 'loner', 'full_name' => 'Loner Tech', 'role' => 'technician'];
$_SESSION['user_id'] = $lonerId;
unset($GLOBALS['__nx_role_perms']);
$htmlLoner = render_page_html();
check('unassigned technician sees empty state', strpos($htmlLoner, 'not assigned to a team yet') !== false);
check('unassigned technician does not see a team card', strpos($htmlLoner, 'Main Office Team') === false);

$_SESSION['user'] = ['id' => 1, 'username' => 'admin', 'full_name' => 'Administrator', 'role' => 'admin'];
$_SESSION['user_id'] = 1;

$pdo->rollBack();

echo "\nResult: {$pass} passed, {$fail} failed\n";
exit($fail > 0 ? 1 : 0);
