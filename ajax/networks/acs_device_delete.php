<?php

declare(strict_types=1);

require_once __DIR__ . '/../../bootstrap.php';
require_once __DIR__ . '/../../helpers/tr069.php';

auth_require_permission('networks.manage');
csrf_require();

$input = trim_inputs($_POST);
$deviceId = (int) ($input['id'] ?? 0);

if ($deviceId <= 0) {
    json_response(false, 'Invalid device.');
}

$device = db_fetch_one('SELECT * FROM acs_devices WHERE id = :id AND deleted_at IS NULL', ['id' => $deviceId]);
if ($device === null) {
    json_response(false, 'Device not found.');
}

try {
    // Soft delete only; pending tasks are cancelled so nothing is sent to it.
    db_query(
        "UPDATE acs_tasks SET status = 'cancelled' WHERE device_id = :device AND status = 'pending'",
        ['device' => $deviceId]
    );
    soft_delete('acs_devices', $deviceId, 'Removed from ACS device list');

    $updated = db_fetch_one('SELECT * FROM acs_devices WHERE id = :id', ['id' => $deviceId]);
    audit_log(
        'acs',
        'delete',
        'Removed TR-069 device ' . acs_device_label($device),
        audit_encode($device),
        audit_encode($updated ?? [])
    );

    json_response(true, 'Device removed.');
} catch (Throwable $e) {
    json_response(false, 'Database error occurred.', [], 500);
}
