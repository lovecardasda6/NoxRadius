<?php

declare(strict_types=1);

/**
 * Tests for the Finance > Billing "Payment Received" feature:
 *   - migrations: technician_payments + technician_payment_proofs tables
 *   - payments module permissions (payments.collect / payments.reconcile)
 *   - helpers/payments.php (search, recipient phones, receipt message,
 *     technician list/summary, collectors, proofs, remit)
 *   - helpers/technician.php tech_can / tech_require_permission
 *   - ajax/technician/payment_save.php (validation, signature, proofs, SMS)
 *   - ajax/finance/payment_remit.php (acknowledge, mismatch warn-but-allow)
 *   - billing + finance page markup, sidebars, technician.js / crud.js wiring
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

// ---------------------------------------------------------------- files
check('billing page exists', is_file($root . '/pages/technician/billing.php'));
check('finance payments page exists', is_file($root . '/pages/finance/technician-payments.php'));
check('payment_save endpoint exists', is_file($root . '/ajax/technician/payment_save.php'));
check('subscriber search endpoint exists', is_file($root . '/ajax/technician/payment_subscriber_search.php'));
check('proofs endpoint exists', is_file($root . '/ajax/technician/payment_proofs.php'));
check('finance proofs endpoint exists', is_file($root . '/ajax/finance/payment_proofs.php'));
check('remit endpoint exists', is_file($root . '/ajax/finance/payment_remit.php'));
check('finance proofs page exists', is_file($root . '/pages/finance/payment-proofs.php'));

// ---------------------------------------------------------------- migration
$m1 = db_fetch_one('SELECT filename FROM migrations WHERE filename = :f', ['f' => '20260814160000_create_technician_payments.sql']);
$m2 = db_fetch_one('SELECT filename FROM migrations WHERE filename = :f', ['f' => '20260814160500_create_payments_permissions.sql']);
check('payments migration recorded', $m1 !== null);
check('permissions migration recorded', $m2 !== null);

$payCols = array_column(db_fetch_all('SHOW COLUMNS FROM technician_payments'), 'Field');
foreach (['subscriber_id', 'plan_id', 'amount', 'payment_date', 'collected_by', 'branch_id', 'signature_data', 'notes', 'status', 'remitted_amount', 'remitted_by', 'remitted_at', 'remittance_ref', 'remittance_note', 'created_by', 'deleted_at'] as $col) {
    check("technician_payments has $col", in_array($col, $payCols, true));
}

$proofCols = array_column(db_fetch_all('SHOW COLUMNS FROM technician_payment_proofs'), 'Field');
foreach (['payment_id', 'image_data', 'file_name', 'mime_type', 'created_by'] as $col) {
    check("technician_payment_proofs has $col", in_array($col, $proofCols, true));
}

$fk = db_fetch_one(
    'SELECT DELETE_RULE FROM information_schema.REFERENTIAL_CONSTRAINTS
     WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = "technician_payment_proofs"
       AND REFERENCED_TABLE_NAME = "technician_payments"'
);
check('proofs FK cascades on delete', $fk !== null && ($fk['DELETE_RULE'] ?? '') === 'CASCADE');

// ---------------------------------------------------------------- permissions
$catalog = permissions_catalog();
check('catalog has payments module', isset($catalog['payments']));
check('catalog has payments.collect', in_array('payments.collect', $catalog['payments'] ?? [], true));
check('catalog has payments.reconcile', in_array('payments.reconcile', $catalog['payments'] ?? [], true));

$flPerms = role_permissions_from_db('field_leader');
$techPerms = role_permissions_from_db('technician');
$staffPerms = role_permissions_from_db('staff');
$viewerPerms = role_permissions_from_db('viewer');
check('field_leader has payments.collect', in_array('payments.collect', $flPerms, true));
check('technician has payments.collect', in_array('payments.collect', $techPerms, true));
check('staff has payments.reconcile', in_array('payments.reconcile', $staffPerms, true));
check('viewer lacks payments.collect', !in_array('payments.collect', $viewerPerms, true));
check('viewer lacks payments.reconcile', !in_array('payments.reconcile', $viewerPerms, true));

// ---------------------------------------------------------------- tech_can
$_SESSION['tech_user_id'] = 41;
$_SESSION['tech_user'] = ['id' => 41, 'username' => 'leader', 'full_name' => 'Ramon Bautista', 'email' => '', 'role' => 'field_leader'];
check('tech_can collect as field_leader', tech_can('payments.collect') === true);
check('tech_can cannot reconcile as field_leader', tech_can('payments.reconcile') === false);
$_SESSION['tech_user'] = ['id' => 41, 'username' => 'viewer', 'full_name' => 'Viewer', 'email' => '', 'role' => 'viewer'];
check('tech_can collect denied for viewer', tech_can('payments.collect') === false);
$_SESSION['tech_user'] = ['id' => 41, 'username' => 'leader', 'full_name' => 'Ramon Bautista', 'email' => '', 'role' => 'field_leader'];

// ---------------------------------------------------------------- helpers
check('subscriber search empty term lists subscribers', is_array(payment_subscriber_search('')));
check('subscriber search no results for garbage', payment_subscriber_search('zzz-no-such-name-xyz') === []);
check('recipient phones empty for empty subscriber', payment_recipient_phones([]) === []);

$msg = payment_receipt_message('Juan', 'ACCT-101234', 'Fiber 50', 1699.00);
check('receipt message mentions amount', strpos($msg, '1,699.00') !== false);
check('receipt message mentions account', strpos($msg, 'ACCT-101234') !== false);
check('receipt message <= 160 chars', mb_strlen($msg) <= 160);

check('tech list empty for unknown user', technician_payment_list(999999) === []);
$sum = technician_payment_summary(999999);
check('tech summary zeros for unknown user', $sum['count'] === 0 && $sum['total'] == 0 && $sum['collected'] == 0);
check('collectors returns array', is_array(payment_collectors()));
check('proofs empty for unknown payment', payment_proofs_for(999999) === []);

// ---------------------------------------------------------------- page markup
$bill = file_get_contents($root . '/pages/technician/billing.php');
check('billing has add payment button', strpos($bill, 'id="addPaymentBtn"') !== false);
check('billing has payment modal', strpos($bill, 'id="paymentModal"') !== false);
check('billing has search subscriber button', strpos($bill, 'id="btnSearchSubscriber"') !== false);
check('billing has subscriber picker modal', strpos($bill, 'id="subscriberPickerModal"') !== false);
check('billing has amount field', strpos($bill, 'id="paymentAmount"') !== false);
check('billing has signature canvas', strpos($bill, 'id="signatureCanvas"') !== false);
check('billing has proof upload', strpos($bill, 'id="paymentProofInput"') !== false);
check('billing has proof preview row', strpos($bill, 'id="proofPreviewRow"') !== false);
check('billing has proof modal', strpos($bill, 'id="proofModal"') !== false);
check('billing has DataTable with # col', strpos($bill, 'id="techPaymentsTable"') !== false && strpos($bill, '<th>#</th>') !== false);
check('billing has collected/remitted badges', strpos($bill, 'Remitted') !== false && strpos($bill, 'Collected') !== false);
check('billing embeds save url', strpos($bill, 'NX_PAYMENT_SAVE_URL') !== false);
check('billing embeds proofs url', strpos($bill, 'NX_PROOFS_URL') !== false);
check('billing inits payments', strpos($bill, 'initPayments') !== false);
check('billing has date filter inputs', strpos($bill, 'id="billingDateFrom"') !== false && strpos($bill, 'id="billingDateTo"') !== false);
check('billing date filter validates YYYY-MM-DD', strpos($bill, "/^\d{4}-\d{2}-\d{2}$/") !== false);
check('billing filter defaults to today', strpos($bill, '$dateFrom > $dateTo') !== false && strpos($bill, '$todayStr') !== false);
check('billing list respects date range', strpos($bill, 'technician_payment_list((int) $techUserId, $dateFrom, $dateTo)') !== false);

$fin = file_get_contents($root . '/pages/finance/technician-payments.php');
check('finance has pending techs table', strpos($fin, 'id="pendingTechsTable"') !== false && strpos($fin, '<th>#</th>') !== false);
check('finance has acknowledge buttons', strpos($fin, 'btn-view-remit') !== false);
check('finance no longer has view payments button', strpos($fin, 'btn-view-payments') === false);
check('finance no longer has view payments modal', strpos($fin, 'id="viewPaymentsModal"') === false);
check('finance has remit modal', strpos($fin, 'id="remitModal"') !== false);
check('finance has amount field', strpos($fin, 'id="remitAmount"') !== false);
check('finance has payments body', strpos($fin, 'id="remitPaymentsBody"') !== false);
check('finance embeds remit url', strpos($fin, 'NX_REMIT_URL') !== false);
check('finance inits finance payments', strpos($fin, 'initFinancePayments') !== false);
check('finance has open detail button', strpos($fin, 'btn-box-arrow-up-right') !== false || strpos($fin, 'technician-payment-detail.php') !== false);
check('finance open links to detail page', strpos($fin, 'technician-payment-detail.php?technician_id=') !== false);

$proofPage = file_get_contents($root . '/pages/finance/payment-proofs.php');
check('finance proofs has table', strpos($proofPage, 'id="financeProofsTable"') !== false && strpos($proofPage, '<th>#</th>') !== false);
check('finance proofs has view proof button', strpos($proofPage, 'btn-view-proof') !== false);
check('finance proofs has proof modal', strpos($proofPage, 'id="proofModal"') !== false);
check('finance proofs embeds proofs url', strpos($proofPage, 'NX_PROOFS_URL') !== false);
check('finance proofs inits proofs', strpos($proofPage, 'initFinanceProofs') !== false);

$detailPage = file_get_contents($root . '/pages/finance/technician-payment-detail.php');
check('finance detail page exists', is_file($root . '/pages/finance/technician-payment-detail.php'));
check('finance detail has table', strpos($detailPage, 'id="techPaymentDetailTable"') !== false && strpos($detailPage, '<th>#</th>') !== false);
check('finance detail has full payment cols', strpos($detailPage, 'Plan') !== false && strpos($detailPage, 'Notes') !== false && strpos($detailPage, 'Status') !== false);
check('finance detail has view proof button', strpos($detailPage, 'btn-view-proof') !== false);
check('finance detail has proof modal', strpos($detailPage, 'id="proofModal"') !== false);
check('finance detail embeds proofs url', strpos($detailPage, 'NX_PROOFS_URL') !== false);
check('finance detail inits detail table', strpos($detailPage, 'initTechPaymentDetail') !== false);
check('finance detail guards reconcile', strpos($detailPage, "payments.reconcile") !== false);
check('finance detail redirects without id', strpos($detailPage, 'technician-payments.php') !== false);
check('finance detail has acknowledge button', strpos($detailPage, 'btn-view-remit') !== false);
check('finance detail has remit modal', strpos($detailPage, 'id="remitModal"') !== false && strpos($detailPage, 'id="remitForm"') !== false);
check('finance detail has remit amount field', strpos($detailPage, 'id="remitAmount"') !== false);
check('finance detail no longer lists subscribers in remit', strpos($detailPage, 'id="remitPaymentsBody"') === false);
check('finance detail strips time from pending dates', strpos($detailPage, 'substr((string) min($pendingDates), 0, 10)') !== false && strpos($detailPage, 'substr((string) max($pendingDates), 0, 10)') !== false);
check('finance detail embeds remit url', strpos($detailPage, 'NX_REMIT_URL') !== false);
check('finance detail acknowledge only when pending', strpos($detailPage, 'if ($pending !== [])') !== false);

$side = file_get_contents($root . '/templates/partials/sidebar.php');
check('admin sidebar has Finance & Transactions', strpos($side, 'Finance & Transactions') !== false);
check('admin sidebar has Technician Payments', strpos($side, 'Technician Payments') !== false);
check('admin sidebar hides Payment Proofs menu', strpos($side, 'Payment Proofs') === false);
check('admin sidebar gates on reconcile', strpos($side, "payments.reconcile") !== false);

$tSide = file_get_contents($root . '/pages/technician/_sidebar.php');
check('tech sidebar has Finance section', strpos($tSide, 'Finance') !== false);
check('tech sidebar has Payment Received', strpos($tSide, 'Payment Received') !== false);
check('tech sidebar gates on collect', strpos($tSide, "payments.collect") !== false);

$js = file_get_contents($root . '/assets/js/technician.js');
check('technician.js has initPayments', strpos($js, 'initPayments') !== false);
check('technician.js has signature pad', strpos($js, 'initSignaturePad') !== false && strpos($js, 'toDataURL') !== false);
check('technician.js has proof upload', strpos($js, 'initProofUpload') !== false);
check('technician.js has subscriber picker', strpos($js, 'initSubscriberPicker') !== false);
check('technician.js has payment form', strpos($js, 'initPaymentForm') !== false);
check('technician.js has proof viewer', strpos($js, 'initProofViewer') !== false);

$crud = file_get_contents($root . '/assets/js/crud.js');
check('crud.js has initFinancePayments', strpos($crud, 'initFinancePayments') !== false);
check('crud.js warns on mismatch', strpos($crud, 'Amount mismatch') !== false);
check('crud.js has initFinanceProofs', strpos($crud, 'initFinanceProofs') !== false);
check('crud.js has initProofViewer', strpos($crud, 'initProofViewer') !== false);
check('crud.js has initRemitFlow', strpos($crud, 'initRemitFlow') !== false);
check('crud.js has no view-payments handler', strpos($crud, 'btn-view-payments') === false);
check('crud.js has initTechPaymentDetail', strpos($crud, 'initTechPaymentDetail') !== false);

// ---------------------------------------------------------------- DB round trip
$uniq = getmypid();

$gateway = db_fetch_one('SELECT id, is_active FROM sms_gateway_config WHERE deleted_at IS NULL ORDER BY id ASC LIMIT 1');
$gatewayWasActive = (int) ($gateway['is_active'] ?? 0);
db_update('sms_gateway_config', ['is_active' => 0], 'id = :id', ['id' => (int) $gateway['id']]);

$planId = (int) db_fetch_one('SELECT id FROM internet_plans WHERE deleted_at IS NULL ORDER BY id LIMIT 1')['id'];

$branchA = db_insert('branches', audit_add_columns([
    'name' => 'Pay Branch ' . $uniq, 'code' => 'PB' . random_int(100, 999),
    'address' => 'Test', 'city' => 'Test', 'status' => 'active',
]));

function make_pay_user(string $role, string $tag, int $uniq): int
{
    return (int) db_insert('users', audit_add_columns([
        'username' => $tag . $uniq,
        'password_hash' => password_hash('Secret123', PASSWORD_DEFAULT),
        'full_name' => ucfirst($role) . ' ' . $tag,
        'email' => $tag . '.' . $uniq . '@noxradius.test',
        'role' => $role,
        'is_active' => 1,
    ]));
}

$uidA = make_pay_user('field_leader', 'payfla', $uniq);
$uidB = make_pay_user('field_leader', 'payflb', $uniq);
check('pay field leader users created', $uidA > 0 && $uidB > 0);

function make_pay_subscriber(int $branchId, int $planId, int $uniq, string $tag, string $phone, string $mobile): int
{
    return (int) db_insert('subscribers', audit_add_columns([
        'first_name' => 'Pay' . $tag,
        'last_name' => 'Client' . $uniq,
        'barangay' => 'T', 'city' => 'T', 'province' => 'T',
        'branch_id' => $branchId,
        'plan_id' => $planId,
        'status' => 'active',
        'phone' => $phone,
        'mobile_number' => $mobile,
        'secondary_mobile_number' => '+63' . substr($phone, 1),
        'pppoe_username' => 'pay_' . strtolower($tag) . '_' . $uniq,
        'radius_password' => 'secret',
    ]));
}

$phoneA = '0917' . str_pad((string) random_int(1, 9999999), 7, '0', STR_PAD_LEFT);
$phoneB = '0918' . str_pad((string) random_int(1, 9999999), 7, '0', STR_PAD_LEFT);
$mobileA = '0928' . str_pad((string) random_int(1, 9999999), 7, '0', STR_PAD_LEFT);
$mobileB = '0929' . str_pad((string) random_int(1, 9999999), 7, '0', STR_PAD_LEFT);

$subIdA = make_pay_subscriber($branchA, $planId, $uniq, 'A', $phoneA, $mobileA);
$subIdB = make_pay_subscriber($branchA, $planId, $uniq, 'B', $phoneB, $mobileB);
check('pay subscribers created', $subIdA > 0 && $subIdB > 0);

// recipient phones: phone + secondary (same normalized) + mobile => 2 unique
$phonesA = payment_recipient_phones(db_fetch_one('SELECT phone, mobile_number, secondary_mobile_number FROM subscribers WHERE id = :id', ['id' => $subIdA]));
check('recipient phones dedup to 2', count($phonesA) === 2);
check('recipient phone normalized to +63', in_array('+63' . substr($phoneA, 1), $phonesA, true));

$sr = payment_subscriber_search('Client' . $uniq);
check('search finds subscriber by name', count($sr) >= 2);
check('search row has account id', isset($sr[0]['account_id']) && $sr[0]['account_id'] === 'ACCT-' . (100000 + $subIdA));
check('search row has plan fee', (float) ($sr[0]['plan_fee'] ?? 0) > 0);
check('search finds by account id', count(payment_subscriber_search('ACCT-' . (100000 + $subIdB))) === 1);

function run_pay_post(array $post, int $uid, string $csrf, string $endpoint): array
{
    $runner = 'C:\Users\PON\AppData\Local\Temp\opencode\tech_runner.php';
    $enc = base64_encode(json_encode($post));
    $out = shell_exec('php ' . escapeshellarg($runner) . ' ' . escapeshellarg($enc) . ' ' . escapeshellarg((string) $uid) . ' ' . escapeshellarg($csrf) . ' ' . escapeshellarg($endpoint));
    $brace = strpos((string) $out, '{');
    $json = $brace !== false ? json_decode(substr((string) $out, $brace), true) : null;
    return is_array($json) ? $json : ['success' => false, 'message' => trim((string) $out)];
}

function run_remit_post(array $post, string $csrf, string $endpoint): array
{
    $runner = 'C:\Users\PON\AppData\Local\Temp\opencode\admin_runner.php';
    $enc = base64_encode(json_encode($post));
    $out = shell_exec('php ' . escapeshellarg($runner) . ' ' . escapeshellarg($enc) . ' ' . escapeshellarg($csrf) . ' ' . escapeshellarg($endpoint));
    $brace = strpos((string) $out, '{');
    $json = $brace !== false ? json_decode(substr((string) $out, $brace), true) : null;
    return is_array($json) ? $json : ['success' => false, 'message' => trim((string) $out)];
}

$saveUrl = $root . '/ajax/technician/payment_save.php';
$remitUrl = $root . '/ajax/finance/payment_remit.php';
$png = 'data:image/png;base64,iVBORw0KGgo=';

// --- payment_save validation
$r = run_pay_post(['amount' => '100', 'signature_data' => $png], $uidA, $csrf, $saveUrl);
check('save rejects missing subscriber', ($r['success'] ?? null) === false);

$r = run_pay_post(['subscriber_id' => (string) $subIdA, 'amount' => 'abc', 'signature_data' => $png], $uidA, $csrf, $saveUrl);
check('save rejects bad amount format', ($r['success'] ?? null) === false);

$r = run_pay_post(['subscriber_id' => (string) $subIdA, 'amount' => '0', 'signature_data' => $png], $uidA, $csrf, $saveUrl);
check('save rejects zero amount', ($r['success'] ?? null) === false);

$r = run_pay_post(['subscriber_id' => (string) $subIdA, 'amount' => '100.00'], $uidA, $csrf, $saveUrl);
check('save rejects missing signature', ($r['success'] ?? null) === false);

$r = run_pay_post(['subscriber_id' => '9999999', 'amount' => '100.00', 'signature_data' => $png], $uidA, $csrf, $saveUrl);
check('save rejects unknown subscriber', ($r['success'] ?? null) === false);

$r = run_pay_post(['subscriber_id' => (string) $subIdA, 'amount' => '100.00', 'signature_data' => $png, 'proof_images' => ['not-an-image']], $uidA, $csrf, $saveUrl);
check('save rejects invalid proof image', ($r['success'] ?? null) === false);

$r = run_pay_post(['subscriber_id' => (string) $subIdA, 'amount' => '100.00', 'signature_data' => 'http://example.com/x.png'], $uidA, $csrf, $saveUrl);
check('save rejects non-data-uri signature', ($r['success'] ?? null) === false);

// --- payment_save valid (tech A: 1299.00, tech B: 1699.00)
$r = run_pay_post([
    'subscriber_id' => (string) $subIdA,
    'amount' => '1299.00',
    'signature_data' => $png,
    'proof_images' => [$png, $png],
    'notes' => 'Monthly bill',
], $uidA, $csrf, $saveUrl);
check('save succeeds (A)', ($r['success'] ?? null) === true);
check('save returns payment id', (int) ($r['payment_id'] ?? 0) > 0);

$r = run_pay_post([
    'subscriber_id' => (string) $subIdB,
    'amount' => '1699.00',
    'signature_data' => $png,
    'proof_images' => [$png],
], $uidB, $csrf, $saveUrl);
check('save succeeds (B)', ($r['success'] ?? null) === true);

$payA = db_fetch_one('SELECT * FROM technician_payments WHERE collected_by = :uid AND subscriber_id = :sid AND deleted_at IS NULL', ['uid' => $uidA, 'sid' => $subIdA]);
$payB = db_fetch_one('SELECT * FROM technician_payments WHERE collected_by = :uid AND subscriber_id = :sid AND deleted_at IS NULL', ['uid' => $uidB, 'sid' => $subIdB]);
check('payment A persisted', $payA !== null && (float) $payA['amount'] === 1299.00 && $payA['status'] === 'collected');
check('payment B persisted', $payB !== null && (float) $payB['amount'] === 1699.00 && $payB['status'] === 'collected');
check('payment A signature stored', trim((string) $payA['signature_data']) !== '');
check('payment A notes stored', (string) $payA['notes'] === 'Monthly bill');

$proofs = payment_proofs_for((int) $payA['id']);
check('payment A has 2 proofs', count($proofs) === 2 && trim((string) $proofs[0]['image_data']) !== '');
$proofB = payment_proofs_for((int) $payB['id']);
check('payment B has 1 proof', count($proofB) === 1);

// ownership scoping on proofs endpoint file: payment not owned -> not found
check('proofs file rejects other owner', strpos(file_get_contents($root . '/ajax/technician/payment_proofs.php'), 'collected_by') !== false);

$listA = technician_payment_list($uidA, $today, $today);
check('tech A list has 1 payment', count($listA) === 1 && $listA[0]['account_id'] === 'ACCT-' . (100000 + $subIdA));
check('tech A list has has_signature flag', $listA[0]['has_signature'] === true);
$sumA = technician_payment_summary($uidA, $today, $today);
check('tech A summary matches', $sumA['count'] === 1 && $sumA['total'] == 1299.00 && $sumA['collected'] == 1299.00 && $sumA['remitted'] == 0);

$logs = db_fetch_all(
    'SELECT id, recipient, status, error_message FROM sms_logs
     WHERE recipient IN (:p1, :p2) AND created_by = :cb ORDER BY id ASC',
    ['p1' => $phonesA[0], 'p2' => $phonesA[1], 'cb' => $uidA]
);
check('sms receipt logged for both phones', count($logs) === 2);
check('sms logs disabled status', $logs[0]['status'] === 'failed' && $logs[0]['error_message'] === 'SMS gateway is disabled.');
check('sms receipt message saved', strpos((string) db_fetch_one('SELECT message FROM sms_logs WHERE id = :id', ['id' => $logs[0]['id']])['message'], 'ACCT-' . (100000 + $subIdA)) !== false);

$auditAdd = db_fetch_one("SELECT * FROM audit_logs WHERE module = 'payments' AND action = 'add' AND user_id = :uid ORDER BY id DESC LIMIT 1", ['uid' => $uidA]);
check('payment add audited', $auditAdd !== null && strpos((string) $auditAdd['description'], 'ACCT-' . (100000 + $subIdA)) !== false);

// collectors includes both techs
$collectorIds = array_map('intval', array_column(payment_collectors(), 'id'));
check('collectors include both techs', in_array($uidA, $collectorIds, true) && in_array($uidB, $collectorIds, true));

// --- remit validation
$r = run_remit_post(['date_from' => $today, 'date_to' => $today, 'amount' => '1299.00'], $csrf, $remitUrl);
check('remit rejects missing technician', ($r['success'] ?? null) === false);

$r = run_remit_post(['technician_id' => (string) $uidA, 'date_from' => 'not-a-date', 'date_to' => $today, 'amount' => '1299.00'], $csrf, $remitUrl);
check('remit rejects bad date', ($r['success'] ?? null) === false);

// --- remit matched (tech A)
$r = run_remit_post(['technician_id' => (string) $uidA, 'date_from' => $today, 'date_to' => $today, 'amount' => '1299.00', 'remittance_ref' => 'REF-' . $uniq], $csrf, $remitUrl);
check('remit matched succeeds', ($r['success'] ?? null) === true);
check('remit matched flag true', ($r['matched'] ?? null) === true);
check('remit matched count 1', (int) ($r['count'] ?? 0) === 1);

$payA = db_fetch_one('SELECT * FROM technician_payments WHERE id = :id', ['id' => $payA['id']]);
check('remit flips status', $payA['status'] === 'remitted');
check('remit stores amount', (float) $payA['remitted_amount'] === 1299.00);
check('remit stores ref', (string) $payA['remittance_ref'] === 'REF-' . $uniq);
check('remit records remitted_by', (int) $payA['remitted_by'] === 1);

$sumA = technician_payment_summary($uidA, $today, $today);
check('tech A now remitted', $sumA['collected'] == 0 && $sumA['remitted'] == 1299.00);

$r = run_remit_post(['technician_id' => (string) $uidA, 'date_from' => $today, 'date_to' => $today, 'amount' => '10.00'], $csrf, $remitUrl);
check('remit rejects zero pending', ($r['success'] ?? null) === false);

// --- remit mismatch (tech B): 1300.00 turned over vs 1699.00 system -> warn but allow
$r = run_remit_post(['technician_id' => (string) $uidB, 'date_from' => $today, 'date_to' => $today, 'amount' => '1300.00', 'remittance_note' => 'Short of 399'], $csrf, $remitUrl);
check('remit mismatch still succeeds', ($r['success'] ?? null) === true);
check('remit mismatch flag false', ($r['matched'] ?? null) === false);
check('remit mismatch message recorded', strpos((string) ($r['message'] ?? ''), 'mismatch') !== false);

$payB = db_fetch_one('SELECT * FROM technician_payments WHERE id = :id', ['id' => $payB['id']]);
check('remit mismatch flips status', $payB['status'] === 'remitted');
check('remit mismatch stores handed over amount', (float) $payB['remitted_amount'] === 1300.00);
check('remit mismatch stores note', (string) $payB['remittance_note'] === 'Short of 399');

$auditRemit = db_fetch_one("SELECT * FROM audit_logs WHERE module = 'payments' AND action = 'remit' AND user_id = 1 AND description LIKE :d ORDER BY id DESC LIMIT 1", ['d' => '%technician #' . $uidB . '%']);
check('remit audited with mismatch note', $auditRemit !== null && strpos((string) $auditRemit['description'], 'amount mismatch recorded') !== false);

// remit scope: outside range untouched test (remit already done, nothing pending)
$sumB = technician_payment_summary($uidB, $today, $today);
check('tech B summary all remitted', $sumB['count'] === 1 && $sumB['collected'] == 0 && $sumB['remitted'] == 1699.00);

// ---------------------------------------------------------------- cleanup
$recipients = ['+63' . substr($phoneA, 1), '+63' . substr($phoneB, 1)];
$recipients[] = '+63' . substr($mobileA, 1);
$recipients[] = '+63' . substr($mobileB, 1);
db_delete('sms_logs', 'recipient IN (:p1, :p2, :p3, :p4)', ['p1' => $recipients[0], 'p2' => $recipients[1], 'p3' => $recipients[2], 'p4' => $recipients[3]]);
db_delete('audit_logs', "module = 'payments' AND user_id IN (:a, :b)", ['a' => $uidA, 'b' => $uidB]);
db_delete('audit_logs', "module = 'payments' AND user_id = 1 AND (description LIKE :da OR description LIKE :db)", ['da' => '%technician #' . $uidA . '%', 'db' => '%technician #' . $uidB . '%']);
db_delete('technician_payment_proofs', 'payment_id IN (SELECT id FROM technician_payments WHERE collected_by IN (:a, :b))', ['a' => $uidA, 'b' => $uidB]);
db_delete('technician_payments', 'collected_by IN (:a, :b)', ['a' => $uidA, 'b' => $uidB]);
db_delete('subscribers', 'id IN (:a, :b)', ['a' => $subIdA, 'b' => $subIdB]);
db_delete('users', 'id IN (:a, :b)', ['a' => $uidA, 'b' => $uidB]);
db_delete('branches', 'id = :bid', ['bid' => $branchA]);
db_update('sms_gateway_config', ['is_active' => $gatewayWasActive], 'id = :id', ['id' => (int) $gateway['id']]);

check('temp data cleaned up', technician_payment_list($uidA) === [] && db_fetch_one('SELECT id FROM subscribers WHERE id = :id', ['id' => $subIdA]) === null);
$gw = db_fetch_one('SELECT is_active FROM sms_gateway_config WHERE id = :id', ['id' => (int) $gateway['id']]);
check('sms gateway restored', (int) $gw['is_active'] === $gatewayWasActive);

$output = ob_get_clean();
echo ($pass + $fail) . " checks: $pass passed, $fail failed\n";
echo $output;
exit($fail === 0 ? 0 : 1);
