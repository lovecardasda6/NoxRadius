<?php

declare(strict_types=1);

/**
 * Tests for the Prepaid Payment feature (Finance & Transactions):
 *   - helpers/payments.php prepaid_plan_list, prepaid_normalize_expiration,
 *     payment_prepaid_receipt_message, payment_prepaid_email_parts,
 *     payment_send_email_receipt (skip/no-e-mail branch)
 *   - prepaid_apply_plan_extension switches the subscriber to the chosen
 *     prepaid plan, stores the expiration, reactivates, and re-syncs
 *     FreeRADIUS (Expiration check + plan radcheck/radreply attributes
 *     under the PPPoE or IPoE username)
 *   - payment_subscriber_search surfaces email / auth_type / mac_address
 *   - ajax/finance/prepaid_payment_save.php endpoint guards + flow
 *   - pages/finance/index.php + assets/js/crud.js surface the modal/JS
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
    }
    echo ($cond ? 'PASS' : 'FAIL') . ": $label\n";
}

$root = dirname(__DIR__);
$salt = substr(bin2hex(random_bytes(6)), 0, 8);
$today = date('Y-m-d');

// ---------------------------------------------------------------- plans list
$prepaidPlanId = (int) db_insert('internet_plans', [
    'name' => 'Test Prepaid Flex ' . $salt,
    'speed' => '50 Mbps',
    'monthly_fee' => 199.00,
    'category' => 'Prepaid',
    'duration_days' => 7,
    'is_active' => 1,
]);

$postpaidPlanId = (int) db_insert('internet_plans', [
    'name' => 'Test Postpaid Flex ' . $salt,
    'speed' => '50 Mbps',
    'monthly_fee' => 999.00,
    'category' => 'Postpaid',
    'duration_days' => null,
    'is_active' => 1,
]);

// Plan-level RADIUS reply attribute that should land on the subscriber after sync.
db_insert('internet_plan_reply', [
    'internet_plan_id' => $prepaidPlanId,
    'attribute_name' => 'Mikrotik-Rate-Limit',
    'op' => '=',
    'value' => '25M/25M',
]);

$list = prepaid_plan_list();
$listed = array_values(array_filter($list, fn($p) => (int) $p['id'] === $prepaidPlanId));
check('prepaid_plan_list lists only prepaid plans with duration', count($listed) === 1);
check('prepaid_plan_list excludes postpaid plans', !array_filter($list, fn($p) => (int) $p['id'] === $postpaidPlanId));
check('prepaid_plan_list exposes price + duration_days', isset($listed[0]['price']) && $listed[0]['price'] === 199.0 && (int) $listed[0]['duration_days'] === 7);

// ------------------------------------------------------------ normalization
check('prepaid_normalize_expiration parses Y-m-d', prepaid_normalize_expiration('2026-12-31') === '2026-12-31 23:59:59');
check('prepaid_normalize_expiration parses Y-m-d H:i', prepaid_normalize_expiration('2026-12-31 14:30') === '2026-12-31 14:30:00');
check('prepaid_normalize_expiration parses datetime-local', prepaid_normalize_expiration('2026-12-31T14:30') === '2026-12-31 14:30:00');
check('prepaid_normalize_expiration parses full datetime', prepaid_normalize_expiration('2026-12-31 14:30:45') === '2026-12-31 14:30:45');
check('prepaid_normalize_expiration rejects garbage', prepaid_normalize_expiration('not-a-date') === null);
check('prepaid_normalize_expiration rejects empty', prepaid_normalize_expiration('') === null);

// ------------------------------------------------------------- message parts
$msg = payment_prepaid_receipt_message('Juan', 'NXR-0001', 'Test Prepaid Flex', 199.0, '2026-12-31 14:30:00');
check('prepaid SMS receipt mentions plan + expiry', strpos($msg, 'Test Prepaid Flex') !== false && strpos($msg, '2026-12-31 14:30') !== false);
check('prepaid SMS receipt <= 160 chars', mb_strlen($msg) <= 160);

$parts = payment_prepaid_email_parts('Juan', 'NXR-0001', 'Test Prepaid Flex', 199.0, '2026-12-31 14:30:00');
check('prepaid email subject set', trim($parts['subject']) !== '');
check('prepaid email body has plan + expiry', strpos($parts['body'], 'Test Prepaid Flex') !== false && strpos($parts['body'], '2026-12-31 14:30') !== false);

$emailResult = payment_send_email_receipt(['email' => ''], 'subj', 'body');
check('email receipt skips when no email on file', ($emailResult['skipped'] ?? false) === true);
$emailResult2 = payment_send_email_receipt(['email' => 'not-an-email'], 'subj', 'body');
check('email receipt skips on invalid email', ($emailResult2['skipped'] ?? false) === true);

// ------------------------------------------------------------- end-to-end
$expirationTarget = date('Y-m-d', strtotime($today . ' + 7 days')) . ' 23:59:59';
$subscriberId = (int) db_insert('subscribers', [
    'first_name' => 'Juan',
    'last_name' => 'Dela Cruz',
    'email' => '',
    'phone' => '09171234567',
    'mobile_number' => '09171234567',
    'client_type' => 'Residential',
    'branch_id' => null,
    'barangay' => 'Test Barangay',
    'city' => 'Cagayan de Oro City',
    'province' => 'Misamis Oriental',
    'plan_id' => $postpaidPlanId,
    'expiration_date' => null,
    'status' => 'pending',
    'pppoe_username' => 'prepaid_test_' . $salt,
    'radius_password' => 'secret' . $salt,
    'simultaneous_use' => 1,
    'auth_type' => 'pppoe',
]);

$srow = db_fetch_one('SELECT * FROM subscribers WHERE id = :id', ['id' => $subscriberId]);
check('test subscriber created', $srow !== null);

$plan = db_fetch_one('SELECT * FROM internet_plans WHERE id = :id', ['id' => $prepaidPlanId]);
$ext = prepaid_apply_plan_extension($srow, $plan, $expirationTarget, 1);
check('prepaid_apply_plan_extension returns days', $ext['days'] === 7 && strpos($ext['to'], date('Y-m-d', strtotime($today . ' + 7 days'))) === 0);

$after = db_fetch_one('SELECT * FROM subscribers WHERE id = :id', ['id' => $subscriberId]);
check('subscriber switched to prepaid plan', (int) $after['plan_id'] === $prepaidPlanId);
check('subscriber expiration stored', strpos((string) $after['expiration_date'], date('Y-m-d', strtotime($today . ' + 7 days'))) === 0);
check('subscriber reactivated', $after['status'] === 'active');

$username = freeradius_username($after);
check('freeradius username is pppoe account', $username === 'prepaid_test_' . $salt);

$expCheck = db_fetch_one(
    'SELECT * FROM radcheck WHERE username = :u AND attribute = "Expiration" AND deleted_at IS NULL',
    ['u' => $username]
);
check('radcheck has Expiration item', $expCheck !== null && strpos((string) $expCheck['value'], date('Y-m-d', strtotime($today . ' + 7 days'))) === 0);

$planReply = db_fetch_one(
    'SELECT * FROM radreply WHERE username = :u AND attribute = "Mikrotik-Rate-Limit" AND deleted_at IS NULL',
    ['u' => $username]
);
check('radreply has plan attribute', $planReply !== null && (string) $planReply['value'] === '25M/25M');

// ---------------------------------------------------------------- IPoE path
db_update('subscribers', ['auth_type' => 'ipoe', 'mac_address' => 'AA:BB:CC:DD:EE:FF', 'deleted_at' => null], 'id = :id', ['id' => $subscriberId]);
$ipoeRow = db_fetch_one('SELECT * FROM subscribers WHERE id = :id', ['id' => $subscriberId]);
$ipoeUser = freeradius_username($ipoeRow);
check('ipoe freeradius username uses MAC', $ipoeUser === 'AA:BB:CC:DD:EE:FF');
prepaid_apply_plan_extension($ipoeRow, $plan, $expirationTarget, 1);
$ipoeExp = db_fetch_one(
    'SELECT * FROM radcheck WHERE username = :u AND attribute = "Expiration" AND deleted_at IS NULL',
    ['u' => $ipoeUser]
);
check('ipoe radcheck has Expiration on MAC username', $ipoeExp !== null);

// -------------------------------------------------------------- search fields
$found = array_values(array_filter(
    payment_subscriber_search((string) $subscriberId, 50),
    fn($s) => (int) $s['id'] === $subscriberId
));
check('subscriber search finds the account', count($found) === 1);
check('subscriber search returns auth_type', ($found[0]['auth_type'] ?? '') === 'ipoe');
check('subscriber search returns mac_address', ($found[0]['mac_address'] ?? '') === 'AA:BB:CC:DD:EE:FF');

// ------------------------------------------------------- endpoint surface check
$endpoint = file_get_contents($root . '/ajax/finance/prepaid_payment_save.php');
check('endpoint exists', $endpoint !== false);
check('endpoint guards permission', strpos((string) $endpoint, "auth_require_permission('payments.reconcile')") !== false);
check('endpoint guards CSRF', strpos((string) $endpoint, 'csrf_require()') !== false);
check('endpoint validates prepaid category', strpos((string) $endpoint, "'Prepaid'") !== false);
check('endpoint applies plan extension', strpos((string) $endpoint, 'prepaid_apply_plan_extension') !== false);
check('endpoint sends SMS receipt', strpos((string) $endpoint, 'payment_send_receipts') !== false);
check('endpoint sends email receipt', strpos((string) $endpoint, 'payment_send_email_receipt') !== false);
check('endpoint records office payment', strpos((string) $endpoint, "db_insert('office_payments'") !== false);

$page = file_get_contents($root . '/pages/finance/index.php');
check('finance page has prepaid button', strpos((string) $page, 'id="recordPrepaidPaymentBtn"') !== false);
check('finance page has prepaid modal', strpos((string) $page, 'id="prepaidPaymentModal"') !== false);
check('finance page has prepaid picker', strpos((string) $page, 'id="prepaidSubscriberPickerModal"') !== false);
check('finance page wires prepaid init', strpos((string) $page, 'CRUD.initPrepaidPayment()') !== false);

$js = file_get_contents($root . '/assets/js/crud.js');
check('crud.js has initPrepaidPayment', strpos((string) $js, 'CRUD.initPrepaidPayment = function') !== false);

// ------------------------------------------------------------- cleanup
$pdo = DatabaseFactory::get_db_connection();
$pdo->exec('DELETE FROM radcheck WHERE username IN ("prepaid_test_' . $salt . '", "AA:BB:CC:DD:EE:FF")');
$pdo->exec('DELETE FROM radreply WHERE username IN ("prepaid_test_' . $salt . '", "AA:BB:CC:DD:EE:FF")');
$pdo->exec('DELETE FROM subscribers WHERE id = ' . $subscriberId);
$pdo->exec('DELETE FROM internet_plan_reply WHERE internet_plan_id = ' . $prepaidPlanId);
$pdo->exec('DELETE FROM internet_plans WHERE id IN (' . $prepaidPlanId . ', ' . $postpaidPlanId . ')');

ob_end_clean();

echo "\n$pass passed, $fail failed.\n";
exit($fail > 0 ? 1 : 0);
