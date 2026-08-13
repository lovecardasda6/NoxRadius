<?php

declare(strict_types=1);

/**
 * Tests for the daily team roster feature on the technician dashboard:
 *   - team_rosters table + helpers (team_roster_for_date, team_roster_employees)
 *   - roster_save.php validation (bad date, missing leader, invalid/inactive
 *     employee, leader also listed as member)
 *   - save / reassign / restore behavior and audit logging
 *   - dashboard markup exposes leader + member selects
 */

error_reporting(E_ALL & ~E_NOTICE & ~E_DEPRECATED);
ob_start();

session_start();
$_SESSION['tech_user_id'] = 41;
$_SESSION['tech_user'] = ['id' => 41, 'username' => 'leader', 'full_name' => 'Ramon Bautista', 'email' => '', 'role' => 'field_leader'];

require __DIR__ . '/../config/config.php';
require __DIR__ . '/../config/database.php';
require __DIR__ . '/../helpers/teams.php';
require __DIR__ . '/../helpers/technician.php';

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
$date = '2026-08-13';
$csrf = bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrf;

// ---------------------------------------------------------------- files
check('roster endpoint exists', is_file($root . '/ajax/technician/roster_save.php'));
check('roster helpers in teams.php', strpos(file_get_contents($root . '/helpers/teams.php'), 'team_roster_for_date') !== false);

// ---------------------------------------------------------------- migration
$mig = db_fetch_one('SELECT filename FROM migrations WHERE filename = :f', ['f' => '20260813140000_create_team_rosters.sql']);
check('roster migration recorded', $mig !== null);
$mig2 = db_fetch_one('SELECT filename FROM migrations WHERE filename = :f', ['f' => '20260813150000_create_team_compositions.sql']);
check('composition migration recorded', $mig2 !== null);
$compCols = db_fetch_all("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'team_compositions' AND COLUMN_NAME IN ('employee_id','team_role')");
check('team_compositions has employee/role columns', count($compCols) === 2);

// ---------------------------------------------------------------- helpers
$employees = team_roster_employees();
check('team_roster_employees returns active employees', is_array($employees) && count($employees) > 0);
check('roster employee has id+name', (int) ($employees[0]['id'] ?? 0) > 0 && (($employees[0]['name'] ?? '') !== ''));

$leaders = team_roster_by_role(['field_leader']);
$members = team_roster_by_role(['technician']);
check('team_roster_by_role field_leader finds Ramon', array_search(9, array_map(fn($e) => (int) $e['id'], $leaders), true) !== false);
check('team_roster_by_role technician finds Carlo', array_search(10, array_map(fn($e) => (int) $e['id'], $members), true) !== false);
check('no overlap between leader and member lists', array_intersect(array_map(fn($e) => (int) $e['id'], $leaders), array_map(fn($e) => (int) $e['id'], $members)) === []);

// ---------------------------------------------------------------- endpoint (simulate POST)
function run_roster_post(array $post): array
{
    $runner = 'C:\Users\PON\AppData\Local\Temp\opencode\roster_runner.php';
    $enc = base64_encode(json_encode($post));
    $out = shell_exec('php ' . escapeshellarg($runner) . ' ' . escapeshellarg($enc));
    $brace = strpos((string) $out, '{');
    $json = $brace !== false ? json_decode(substr((string) $out, $brace), true) : null;
    return is_array($json) ? $json : ['success' => false, 'message' => trim((string) $out)];
}

// invalid employee id rejected
$r = run_roster_post(['leader_id' => '99999', 'member_ids' => ['10']]);
check('invalid leader id rejected', ($r['success'] ?? null) === false);

// invalid member id rejected
$r = run_roster_post(['leader_id' => '9', 'member_ids' => ['10', '88888']]);
check('invalid member id rejected', ($r['success'] ?? null) === false);

// leader duplicated as member (auto-dedup)
$r = run_roster_post(['leader_id' => '9', 'member_ids' => ['9', '10']]);
check('leader-as-member dedup succeeds', ($r['success'] ?? null) === true);

// valid save
$r = run_roster_post(['leader_id' => '9', 'member_ids' => ['10']]);
check('valid save success', ($r['success'] ?? null) === true);

$roster = team_composition();
$lc = 0;
foreach ($roster as $row) {
    if ($row['team_role'] === 'team_leader') {
        $lc++;
    }
}
check('composition has exactly one leader', $lc === 1);

// reassign (swap leader/member)
$r = run_roster_post(['leader_id' => '10', 'member_ids' => ['9']]);
check('reassign (swap) success', ($r['success'] ?? null) === true);
$roster = team_composition();
$leader = null;
$members = [];
foreach ($roster as $row) {
    if ($row['team_role'] === 'team_leader') {
        $leader = (int) $row['employee_id'];
    } else {
        $members[] = (int) $row['employee_id'];
    }
}
check('leader swapped to employee 10', $leader === 10);
check('member now employee 9', in_array(9, $members, true));

// leader-only is allowed (no members on duty)
$r = run_roster_post(['leader_id' => '9']);
check('leader-only composition allowed', ($r['success'] ?? null) === true);
$roster = team_composition();
check('leader-only stored', count($roster) === 1 && $roster[0]['team_role'] === 'team_leader');

// member-only is allowed (no leader on duty)
$r = run_roster_post(['member_ids' => ['10']]);
check('member-only composition allowed', ($r['success'] ?? null) === true);
$roster = team_composition();
check('member-only stored', count($roster) === 1 && $roster[0]['team_role'] === 'team_member');

// empty composition is allowed (nobody on duty)
$r = run_roster_post([]);
check('empty composition allowed', ($r['success'] ?? null) === true);
check('empty composition stored', team_composition() === []);

// restore back to leader + member
$r = run_roster_post(['leader_id' => '9', 'member_ids' => ['10']]);
check('restore original success', ($r['success'] ?? null) === true);

// ---------------------------------------------------------------- audit
$audit = db_fetch_one(
    'SELECT user_id, username, module, action FROM audit_logs
     WHERE module = "teams" AND action = "update" AND description LIKE :d ORDER BY id DESC LIMIT 1',
    ['d' => '%composition%']
);
check('audit records composition update', $audit !== null && ($audit['module'] ?? '') === 'teams');
check('audit actor is tech user leader', ($audit['username'] ?? '') === 'leader' && (int) ($audit['user_id'] ?? 0) === 41);

// ---------------------------------------------------------------- dashboard markup
$dash = file_get_contents($root . '/pages/technician/dashboard.php');
check('dashboard has Team Composition card', strpos($dash, 'Team Composition') !== false);
check('no roster date input', strpos($dash, 'name="roster_date"') === false);
check('leader column is col-md-4', strpos($dash, 'col-12 col-md-4') !== false);
check('member column is col-md-8', strpos($dash, 'col-12 col-md-8') !== false);
check('dashboard has leader select', strpos($dash, 'id="leader_id"') !== false);
check('dashboard has member checkbox table', strpos($dash, 'id="member_ids"') !== false && strpos($dash, 'type="checkbox"') !== false);
check('dashboard splits leaders/members by role', strpos($dash, "team_roster_by_role(['field_leader'])") !== false && strpos($dash, "team_roster_by_role(['technician'])") !== false);
check('roster rendered as table', strpos($dash, 'id="rosterSummary"') !== false && strpos($dash, '<thead>') !== false);
check('roster table has position column', strpos($dash, 'Role</th>') !== false);
check('leader labelled optional', strpos($dash, 'optional') !== false);

// ---------------------------------------------------------------- audit helper fallback
$auditPhp = file_get_contents($root . '/helpers/audit.php');
check('audit_log falls back to tech session', strpos($auditPhp, 'tech_user') !== false);

// ---------------------------------------------------------------- output
$output = ob_get_clean();
echo ($pass + $fail) . " checks: $pass passed, $fail failed\n";
echo $output;
exit($fail === 0 ? 0 : 1);