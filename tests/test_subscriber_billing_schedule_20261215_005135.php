<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/auth.php';
require_once __DIR__ . '/../helpers/csrf.php';
require_once __DIR__ . '/../helpers/audit.php';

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

$_SESSION['user_id'] = 1;
$_SESSION['user'] = ['id' => 1, 'username' => 'admin', 'full_name' => 'Administrator', 'role' => 'admin'];

// --------------------------------------------------------------- migration
$migrationName = '20261215005135_alter_subscribers_add_billing_schedule_fields.sql';
$migration = $root . '/database/migrations/' . $migrationName;
check('billing schedule migration exists', is_file($migration));
$migrationSql = is_file($migration) ? file_get_contents($migration) : '';
check('migration adds billing_start_date DATE', strpos($migrationSql, 'ADD COLUMN billing_start_date DATE NULL') !== false);
check('migration adds billing_day_of_month TINYINT', strpos($migrationSql, 'ADD COLUMN billing_day_of_month TINYINT UNSIGNED NULL') !== false);
check('migration is additive (no drops)', stripos($migrationSql, 'DROP ') === false);

$applied = db_fetch_one('SELECT COUNT(*) AS c FROM migrations WHERE filename = :f', ['f' => $migrationName]);
check('migration recorded as applied', $applied !== null && (int) $applied['c'] === 1);
$cols = db_fetch_one(
    "SELECT COUNT(*) AS c FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'subscribers' AND COLUMN_NAME IN ('billing_start_date', 'billing_day_of_month')"
);
check('subscribers table has both billing columns', $cols !== null && (int) $cols['c'] === 2);

// --------------------------------------------------------------------- page
$page = file_get_contents($root . '/pages/subscribers/view.php');
check('subscriber view page exists', $page !== false);
check('page still requires subscribers.view', strpos($page, "auth_require_permission('subscribers.view')") !== false);
check('Billing Schedule card present in Billing tab', strpos($page, 'Billing Schedule') !== false && strpos($page, 'id="pane-billing"') !== false);
check('Start Billing Date display present', strpos($page, 'id="billingStartDateDisplay"') !== false);
check('Billing day display present', strpos($page, 'id="billingDayDisplay"') !== false);
check('Next Billing Date display present', strpos($page, 'id="billingNextDateDisplay"') !== false);
check('Add Start Billing Date button present (manager-only block)', strpos($page, 'id="btnAddBillingStartDate"') !== false && strpos($page, 'Add Start Billing Date') !== false);
check('Every nth day billing button present', strpos($page, 'id="btnBillingDay"') !== false && strpos($page, 'Every nth Day of the Month') !== false);
check('start date modal present with date input', strpos($page, 'id="billingStartModal"') !== false && strpos($page, 'id="billingStartDateInput"') !== false && strpos($page, 'type="date"') !== false);
check('billing day modal present with 1-31 number input', strpos($page, 'id="billingDayModal"') !== false && strpos($page, 'id="billingDayInput"') !== false && strpos($page, 'min="1" max="31"') !== false);
check('next billing date computed from day-of-month + start date', strpos($page, '$billingDayOfMonth') !== false && strpos($page, '$billingNextDate') !== false && strpos($page, "modify('+1 month')") !== false);
check('page exposes billing fields to JS state', strpos($page, 'billing_start_date:') !== false && strpos($page, 'billing_day_of_month:') !== false);

// ----------------------------------------------------------------------- JS
check('JS submits billing fields via shared helper to quick_update', strpos($page, 'function submitBillingField(formSelector, modalSelector, saveBtnSelector)') !== false && strpos($page, 'ajax/subscribers/quick_update.php') !== false);
check('JS validates billing day 1-31 before submit', strpos($page, 'Billing day must be between 1 and 31.') !== false);
check('JS clear actions post empty values with confirmation', strpos($page, 'function clearBillingField(field, valueKey, modalSelector, titleText)') !== false && strpos($page, 'data[valueKey] = "";') !== false);
check('JS prefills modals from current subscriber values', strpos($page, 'subData.billing_start_date') !== false && strpos($page, 'subData.billing_day_of_month') !== false);

// ----------------------------------------------------------------- endpoint
$endpoint = file_get_contents($root . '/ajax/subscribers/quick_update.php');
check('quick_update requires subscribers.manage + CSRF', strpos($endpoint, "auth_require_permission('subscribers.manage')") !== false && strpos($endpoint, 'csrf_require()') !== false);
check('endpoint has billing_start_date case with strict date validation', strpos($endpoint, "case 'billing_start_date':") !== false && strpos($endpoint, 'Invalid billing start date.') !== false);
check('endpoint has billing_day_of_month case with 1-31 validation', strpos($endpoint, "case 'billing_day_of_month':") !== false && strpos($endpoint, 'Billing day must be between 1 and 31.') !== false);
check('endpoint audits billing updates', strpos($endpoint, "audit_log('subscribers', 'update'") !== false);

foreach (['pages/subscribers/view.php', 'ajax/subscribers/quick_update.php'] as $lintFile) {
    $lintOut = [];
    $lintCode = 0;
    exec(escapeshellarg(PHP_BINARY) . ' -l ' . escapeshellarg($root . '/' . $lintFile) . ' 2>&1', $lintOut, $lintCode);
    check('php -l clean: ' . $lintFile, $lintCode === 0);
}

// ------------------------------------------- endpoint round-trip (restored)
$subscriber = db_fetch_one('SELECT id, billing_start_date, billing_day_of_month FROM subscribers WHERE deleted_at IS NULL ORDER BY id LIMIT 1');
check('a subscriber exists for the endpoint round-trip', $subscriber !== null);

if ($subscriber !== null) {
    $phaseFile = tempnam(sys_get_temp_dir(), 'billing_sched_phase_') . '.php';
    file_put_contents($phaseFile, <<<'PHP'
<?php
declare(strict_types=1);
$post = json_decode(base64_decode((string) ($argv[1] ?? '')), true);
session_start();
$_SESSION['user_id'] = 1;
$_SESSION['user'] = ['id' => 1, 'username' => 'admin', 'full_name' => 'Administrator', 'role' => 'admin'];
$_SESSION['csrf_token'] = 'test-token-for-billing-schedule-check';
$_POST = is_array($post) ? $post : [];
$_POST['csrf_token'] = 'test-token-for-billing-schedule-check';
$_SERVER['REQUEST_METHOD'] = 'POST';
require 'ENDPOINT_PATH';
PHP
    );
    $phaseCode = str_replace('ENDPOINT_PATH', $root . '/ajax/subscribers/quick_update.php', (string) file_get_contents($phaseFile));
    file_put_contents($phaseFile, $phaseCode);

    $runPhase = function (array $post) use ($phaseFile): ?array {
        $cmd = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($phaseFile) . ' ' . escapeshellarg(base64_encode((string) json_encode($post))) . ' 2>nul';
        $out = [];
        $code = 0;
        exec($cmd, $out, $code);
        $lines = array_values(array_filter(explode("\n", trim(implode("\n", $out))), static fn ($l) => str_starts_with(trim($l), '{')));
        $last = $lines ? trim(end($lines)) : '';
        $decoded = $last !== '' ? json_decode($last, true) : null;
        return is_array($decoded) ? $decoded : null;
    };

    $subId = (int) $subscriber['id'];
    $origStart = $subscriber['billing_start_date'];
    $origDay = $subscriber['billing_day_of_month'];

    $badDay = $runPhase(['id' => $subId, 'field' => 'billing_day_of_month', 'billing_day_of_month' => '32']);
    check('endpoint rejects billing day 32', $badDay !== null && ($badDay['success'] ?? true) === false);

    $setStart = $runPhase(['id' => $subId, 'field' => 'billing_start_date', 'billing_start_date' => '2026-12-20']);
    check('endpoint saves start billing date', $setStart !== null && ($setStart['success'] ?? false) === true);
    $setDay = $runPhase(['id' => $subId, 'field' => 'billing_day_of_month', 'billing_day_of_month' => '15']);
    check('endpoint saves billing day', $setDay !== null && ($setDay['success'] ?? false) === true);

    $after = db_fetch_one('SELECT billing_start_date, billing_day_of_month FROM subscribers WHERE id = :id', ['id' => $subId]);
    check('database stores billing schedule', $after !== null
        && (string) $after['billing_start_date'] === '2026-12-20'
        && (int) $after['billing_day_of_month'] === 15);

    // Always restore the subscriber's original billing schedule.
    $runPhase(['id' => $subId, 'field' => 'billing_start_date', 'billing_start_date' => $origStart === null ? '' : (string) $origStart]);
    $restoreDay = $runPhase(['id' => $subId, 'field' => 'billing_day_of_month', 'billing_day_of_month' => $origDay === null ? '' : (string) $origDay]);
    check('endpoint restores original billing day', $restoreDay !== null && ($restoreDay['success'] ?? false) === true);
    $restored = db_fetch_one('SELECT billing_start_date, billing_day_of_month FROM subscribers WHERE id = :id', ['id' => $subId]);
    check('database billing schedule restored after round-trip', $restored !== null
        && (($origStart === null && $restored['billing_start_date'] === null) || (string) $restored['billing_start_date'] === (string) $origStart)
        && (($origDay === null && $restored['billing_day_of_month'] === null) || (int) $restored['billing_day_of_month'] === (int) $origDay));

    @unlink($phaseFile);
}

echo "\nResult: $pass passed, $fail failed\n";
exit($fail > 0 ? 1 : 0);
