<?php

declare(strict_types=1);

/**
 * OLT ONU Status Poller.
 *
 * Polls every active OLT device (is_active = 1) and refreshes the per-ONU link
 * status. When an ONU is detected offline caused by LOS (offline_los state or an
 * "Onu Los" deregist reason), an open alert is raised in onu_alerts, the
 * configured webhook (e.g. Telegram / messaging API) is fired, and an optional
 * SMS is sent to the admin recipient list. Alerts that recover (ONU back online)
 * are automatically resolved.
 *
 * Register with the server scheduler to run every 5 minutes (minute field on a
 * cron line set to 0,5,10,15,...):
 *   php <project-root>/cron/olt_onu_status.php
 *
 * Supports --once for a single pass (also used by the CRON Job page "Run Now").
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/auth.php';
require_once __DIR__ . '/../helpers/audit.php';
require_once __DIR__ . '/../helpers/olt.php';
require_once __DIR__ . '/../helpers/onu_alert.php';

$once = in_array('--once', $argv ?? [], true);

echo '[' . date('Y-m-d H:i:s') . '] OLT ONU status poller ' . ($once ? 'single pass' : 'daemon') . ' started.' . PHP_EOL;

do {
    $tick = onu_alert_tick();

    echo '[' . date('Y-m-d H:i:s') . '] Polled ' . $tick['polled'] . ' OLT(s), ' . $tick['onus_updated']
        . ' ONU row(s) updated, ' . $tick['alerts_created'] . ' alert(s) created, '
        . $tick['alerts_resolved'] . ' alert(s) resolved.';

    if (count($tick['errors']) > 0) {
        echo PHP_EOL . '  Poll errors: ' . implode(' | ', $tick['errors']);
    }
    echo PHP_EOL;

    if ($once) {
        break;
    }

    $config = onu_alert_config();
    $interval = (int) ($config['poll_interval_minutes'] ?? 5);
    $interval = max(1, min($interval, 60));
    sleep($interval * 60);
} while (true);
