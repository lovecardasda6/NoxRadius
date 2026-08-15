<?php

declare(strict_types=1);

/**
 * Tests for the office walk-in payment feature on the Finance dashboard:
 *   - migration: office_payments table (payment modes + e-cash/card fields)
 *   - helpers: office_payment_list, finance_daily_summary (mode breakdown),
 *     finance_paid_customers_list merges office + technician payments
 *   - page markup: daily tiles (On-Cash / E-Cash / Card / Other), office
 *     payment modal with editable amount + payment mode + mode fields
 *   - ajax/finance/subscriber_search.php + office_payment_save.php validation
 *     and persistence (partial payments allowed, reference required for
 *     e-cash/card, cardholder for card)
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
$mig = db_fetch_one('SELECT filename FROM migrations WHERE filename = :f', ['f' => '20260815120000_create_office_payments.sql']);
check('office_payments migration recorded', $mig !== null);

$cols = array_column(db_fetch_all('SHOW COLUMNS FROM office_payments'), 'Field');
foreach (['subscriber_id', 'plan_id', 'amount', 'payment_date', 'payment_mode', 'payment_reference', 'provider_name', 'card_holder', 'notes', 'received_by', 'branch_id', 'status', 'created_by', 'deleted_at'] as $col) {
    check("office_payments has $col", in_array($col, $cols, true));
}

// ---------------------------------------------------------------- files
check('office save endpoint exists', is_file($root . '/ajax/finance/office_payment_save.php'));
check('office subscriber search endpoint exists', is_file($root . '/ajax/finance/subscriber_search.php'));

// ---------------------------------------------------------------- page markup
$page = file_get_contents($root . '/pages/finance/index.php');
check('finance index shows collected today tile', strpos($page, 'Collected Today') !== false);
check('finance index shows on-cash tile', strpos($page, 'On-Cash Today') !== false);
check('finance index shows e-cash tile', strpos($page, 'E-Cash Today') !== false);
check('finance index shows card tile', strpos($page, 'Card Payment Today') !== false);
check('finance index shows other tile', strpos($page, 'Other Today') !== false);
check('finance index has record office payment button', strpos($page, 'id="recordOfficePaymentBtn"') !== false);
check('finance index has office payment modal', strpos($page, 'id="officePaymentModal"') !== false);
check('finance index has editable amount field', strpos($page, 'id="officeAmount"') !== false);
check('finance index has payment mode select', strpos($page, 'id="officePaymentMode"') !== false);
check('finance index has payment reference field', strpos($page, 'id="officePaymentReference"') !== false);
check('finance index has provider field', strpos($page, 'id="officeProvider"') !== false);
check('finance index has cardholder field', strpos($page, 'id="officeCardHolder"') !== false);
check('finance index has office subscriber picker modal', strpos($page, 'id="officeSubscriberPickerModal"') !== false && strpos($page, 'id="officeSubscriberPickerTable"') !== false);
check('finance index has mode options', strpos($page, '>On-Cash</option>') !== false && strpos($page, '>E-Cash</option>') !== false && strpos($page, '>Card Payment</option>') !== false && strpos($page, '>Other</option>') !== false);
check('finance index embeds office urls', strpos($page, 'NX_OFFICE_SEARCH_URL') !== false && strpos($page, 'NX_OFFICE_PAYMENT_SAVE_URL') !== false);
check('finance index inits office payment', strpos($page, 'initOfficePayment') !== false);
check('finance index shows office source badge', strpos($page, 'bg-secondary') !== false && strpos($page, '$p[\'source\'] === \'office\'') !== false);
check('finance index shows confirmed badge', strpos($page, '>Confirmed</span>') !== false);

$crud = file_get_contents($root . '/assets/js/crud.js');
check('crud.js has initOfficePayment', strpos($crud, 'initOfficePayment') !== false);
check('crud.js toggles mode fields', strpos($crud, 'office-mode-fields') !== false);
check('crud.js requires reference for ecash/card', strpos($crud, 'Payment reference is required for this mode.') !== false);
check('crud.js requires cardholder for card', strpos($crud, 'Please enter the cardholder name.') !== false);
check('crud.js prefills amount from plan fee', strpos($crud, 'plan_fee.toFixed(2)') !== false);

$save = file_get_contents($root . '/ajax/finance/office_payment_save.php');
check('save accepts only known modes', strpos($save, "['cash', 'ecash', 'card', 'other']") !== false);
check('save requires reference for ecash/card', strpos($save, 'Payment reference is required for this mode.') !== false);
check('save requires cardholder for card', strpos($save, 'Please enter the cardholder name.') !== false);
check('save stores mode fields', strpos($save, "'payment_mode'") !== false && strpos($save, "'payment_reference'") !== false && strpos($save, "'card_holder'") !== false);

// ---------------------------------------------------------------- DB round trip
$uniq = getmypid();

$gateway = db_fetch_one('SELECT id, is_active FROM sms_gateway_config WHERE deleted_at IS NULL ORDER BY id ASC LIMIT 1');
$gatewayWasActive = (int) ($gateway['is_active'] ?? 0);
db_update('sms_gateway_config', ['is_active' => 0], 'id = :id', ['id' => (int) $gateway['id']]);

$planId = (int) db_fetch_one('SELECT id FROM internet_plans WHERE deleted_at IS NULL ORDER BY id LIMIT 1')['id'];

$branchId = db_insert('branches', audit_add_columns([
    'name' => 'Office Pay Branch ' . $uniq, 'code' => 'OP' . random_int(100, 999),
    'address' => 'Test', 'city' => 'Test', 'status' => 'active',
]));

$phone = '0922' . str_pad((string) random_int(1, 9999999), 7, '0', STR_PAD_LEFT);
$subId = (int) db_insert('subscribers', audit_add_columns([
    'first_name' => 'Office',
    'last_name' => 'Client' . $uniq,
    'barangay' => 'T', 'city' => 'T', 'province' => 'T',
    'branch_id' => $branchId,
    'plan_id' => $planId,
    'status' => 'active',
    'phone' => $phone,
    'mobile_number' => $phone,
    'secondary_mobile_number' => '+63' . substr($phone, 1),
    'pppoe_username' => 'office_' . strtolower((string) $uniq),
    'radius_password' => 'secret',
]));
check('subscriber created', $subId > 0);

// Baseline BEFORE inserting this test's payments. Today's global summary also
// includes any pre-existing payments for the day, so assertions are deltas.
$before = finance_daily_summary($today);

// Direct inserts: one payment per mode for today.
$now = date('Y-m-d H:i:s');
$modeRows = [
    ['cash', 500.00],
    ['ecash', 300.00],
    ['card', 200.00],
    ['other', 100.00],
];
foreach ($modeRows as $mr) {
    db_insert('office_payments', [
        'subscriber_id' => $subId,
        'plan_id' => $planId,
        'amount' => $mr[1],
        'payment_date' => $now,
        'payment_mode' => $mr[0],
        'payment_reference' => $mr[0] === 'cash' ? null : 'TXN-' . $uniq . '-' . $mr[0],
        'provider_name' => in_array($mr[0], ['ecash', 'card'], true) ? 'GCash' : null,
        'card_holder' => $mr[0] === 'card' ? 'Office Client' : null,
        'received_by' => 1,
        'branch_id' => $branchId,
        'status' => 'confirmed',
        'created_by' => 1,
    ]);
}

// One technician cash payment for today (collected cash counts as on-cash).
$techUid = 1;
db_insert('technician_payments', [
    'subscriber_id' => $subId,
    'plan_id' => $planId,
    'amount' => 600.00,
    'payment_date' => $now,
    'collected_by' => $techUid,
    'branch_id' => $branchId,
    'status' => 'collected',
    'created_by' => $techUid,
]);

$summary = finance_daily_summary($today);
check('daily summary total is sum of all modes', $summary['total'] == round((float) $before['total'] + 1700.00, 2));
check('daily summary on-cash includes tech + office cash', $summary['on_cash'] == round((float) $before['on_cash'] + 1100.00, 2));
check('daily summary e-cash', $summary['ecash'] == round((float) $before['ecash'] + 300.00, 2));
check('daily summary card', $summary['card'] == round((float) $before['card'] + 200.00, 2));
check('daily summary other', $summary['other'] == round((float) $before['other'] + 100.00, 2));
check('daily summary count includes all payments', $summary['count'] === (int) $before['count'] + 5);

$officeRows = array_values(array_filter(office_payment_list(), static fn (array $p): bool => (int) $p['subscriber_id'] === $subId));
check('office list has 4 payments', count($officeRows) === 4);
check('office row tagged confirmed', ($officeRows[0]['source'] ?? '') === 'office' && ($officeRows[0]['status'] ?? '') === 'confirmed');
check('office row has account id', (string) ($officeRows[0]['account_id'] ?? '') !== '');
check('office row has payment mode', in_array($officeRows[0]['payment_mode'] ?? '', ['cash', 'ecash', 'card', 'other'], true));
$cardRow = array_values(array_filter($officeRows, static fn (array $p): bool => $p['payment_mode'] === 'card'))[0] ?? [];
check('card row has reference + holder', (string) ($cardRow['payment_reference'] ?? '') !== '' && (string) ($cardRow['card_holder'] ?? '') !== '');

$all = array_values(array_filter(finance_paid_customers_list(), static fn (array $p): bool => (int) $p['subscriber_id'] === $subId));
check('paid customers list includes office + technician', count($all) === 5);
check('paid customers tags office source', count(array_filter($all, static fn (array $p): bool => $p['source'] === 'office')) === 4);
check('paid customers tags technician source', count(array_filter($all, static fn (array $p): bool => $p['source'] === 'technician')) === 1);

// ---------------------------------------------------------------- endpoint
function run_office_post(array $post, string $csrf, string $endpoint): array
{
    $runner = 'C:\Users\PON\AppData\Local\Temp\opencode\admin_runner.php';
    $enc = base64_encode(json_encode($post));
    $out = shell_exec('php ' . escapeshellarg($runner) . ' ' . escapeshellarg($enc) . ' ' . escapeshellarg($csrf) . ' ' . escapeshellarg($endpoint));
    $brace = strpos((string) $out, '{');
    $json = $brace !== false ? json_decode(substr((string) $out, $brace), true) : null;
    return is_array($json) ? $json : ['success' => false, 'message' => trim((string) $out)];
}

$url = $root . '/ajax/finance/office_payment_save.php';

$r = run_office_post(['amount' => '100.00', 'payment_mode' => 'cash'], $csrf, $url);
check('save rejects missing subscriber', ($r['success'] ?? null) === false);

$r = run_office_post(['subscriber_id' => (string) $subId, 'amount' => 'abc', 'payment_mode' => 'cash'], $csrf, $url);
check('save rejects bad amount', ($r['success'] ?? null) === false);

$r = run_office_post(['subscriber_id' => (string) $subId, 'amount' => '0', 'payment_mode' => 'cash'], $csrf, $url);
check('save rejects zero amount', ($r['success'] ?? null) === false);

$r = run_office_post(['subscriber_id' => (string) $subId, 'amount' => '100.00', 'payment_mode' => 'cheque'], $csrf, $url);
check('save rejects unknown mode', ($r['success'] ?? null) === false);

$r = run_office_post(['subscriber_id' => (string) $subId, 'amount' => '100.00', 'payment_mode' => 'ecash'], $csrf, $url);
check('save rejects ecash without reference', ($r['success'] ?? null) === false);

$r = run_office_post(['subscriber_id' => (string) $subId, 'amount' => '100.00', 'payment_mode' => 'card', 'payment_reference' => 'REF1'], $csrf, $url);
check('save rejects card without cardholder', ($r['success'] ?? null) === false);

// Partial payment: half of the plan fee via cash.
$halfFee = 699.50;
$r = run_office_post(['subscriber_id' => (string) $subId, 'amount' => '699.50', 'payment_mode' => 'cash', 'notes' => 'Half payment'], $csrf, $url);
check('save partial cash succeeds', ($r['success'] ?? null) === true);
check('save returns payment id', (int) ($r['payment_id'] ?? 0) > 0);

$row = db_fetch_one(
    'SELECT * FROM office_payments WHERE subscriber_id = :sid AND status = "confirmed" AND payment_mode = "cash" AND notes = "Half payment" ORDER BY id DESC LIMIT 1',
    ['sid' => $subId]
);
check('office cash payment persisted', $row !== null && (float) $row['amount'] === $halfFee);
check('office payment received_by is admin', (int) $row['received_by'] === 1);
check('office payment has branch', (int) $row['branch_id'] === (int) $branchId);

// Valid e-cash with reference + provider.
$r = run_office_post([
    'subscriber_id' => (string) $subId,
    'amount' => '250.00',
    'payment_mode' => 'ecash',
    'payment_reference' => 'GCASH-' . $uniq,
    'provider_name' => 'GCash',
], $csrf, $url);
check('save ecash succeeds', ($r['success'] ?? null) === true);

$ecash = db_fetch_one('SELECT * FROM office_payments WHERE subscriber_id = :sid AND payment_mode = "ecash" AND payment_reference = :ref', ['sid' => $subId, 'ref' => 'GCASH-' . $uniq]);
check('ecash persisted with reference', $ecash !== null && (string) $ecash['provider_name'] === 'GCash');

$auditAdd = db_fetch_one("SELECT * FROM audit_logs WHERE module = 'payments' AND action = 'add' AND user_id = 1 AND description LIKE :d ORDER BY id DESC LIMIT 1", ['d' => '%office payment%']);
check('office payment audited', $auditAdd !== null && strpos((string) $auditAdd['description'], 'ECASH') !== false);

// ---------------------------------------------------------------- cleanup
$recipient = '+63' . substr($phone, 1);
db_delete('sms_logs', 'recipient = :r', ['r' => $recipient]);
db_delete('audit_logs', "module = 'payments' AND user_id = 1 AND description LIKE :d", ['d' => '%office payment%']);
db_delete('office_payments', 'subscriber_id = :sid', ['sid' => $subId]);
db_delete('technician_payments', 'subscriber_id = :sid', ['sid' => $subId]);
db_delete('subscribers', 'id = :sid', ['sid' => $subId]);
db_delete('branches', 'id = :bid', ['bid' => $branchId]);
db_update('sms_gateway_config', ['is_active' => $gatewayWasActive], 'id = :id', ['id' => (int) $gateway['id']]);

check('temp data cleaned up', db_fetch_one('SELECT id FROM branches WHERE id = :bid', ['bid' => $branchId]) === null);
check('no office payments left for temp subscriber', db_fetch_one('SELECT id FROM office_payments WHERE subscriber_id = :sid', ['sid' => $subId]) === null);
$gw = db_fetch_one('SELECT is_active FROM sms_gateway_config WHERE id = :id', ['id' => (int) $gateway['id']]);
check('sms gateway restored', (int) $gw['is_active'] === $gatewayWasActive);

$output = ob_get_clean();
echo ($pass + $fail) . " checks: $pass passed, $fail failed\n";
echo $output;
exit($fail === 0 ? 0 : 1);
