<?php

declare(strict_types=1);

/**
 * Tests for the prepaid subscription feature:
 *   - migration: duration_days on internet_plans (Prepaid plans only)
 *   - plan form / save / list surface the Duration (Days) field
 *   - helpers/payments.php prepaid_extension + prepaid_apply_extension
 *     (extend from max(today, current expiry), reactivate, RADIUS sync)
 *   - helpers/freeradius.php pushes an Expiration check item on sync
 *   - ajax/technician/payment_save.php + ajax/finance/office_payment_save.php
 *     extend the subscriber's expiration for prepaid plans end-to-end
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
$future = (new DateTimeImmutable($today))->modify('+10 days')->format('Y-m-d');
$past = (new DateTimeImmutable($today))->modify('-5 days')->format('Y-m-d');

// ---------------------------------------------------------------- files / markup
$form = file_get_contents($root . '/pages/items/internet-plan-form.php');
check('plan form has duration field', strpos($form, 'name="duration_days"') !== false);

$index = file_get_contents($root . '/pages/items/index.php');
check('items index has Duration column', strpos($index, '<th>Duration</th>') !== false);

$save = file_get_contents($root . '/ajax/items/plan_save.php');
check('plan save requires duration for prepaid', strpos($save, 'Duration (days) is required for prepaid plans') !== false);
check('plan save persists duration', strpos($save, "'duration_days' => \$durationDays") !== false);

$paySave = file_get_contents($root . '/ajax/technician/payment_save.php');
check('tech payment save applies prepaid extension', strpos($paySave, 'prepaid_apply_extension($subscriber, $techUserId)') !== false);
check('tech payment save loads plan category', strpos($paySave, 'p.category AS plan_category') !== false);
check('tech payment save loads subscriber expiration', strpos($paySave, 's.expiration_date, s.status') !== false);

$officeSave = file_get_contents($root . '/ajax/finance/office_payment_save.php');
check('office payment save applies prepaid extension', strpos($officeSave, 'prepaid_apply_extension($subscriber, $receivedBy)') !== false);
check('office payment save loads plan category', strpos($officeSave, 'p.category AS plan_category') !== false);

$helper = file_get_contents($root . '/helpers/payments.php');
check('prepaid_extension helper exists', strpos($helper, 'function prepaid_extension(') !== false);
check('prepaid_apply_extension helper exists', strpos($helper, 'function prepaid_apply_extension(') !== false);
check('search exposes prepaid flag', strpos($helper, "\$rows[\$i]['prepaid'] =") !== false && strpos($helper, 'plan_duration_days') !== false);

$fr = file_get_contents($root . '/helpers/freeradius.php');
check('freeradius pushes Expiration check', strpos($fr, "'Expiration'") !== false && strpos($fr, 'expiration_date') !== false);

$billing = file_get_contents($root . '/pages/technician/billing.php');
check('billing picker has expiration column', strpos($billing, '<th>Expiration</th>') !== false);
check('billing has prepaid hint', strpos($billing, 'paymentPrepaidHint') !== false);

$fin = file_get_contents($root . '/pages/finance/index.php');
check('office picker has expiration column', strpos($fin, '<th>Expiration</th>') !== false);
check('office has prepaid hint', strpos($fin, 'officePrepaidHint') !== false);

$techJs = file_get_contents($root . '/assets/js/technician.js');
check('technician.js shows prepaid badge in picker', strpos($techJs, 'Prepaid &middot;') !== false);
check('technician.js computes prepaid expiry', strpos($techJs, 'updatePrepaidHint') !== false);

$crudJs = file_get_contents($root . '/assets/js/crud.js');
check('crud.js shows prepaid badge in picker', strpos($crudJs, 'Prepaid &middot;') !== false);
check('crud.js computes office prepaid expiry', strpos($crudJs, 'updateOfficePrepaidHint') !== false);

// ---------------------------------------------------------------- migration
$m = db_fetch_one('SELECT filename FROM migrations WHERE filename = :f', ['f' => '20260815140000_add_duration_days_to_internet_plans.sql']);
check('duration migration recorded', $m !== null);
$planCols = array_column(db_fetch_all('SHOW COLUMNS FROM internet_plans'), 'Field');
check('internet_plans has duration_days', in_array('duration_days', $planCols, true));

// ---------------------------------------------------------------- fixtures
$uniq = getmypid();

$gateway = db_fetch_one('SELECT id, is_active FROM sms_gateway_config WHERE deleted_at IS NULL ORDER BY id ASC LIMIT 1');
$gatewayWasActive = (int) ($gateway['is_active'] ?? 0);
db_update('sms_gateway_config', ['is_active' => 0], 'id = :id', ['id' => (int) $gateway['id']]);

$prepaidPlanId = db_insert('internet_plans', audit_add_columns([
    'name' => 'Fiber 25 Prepaid 3-Day ' . $uniq,
    'category' => 'Prepaid',
    'duration_days' => 3,
    'speed' => '25 Mbps',
    'monthly_fee' => 150.00,
    'description' => '3-day prepaid load',
    'is_active' => 1,
]));
$postpaidPlanId = db_insert('internet_plans', audit_add_columns([
    'name' => 'Fiber 25 Postpaid ' . $uniq,
    'category' => 'Postpaid',
    'duration_days' => null,
    'speed' => '25 Mbps',
    'monthly_fee' => 1299.00,
    'description' => 'Monthly postpaid plan',
    'is_active' => 1,
]));
check('prepaid + postpaid plans created', (int) $prepaidPlanId > 0 && (int) $postpaidPlanId > 0);

$branchId = db_insert('branches', audit_add_columns([
    'name' => 'Prepaid Branch ' . $uniq, 'code' => 'PR' . random_int(100, 999),
    'address' => 'Test', 'city' => 'Test', 'status' => 'active',
]));

function make_prepaid_sub(int $planId, string $tag, int $uniq, string $status, ?string $expiration): int
{
    return (int) db_insert('subscribers', audit_add_columns([
        'first_name' => 'Pre' . $tag,
        'last_name' => 'Client' . $uniq,
        'barangay' => 'T', 'city' => 'T', 'province' => 'T',
        'branch_id' => null,
        'plan_id' => $planId,
        'status' => $status,
        'expiration_date' => $expiration,
        'pppoe_username' => 'pre_' . strtolower($tag) . '_' . $uniq,
        'radius_password' => 'secret',
    ]));
}

// A: no expiration, active  | B: future expiration (stack) | C: expired+suspended | D: postpaid
$subA = make_prepaid_sub((int) $prepaidPlanId, 'A', $uniq, 'active', null);
$subB = make_prepaid_sub((int) $prepaidPlanId, 'B', $uniq, 'active', $future);
$subC = make_prepaid_sub((int) $prepaidPlanId, 'C', $uniq, 'suspended', $past);
$subD = make_prepaid_sub((int) $postpaidPlanId, 'D', $uniq, 'active', null);
check('four subscribers created', $subA > 0 && $subB > 0 && $subC > 0 && $subD > 0);

function sub_row(int $id): array
{
    $row = db_fetch_one('SELECT s.*, p.category AS plan_category, p.duration_days AS plan_duration_days
                         FROM subscribers s
                         LEFT JOIN internet_plans p ON p.id = s.plan_id AND p.deleted_at IS NULL
                         WHERE s.id = :id', ['id' => $id]);
    return $row ?? [];
}

// ---------------------------------------------------------------- prepaid_extension unit logic
$extA = prepaid_extension(sub_row($subA));
$expectedA = (new DateTimeImmutable($today))->modify('+3 days')->format('Y-m-d');
check('no-expiry prepaid: extends from today', $extA !== null && $extA['days'] === 3 && $extA['from'] === $today && $extA['to'] === $expectedA);

$extB = prepaid_extension(sub_row($subB));
$expectedB = (new DateTimeImmutable($future))->modify('+3 days')->format('Y-m-d');
check('future expiry prepaid: stacks days', $extB !== null && $extB['from'] === $future && $extB['to'] === $expectedB);

$extC = prepaid_extension(sub_row($subC));
check('expired prepaid: resets from today', $extC !== null && $extC['from'] === $today && $extC['to'] === $expectedA);

$extD = prepaid_extension(sub_row($subD));
check('postpaid plan yields no extension', $extD === null);

// ---------------------------------------------------------------- prepaid_apply_extension
$resA = prepaid_apply_extension(sub_row($subA), 1);
check('apply A returns extension', $resA !== null && $resA['to'] === $expectedA);
$rowA = db_fetch_one('SELECT expiration_date, status FROM subscribers WHERE id = :id', ['id' => $subA]);
check('apply A moved expiration', $rowA !== null && substr((string) $rowA['expiration_date'], 0, 10) === $expectedA);
check('apply A keeps status active', $rowA['status'] === 'active');

$resC = prepaid_apply_extension(sub_row($subC), 1);
check('apply C reactivates', $resC !== null && $resC['to'] === $expectedA);
$rowC = db_fetch_one('SELECT expiration_date, status FROM subscribers WHERE id = :id', ['id' => $subC]);
check('apply C status now active', $rowC['status'] === 'active');
check('apply C expiration moved from today', $rowC !== null && substr((string) $rowC['expiration_date'], 0, 10) === $expectedA);

$resD = prepaid_apply_extension(sub_row($subD), 1);
check('apply D (postpaid) no-op', $resD === null);
$rowD = db_fetch_one('SELECT expiration_date, status FROM subscribers WHERE id = :id', ['id' => $subD]);
check('apply D left untouched', $rowD['expiration_date'] === null && $rowD['status'] === 'active');

// RADIUS Expiration check pushed for subscribers with an expiration date.
$unameA = db_fetch_one('SELECT pppoe_username FROM subscribers WHERE id = :id', ['id' => $subA])['pppoe_username'];
$radExp = db_fetch_one('SELECT attribute, value FROM radcheck WHERE username = :u AND attribute = "Expiration"', ['u' => $unameA]);
check('radcheck has Expiration check', $radExp !== null && substr((string) $radExp['value'], 0, 10) === $expectedA);

$unameD = db_fetch_one('SELECT pppoe_username FROM subscribers WHERE id = :id', ['id' => $subD])['pppoe_username'];
$radExpD = db_fetch_one('SELECT attribute, value FROM radcheck WHERE username = :u AND attribute = "Expiration"', ['u' => $unameD]);
check('postpaid without expiry has no Expiration', $radExpD === null);

$auditPre = db_fetch_one("SELECT * FROM audit_logs WHERE module = 'subscribers' AND action = 'update' AND description LIKE :d ORDER BY id DESC LIMIT 1", ['d' => '%Prepaid extension%' . $subA . '%']);
check('prepaid extension audited', $auditPre !== null && strpos((string) $auditPre['description'], '3 day(s)') !== false);

// ---------------------------------------------------------------- search exposes prepaid info
$sr = payment_subscriber_search('Client' . $uniq);
$foundA = array_values(array_filter($sr, static fn (array $s): bool => (int) $s['id'] === $subA));
$foundD = array_values(array_filter($sr, static fn (array $s): bool => (int) $s['id'] === $subD));
check('search marks prepaid subscriber', ($foundA[0]['prepaid'] ?? false) === true && ($foundA[0]['plan_duration_days'] ?? 0) === 3);
check('search does not mark postpaid subscriber', ($foundD[0]['prepaid'] ?? false) === false);
check('search exposes expiration date', substr((string) ($foundA[0]['expiration_date'] ?? ''), 0, 10) === $expectedA);

// ---------------------------------------------------------------- end-to-end tech payment
$uid = (int) db_insert('users', audit_add_columns([
    'username' => 'pretech' . $uniq,
    'password_hash' => password_hash('Secret123', PASSWORD_DEFAULT),
    'full_name' => 'Prepaid Tech ' . $uniq,
    'email' => 'pretech.' . $uniq . '@noxradius.test',
    'role' => 'field_leader',
    'is_active' => 1,
]));
check('tech user created', $uid > 0);

$png = 'data:image/png;base64,iVBORw0KGgo=';
$runner = 'C:\Users\PON\AppData\Local\Temp\opencode\tech_runner.php';
$saveUrl = $root . '/ajax/technician/payment_save.php';

function run_tech(array $post, int $uid, string $csrf, string $runner, string $endpoint): array
{
    $enc = base64_encode(json_encode($post));
    $out = shell_exec('php ' . escapeshellarg($runner) . ' ' . escapeshellarg($enc) . ' ' . escapeshellarg((string) $uid) . ' ' . escapeshellarg($csrf) . ' ' . escapeshellarg($endpoint));
    $brace = strpos((string) $out, '{');
    $json = $brace !== false ? json_decode(substr((string) $out, $brace), true) : null;
    return is_array($json) ? $json : ['success' => false, 'message' => trim((string) $out)];
}

// A was already extended in-process to expectedA, so the first tech payment
// stacks onto it: expectedA -> extA2, then the second: extA2 -> extA3.
$extA2 = (new DateTimeImmutable($expectedA))->modify('+3 days')->format('Y-m-d');
$extA3 = (new DateTimeImmutable($extA2))->modify('+3 days')->format('Y-m-d');

$r = run_tech(['subscriber_id' => (string) $subA, 'amount' => '150.00', 'signature_data' => $png], $uid, $csrf, $runner, $saveUrl);
check('tech prepaid payment succeeds', ($r['success'] ?? null) === true);
check('tech payment returns extension', ($r['prepaid_extension']['days'] ?? 0) === 3 && ($r['prepaid_extension']['from'] ?? '') === $expectedA && ($r['prepaid_extension']['to'] ?? '') === $extA2);

$r2 = run_tech(['subscriber_id' => (string) $subA, 'amount' => '150.00', 'signature_data' => $png], $uid, $csrf, $runner, $saveUrl);
check('tech second payment stacks', ($r2['prepaid_extension']['from'] ?? '') === $extA2 && ($r2['prepaid_extension']['to'] ?? '') === $extA3);
$rowA = db_fetch_one('SELECT expiration_date FROM subscribers WHERE id = :id', ['id' => $subA]);
check('tech payment persisted new expiry', $rowA !== null && substr((string) $rowA['expiration_date'], 0, 10) === $extA3);

$rD = run_tech(['subscriber_id' => (string) $subD, 'amount' => '1299.00', 'signature_data' => $png], $uid, $csrf, $runner, $saveUrl);
check('tech postpaid payment succeeds', ($rD['success'] ?? null) === true);
check('tech postpaid has no extension', ($rD['prepaid_extension'] ?? null) === null);
$rowD = db_fetch_one('SELECT expiration_date FROM subscribers WHERE id = :id', ['id' => $subD]);
check('tech postpaid left expiry untouched', $rowD['expiration_date'] === null);

// ---------------------------------------------------------------- end-to-end office payment
$adminRunner = 'C:\Users\PON\AppData\Local\Temp\opencode\admin_runner.php';
$officeUrl = $root . '/ajax/finance/office_payment_save.php';

function run_admin(array $post, string $csrf, string $runner, string $endpoint): array
{
    $enc = base64_encode(json_encode($post));
    $out = shell_exec('php ' . escapeshellarg($runner) . ' ' . escapeshellarg($enc) . ' ' . escapeshellarg($csrf) . ' ' . escapeshellarg($endpoint));
    $brace = strpos((string) $out, '{');
    $json = $brace !== false ? json_decode(substr((string) $out, $brace), true) : null;
    return is_array($json) ? $json : ['success' => false, 'message' => trim((string) $out)];
}

// B was never touched in-process: its expiry is the original future date, so
// one office payment extends future -> expectedB.
$ro = run_admin(['subscriber_id' => (string) $subB, 'amount' => '150.00', 'payment_mode' => 'cash'], $csrf, $adminRunner, $officeUrl);
check('office prepaid payment succeeds', ($ro['success'] ?? null) === true);
check('office payment returns extension', ($ro['prepaid_extension']['days'] ?? 0) === 3 && ($ro['prepaid_extension']['to'] ?? '') === $expectedB);
$rowB = db_fetch_one('SELECT expiration_date, status FROM subscribers WHERE id = :id', ['id' => $subB]);
check('office payment stacked onto future expiry', $rowB !== null && substr((string) $rowB['expiration_date'], 0, 10) === $expectedB);
check('office payment kept subscriber active', $rowB['status'] === 'active');

// ---------------------------------------------------------------- cleanup
$usernames = array_map(static fn (int $id): string => db_fetch_one('SELECT pppoe_username FROM subscribers WHERE id = :id', ['id' => $id])['pppoe_username'], [$subA, $subB, $subC, $subD]);
$inPlaceholders = implode(',', array_fill(0, count($usernames), '?'));
$params = array_values($usernames);
db_query('DELETE FROM radcheck WHERE username IN (' . $inPlaceholders . ')', $params);
db_query('DELETE FROM radreply WHERE username IN (' . $inPlaceholders . ')', $params);
db_delete('technician_payment_proofs', 'payment_id IN (SELECT id FROM technician_payments WHERE collected_by = :uid)', ['uid' => $uid]);
db_delete('technician_payments', 'collected_by = :uid', ['uid' => $uid]);
db_delete('office_payments', 'subscriber_id IN (:a, :b, :c, :d)', ['a' => $subA, 'b' => $subB, 'c' => $subC, 'd' => $subD]);
db_delete('sms_logs', 'created_by = :uid', ['uid' => $uid]);
db_delete('audit_logs', "module = 'payments' AND user_id IN (:uid, 1) AND (description LIKE :da OR description LIKE :db OR description LIKE :dc OR description LIKE :dd)", [
    'uid' => $uid,
    'da' => '%subscriber #' . $subA . '%',
    'db' => '%subscriber #' . $subB . '%',
    'dc' => '%subscriber #' . $subC . '%',
    'dd' => '%subscriber #' . $subD . '%',
]);
db_delete('audit_logs', "module = 'subscribers' AND action = 'update' AND description LIKE '%Prepaid extension%'");
db_delete('subscribers', 'id IN (:a, :b, :c, :d)', ['a' => $subA, 'b' => $subB, 'c' => $subC, 'd' => $subD]);
db_delete('internet_plans', 'id IN (:a, :b)', ['a' => $prepaidPlanId, 'b' => $postpaidPlanId]);
db_delete('users', 'id = :uid', ['uid' => $uid]);
db_delete('branches', 'id = :bid', ['bid' => $branchId]);
db_update('sms_gateway_config', ['is_active' => $gatewayWasActive], 'id = :id', ['id' => (int) $gateway['id']]);

check('cleanup removed subscribers', db_fetch_one('SELECT id FROM subscribers WHERE id = :id', ['id' => $subA]) === null);
check('cleanup removed radcheck rows', count(db_fetch_all('SELECT id FROM radcheck WHERE username IN (' . $inPlaceholders . ')', $params)) === 0);
check('sms gateway restored', (int) db_fetch_one('SELECT is_active FROM sms_gateway_config WHERE id = :id', ['id' => (int) $gateway['id']])['is_active'] === $gatewayWasActive);

$output = ob_get_clean();
echo ($pass + $fail) . " checks: $pass passed, $fail failed\n";
echo $output;
exit($fail === 0 ? 0 : 1);
