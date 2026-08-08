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

foreach (['cron_schedule_parse', 'cron_schedule_next_run', 'cron_job_is_due', 'cron_run_due', 'cron_php_binary', 'cron_timezone', 'cron_db_timestamp_to_epoch', 'cron_format_epoch', 'cron_format_db_time'] as $fn) {
    check("helper has $fn", function_exists($fn));
}

$parsed = cron_schedule_parse('Every 5 minutes');
check('parse "Every 5 minutes"', is_array($parsed) && $parsed['type'] === 'interval' && $parsed['minutes'] === 5);
$parsed = cron_schedule_parse('every 1 hour');
check('parse "every 1 hour"', is_array($parsed) && $parsed['type'] === 'interval' && $parsed['minutes'] === 60);
$parsed = cron_schedule_parse('Daily at 08:00');
check('parse "Daily at 08:00"', is_array($parsed) && $parsed['type'] === 'daily' && $parsed['time'] === '08:00');
check('parse unparseable returns null', cron_schedule_parse('garbage') === null);

check('interval next run adds minutes', cron_schedule_next_run('Every 5 minutes', 1000) === 1300);
check('hour next run adds hours', cron_schedule_next_run('Every 1 hour', 1000) === 4600);
check('unparseable falls back to 5 minutes', cron_schedule_next_run('garbage', 1000) === 1300);

$tz = cron_timezone();
$today7 = (new DateTimeImmutable('today 07:00:00', $tz))->getTimestamp();
$today8 = (new DateTimeImmutable('today 08:00:00', $tz))->getTimestamp();
check('daily next run same day', cron_schedule_next_run('Daily at 08:00', $today7) === $today8);
check('daily next run rolls to tomorrow', cron_schedule_next_run('Daily at 08:00', $today8 + 1) === $today8 + 86400);

check('never-run job is due', cron_job_is_due('Every 5 minutes', null, 1000));
check('interval due at next run', cron_job_is_due('Every 5 minutes', 1000, 1300));
check('interval not due early', !cron_job_is_due('Every 5 minutes', 1000, 1299));
check('daily due next morning', cron_job_is_due('Daily at 08:00', $today8 - 86400, $today8));
check('daily not due after today run', !cron_job_is_due('Daily at 08:00', $today8 + 1, $today8 + 3600));

$bin = cron_php_binary();
check('php binary resolves to a file', $bin !== '' && is_file($bin));

$roundTrip = '2026-08-08 13:52:06';
check('db timestamp round-trips through app tz', cron_format_epoch(cron_db_timestamp_to_epoch($roundTrip)) === $roundTrip);

$jobs = cron_jobs_list();
check('registry exposes olt_onu_status', isset($jobs['olt_onu_status']));
check('registry exposes reminders', isset($jobs['reminders']));
check('registry exposes gps_sync', isset($jobs['gps_sync']));

$scheduler = $root . '/cron/scheduler.php';
check('scheduler file exists', is_file($scheduler));
$schedulerSrc = file_get_contents($scheduler);
check('scheduler is CLI-only', strpos($schedulerSrc, "PHP_SAPI !== 'cli'") !== false);
check('scheduler acquires flock lock', strpos($schedulerSrc, 'flock(') !== false);
check('scheduler dispatches due jobs', strpos($schedulerSrc, 'cron_run_due()') !== false);
check('scheduler releases lock', strpos($schedulerSrc, 'LOCK_UN') !== false);

db_query('START TRANSACTION');

db_query("DELETE FROM cron_job_runs WHERE script_key = 'gps_sync'");
$fakeTs = time() - 3600;
$fakeCreatedAt = cron_format_epoch($fakeTs);
db_insert('cron_job_runs', [
    'script_key' => 'gps_sync',
    'script_name' => 'GPS Sync',
    'status' => 'success',
    'duration_ms' => 1,
    'ran_by' => 1,
    'created_at' => $fakeCreatedAt,
]);
check('fake stale run recorded', cron_job_last_run('gps_sync') !== null);

$summary = cron_run_due(['gps_sync']);
check('run_due dispatches stale job', ($summary['gps_sync'] ?? '') === 'ran');

$after = cron_job_last_run('gps_sync');
check('run_due recorded a fresh run log', $after !== null && cron_db_timestamp_to_epoch((string) $after['created_at']) > $fakeTs);
check('fresh run logged as success', $after !== null && $after['status'] === 'success');

$summary2 = cron_run_due(['gps_sync']);
check('run_due skips freshly-run job', ($summary2['gps_sync'] ?? '') === 'skipped');

db_query('ROLLBACK');

$page = file_get_contents($root . '/pages/cron-jobs/index.php');
check('page features master scheduler', strpos($page, 'cron/scheduler.php') !== false);
check('page has Next Run column', strpos($page, '>Next Run<') !== false);
check('page uses cron_php_binary for schtasks hint', strpos($page, 'cron_php_binary()') !== false);
check('page formats times in app tz', strpos($page, 'cron_format_db_time(') !== false);

$runAjax = file_get_contents($root . '/ajax/cron-jobs/run.php');
check('Run Now dispatches built-ins with --once', strpos($runAjax, "cron_job_run(\$key, ['--once'])") !== false);

$cronJobsHelper = file_get_contents($root . '/helpers/cron_jobs.php');
check('cron_job_run accepts args', strpos($cronJobsHelper, 'function cron_job_run(string $key, array $args = [])') !== false);

echo "\nResult: $pass passed, $fail failed\n";
exit($fail > 0 ? 1 : 0);
