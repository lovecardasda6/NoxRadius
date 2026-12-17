<?php

declare(strict_types=1);

require_once __DIR__ . '/../../bootstrap.php';
require_once __DIR__ . '/../../helpers/tr069.php';

auth_require_permission('networks.manage');
csrf_require();

$input = trim_inputs($_POST);
$deviceId = (int) ($input['device_id'] ?? 0);

if ($deviceId <= 0) {
    json_response(false, 'Invalid device.');
}

$device = db_fetch_one('SELECT * FROM acs_devices WHERE id = :id AND deleted_at IS NULL', ['id' => $deviceId]);
if ($device === null) {
    json_response(false, 'Device not found.');
}

try {
    $result = acs_send_connection_request($deviceId);

    audit_log(
        'acs',
        'update',
        'Connection request to device ' . acs_device_label($device) . ': ' . $result['message'],
        null,
        audit_encode(['device_id' => $deviceId, 'result' => $result['message']])
    );

    json_response($result['success'], $result['message']);
} catch (Throwable $e) {
    json_response(false, 'Connection request failed.', [], 500);
}
