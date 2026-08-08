<?php

declare(strict_types=1);

/**
 * Master cron scheduler.
 *
 * Dispatches every built-in cron script (see helpers/cron_jobs.php) that is due
 * according to its schedule and records each pass in cron_job_runs so the
 * System > CRON Job page shows live Last Run / Status / Run Log entries.
 *
 * Register this script to run once a minute on the server scheduler:
 *
 *   Windows Task Scheduler:
 *     schtasks /Create /TN "NoxRadius Cron Scheduler" /TR "php <project-root>\cron\scheduler.php" /SC MINUTE /MO 1 /F
 *
 *   Linux cron:
 *     * * * * * php <project-root>/cron/scheduler.php
 *
 * The scheduler itself is idempotent: it only starts work when no previous pass
 * is still running (flock), and jobs are dispatched with --once so daemon-style
 * scripts perform a single tick instead of looping forever.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('This script is CLI-only.');
}

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/auth.php';
require_once __DIR__ . '/../helpers/audit.php';
require_once __DIR__ . '/../helpers/cron_jobs.php';

$start = microtime(true);

$lockPath = __DIR__ . '/../resources/uploads/.scheduler.lock';
$lock = @fopen($lockPath, 'c');

if ($lock === false) {
    echo '[' . date('Y-m-d H:i:s') . '] Scheduler aborting: cannot open lock file ' . $lockPath . '.' . PHP_EOL;
    exit(1);
}

if (!flock($lock, LOCK_EX | LOCK_NB)) {
    echo '[' . date('Y-m-d H:i:s') . '] Scheduler pass skipped: another pass is still running.' . PHP_EOL;
    fclose($lock);
    exit(0);
}

$summary = cron_run_due();

flock($lock, LOCK_UN);
fclose($lock);

$parts = [];
foreach ($summary as $key => $status) {
    $parts[] = $key . ':' . $status;
}

$duration = (int) round((microtime(true) - $start) * 1000);
echo '[' . date('Y-m-d H:i:s') . '] Scheduler pass complete in ' . $duration . ' ms. '
    . (count($parts) > 0 ? implode(', ', $parts) : 'no jobs due.') . PHP_EOL;
