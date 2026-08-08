<?php

declare(strict_types=1);

/**
 * Ping Monitor daemon.
 *
 * Continuously checks the active ping targets configured in System > CRON Job.
 * Each target is pinged when its interval has elapsed; when the device state
 * changes, the configured timeout / success action command is executed.
 *
 * Usage:
 *   php cron/ping_monitor.php            (run forever)
 *   php cron/ping_monitor.php --once     (process due targets once, then exit)
 *
 * Register the daemon with your server's scheduler (Windows Task Scheduler
 * "At startup" or a cron @reboot line) so it keeps running.
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/auth.php';
require_once __DIR__ . '/../helpers/audit.php';
require_once __DIR__ . '/../helpers/ping_monitor.php';

set_time_limit(0);

$once = in_array('--once', $argv ?? [], true);

echo '[' . date('Y-m-d H:i:s') . '] Ping monitor ' . ($once ? 'single pass' : 'daemon') . ' started.' . PHP_EOL;

do {
    $tick = ping_monitor_tick();

    if ($tick['checked'] > 0) {
        $changed = count($tick['changed']);
        echo '[' . date('Y-m-d H:i:s') . '] Checked ' . $tick['checked'] . ' target(s), ' . $changed . ' state change(s).' . PHP_EOL;

        foreach ($tick['changed'] as $id => $change) {
            echo '  target #' . $id . ' is now ' . $change['status'] . ($change['action_fired'] ? ' (action fired)' : '') . PHP_EOL;
        }
    }

    if ($once) {
        break;
    }

    sleep(2);
} while (true);
