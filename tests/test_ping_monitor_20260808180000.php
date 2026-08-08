<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/auth.php';
require_once __DIR__ . '/../helpers/csrf.php';
require_once __DIR__ . '/../helpers/validation.php';
require_once __DIR__ . '/../helpers/audit.php';
require_once __DIR__ . '/../helpers/cron_jobs.php';
require_once __DIR__ . '/../helpers/ping_monitor.php';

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

$_SESSION['user_id'] = 1;
$_SESSION['user'] = ['id' => 1, 'username' => 'admin', 'full_name' => 'Administrator', 'role' => 'admin'];

$root = __DIR__ . '/..';

check('migration exists', is_file($root . '/database/migrations/20260808180000_create_ping_targets.sql'));

check('ping_targets table exists', db_fetch_one('SHOW TABLES LIKE :t', ['t' => 'ping_targets']) !== null);

$pingCols = array_column(db_query('SHOW COLUMNS FROM ping_targets')->fetchAll(PDO::FETCH_ASSOC), 'Field');
foreach (['id', 'name', 'target', 'packet_count', 'interval_seconds', 'timeout_action', 'success_action', 'is_active', 'last_status', 'last_checked_at', 'last_change_at', 'created_by', 'updated_by', 'created_at', 'updated_at', 'deleted_by', 'deleted_at', 'deleted_remarks'] as $col) {
    check("ping_targets has $col", in_array($col, $pingCols, true));
}

check('helper has ping_device', function_exists('ping_device'));
check('helper has ping_targets_list', function_exists('ping_targets_list'));
check('helper has ping_target_get', function_exists('ping_target_get'));
check('helper has ping_target_save', function_exists('ping_target_save'));
check('helper has ping_target_delete', function_exists('ping_target_delete'));
check('helper has ping_run_action', function_exists('ping_run_action'));
check('helper has ping_monitor_check', function_exists('ping_monitor_check'));
check('helper has ping_monitor_tick', function_exists('ping_monitor_tick'));

$emptyPing = ping_device('', 4);
check('ping_device empty target fails', $emptyPing['success'] === false && $emptyPing['received'] === 0);

$localPing = ping_device('127.0.0.1', 2);
check('ping_device 127.0.0.1 succeeds', $localPing['success'] === true);
check('ping_device reports received', $localPing['received'] >= 2);
check('ping_device reports loss', $localPing['loss_percent'] === 0);

db_query('START TRANSACTION');

$unreachableId = ping_target_save([
    'name' => 'Test Unreachable',
    'target' => '192.0.2.1',
    'packet_count' => 1,
    'interval_seconds' => 30,
    'timeout_action' => 'php -r "echo 1;"',
    'success_action' => 'php -r "echo 1;"',
    'is_active' => 1,
]);
check('save inserts unreachable target', $unreachableId > 0);

$fetched = ping_target_get($unreachableId);
check('get returns saved target', $fetched !== null && $fetched['name'] === 'Test Unreachable');
check('get target defaults last_status unknown', $fetched !== null && $fetched['last_status'] === 'unknown');

$first = ping_monitor_check($unreachableId);
check('first check on unreachable is offline', $first['status'] === 'offline');
check('first check reports state change', $first['changed'] === true);
check('first check fires timeout action', $first['action_fired'] === true && $first['action'] === 'php -r "echo 1;"');

$second = ping_monitor_check($unreachableId);
check('second check stays offline', $second['status'] === 'offline');
check('second check no state change', $second['changed'] === false);
check('second check no action fired', $second['action_fired'] === false);

$recovered = ping_target_get($unreachableId);
check('last_status persisted as offline', $recovered['last_status'] === 'offline');
check('last_change_at persisted', $recovered['last_change_at'] !== null);

db_update('ping_targets', ['target' => '127.0.0.1'], 'id = :id', ['id' => $unreachableId]);

$recoverCheck = ping_monitor_check($unreachableId);
check('recovery check is online', $recoverCheck['status'] === 'online');
check('recovery reports state change', $recoverCheck['changed'] === true);
check('recovery fires success action', $recoverCheck['action_fired'] === true && $recoverCheck['action'] === 'php -r "echo 1;"');

$baseline = ping_monitor_check($unreachableId);
check('baseline online check no action', $baseline['changed'] === false && $baseline['action_fired'] === false);

$updated = ping_target_save([
    'name' => 'Test Unreachable Renamed',
    'target' => '127.0.0.1',
    'packet_count' => 2,
    'interval_seconds' => 60,
    'timeout_action' => null,
    'success_action' => null,
    'is_active' => 0,
], $unreachableId);
check('save updates existing target', $updated === $unreachableId);
check('update persisted', ping_target_get($unreachableId)['name'] === 'Test Unreachable Renamed');

$tick = ping_monitor_tick();
check('tick runs without error', isset($tick['checked']) && isset($tick['changed']));

$tickId = ping_target_save([
    'name' => 'Tick Target',
    'target' => '127.0.0.1',
    'packet_count' => 1,
    'interval_seconds' => 5,
    'timeout_action' => null,
    'success_action' => null,
    'is_active' => 1,
]);
$tickResult = ping_monitor_tick();
check('tick checks active target', $tickResult['checked'] >= 1);

check('delete soft deletes target', ping_target_delete($tickId, 'test cleanup') === 1);
check('deleted target no longer returned', ping_target_get($tickId) === null);

check('delete soft deletes unreachable target', ping_target_delete($unreachableId, 'test cleanup') === 1);
$restored = db_fetch_one('SELECT * FROM ping_targets WHERE id = :id', ['id' => $unreachableId]);
check('soft deleted target has deleted_at', $restored !== null && $restored['deleted_at'] !== null);
check('soft deleted target no longer returned by get', ping_target_get($unreachableId) === null);

db_query('ROLLBACK');

$actionRun = ping_run_action('php -r "echo \"ok\";"');
check('ping_run_action runs command', $actionRun['success'] === true && $actionRun['output'] === 'ok');
check('ping_run_action empty command succeeds', ping_run_action('')['success'] === true);

$page = file_get_contents($root . '/pages/cron-jobs/index.php');
check('page has ping monitor card', strpos($page, 'id="pingTargetsTable"') !== false);
check('page has add device button', strpos($page, 'addPingTargetBtn') !== false);
check('page has check now button', strpos($page, 'btn-ping-check') !== false);
check('page has ping target modal', strpos($page, 'id="pingTargetModal"') !== false);
check('page has timeout action field', strpos($page, 'id="timeout_action"') !== false);
check('page has success action field', strpos($page, 'id="success_action"') !== false);
check('page documents ping daemon', strpos($page, 'cron/ping_monitor.php') !== false);

$pingSave = file_get_contents($root . '/ajax/cron-jobs/ping_save.php');
check('ping_save requires cron_jobs.manage', strpos($pingSave, "auth_require_permission('cron_jobs.manage')") !== false);
check('ping_save requires csrf', strpos($pingSave, 'csrf_require()') !== false);
check('ping_save validates name', strpos($pingSave, 'The device name field is required.') !== false);
check('ping_save validates interval', strpos($pingSave, 'Interval must be between 5 seconds and 24 hours.') !== false);

$pingDelete = file_get_contents($root . '/ajax/cron-jobs/ping_delete.php');
check('ping_delete requires cron_jobs.manage', strpos($pingDelete, "auth_require_permission('cron_jobs.manage')") !== false);
check('ping_delete requires csrf', strpos($pingDelete, 'csrf_require()') !== false);
check('ping_delete soft deletes', strpos($pingDelete, 'ping_target_delete(') !== false);

$pingCheck = file_get_contents($root . '/ajax/cron-jobs/ping_check.php');
check('ping_check requires cron_jobs.manage', strpos($pingCheck, "auth_require_permission('cron_jobs.manage')") !== false);
check('ping_check requires csrf', strpos($pingCheck, 'csrf_require()') !== false);
check('ping_check calls monitor check', strpos($pingCheck, 'ping_monitor_check(') !== false);
check('ping_check logs run', strpos($pingCheck, 'cron_job_log(') !== false);

check('daemon script exists', is_file($root . '/cron/ping_monitor.php'));
$daemon = file_get_contents($root . '/cron/ping_monitor.php');
check('daemon runs tick in loop', strpos($daemon, 'ping_monitor_tick()') !== false);

$crudJs = file_get_contents($root . '/assets/js/crud.js');
check('crud.js has ping table init', strpos($crudJs, '#pingTargetsTable') !== false);
check('crud.js posts to ping_save', strpos($crudJs, "../../ajax/cron-jobs/ping_save.php") !== false);
check('crud.js posts to ping_delete', strpos($crudJs, "../../ajax/cron-jobs/ping_delete.php") !== false);
check('crud.js posts to ping_check', strpos($crudJs, "../../ajax/cron-jobs/ping_check.php") !== false);

echo "\nResult: $pass passed, $fail failed\n";
exit($fail > 0 ? 1 : 0);
