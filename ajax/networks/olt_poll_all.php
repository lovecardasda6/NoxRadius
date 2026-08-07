<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/auth.php';
require_once __DIR__ . '/../../helpers/csrf.php';
require_once __DIR__ . '/../../helpers/validation.php';
require_once __DIR__ . '/../../helpers/olt.php';

auth_require_permission('networks.manage');
csrf_require();

$olts = db_fetch_all('SELECT * FROM olt_devices WHERE is_active = 1 AND deleted_at IS NULL ORDER BY id');

$totalRows = 0;
$errors = [];
foreach ($olts as $olt) {
    $summary = olt_refresh_device($olt);
    $totalRows += (int) $summary['rows'];
    if ($summary['error'] !== null) {
        $errors[] = sprintf('%s (%s): %s', $olt['device_code'], $olt['management_ip'], $summary['error']);
    }
}

if (count($errors) > 0) {
    json_response(false, 'Polled ' . count($olts) . ' OLT device(s), ' . $totalRows . ' ONU row(s) updated. Errors: ' . implode(' | ', $errors));
}

json_response(true, 'Polled ' . count($olts) . ' OLT device(s), ' . $totalRows . ' ONU row(s) updated.');
