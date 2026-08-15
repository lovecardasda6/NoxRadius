<?php

declare(strict_types=1);

/**
 * Tests for the Finance dashboard "Paid Customers" list:
 *   - finance/index.php shows all customer payments (no longer a placeholder)
 *   - every row is tagged with its source ("By Technician") and a status
 *     ("Pending" until the office acknowledges the hand-over, then "Remitted")
 *   - finance_paid_customers_list() returns the correct tags + data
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
$uniq = getmypid();

// ---------------------------------------------------------------- page markup
$page = file_get_contents($root . '/pages/finance/index.php');
check('finance index no longer a placeholder', strpos($page, 'placeholder.php') === false);
check('finance index lists paid customers', strpos($page, 'Paid Customers') !== false);
check('finance index has Source column', strpos($page, '<th>Source</th>') !== false);
check('finance index has Status column', strpos($page, '<th>Status</th>') !== false);
check('finance index renders By Technician button', strpos($page, 'btn-view-team') !== false && strpos($page, 'source_label') !== false);
check('finance index has team modal', strpos($page, 'id="teamModal"') !== false && strpos($page, 'id="teamComposition"') !== false);
check('finance index inits team view', strpos($page, 'initFinanceTeamView') !== false);
check('finance index renders Pending badge', strpos($page, '>Pending</span>') !== false);
check('finance index renders Remitted badge', strpos($page, '>Remitted</span>') !== false);
check('finance index has date filter inputs', strpos($page, 'id="financeDateFrom"') !== false && strpos($page, 'id="financeDateTo"') !== false);
check('finance index has account filter select', strpos($page, 'id="financeAccountFilter"') !== false && strpos($page, 'Admin / Collector') !== false);
check('finance index has Created By column', strpos($page, '<th>Created By</th>') !== false);
check('finance index marks tech origin', strpos($page, 'by tech') !== false && strpos($page, 'created_by_tech') !== false);
check('finance index calls the paid customers helper', strpos($page, 'finance_paid_customers_list($dateFrom') !== false);
check('finance index inits the DataTable', strpos($page, '"#financePaidCustomersTable"') !== false);

$helper = file_get_contents($root . '/helpers/payments.php');
check('paid customers helper exists', strpos($helper, 'function finance_paid_customers_list(') !== false);
check('paid customers helper filters by date + account', strpos($helper, 'DATE(t.payment_date) >= :from') !== false && strpos($helper, 't.collected_by = :acc') !== false);
check('paid customers helper exposes remitter', strpos($helper, "'remitted_by_name'") !== false && strpos($helper, 'rb.full_name AS remitted_by_name') !== false);
check('office helper filters by date + receiver', strpos($helper, 'DATE(o.payment_date) >= :from') !== false && strpos($helper, 'o.received_by = :acc') !== false);
check('office helper exposes receiver', strpos($helper, "'received_by_name'") !== false && strpos($helper, 'ru.full_name AS received_by_name') !== false);
check('accounts helper exists', strpos($helper, 'function finance_handling_accounts()') !== false);

$crud = file_get_contents($root . '/assets/js/crud.js');
check('crud.js has initFinanceTeamView', strpos($crud, 'initFinanceTeamView') !== false);
check('crud.js renders team leader + members', strpos($crud, 'bi-star-fill') !== false && strpos($crud, 'team.leader_name') !== false && strpos($crud, 'team.members.forEach') !== false);

// ---------------------------------------------------------------- DB round trip
$planId = (int) db_fetch_one('SELECT id FROM internet_plans WHERE deleted_at IS NULL ORDER BY id LIMIT 1')['id'];

$branchId = db_insert('branches', audit_add_columns([
    'name' => 'Paid Customers Branch ' . $uniq, 'code' => 'PC' . random_int(100, 999),
    'address' => 'Test', 'city' => 'Test', 'status' => 'active',
]));

$subId = (int) db_insert('subscribers', audit_add_columns([
    'first_name' => 'Paid',
    'last_name' => 'Client' . $uniq,
    'barangay' => 'T', 'city' => 'T', 'province' => 'T',
    'branch_id' => $branchId,
    'plan_id' => $planId,
    'status' => 'active',
    'phone' => '0921' . str_pad((string) random_int(1, 9999999), 7, '0', STR_PAD_LEFT),
    'pppoe_username' => 'paidcust_' . strtolower((string) $uniq),
    'radius_password' => 'secret',
]));
check('subscriber created', $subId > 0);

$payId = (int) db_insert('technician_payments', [
    'subscriber_id' => $subId,
    'plan_id' => $planId,
    'amount' => 500.00,
    'payment_date' => date('Y-m-d H:i:s'),
    'collected_by' => 1,
    'branch_id' => $branchId,
    'status' => 'collected',
    'created_by' => 1,
]);
check('technician payment created', $payId > 0);

$rows = array_values(array_filter(finance_paid_customers_list(), static fn (array $p): bool => (int) $p['subscriber_id'] === $subId));
$row = $rows[0] ?? [];
check('paid customers list returns the payment', $row !== []);
check('payment tagged as technician source', ($row['source'] ?? '') === 'technician' && ($row['source_label'] ?? '') === 'By Technician');
check('un-remitted payment is pending', ($row['status'] ?? '') === 'pending');
check('pending amount matches', (float) ($row['amount'] ?? 0) === 500.0);
check('subscriber name resolved', strpos((string) ($row['subscriber_name'] ?? ''), 'Paid Client') !== false);
check('account id resolved', (string) ($row['account_id'] ?? '') !== '');
check('collector id resolved', (int) ($row['collector_id'] ?? 0) === 1);
check('collector name resolved', (string) ($row['collector_name'] ?? '') !== '');
check('team snapshot present', is_array($row['team'] ?? null) && array_key_exists('leader_name', $row['team']) && is_array($row['team']['members']));
check('pending tech has no remitter', trim((string) ($row['remitted_by_name'] ?? '')) === '');

// Date range filter: today includes it, an unrelated range excludes it.
$today = date('Y-m-d');
$inRange = array_values(array_filter(finance_paid_customers_list($today, $today), static fn (array $p): bool => (int) $p['subscriber_id'] === $subId));
check('date filter includes payment on the day', count($inRange) === 1);
$outRange = array_values(array_filter(finance_paid_customers_list('2000-01-01', '2000-01-02'), static fn (array $p): bool => (int) $p['subscriber_id'] === $subId));
check('date filter excludes other dates', count($outRange) === 0);

// Account filter: collector 1 includes it, an unknown account excludes it.
$byAcc = array_values(array_filter(finance_paid_customers_list(null, null, 1), static fn (array $p): bool => (int) $p['subscriber_id'] === $subId));
check('account filter includes collector row', count($byAcc) === 1);
$notByAcc = array_values(array_filter(finance_paid_customers_list(null, null, 999999), static fn (array $p): bool => (int) $p['subscriber_id'] === $subId));
check('account filter excludes other collectors', count($notByAcc) === 0);

db_update('technician_payments', ['status' => 'remitted'], 'id = :id', ['id' => $payId]);
$rows2 = array_values(array_filter(finance_paid_customers_list(), static fn (array $p): bool => (int) $p['subscriber_id'] === $subId));
check('remitted payment is remitted', ($rows2[0]['status'] ?? '') === 'remitted');
check('remitted without admin has no remitter', trim((string) ($rows2[0]['remitted_by_name'] ?? '')) === '');

db_update('technician_payments', ['remitted_by' => 1, 'remitted_at' => date('Y-m-d H:i:s')], 'id = :id', ['id' => $payId]);
$rows3 = array_values(array_filter(finance_paid_customers_list(), static fn (array $p): bool => (int) $p['subscriber_id'] === $subId));
check('remitted_by name resolved from admin', trim((string) ($rows3[0]['remitted_by_name'] ?? '')) !== '');

// ---------------------------------------------------------------- cleanup
db_delete('technician_payments', 'id = :id', ['id' => $payId]);
db_delete('subscribers', 'id = :id', ['id' => $subId]);
db_delete('branches', 'id = :id', ['id' => $branchId]);

check('temp data cleaned up', db_fetch_one('SELECT id FROM branches WHERE id = :id', ['id' => $branchId]) === null);

$output = ob_get_clean();
echo ($pass + $fail) . " checks: $pass passed, $fail failed\n";
echo $output;
exit($fail === 0 ? 0 : 1);
