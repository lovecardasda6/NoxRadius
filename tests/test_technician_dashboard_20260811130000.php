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

// -------------------------------------------------------------------- page
check('technician dashboard page exists', is_file($root . '/pages/teams/technician-dashboard.php'));
$page = file_get_contents($root . '/pages/teams/technician-dashboard.php');
check('page guarded by teams.view', strpos($page, "auth_require_permission('teams.view')") !== false);
check('page uses technician_workload helper', strpos($page, 'technician_workload(') !== false);
check('page resolves employee by user', strpos($page, 'FROM employees') !== false);
check('page sets activePage', strpos($page, "\$activePage = 'technician-dashboard'") !== false);
check('page has # column', strpos($page, '<th style="width: 50px;">#</th>') !== false);
check('page has tickets table', strpos($page, 'techTicketsTable') !== false);
check('page has map container', strpos($page, 'id="techMap"') !== false);
check('page embeds tech map data', strpos($page, 'NX_TECH_MAP') !== false);
check('page has stat tiles', strpos($page, 'Open Tickets') !== false && strpos($page, "Today's Tickets") !== false && strpos($page, 'Overdue Tickets') !== false);
check('page links tickets to view', strpos($page, 'pages/tickets/view.php?id=') !== false);
check('page has empty state for no employee', strpos($page, 'do not have an employee account') !== false);
check('page loads technician map js', strpos($page, 'technician-dashboard.js') !== false);

// ----------------------------------------------------------------- sidebar
$side = file_get_contents($root . '/templates/partials/sidebar.php');
check('sidebar has role-based dashboard logic', strpos($side, "auth_user_role() === 'technician'") !== false);
check('sidebar labels technician dashboard as Dashboard', strpos($side, "'page' => 'technician-dashboard'") !== false && strpos($side, "'label' => 'Dashboard'") !== false);
check('sidebar technician branch links to technician dashboard', strpos($side, 'technician-dashboard.php') !== false);
check('sidebar admin branch links to general dashboard', strpos($side, "BASE_URL . '/dashboard.php'") !== false);

function render_sidebar_html(): string
{
    ob_start();
    $activePage = '';
    include dirname(__DIR__) . '/templates/partials/sidebar.php';
    return (string) ob_get_clean();
}

$_SESSION['user'] = ['id' => 1, 'username' => 'tech', 'full_name' => 'Tech', 'role' => 'technician'];
unset($GLOBALS['__nx_role_perms']);
$sideTech = render_sidebar_html();
check('technician sidebar shows technician dashboard as Dashboard', strpos($sideTech, 'technician-dashboard.php') !== false && strpos($sideTech, '/dashboard.php') === false);

$_SESSION['user'] = ['id' => 1, 'username' => 'admin', 'full_name' => 'Admin', 'role' => 'admin'];
unset($GLOBALS['__nx_role_perms']);
$sideAdmin = render_sidebar_html();
check('admin sidebar shows general dashboard', strpos($sideAdmin, '/dashboard.php') !== false && strpos($sideAdmin, 'technician-dashboard.php') === false);

$_SESSION['user'] = ['id' => 1, 'username' => 'admin', 'full_name' => 'Administrator', 'role' => 'admin'];
$_SESSION['user_id'] = 1;

// -------------------------------------------------------------------- js
$js = file_get_contents($root . '/assets/js/technician-dashboard.js');
check('technician map js exists', is_file($root . '/assets/js/technician-dashboard.js'));
check('js reads NX_TECH_MAP', strpos($js, 'NX_TECH_MAP') !== false);
check('js draws ticket markers', strpos($js, 'circleMarker') !== false);
check('js links to ticket view', strpos($js, 'pages/tickets/view.php') !== false);
check('js colors by status', strpos($js, 'statusColor') !== false);

// ------------------------------------------------------------- page render
function render_page_html(): string
{
    ob_start();
    require dirname(__DIR__) . '/pages/teams/technician-dashboard.php';
    return (string) ob_get_clean();
}

// admin without an employee record sees the empty state
$html = render_page_html();
check('admin (no employee) sees empty state', strpos($html, 'do not have an employee account') !== false);
check('admin (no employee) sees no tickets table', strpos($html, '<table id="techTicketsTable"') === false);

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
    'username' => 'tech_' . $uniq,
    'password_hash' => password_hash('Secret123', PASSWORD_DEFAULT),
    'full_name' => 'Test Technician',
    'email' => 'tech.' . $uniq . '@noxradius.test',
    'role' => 'technician',
    'is_active' => 1,
]));
$branchId = (int) db_fetch_one('SELECT id FROM branches WHERE deleted_at IS NULL ORDER BY id LIMIT 1')['id'];
$empId = db_insert('employees', audit_add_columns([
    'branch_id' => $branchId,
    'first_name' => 'Tech',
    'last_name' => 'Worker' . $uniq,
    'email' => 'tech.emp.' . $uniq . '@noxradius.test',
    'position' => 'Field Technician',
    'status' => 'active',
]));
db_update('employees', ['user_id' => $newUserId], 'id = :id', ['id' => $empId]);
check('temp user + employee created', $newUserId > 0 && $empId > 0);

$planId = (int) db_fetch_one('SELECT id FROM internet_plans WHERE deleted_at IS NULL ORDER BY id LIMIT 1')['id'];

$subId = db_insert('subscribers', audit_add_columns([
    'first_name' => 'Test',
    'last_name' => 'Sub' . $uniq,
    'barangay' => 'Test',
    'city' => 'Test',
    'province' => 'Test',
    'plan_id' => $planId,
    'pppoe_username' => 'tech_sub_' . $uniq,
    'radius_password' => 'secret',
    'latitude' => 14.6011,
    'longitude' => 120.9842,
]));
check('temp subscriber created', $subId > 0);

// today open ticket with coordinates
db_insert('tickets', [
    'subscriber_id' => $subId,
    'subject' => 'Today ticket',
    'status' => 'open',
    'priority' => 'medium',
    'type' => 'repair',
    'assigned_to' => $empId,
    'created_by' => 1,
]);
// overdue open ticket with coordinates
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
// resolved ticket (created today) must be excluded from open count, list, and map
db_insert('tickets', [
    'subscriber_id' => $subId,
    'subject' => 'Resolved ticket',
    'status' => 'resolved',
    'priority' => 'low',
    'type' => 'repair',
    'assigned_to' => $empId,
    'resolved_at' => date('Y-m-d H:i:s'),
    'created_by' => 1,
]);
// active ticket with no coordinates (counts as open, no map point)
$noCoordSubId = db_insert('subscribers', audit_add_columns([
    'first_name' => 'No',
    'last_name' => 'Coords' . $uniq,
    'barangay' => 'Test',
    'city' => 'Test',
    'province' => 'Test',
    'plan_id' => $planId,
    'pppoe_username' => 'tech_nocoord_' . $uniq,
    'radius_password' => 'secret',
]));
db_insert('tickets', [
    'subscriber_id' => $noCoordSubId,
    'subject' => 'No coords ticket',
    'status' => 'open',
    'priority' => 'low',
    'type' => 'install',
    'assigned_to' => $empId,
    'created_by' => 1,
]);
// active ticket whose subscriber only has node coordinates (fallback path)
$nodeId = db_insert('nodes', [
    'name' => 'Fallback Node ' . $uniq,
    'type' => 'distribution',
    'latitude' => 14.7000,
    'longitude' => 121.1000,
]);
$nodeSubId = db_insert('subscribers', audit_add_columns([
    'first_name' => 'Node',
    'last_name' => 'Sub' . $uniq,
    'barangay' => 'Test',
    'city' => 'Test',
    'province' => 'Test',
    'plan_id' => $planId,
    'node_id' => $nodeId,
    'pppoe_username' => 'tech_node_' . $uniq,
    'radius_password' => 'secret',
]));
db_insert('tickets', [
    'subscriber_id' => $nodeSubId,
    'subject' => 'Node fallback ticket',
    'status' => 'open',
    'priority' => 'urgent',
    'type' => 'repair',
    'assigned_to' => $empId,
    'created_by' => 1,
]);

$load = technician_workload($empId);
check('open count = 4', (int) $load['stats']['open'] === 4);
check('today count = 5', (int) $load['stats']['today'] === 5);
check('overdue count = 1', (int) $load['stats']['overdue'] === 1);
check('tickets list has 4 active tickets', count($load['tickets']) === 4);
check('resolved ticket excluded from list', !in_array('Resolved ticket', array_column($load['tickets'], 'subject'), true));
check('no-coords ticket present in list', in_array('No coords ticket', array_column($load['tickets'], 'subject'), true));
check('map points = 3', count($load['points']) === 3);
check('no-coords ticket excluded from map', !in_array('No coords ticket', array_column($load['points'], 'subject'), true));

$nodePoint = null;
foreach ($load['points'] as $pt) {
    if ($pt['subject'] === 'Node fallback ticket') {
        $nodePoint = $pt;
    }
}
check('node fallback point found', $nodePoint !== null);
check('node fallback uses node coords', $nodePoint !== null && (float) $nodePoint['latitude'] === 14.7 && (float) $nodePoint['longitude'] === 121.1);
check('point carries subscriber name', isset($load['points'][0]) && $load['points'][0]['subscriber_name'] !== '');

// team helper regression after coordinate-builder refactor
$teamId = db_insert('teams', audit_add_columns([
    'branch_id' => $branchId,
    'name' => 'Tech Team ' . $uniq,
    'description' => 'Temp team for tests',
    'is_active' => 1,
]));
db_insert('team_members', [
    'team_id' => $teamId,
    'employee_id' => $empId,
    'team_role' => 'team_member',
]);
check('team helper still returns points', count(team_tickets_with_coords($teamId)) === 4);

// ------------------------------------------------------- render as technician
$_SESSION['user'] = ['id' => $newUserId, 'username' => 'tech_' . $uniq, 'full_name' => 'Test Technician', 'role' => 'technician'];
$_SESSION['user_id'] = $newUserId;
unset($GLOBALS['__nx_role_perms']);
$htmlTech = render_page_html();
check('technician render shows employee card', strpos($htmlTech, 'Tech Worker' . $uniq) !== false);
check('technician render shows tickets table', strpos($htmlTech, 'techTicketsTable') !== false);
check('technician render shows map container', strpos($htmlTech, 'id="techMap"') !== false);
check('technician render embeds ticket data', strpos($htmlTech, 'NX_TECH_MAP') !== false && strpos($htmlTech, 'Today ticket') !== false);
check('technician render shows open stat tile', strpos($htmlTech, 'Open Tickets') !== false);
check('technician render shows overdue stat tile', strpos($htmlTech, 'Overdue Tickets') !== false);

// technician with no employee record sees the empty state
$orphanId = db_insert('users', audit_add_columns([
    'username' => 'orphan_' . $uniq,
    'password_hash' => password_hash('Secret123', PASSWORD_DEFAULT),
    'full_name' => 'Orphan Tech',
    'email' => 'orphan.' . $uniq . '@noxradius.test',
    'role' => 'technician',
    'is_active' => 1,
]));
$_SESSION['user'] = ['id' => $orphanId, 'username' => 'orphan_' . $uniq, 'full_name' => 'Orphan Tech', 'role' => 'technician'];
$_SESSION['user_id'] = $orphanId;
unset($GLOBALS['__nx_role_perms']);
$htmlOrphan = render_page_html();
check('orphan technician sees empty state', strpos($htmlOrphan, 'do not have an employee account') !== false);
check('orphan technician sees no tickets table', strpos($htmlOrphan, '<table id="techTicketsTable"') === false);

$_SESSION['user'] = ['id' => 1, 'username' => 'admin', 'full_name' => 'Administrator', 'role' => 'admin'];
$_SESSION['user_id'] = 1;

$pdo->rollBack();

echo "\nResult: {$pass} passed, {$fail} failed\n";
exit($fail > 0 ? 1 : 0);
