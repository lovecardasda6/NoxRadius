<?php

declare(strict_types=1);

/**
 * OLT Poll-only script.
 *
 * Polls every active OLT device and refreshes per-ONU link status (no alerting).
 * This is a lightweight, frequent poller — the heavier olt_onu_status job handles
 * alerting (webhook / SMS / in-app) on a separate schedule.
 *
 * Supports --once for a single pass (also used by the CRON Job page "Run Now").
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/olt.php';

$once = in_array('--once', $argv ?? [], true);

echo '[' . date('Y-m-d H:i:s') . '] OLT poller started.' . PHP_EOL;

$olts = db_fetch_all('SELECT * FROM olt_devices WHERE is_active = 1 AND deleted_at IS NULL ORDER BY id');

if (count($olts) === 0) {
    echo '[' . date('Y-m-d H:i:s') . '] No enabled OLT devices found.' . PHP_EOL;
    exit(0);
}

$totalRows = 0;
$errors = [];

foreach ($olts as $olt) {
    $summary = olt_refresh_device($olt);

    if ($summary['error'] !== null) {
        $errors[] = 'OLT #' . (int) $olt['id'] . ': ' . $summary['error'];
        echo '[' . date('Y-m-d H:i:s') . '] ERROR OLT #' . (int) $olt['id'] . ' (' . (string) $olt['management_ip'] . '): ' . $summary['error'] . PHP_EOL;
    } else {
        $totalRows += $summary['rows'];
        echo '[' . date('Y-m-d H:i:s') . '] OK OLT #' . (int) $olt['id'] . ' (' . (string) $olt['management_ip'] . '): ' . $summary['rows'] . ' ONU row(s) updated.' . PHP_EOL;
    }
}

echo '[' . date('Y-m-d H:i:s') . '] OLT poll complete. ' . count($olts) . ' OLT(s) polled, ' . $totalRows . ' ONU row(s) updated';

if (count($errors) > 0) {
    echo '. Errors: ' . implode(' | ', $errors);
}

echo PHP_EOL;

exit(count($errors) > 0 ? 1 : 0);
