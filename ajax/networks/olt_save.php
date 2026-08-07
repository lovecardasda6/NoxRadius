<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/auth.php';
require_once __DIR__ . '/../../helpers/csrf.php';
require_once __DIR__ . '/../../helpers/validation.php';
require_once __DIR__ . '/../../helpers/audit.php';

auth_require_permission('networks.manage');
csrf_require();

$input = trim_inputs($_POST);
$id = (int) ($input['id'] ?? 0);

$deviceType = strtoupper((string) ($input['device_type'] ?? ''));
if (!in_array($deviceType, ['ZTE', 'HUAWEI', 'VSOL', 'HIOSO'], true)) {
    json_response(false, 'Device type must be one of ZTE, Huawei, VSOL, or HIOSO.');
}

$deviceCode = (string) ($input['device_code'] ?? '');
if ($deviceCode === '') {
    json_response(false, 'Device code is required.');
}

$model = (string) ($input['model'] ?? '');
if ($model === '') {
    json_response(false, 'OLT model is required.');
}

$firmwareVersion = (string) ($input['firmware_version'] ?? '');
if ($firmwareVersion === '') {
    json_response(false, 'Firmware version is required.');
}

$managementIp = trim($input['management_ip'] ?? '');
if ($managementIp === '' || filter_var($managementIp, FILTER_VALIDATE_IP) === false) {
    json_response(false, 'A valid management IP is required.');
}

$managementProtocol = strtolower((string) ($input['management_protocol'] ?? ''));
if (!in_array($managementProtocol, ['telnet', 'ssh', 'snmp', 'api'], true)) {
    json_response(false, 'Management protocol must be telnet, ssh, snmp, or api.');
}

$managementPort = (int) ($input['management_port'] ?? 0);
if ($managementPort < 1 || $managementPort > 65535) {
    json_response(false, 'A valid management port (1-65535) is required.');
}

$username = (string) ($input['username'] ?? '');
if ($username === '') {
    json_response(false, 'Username is required.');
}

$password = (string) ($input['password'] ?? '');
if ($password === '') {
    json_response(false, 'Password is required.');
}

$ponPortCount = (int) ($input['pon_port_count'] ?? 0);
$onuMax = (int) ($input['onu_max'] ?? 64);
if ($ponPortCount < 1 || $ponPortCount > 64) {
    json_response(false, 'Number of PON ports must be between 1 and 64.');
}
if ($onuMax < 1 || $onuMax > 256) {
    json_response(false, 'ONU max must be between 1 and 256.');
}

$numberOfBoards = (int) ($input['number_of_boards'] ?? 1);
if ($numberOfBoards < 1 || $numberOfBoards > 32) {
    json_response(false, 'Number of boards must be between 1 and 32 (GPON boards start at 0).');
}

$data = [
    'device_type' => $deviceType,
    'device_code' => $deviceCode,
    'model' => $model,
    'firmware_version' => $firmwareVersion,
    'management_ip' => $managementIp,
    'management_protocol' => $managementProtocol,
    'management_port' => $managementPort,
    'ssh_username' => $username,
    'ssh_password' => $password,
    'pon_port_count' => $ponPortCount,
    'number_of_boards' => $numberOfBoards,
    'onu_max' => $onuMax,
    'is_active' => isset($input['is_active']) ? 1 : 0,
    'note' => $input['note'] ?? '',
];

try {
    if ($id > 0) {
        $existing = db_fetch_one('SELECT * FROM olt_devices WHERE id = :id AND deleted_at IS NULL', ['id' => $id]);
        if ($existing === null) {
            json_response(false, 'OLT device not found.');
        }
        db_update('olt_devices', audit_update_columns($data), 'id = :id', ['id' => $id]);
        $new = db_fetch_one('SELECT * FROM olt_devices WHERE id = :id', ['id' => $id]);
        audit_log('olt_devices', 'update', 'Updated OLT device ' . $new['model'] . ' (' . $new['management_ip'] . ')', audit_encode($existing), audit_encode($new));
        json_response(true, 'OLT device updated.', ['id' => $id]);
    }

    $newId = db_insert('olt_devices', audit_add_columns($data));
    $new = db_fetch_one('SELECT * FROM olt_devices WHERE id = :id', ['id' => $newId]);
    audit_log('olt_devices', 'add', 'Added OLT device ' . $new['model'] . ' (' . $new['management_ip'] . ')', null, audit_encode($new));
    json_response(true, 'OLT device added.', ['id' => $newId]);
} catch (Throwable $e) {
    json_response(false, 'Database error occurred.', [], 500);
}
