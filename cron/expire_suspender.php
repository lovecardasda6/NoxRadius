<?php

declare(strict_types=1);

/**
 * Expired Account Suspender (runs daily at 18:00).
 *
 * Fetches every ACTIVE subscriber whose expiration DAY has arrived or passed
 * on the day this script executes (day-only comparison — the time component
 * of expiration_date is ignored) and:
 *
 *   1. flips the subscriber status to 'suspended';
 *   2. pushes an Auth-Type := Reject check item into FreeRADIUS radcheck so
 *      the NAS hard-rejects the account.
 *
 * When an account is renewed, the renewal path sets the status back to active
 * and re-syncs FreeRADIUS, which rebuilds radcheck without the Auth-Type row.
 *
 * Registered in helpers/cron_jobs.php as 'expire_suspender' with schedule
 * "Daily at 18:00" and dispatched by cron/scheduler.php.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('This script is CLI-only.');
}

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/auth.php';
require_once __DIR__ . '/../helpers/audit.php';
require_once __DIR__ . '/../helpers/subscribers.php';

$stats = subscriber_suspend_expired();

echo '[' . date('Y-m-d H:i:s') . '] Expired account suspender (day ' . $stats['today'] . '): '
    . $stats['found'] . ' expired account(s) found, '
    . $stats['suspended'] . ' suspended, '
    . $stats['skipped_no_username'] . ' skipped (no RADIUS username).' . PHP_EOL;
exit(0);
