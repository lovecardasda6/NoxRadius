<?php

declare(strict_types=1);

/**
 * OLT poller — pull per-ONU link states (dying gasp / LOS) from configured OLTs.
 *
 * Usage:
 *   php scripts/olt_poller.php                # poll all enabled OLTs
 *   php scripts/olt_poller.php --olt=1        # poll a single OLT device
 *   php scripts/olt_poller.php --simulate     # use bundled sample data (no device contact)
 *
 * Exit code: 0 when every poll finished, 1 when any OLT reported an error.
 */

$args = [];
foreach (array_slice($argv ?? [], 1) as $arg) {
    if (str_starts_with($arg, '--')) {
        $arg = substr($arg, 2);
        $parts = explode('=', $arg, 2);
        $args[$parts[0]] = count($parts) === 2 ? $parts[1] : true;
    }
}

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/db_helper.php';
require_once __DIR__ . '/../helpers/olt.php';

$simulate = !empty($args['simulate']);

if (isset($args['olt'])) {
    $olts = db_fetch_all('SELECT * FROM olt_devices WHERE id = :id AND deleted_at IS NULL', ['id' => (int) $args['olt']]);
} else {
    $olts = db_fetch_all('SELECT * FROM olt_devices WHERE is_active = 1 AND deleted_at IS NULL ORDER BY id');
}

if (count($olts) === 0) {
    echo ($simulate ? '[simulate] ' : '') . "No enabled OLT devices to poll.\n";
    exit(0);
}

$anyError = false;
foreach ($olts as $olt) {
    $mode = $simulate ? 'simulate' : strtolower((string) ($olt['management_protocol'] ?? 'telnet'));
    echo sprintf("[%s] Polling OLT #%d (%s %s)...\n", $mode, (int) $olt['id'], (string) $olt['model'], (string) $olt['management_ip']);
    $summary = olt_refresh_device($olt, $simulate);
    if ($summary['error'] !== null) {
        $anyError = true;
        echo sprintf("  ERROR: %s\n", $summary['error']);
    } else {
        echo sprintf("  OK: %d ONU row(s) updated.\n", $summary['rows']);
    }
}

exit($anyError ? 1 : 0);
