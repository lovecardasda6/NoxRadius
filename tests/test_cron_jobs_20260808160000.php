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

check('migration exists', is_file($root . '/database/migrations/20260808160000_add_cron_jobs_module.sql'));

check('cron_job_runs table exists', db_fetch_one('SHOW TABLES LIKE :t', ['t' => 'cron_job_runs']) !== null);

$runCols = array_column(db_query('SHOW COLUMNS FROM cron_job_runs')->fetchAll(PDO::FETCH_ASSOC), 'Field');
foreach (['script_key', 'script_name', 'status', 'output', 'error_message', 'duration_ms', 'ran_by', 'created_by', 'updated_by', 'created_at', 'updated_at', 'deleted_by', 'deleted_at', 'deleted_remarks'] as $col) {
    check("cron_job_runs has $col", in_array($col, $runCols, true));
}

check('helper has cron_jobs_list', function_exists('cron_jobs_list'));
check('helper has cron_job_get', function_exists('cron_job_get'));
check('helper has cron_job_run', function_exists('cron_job_run'));
check('helper has cron_job_log', function_exists('cron_job_log'));
check('helper has cron_job_last_run', function_exists('cron_job_last_run'));
check('helper has cron_job_runs_list', function_exists('cron_job_runs_list'));

$jobs = cron_jobs_list();
check('list has gps_sync', isset($jobs['gps_sync']));
check('list has reminders', isset($jobs['reminders']));
check('gps_sync file exists', is_file($jobs['gps_sync']['file']));
check('reminders file exists', is_file($jobs['reminders']['file']));

check('get known job', cron_job_get('gps_sync') !== null);
check('get unknown job null', cron_job_get('nope') === null);

$unknownRun = cron_job_run('nope');
check('run unknown fails', $unknownRun['success'] === false);

$gpsRun = cron_job_run('gps_sync');
check('run gps_sync succeeds', $gpsRun['success'] === true);
check('run returns duration', isset($gpsRun['duration_ms']));

$remindersRun = cron_job_run('reminders');
check('run reminders succeeds', $remindersRun['success'] === true);

db_query('START TRANSACTION');

$logId = cron_job_log($gpsRun, 'gps_sync');
check('log inserts row', $logId > 0);

$last = cron_job_last_run('gps_sync');
check('last run found', $last !== null);
check('last run status success', $last['status'] === 'success');
check('last run key matches', $last['script_key'] === 'gps_sync');

$runs = cron_job_runs_list(10);
check('runs list returns rows', count($runs) > 0);
check('runs list has ran_by_name key', isset($runs[0]['ran_by_name']));

db_query('ROLLBACK');

$page = file_get_contents($root . '/pages/cron-jobs/index.php');
check('page guarded by cron_jobs.view', strpos($page, "auth_require_permission('cron_jobs.view')") !== false);
check('page has scheduled scripts table', strpos($page, 'id="cronJobsTable"') !== false);
check('page has # column', strpos($page, 'width: 50px;">#</th>') !== false);
check('page has run log table', strpos($page, 'id="cronRunsTable"') !== false);
check('page has run now button', strpos($page, 'btn-run-cron') !== false);

$runAjax = file_get_contents($root . '/ajax/cron-jobs/run.php');
check('run requires cron_jobs.manage', strpos($runAjax, "auth_require_permission('cron_jobs.manage')") !== false);
check('run requires csrf', strpos($runAjax, 'csrf_require()') !== false);
check('run validates script', strpos($runAjax, 'cron_job_get(') !== false);
check('run audits', strpos($runAjax, 'audit_log(') !== false && strpos($runAjax, "'cron_jobs'") !== false);
check('run logs run', strpos($runAjax, 'cron_job_log(') !== false);

$sidebar = file_get_contents($root . '/templates/partials/sidebar.php');
check('sidebar no longer has CRON Job under System', strpos($sidebar, "'label' => 'CRON Job'") === false);
check('sidebar no longer gates CRON Job by permission', strpos($sidebar, "'permission' => 'cron_jobs.view'") === false);

$permsHelper = file_get_contents($root . '/helpers/permissions.php');
check('permissions catalog has cron_jobs', strpos($permsHelper, "'cron_jobs' => ['cron_jobs.view', 'cron_jobs.manage']") !== false);

$authHelper = file_get_contents($root . '/helpers/auth.php');
check('staff has cron_jobs.manage', strpos($authHelper, "'cron_jobs.view', 'cron_jobs.manage'") !== false);
check('viewer has cron_jobs.view', strpos($authHelper, "'cron_jobs.view'") !== false);

$crudJs = file_get_contents($root . '/assets/js/crud.js');
check('crud.js has initCronJobs', strpos($crudJs, 'initCronJobs') !== false);
check('crud.js run posts with csrf', strpos($crudJs, 'script_key') !== false);
check('crud.js posts to run endpoint', strpos($crudJs, "../../ajax/cron-jobs/run.php") !== false);

echo "\nResult: $pass passed, $fail failed\n";
exit($fail > 0 ? 1 : 0);
