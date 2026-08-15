<?php

declare(strict_types=1);

/**
 * Tests for tagging each collected payment with the day's team composition
 * (team leader + members):
 *   - migration adds team_leader_id + team_member_ids to technician_payments
 *   - payment_save.php captures the collector's composition for the day
 *   - technician_payment_list() decodes the team snapshot with names
 *   - billing + finance detail tables expose a Team column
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
require __DIR__ . '/../helpers/payments.php';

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

// ---------------------------------------------------------------- migration
$mig = db_fetch_one('SELECT filename FROM migrations WHERE filename = :f', ['f' => '20260814170000_add_team_composition_to_technician_payments.sql']);
check('team composition migration recorded', $mig !== null);

$payCols = array_column(db_fetch_all('SHOW COLUMNS FROM technician_payments'), 'Field');
check('technician_payments has team_leader_id', in_array('team_leader_id', $payCols, true));
check('technician_payments has team_member_ids', in_array('team_member_ids', $payCols, true));

// ---------------------------------------------------------------- page markup
$bill = file_get_contents($root . '/pages/technician/billing.php');
check('billing table has Team column', strpos($bill, '<th>Team</th>') !== false);
check('billing renders team leader icon', strpos($bill, 'bi-star-fill') !== false && strpos($bill, 'leader_name') !== false);
check('billing renders team members', strpos($bill, 'bi-person-fill') !== false);

$detail = file_get_contents($root . '/pages/finance/technician-payment-detail.php');
check('finance detail has Team column', strpos($detail, '<th>Team</th>') !== false);

$save = file_get_contents($root . '/ajax/technician/payment_save.php');
check('payment_save uses day composition', strpos($save, "technicians_for_date") !== false);
check('payment_save stores team_leader_id', strpos($save, "'team_leader_id'") !== false);
check('payment_save stores team_member_ids', strpos($save, "'team_member_ids'") !== false);

$paymentsPhp = file_get_contents($root . '/helpers/payments.php');
check('payment list decodes team', strpos($paymentsPhp, 'team_leader_id') !== false && strpos($paymentsPhp, "'team'") !== false);

// ---------------------------------------------------------------- DB round trip
$uniq = getmypid();

$gateway = db_fetch_one('SELECT id, is_active FROM sms_gateway_config WHERE deleted_at IS NULL ORDER BY id ASC LIMIT 1');
$gatewayWasActive = (int) ($gateway['is_active'] ?? 0);
db_update('sms_gateway_config', ['is_active' => 0], 'id = :id', ['id' => (int) $gateway['id']]);

$planId = (int) db_fetch_one('SELECT id FROM internet_plans WHERE deleted_at IS NULL ORDER BY id LIMIT 1')['id'];

$branchId = db_insert('branches', audit_add_columns([
    'name' => 'Team Pay Branch ' . $uniq, 'code' => 'TP' . random_int(100, 999),
    'address' => 'Test', 'city' => 'Test', 'status' => 'active',
]));

$leaderEmpId = (int) db_insert('employees', audit_add_columns([
    'branch_id' => $branchId,
    'first_name' => 'Lead' . $uniq,
    'last_name' => 'Person',
    'email' => 'lead.' . $uniq . '@noxradius.test',
    'position' => 'Team Leader',
    'status' => 'active',
]));
$memberEmpId = (int) db_insert('employees', audit_add_columns([
    'branch_id' => $branchId,
    'first_name' => 'Team',
    'last_name' => 'Member' . $uniq,
    'email' => 'member.' . $uniq . '@noxradius.test',
    'position' => 'Technician',
    'status' => 'active',
]));
check('branch + leader + member employees created', (int) $branchId > 0 && $leaderEmpId > 0 && $memberEmpId > 0);

$uid = (int) db_insert('users', audit_add_columns([
    'username' => 'payteam' . $uniq,
    'password_hash' => password_hash('Secret123', PASSWORD_DEFAULT),
    'full_name' => 'Pay Team Leader',
    'email' => 'payteam.' . $uniq . '@noxradius.test',
    'role' => 'field_leader',
    'is_active' => 1,
]));
check('field leader user created', $uid > 0);

// The day's composition: leader + one member, as recorded on the dashboard.
db_insert('technicians', [
    'employee_id' => $leaderEmpId,
    'team_role' => 'leader',
    'by_user_id' => $uid,
    'work_date' => $today,
    'created_by' => $uid,
]);
db_insert('technicians', [
    'employee_id' => $memberEmpId,
    'team_role' => 'member',
    'by_user_id' => $uid,
    'work_date' => $today,
    'created_by' => $uid,
]);

$comp = technicians_for_date($uid, $today);
check('composition has leader + member', count($comp) === 2);
check('composition leader is the leader employee', count(array_filter($comp, fn($x) => $x['team_role'] === 'leader')) === 1);

$subId = (int) db_insert('subscribers', audit_add_columns([
    'first_name' => 'Pay' . $uniq,
    'last_name' => 'Client',
    'barangay' => 'T', 'city' => 'T', 'province' => 'T',
    'branch_id' => $branchId,
    'plan_id' => $planId,
    'status' => 'active',
    'phone' => '0919' . str_pad((string) random_int(1, 9999999), 7, '0', STR_PAD_LEFT),
    'pppoe_username' => 'payteam_' . strtolower((string) $uniq),
    'radius_password' => 'secret',
]));
check('subscriber created', $subId > 0);

function run_pay_post(array $post, int $uid, string $csrf, string $endpoint): array
{
    $runner = 'C:\Users\PON\AppData\Local\Temp\opencode\tech_runner.php';
    $enc = base64_encode(json_encode($post));
    $out = shell_exec('php ' . escapeshellarg($runner) . ' ' . escapeshellarg($enc) . ' ' . escapeshellarg((string) $uid) . ' ' . escapeshellarg($csrf) . ' ' . escapeshellarg($endpoint));
    $brace = strpos((string) $out, '{');
    $json = $brace !== false ? json_decode(substr((string) $out, $brace), true) : null;
    return is_array($json) ? $json : ['success' => false, 'message' => trim((string) $out)];
}

$saveUrl = $root . '/ajax/technician/payment_save.php';
$png = 'data:image/png;base64,iVBORw0KGgo=';

$r = run_pay_post([
    'subscriber_id' => (string) $subId,
    'amount' => '1399.00',
    'signature_data' => $png,
], $uid, $csrf, $saveUrl);
check('payment save succeeds', ($r['success'] ?? null) === true);

$pay = db_fetch_one('SELECT * FROM technician_payments WHERE collected_by = :uid AND subscriber_id = :sid AND deleted_at IS NULL', ['uid' => $uid, 'sid' => $subId]);
check('payment persisted with leader', $pay !== null && (int) $pay['team_leader_id'] === $leaderEmpId);
$memberIds = json_decode((string) ($pay['team_member_ids'] ?? '[]'), true);
check('payment persisted with member', is_array($memberIds) && in_array($memberEmpId, array_map('intval', $memberIds), true));

$list = technician_payment_list($uid);
$row = $list[0] ?? [];
check('payment list decodes team leader', ($row['team']['leader_id'] ?? null) === $leaderEmpId);
check('payment list resolves leader name', strpos((string) ($row['team']['leader_name'] ?? ''), 'Lead') !== false);
check('payment list decodes members', count($row['team']['members'] ?? []) === 1 && ($row['team']['members'][0]['id'] ?? 0) === $memberEmpId);
check('payment list resolves member name', strpos((string) ($row['team']['members'][0]['name'] ?? ''), 'Member') !== false);

// ---------------------------------------------------------------- cleanup
db_delete('technician_payment_proofs', 'payment_id IN (SELECT id FROM technician_payments WHERE collected_by = :uid)', ['uid' => $uid]);
db_delete('technician_payments', 'collected_by = :uid', ['uid' => $uid]);
db_delete('technicians', 'by_user_id = :uid', ['uid' => $uid]);
db_delete('subscribers', 'id = :sid', ['sid' => $subId]);
db_delete('employees', 'id IN (:e1, :e2)', ['e1' => $leaderEmpId, 'e2' => $memberEmpId]);
db_delete('users', 'id = :uid', ['uid' => $uid]);
db_delete('branches', 'id = :bid', ['bid' => $branchId]);
db_update('sms_gateway_config', ['is_active' => $gatewayWasActive], 'id = :id', ['id' => (int) $gateway['id']]);

check('temp data cleaned up', db_fetch_one('SELECT id FROM branches WHERE id = :bid', ['bid' => $branchId]) === null);
$gw = db_fetch_one('SELECT is_active FROM sms_gateway_config WHERE id = :id', ['id' => (int) $gateway['id']]);
check('sms gateway restored', (int) $gw['is_active'] === $gatewayWasActive);

$output = ob_get_clean();
echo ($pass + $fail) . " checks: $pass passed, $fail failed\n";
echo $output;
exit($fail === 0 ? 0 : 1);
