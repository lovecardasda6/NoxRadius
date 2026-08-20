<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/auth.php';
require_once __DIR__ . '/../../helpers/csrf.php';
require_once __DIR__ . '/../../helpers/validation.php';
require_once __DIR__ . '/../../helpers/audit.php';

if (!auth_check()) {
    json_response(false, 'Session expired. Please log in again.', [], 401);
}
if (!auth_can('networks.manage')) {
    json_response(false, 'You do not have permission to remove ONUs.', [], 403);
}
csrf_require();

$input = trim_inputs($_POST);

$oltId = (int) ($input['olt_id'] ?? 0);
$ponPort = (int) ($input['pon_port'] ?? 0);
$onuIndex = (int) ($input['onu_index'] ?? 0);

if ($oltId <= 0 || $ponPort <= 0 || $onuIndex <= 0) {
    json_response(false, 'Invalid OLT / PON / ONU reference.');
}

try {
    $onu = db_fetch_one(
        'SELECT ol.id, ol.olt_id, ol.pon_port, ol.onu_index, ol.ont_serial, ol.mac_address,
                o.model AS olt_model
         FROM onu_link_status ol
         JOIN olt_devices o ON o.id = ol.olt_id
         WHERE ol.olt_id = :olt AND ol.pon_port = :pon AND ol.onu_index = :onu',
        ['olt' => $oltId, 'pon' => $ponPort, 'onu' => $onuIndex]
    );

    if ($onu === null) {
        json_response(false, 'ONU not found in the link status table.');
    }

    db_delete('onu_link_status', 'id = :id', ['id' => (int) $onu['id']]);

    audit_log(
        'networks',
        'delete',
        'Removed unauthorized ONU ' . $onu['olt_model'] . ' PON ' . $ponPort . ' / ONU ' . $onuIndex
            . ($onu['ont_serial'] !== null ? ' (Serial: ' . $onu['ont_serial'] . ')' : '')
            . ($onu['mac_address'] !== null ? ' (MAC: ' . $onu['mac_address'] . ')' : ''),
        null,
        [
            'olt_id'    => $oltId,
            'pon_port'  => $ponPort,
            'onu_index' => $onuIndex,
            'ont_serial' => $onu['ont_serial'],
            'mac_address' => $onu['mac_address'],
        ]
    );

    json_response(true, 'ONU removed successfully.');
} catch (Throwable $e) {
    error_log('unauthorized_onu_remove error: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    json_response(false, 'Database error occurred.', [], 500);
}
