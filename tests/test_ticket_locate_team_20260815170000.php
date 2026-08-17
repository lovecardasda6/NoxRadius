<?php

declare(strict_types=1);

/**
 * Tests for the ticket-new "Locate Team" feature:
 *   - migration 20260815170000 adds branch_id to the `team` table
 *   - ajax/technician/location_update.php auto-fills team.branch_id from the
 *     user's/employee's branch and dual-writes the fix into `team`
 *   - ajax/tickets/team_location.php is restricted to the admin role (only
 *     admins create tickets), lists the selected branch's teams with their
 *     composition and ticket counts, drops a pin per member from the latest
 *     `team` fix, and also returns the branch's repair tickets pinned at the
 *     subscriber location
 *   - pages/tickets/new.php merges Assigned Team + Assigned Field Leader into a
 *     single "Assign Team" field with a "Locate Team" button (gated to admin
 *     only) that opens the team map modal
 *   - assets/js/team-location-map.js renders the team map (red team pins +
 *     repair pins) and the side panel
 *   - assets/js/crud.js submits team_id with the ticket payload
 */

error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING & ~E_DEPRECATED);
ob_start();

session_start();
$_SESSION['user'] = ['id' => 1, 'username' => 'admin', 'full_name' => 'Administrator', 'role' => 'admin'];
$_SESSION['user_id'] = 1;

require __DIR__ . '/../config/config.php';
require __DIR__ . '/../config/database.php';
require __DIR__ . '/../helpers/auth.php';
require __DIR__ . '/../helpers/permissions.php';
require __DIR__ . '/../helpers/validation.php';
require __DIR__ . '/../helpers/csrf.php';
require __DIR__ . '/../helpers/audit.php';

$fail = 0;
$pass = 0;

function check(string $label, bool $cond): void
{
    global $fail, $pass;
    if ($cond) {
        $pass++;
    } else {
        $fail++;
        echo "FAIL: $label\n";
    }
}

$root = dirname(__DIR__);
$csrf = bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrf;

// ---------------------------------------------------------------- migration
$mig = db_fetch_one('SELECT filename FROM migrations WHERE filename = :f', ['f' => '20260815170000_add_branch_id_to_team.sql']);
check('branch_id migration recorded', $mig !== null);

$teamCols = array_column(db_fetch_all('SHOW COLUMNS FROM team'), 'Field');
check('team has branch_id', in_array('branch_id', $teamCols, true));
check('team still has user_id/longitude/latitude', in_array('user_id', $teamCols, true) && in_array('longitude', $teamCols, true) && in_array('latitude', $teamCols, true));

// ---------------------------------------------------------------- files
check('team location endpoint exists', is_file($root . '/ajax/tickets/team_location.php'));
check('team-location-map.js exists', is_file($root . '/assets/js/team-location-map.js'));
check('old field-leader map artifacts removed', !is_file($root . '/ajax/tickets/field_leader_location.php') && !is_file($root . '/assets/js/field-leader-map.js'));

// ---------------------------------------------------------------- seed data
$uniq = getmypid();

$branchId = db_insert('branches', audit_add_columns([
    'name' => 'Team Locate Branch ' . $uniq,
    'code' => 'TL' . random_int(100, 999),
    'address' => 'Test',
    'city' => 'Test',
    'status' => 'active',
]));
$otherBranchId = db_insert('branches', audit_add_columns([
    'name' => 'Team Locate Other ' . $uniq,
    'code' => 'TLO' . random_int(100, 999),
    'address' => 'Test',
    'city' => 'Test',
    'status' => 'active',
]));

$teamId = db_insert('teams', audit_add_columns([
    'name' => 'Locate Squad ' . $uniq,
    'branch_id' => $branchId,
    'description' => 'Test team',
    'is_active' => 1,
]));

$leaderEmp = db_insert('employees', audit_add_columns([
    'branch_id' => $branchId,
    'first_name' => 'LocateLeader',
    'last_name' => $uniq,
    'email' => 'loc.leader.' . $uniq . '@noxradius.test',
    'position' => 'Team Leader',
    'status' => 'active',
]));
$memberEmp = db_insert('employees', audit_add_columns([
    'branch_id' => $branchId,
    'first_name' => 'LocateMember',
    'last_name' => $uniq,
    'email' => 'loc.member.' . $uniq . '@noxradius.test',
    'position' => 'Technician',
    'status' => 'active',
]));
$lonerEmp = db_insert('employees', audit_add_columns([
    'branch_id' => $branchId,
    'first_name' => 'LocateLoner',
    'last_name' => $uniq,
    'email' => 'loc.loner.' . $uniq . '@noxradius.test',
    'position' => 'Technician',
    'status' => 'active',
]));

$leaderUid = db_insert('users', audit_add_columns([
    'username' => 'tl_lead_' . $uniq,
    'password_hash' => password_hash('Secret123', PASSWORD_DEFAULT),
    'full_name' => 'Locate Leader',
    'email' => 'tl.lead.' . $uniq . '@noxradius.test',
    'role' => 'field_leader',
    'is_active' => 1,
]));
$memberUid = db_insert('users', audit_add_columns([
    'username' => 'tl_mem_' . $uniq,
    'password_hash' => password_hash('Secret123', PASSWORD_DEFAULT),
    'full_name' => 'Locate Member',
    'email' => 'tl.mem.' . $uniq . '@noxradius.test',
    'role' => 'field_leader',
    'is_active' => 1,
]));

// link employees to users; loner stays without a user (no location possible)
db_query('UPDATE employees SET user_id = :uid WHERE id = :id', ['uid' => $leaderUid, 'id' => $leaderEmp]);
db_query('UPDATE employees SET user_id = :uid WHERE id = :id', ['uid' => $memberUid, 'id' => $memberEmp]);

// composition: leader + member + a member with no user/location
db_insert('team_members', ['team_id' => $teamId, 'employee_id' => $leaderEmp, 'team_role' => 'team_leader']);
db_insert('team_members', ['team_id' => $teamId, 'employee_id' => $memberEmp, 'team_role' => 'team_member']);
db_insert('team_members', ['team_id' => $teamId, 'employee_id' => $lonerEmp, 'team_role' => 'team_member']);

// subscriber(s) with GPS for the repair pins
$subA = db_insert('subscribers', [
    'first_name' => 'Locate', 'last_name' => 'Subscriber',
    'barangay' => 'Test Barangay', 'city' => 'Cagayan de Oro City', 'province' => 'Misamis Oriental',
    'branch_id' => $branchId,
    'pppoe_username' => 'loc_sub_' . $uniq, 'radius_password' => 'pw',
    'latitude' => 8.4822, 'longitude' => 124.6472,
]);
$subB = db_insert('subscribers', [
    'first_name' => 'Locate', 'last_name' => 'Other',
    'barangay' => 'Other Barangay', 'city' => 'Cagayan de Oro City', 'province' => 'Misamis Oriental',
    'branch_id' => $otherBranchId,
    'pppoe_username' => 'loc_subb_' . $uniq, 'radius_password' => 'pw',
    'latitude' => 8.5000, 'longitude' => 124.6600,
]);

$tOpen = db_insert('tickets', ['subscriber_id' => $subA, 'subject' => 'Open ' . $uniq, 'type' => 'repair', 'status' => 'open', 'branch_id' => $branchId, 'team_id' => $teamId]);
$tClosed = db_insert('tickets', ['subscriber_id' => $subA, 'subject' => 'Closed ' . $uniq, 'type' => 'repair', 'status' => 'closed', 'branch_id' => $branchId, 'team_id' => $teamId]);
$tInstall = db_insert('tickets', ['subscriber_id' => $subA, 'subject' => 'Install ' . $uniq, 'type' => 'install', 'status' => 'open', 'branch_id' => $branchId, 'team_id' => $teamId]);
$tOther = db_insert('tickets', ['subscriber_id' => $subB, 'subject' => 'Other ' . $uniq, 'type' => 'repair', 'status' => 'open', 'branch_id' => $otherBranchId]);

check('seed data created', (int) $teamId > 0 && (int) $leaderEmp > 0 && (int) $memberEmp > 0 && (int) $tOpen > 0);

// ------------------------------------------------------------------- helpers
function run_tech_post(array $post, int $uid, string $csrf, string $endpoint): array
{
    $runner = 'C:\Users\PON\AppData\Local\Temp\opencode\tech_runner.php';
    $enc = base64_encode(json_encode($post));
    $out = shell_exec('php ' . escapeshellarg($runner) . ' ' . escapeshellarg($enc) . ' ' . escapeshellarg((string) $uid) . ' ' . escapeshellarg($csrf) . ' ' . escapeshellarg($endpoint));
    $brace = strpos((string) $out, '{');
    $json = $brace !== false ? json_decode(substr((string) $out, $brace), true) : null;
    return is_array($json) ? $json : ['success' => false, 'message' => trim((string) $out)];
}

function run_auth_post(array $post, int $uid, string $csrf, string $endpoint, string $role = 'field_leader'): array
{
    $runner = 'C:\Users\PON\AppData\Local\Temp\opencode\admin_runner.php';
    $enc = base64_encode(json_encode($post));
    $out = shell_exec('php ' . escapeshellarg($runner) . ' ' . escapeshellarg($enc) . ' ' . escapeshellarg((string) $uid) . ' ' . escapeshellarg($csrf) . ' ' . escapeshellarg($endpoint) . ' ' . escapeshellarg($role));
    $brace = strpos((string) $out, '{');
    $json = $brace !== false ? json_decode(substr((string) $out, $brace), true) : null;
    return is_array($json) ? $json : ['success' => false, 'message' => trim((string) $out)];
}

// ------------------------------------------- write path auto-fills branch_id
// Seed older/newer fixes first so the endpoint broadcast below becomes the
// latest fix per user (the map must pin the newest broadcast).
db_insert('team', ['user_id' => $leaderUid, 'branch_id' => $branchId, 'latitude' => 14.1000, 'longitude' => 121.0000]);
db_insert('team', ['user_id' => $leaderUid, 'branch_id' => $branchId, 'latitude' => 14.7000, 'longitude' => 121.0500]);
db_insert('team', ['user_id' => $memberUid, 'branch_id' => $branchId, 'latitude' => 14.8000, 'longitude' => 121.0800]);

$locEndpoint = $root . '/ajax/technician/location_update.php';
$r = run_tech_post(['employee_id' => (string) $leaderEmp, 'team_role' => 'leader', 'latitude' => '15.6011', 'longitude' => '120.9842'], $leaderUid, $csrf, $locEndpoint);
check('location update succeeds', ($r['success'] ?? null) === true);

$teamFix = db_fetch_one('SELECT branch_id, latitude, longitude FROM team WHERE user_id = :uid ORDER BY id DESC LIMIT 1', ['uid' => $leaderUid]);
check('team fix stores auto-filled branch_id', $teamFix !== null && (int) $teamFix['branch_id'] === (int) $branchId);
check('team fix stores coordinates', $teamFix !== null && (float) $teamFix['latitude'] === 15.6011 && (float) $teamFix['longitude'] === 120.9842);
$legacyFix = db_fetch_one('SELECT latitude, longitude FROM technician_locations WHERE by_user_id = :uid ORDER BY id DESC LIMIT 1', ['uid' => $leaderUid]);
check('dual-write keeps technician_locations', $legacyFix !== null && (float) $legacyFix['latitude'] === 15.6011);

// ------------------------------------------------ read endpoint: role gating
$tlEndpoint = $root . '/ajax/tickets/team_location.php';
$r = run_auth_post(['branch_id' => (string) $branchId], 1, $csrf, $tlEndpoint, 'admin');
check('admin can read team location', ($r['success'] ?? null) === true);

// a non-admin role (e.g. field_leader) is rejected
$r = run_auth_post(['branch_id' => (string) $branchId], $leaderUid, $csrf, $tlEndpoint, 'field_leader');
check('non-admin is rejected by team location endpoint', ($r['success'] ?? null) === false);

// ------------------------------------------------ read endpoint: branch data
$r = run_auth_post(['branch_id' => (string) $branchId], $leaderUid, $csrf, $tlEndpoint, 'admin');
check('admin can read the branch team data', ($r['success'] ?? null) === true);

$teams = $r['teams'] ?? [];
check('endpoint returns the branch team', count($teams) === 1 && (int) ($teams[0]['id'] ?? 0) === (int) $teamId);
$team = $teams[0] ?? [];
check('team carries ticket counts', (int) ($team['ticket_count'] ?? -1) === 3 && (int) ($team['open_count'] ?? -1) === 2);

$members = $team['members'] ?? [];
check('team carries its full composition', count($members) === 3);
$byEmp = [];
foreach ($members as $m) {
    $byEmp[(int) ($m['employee_id'] ?? 0)] = $m;
}
check('leader is flagged leader with latest fix', isset($byEmp[$leaderEmp]) && $byEmp[$leaderEmp]['position'] === 'leader' && (float) $byEmp[$leaderEmp]['latitude'] === 15.6011 && (float) $byEmp[$leaderEmp]['longitude'] === 120.9842);
check('member is pinned at its own fix', isset($byEmp[$memberEmp]) && (float) $byEmp[$memberEmp]['latitude'] === 14.8000 && (float) $byEmp[$memberEmp]['longitude'] === 121.0800);
check('member without user/location returned as no-location', isset($byEmp[$lonerEmp]) && $byEmp[$lonerEmp]['user_id'] === null && $byEmp[$lonerEmp]['latitude'] === null && $byEmp[$lonerEmp]['longitude'] === null);

$repairs = $r['repairs'] ?? [];
$repairIds = array_map('intval', array_column($repairs, 'id'));
check('repairs include every branch repair ticket', in_array($tOpen, $repairIds, true) && in_array($tClosed, $repairIds, true));
check('repairs exclude install tickets', !in_array($tInstall, $repairIds, true));
check('repairs exclude other branches', !in_array($tOther, $repairIds, true));
$repair0 = $repairs[0] ?? [];
check('repair pin carries subscriber location', isset($repair0['subscriber_name']) && isset($repair0['latitude']) && isset($repair0['longitude']));

// ------------------------------------------------ read endpoint: filters
$r = run_auth_post(['branch_id' => (string) $branchId, 'team_id' => (string) $teamId], $leaderUid, $csrf, $tlEndpoint, 'admin');
$filtered = $r['teams'] ?? [];
check('team_id filter narrows to the chosen team', count($filtered) === 1 && (int) ($filtered[0]['id'] ?? 0) === (int) $teamId);

$r = run_auth_post(['branch_id' => (string) $otherBranchId], $leaderUid, $csrf, $tlEndpoint, 'admin');
$otherTeams = $r['teams'] ?? [];
$otherRepairs = array_map('intval', array_column($r['repairs'] ?? [], 'id'));
check('branch filter shows only that branch teams', count($otherTeams) === 0);
check('branch filter switches repairs to that branch', in_array($tOther, $otherRepairs, true) && !in_array($tOpen, $otherRepairs, true));

// ---------------------------------------------------------------- endpoint surface
$src = file_get_contents($tlEndpoint);
check('team location endpoint restricts to admin only', strpos((string) $src, "auth_require_role('admin')") !== false);
check('team location endpoint lists teams', strpos((string) $src, 'FROM teams') !== false);
check('team location endpoint reads composition', strpos((string) $src, 'FROM team_members') !== false);
check('team location endpoint picks latest fix per member', strpos((string) $src, 'MAX(t2.id) FROM team t2') !== false);
check('team location endpoint returns repair pins', strpos((string) $src, "'repairs'") !== false && strpos((string) $src, 'sub_lat') !== false);

// ---------------------------------------------------------------- write path surface
$locSrc = file_get_contents($locEndpoint);
check('write path resolves branch from user info', strpos((string) $locSrc, 'FROM employees WHERE user_id = :uid') !== false);
check('write path stores branch_id into team', strpos((string) $locSrc, "'branch_id' => \$branchId") !== false);

// ---------------------------------------------------------------- map JS surface
$js = file_get_contents($root . '/assets/js/team-location-map.js');
check('map js targets teamMapModal', strpos((string) $js, 'teamMapModal') !== false);
check('map js loads team_location endpoint', strpos((string) $js, 'team_location.php') !== false);
check('map js populates teamList', strpos((string) $js, '$("#teamList")') !== false);
check('map js exposes NXTeamMap', strpos((string) $js, 'window.NXTeamMap') !== false);
check('map js renders team pins red', strpos((string) $js, 'TEAM_RED') !== false);
check('map js colors repairs by status', strpos((string) $js, 'repairColor') !== false);
check('map js handles members without location', strpos((string) $js, 'No location yet') !== false);

// ---------------------------------------------------------------- page surface
$page = str_replace(["\r\n", "\r"], "\n", (string) file_get_contents($root . '/pages/tickets/new.php'));
check('page gates locate by admin only', strpos((string) $page, "$canLocateTeam = auth_user_role() === 'admin'") !== false);
check('page has repair locate button', strpos((string) $page, 'id="locateTeamBtn"') !== false);
check('page has install locate button', strpos((string) $page, 'id="locateTeamBtnInstall"') !== false);
check('page labels the picker Assign Team', strpos((string) $page, 'Assign Team') !== false);
check('page labels button Locate Team', strpos((string) $page, 'Locate Team') !== false);
check('page removed Assigned Field Leader / Locate Field Leader', strpos((string) $page, 'Assigned Field Leader') === false && strpos((string) $page, 'Locate Field Leader') === false);
check('page wires buttons to NXTeamMap', strpos((string) $page, 'window.NXTeamMap.open') !== false);
check('page loads team-location-map.js', strpos((string) $page, 'team-location-map.js') !== false && strpos((string) $page, 'field-leader-map.js') === false);
check('page renders team map modal', strpos((string) $page, '<div id="teamMap"></div>') !== false && strpos((string) $page, 'id="teamListWrap"') !== false);

// ---------------------------------------------------------------- crud.js surface
$crud = file_get_contents($root . '/assets/js/crud.js');
check('crud submits repair team_id', strpos((string) $crud, 'data.team_id = $("#repair_team_id").val()') !== false);
check('crud submits install team_id', strpos((string) $crud, 'data.team_id = $("#team_id").val()') !== false);
check('crud no longer submits a field leader', strpos((string) $crud, 'repair_assigned_to') === false && strpos((string) $crud, 'data.assigned_to') === false);

// ---------------------------------------------------------------- cleanup
db_delete('tickets', 'id IN (:a, :b, :c, :d)', ['a' => $tOpen, 'b' => $tClosed, 'c' => $tInstall, 'd' => $tOther]);
db_delete('technician_locations', 'by_user_id = :uid', ['uid' => $leaderUid]);
db_delete('team', 'user_id IN (:l, :m)', ['l' => $leaderUid, 'm' => $memberUid]);
db_delete('team_members', 'team_id = :tid', ['tid' => $teamId]);
db_delete('employees', 'id IN (:e1, :e2, :e3)', ['e1' => $leaderEmp, 'e2' => $memberEmp, 'e3' => $lonerEmp]);
db_delete('users', 'id IN (:l, :m)', ['l' => $leaderUid, 'm' => $memberUid]);
db_delete('teams', 'id = :tid', ['tid' => $teamId]);
db_delete('subscribers', 'id IN (:a, :b)', ['a' => $subA, 'b' => $subB]);
db_delete('branches', 'id IN (:a, :b)', ['a' => $branchId, 'b' => $otherBranchId]);
check('temp data cleaned up', db_fetch_one('SELECT id FROM users WHERE id = :uid', ['uid' => $leaderUid]) === null);

$output = ob_get_clean();
echo ($pass + $fail) . " checks: $pass passed, $fail failed\n";
echo $output;
exit($fail === 0 ? 0 : 1);
