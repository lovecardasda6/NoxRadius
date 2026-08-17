<?php

declare(strict_types=1);

/**
 * Tests for the technician tracking feature:
 *   - technicians + technician_locations tables (migration)
 *   - tickets.team_id (ticket-to-team assignment)
 *   - teams.php helpers (technician_candidates, technicians_for_date,
 *     technician_latest_locations, teams_for_branch)
 *   - ajax/technician/composition_save.php (validation, GPS, scoping, replace)
 *   - ajax/technician/location_update.php (validation, persistence)
 *   - technician dashboard markup + technician.js wiring
 *   - ticket form / save team assignment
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
require __DIR__ . '/../helpers/technician.php';
require __DIR__ . '/../helpers/teams.php';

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
$today = date('Y-m-d');

// ---------------------------------------------------------------- files
check('composition endpoint exists', is_file($root . '/ajax/technician/composition_save.php'));
check('location endpoint exists', is_file($root . '/ajax/technician/location_update.php'));

// ---------------------------------------------------------------- migration
$mig = db_fetch_one('SELECT filename FROM migrations WHERE filename = :f', ['f' => '20260814150000_create_technicians_tracking.sql']);
check('tracking migration recorded', $mig !== null);

$techCols = array_column(db_fetch_all('SHOW COLUMNS FROM technicians'), 'Field');
check('technicians has employee_id', in_array('employee_id', $techCols, true));
check('technicians has gps_coordinate', in_array('gps_coordinate', $techCols, true));
check('technicians has team_role', in_array('team_role', $techCols, true));
check('technicians has by_user_id', in_array('by_user_id', $techCols, true));
check('technicians has work_date', in_array('work_date', $techCols, true));

$locCols = array_column(db_fetch_all('SHOW COLUMNS FROM technician_locations'), 'Field');
check('locations has latitude', in_array('latitude', $locCols, true));
check('locations has longitude', in_array('longitude', $locCols, true));
check('locations has by_user_id', in_array('by_user_id', $locCols, true));

$tickCols = array_column(db_fetch_all('SHOW COLUMNS FROM tickets'), 'Field');
check('tickets has team_id', in_array('team_id', $tickCols, true));

// ---------------------------------------------------------------- helpers
$candidates = technician_candidates();
check('technician_candidates returns array', is_array($candidates));
check('candidate rows have id+name', count($candidates) === 0 || ((int) ($candidates[0]['id'] ?? 0) > 0 && (($candidates[0]['name'] ?? '') !== '')));
check('technicians_for_date empty for unknown user', technicians_for_date(999999, $today) === []);
check('technician_latest_locations empty for unknown user', technician_latest_locations(999999) === []);
check('teams_for_branch empty for branch 0', teams_for_branch(0) === []);

// ---------------------------------------------------------------- dashboard
$dash = file_get_contents($root . '/pages/technician/dashboard.php');
check('dashboard has Today Composition table', strpos($dash, 'id="todayCompositionTable"') !== false);
check('dashboard has select leader button', strpos($dash, 'id="selectLeaderBtn"') !== false);
check('dashboard has select member button', strpos($dash, 'id="selectMemberBtn"') !== false);
check('dashboard has picker modal', strpos($dash, 'id="techPickerModal"') !== false);
check('dashboard has gps status elements', strpos($dash, 'id="gpsCoordsText"') !== false && strpos($dash, 'id="gpsSendNowBtn"') !== false);
check('dashboard embeds composition url', strpos($dash, 'NX_COMPOSITION_URL') !== false);
check('dashboard embeds location url', strpos($dash, 'NX_LOCATION_URL') !== false);
check('dashboard embeds gps interval', strpos($dash, 'NX_GPS_INTERVAL_MS') !== false);
check('dashboard embeds today composition', strpos($dash, 'NX_TODAY_COMPOSITION') !== false);
check('dashboard loads sweetalert2', strpos($dash, 'sweetalert2@11') !== false);
check('dashboard embeds candidates', strpos($dash, 'NX_TECH_CANDIDATES') !== false);
check('old roster card removed', strpos($dash, 'rosterSaveBtn') === false && strpos($dash, 'NX_ROSTER_URL') === false);

// ---------------------------------------------------------------- technician.js
$js = file_get_contents($root . '/assets/js/technician.js');
check('js inits composition table', strpos($js, 'initCompositionTable') !== false);
check('js renders composition in place', strpos($js, 'renderCompositionTable()') !== false);
check('js refreshes composition from server', strpos($js, 'res.composition || []') !== false);
check('js preserves team on next pick', strpos($js, 'currentMembers().concat') !== false);
check('js inits picker', strpos($js, 'initTechPicker') !== false);
check('js inits gps broadcast', strpos($js, 'initGpsBroadcast') !== false);
check('js uses getCurrentPosition', strpos($js, 'getCurrentPosition') !== false);
check('js rebroadcasts on visibility', strpos($js, 'visibilitychange') !== false);
check('js has manual broadcast button', strpos($js, 'gpsSendNowBtn') !== false);
check('js has remove button handler', strpos($js, 'btn-remove-tech') !== false);

// ---------------------------------------------------------------- ticket form
$new = file_get_contents($root . '/pages/tickets/new.php');
check('ticket form has repair team select', strpos($new, 'id="repair_team_id"') !== false);
check('ticket form has install team select', strpos($new, 'id="team_id"') !== false);
check('ticket form embeds teams', strpos($new, 'TICKET_TEAMS') !== false);
check('ticket form no longer embeds team-member to leader payload', strpos($new, 'TICKET_TEAM_MEMBERS') === false && strpos($new, 'repair_assigned_to') === false);

$save = file_get_contents($root . '/ajax/tickets/save.php');
check('ticket save validates team', strpos($save, 'Selected team does not exist or is inactive.') !== false);
check('ticket save validates team branch', strpos($save, 'does not belong to the assigned branch') !== false);
check('ticket save stores team_id', strpos($save, "'team_id' => \$teamId > 0 ? \$teamId : null") !== false);

$view = file_get_contents($root . '/pages/tickets/view.php');
check('ticket view joins team', strpos($view, 'LEFT JOIN teams tm ON tm.id = t.team_id') !== false);

// ---------------------------------------------------------------- DB round trip
// The POST endpoints run in a separate PHP process (own connection), so the
// setup rows must be committed before invoking them. Everything created here
// is deleted at the end.
$uniq = getmypid();

$branchId = db_insert('branches', audit_add_columns([
    'name' => 'Tech Branch ' . $uniq,
    'code' => 'TB' . random_int(100, 999),
    'address' => 'Test',
    'city' => 'Test',
    'status' => 'active',
]));

$leaderEmpId = db_insert('employees', audit_add_columns([
    'branch_id' => $branchId,
    'first_name' => 'Leader',
    'last_name' => 'One' . $uniq,
    'email' => 'leader.' . $uniq . '@noxradius.test',
    'position' => 'Team Leader',
    'status' => 'active',
]));
$memberEmpId = db_insert('employees', audit_add_columns([
    'branch_id' => $branchId,
    'first_name' => 'Member',
    'last_name' => 'Two' . $uniq,
    'email' => 'member.' . $uniq . '@noxradius.test',
    'position' => 'Technician',
    'status' => 'active',
]));
check('test branch + employees created', (int) $branchId > 0 && (int) $leaderEmpId > 0 && (int) $memberEmpId > 0);

$uid = db_insert('users', audit_add_columns([
    'username' => 'fl_' . $uniq,
    'password_hash' => password_hash('Secret123', PASSWORD_DEFAULT),
    'full_name' => 'Field Leader',
    'email' => 'fl.' . $uniq . '@noxradius.test',
    'role' => 'field_leader',
    'is_active' => 1,
]));
check('field leader user created', (int) $uid > 0);

function run_tech_post(array $post, int $uid, string $csrf, string $endpoint): array
{
    $runner = 'C:\Users\PON\AppData\Local\Temp\opencode\tech_runner.php';
    $enc = base64_encode(json_encode($post));
    $out = shell_exec('php ' . escapeshellarg($runner) . ' ' . escapeshellarg($enc) . ' ' . escapeshellarg((string) $uid) . ' ' . escapeshellarg($csrf) . ' ' . escapeshellarg($endpoint));
    $brace = strpos((string) $out, '{');
    $json = $brace !== false ? json_decode(substr((string) $out, $brace), true) : null;
    return is_array($json) ? $json : ['success' => false, 'message' => trim((string) $out)];
}

$compEndpoint = $root . '/ajax/technician/composition_save.php';
$locEndpoint = $root . '/ajax/technician/location_update.php';

// composition_save: invalid employee rejected
$r = run_tech_post(['leader_id' => '99999'], $uid, $csrf, $compEndpoint);
check('composition rejects invalid employee', ($r['success'] ?? null) === false);

// composition_save: invalid gps rejected
$r = run_tech_post(['leader_id' => (string) $leaderEmpId, 'gps_coordinate' => 'abc,xyz'], $uid, $csrf, $compEndpoint);
check('composition rejects invalid gps', ($r['success'] ?? null) === false);

// composition_save: leader duplicated as member (auto-dedup)
$r = run_tech_post(['leader_id' => (string) $leaderEmpId, 'member_ids' => [$leaderEmpId, $memberEmpId], 'gps_coordinate' => '14.6011,120.9842'], $uid, $csrf, $compEndpoint);
check('composition leader-as-member dedup succeeds', ($r['success'] ?? null) === true);

$comp = technicians_for_date($uid, $today);
check('composition has exactly one leader', count(array_filter($comp, fn($x) => $x['team_role'] === 'leader')) === 1);
check('composition has one member', count(array_filter($comp, fn($x) => $x['team_role'] === 'member')) === 1);
check('composition scoped to user+date', count($comp) === 2 && (int) $comp[0]['by_user_id'] === $uid);
check('gps coordinate stored on composition', $comp[0]['gps_coordinate'] === '14.6011,120.9842' || $comp[1]['gps_coordinate'] === '14.6011,120.9842');

$initLoc = db_fetch_all(
    'SELECT employee_id, latitude, longitude, by_user_id FROM technician_locations WHERE by_user_id = :uid ORDER BY id DESC LIMIT 2',
    ['uid' => $uid]
);
check('initial gps location recorded', count($initLoc) === 2 && (float) $initLoc[0]['latitude'] === 14.6011);

check('other user sees no composition', technicians_for_date($uid + 5000, $today) === []);

// replace today's composition with leader only
$r = run_tech_post(['leader_id' => (string) $leaderEmpId, 'gps_coordinate' => '14.61,121.00'], $uid, $csrf, $compEndpoint);
check('composition replace succeeds', ($r['success'] ?? null) === true);
$comp = technicians_for_date($uid, $today);
check('composition replaced (1 active)', count($comp) === 1 && $comp[0]['team_role'] === 'leader');

// location_update: invalid latitude
$r = run_tech_post(['latitude' => '999', 'longitude' => '120'], $uid, $csrf, $locEndpoint);
check('location rejects invalid latitude', ($r['success'] ?? null) === false);

// location_update: invalid employee
$r = run_tech_post(['employee_id' => '88888', 'latitude' => '14.6', 'longitude' => '121'], $uid, $csrf, $locEndpoint);
check('location rejects invalid employee', ($r['success'] ?? null) === false);

// location_update: valid
$r = run_tech_post(['employee_id' => (string) $leaderEmpId, 'team_role' => 'leader', 'latitude' => '14.6022', 'longitude' => '120.9899'], $uid, $csrf, $locEndpoint);
check('location update succeeds', ($r['success'] ?? null) === true);

$latest = technician_latest_locations($uid);
check('latest location helper returns broadcast', count($latest) >= 1 && (float) $latest[0]['latitude'] === 14.6022 && (float) $latest[0]['longitude'] === 120.9899);

// ticket team assignment round trip
$teamId = db_insert('teams', audit_add_columns([
    'branch_id' => $branchId,
    'name' => 'Tech Team ' . $uniq,
    'description' => 'Temp',
    'is_active' => 1,
]));
check('team created', (int) $teamId > 0);
check('teams_for_branch finds team', array_map('intval', array_column(teams_for_branch($branchId), 'id')) === [(int) $teamId]);
check('teams_for_branch empty for other branch', teams_for_branch($branchId + 5000) === []);

$subId = db_insert('subscribers', audit_add_columns([
    'first_name' => 'Sub',
    'last_name' => 'Team' . $uniq,
    'barangay' => 'T',
    'city' => 'T',
    'province' => 'T',
    'plan_id' => (int) db_fetch_one('SELECT id FROM internet_plans WHERE deleted_at IS NULL ORDER BY id LIMIT 1')['id'],
    'pppoe_username' => 'sub_team_' . $uniq,
    'radius_password' => 'secret',
]));
$ticketId = db_insert('tickets', audit_add_columns([
    'subscriber_id' => $subId,
    'subject' => 'Team ticket',
    'status' => 'open',
    'priority' => 'medium',
    'type' => 'repair',
    'branch_id' => $branchId,
    'team_id' => $teamId,
]));
check('ticket created with team_id', (int) $ticketId > 0);
$t = db_fetch_one('SELECT team_id, branch_id FROM tickets WHERE id = :id', ['id' => $ticketId]);
check('ticket team_id persisted', (int) $t['team_id'] === (int) $teamId && (int) $t['branch_id'] === (int) $branchId);

// ---------------------------------------------------------------- cleanup
db_delete('technician_locations', 'by_user_id = :uid', ['uid' => $uid]);
db_delete('technicians', 'by_user_id = :uid', ['uid' => $uid]);
db_delete('tickets', 'subscriber_id = :sid', ['sid' => $subId]);
db_delete('subscribers', 'id = :sid', ['sid' => $subId]);
db_delete('teams', 'id = :tid', ['tid' => $teamId]);
db_delete('employees', 'id IN (:e1, :e2)', ['e1' => $leaderEmpId, 'e2' => $memberEmpId]);
db_delete('users', 'id = :uid', ['uid' => $uid]);
db_delete('branches', 'id = :bid', ['bid' => $branchId]);
check('temp data cleaned up', technicians_for_date($uid, $today) === [] && db_fetch_one('SELECT id FROM branches WHERE id = :bid', ['bid' => $branchId]) === null);

$output = ob_get_clean();
echo ($pass + $fail) . " checks: $pass passed, $fail failed\n";
echo $output;
exit($fail === 0 ? 0 : 1);
