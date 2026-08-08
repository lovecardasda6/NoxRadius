<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/auth.php';
require_once __DIR__ . '/../../helpers/csrf.php';
require_once __DIR__ . '/../../helpers/validation.php';
require_once __DIR__ . '/../../helpers/olt.php';

auth_require_permission('networks.view');
csrf_require();

$oltId = (int) ($_POST['olt_id'] ?? 0);
$ponPort = (int) ($_POST['pon_port'] ?? 0);
$onuIndex = (int) ($_POST['onu_index'] ?? 0);
$ontSerial = trim((string) ($_POST['ont_serial'] ?? ''));

if ($oltId <= 0 || ($ontSerial === '' && ($ponPort <= 0 || $onuIndex <= 0))) {
    json_response(false, 'Invalid OLT / PON / ONU reference.');
}

$olt = db_fetch_one('SELECT * FROM olt_devices WHERE id = :id AND deleted_at IS NULL', ['id' => $oltId]);
if ($olt === null) {
    json_response(false, 'OLT device not found.');
}

try {
    $driver = olt_driver($olt);
    if (!method_exists($driver, 'fetchOnuInfo')) {
        json_response(false, 'Live ONU detail is not supported for this OLT protocol.');
    }

    if ($ontSerial !== '') {
        $live = olt_resolve_live_onu_by_serial($olt, $ontSerial);
        if ($live === null) {
            json_response(false, 'ONU serial not found on the OLT. The ONU may be offline or was removed from the device.');
        }
        $ponPort = (int) $live['pon_port'];
        $onuIndex = (int) $live['onu_index'];
    }

    $result = $driver->fetchOnuInfo($ponPort, $onuIndex);
    json_response(true, 'ONU detail fetched.', [
        'olt_id' => $oltId,
        'pon_port' => $ponPort,
        'onu_index' => $onuIndex,
        'ont_serial' => $ontSerial,
        'time_stamp' => $result['time_stamp'],
        'optical_info' => $result['optical_info'],
        'time_stamp_raw' => $result['time_stamp_raw'],
        'optical_info_raw' => $result['optical_info_raw'],
    ]);
} catch (Throwable $e) {
    json_response(false, 'Fetch failed: ' . mb_substr($e->getMessage(), 0, 500));
}
