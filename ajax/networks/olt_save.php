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

if (($input['model'] ?? '') === '') {
    json_response(false, 'OLT model is required.');
}
$managementIp = trim($input['management_ip'] ?? '');
if ($managementIp === '' || filter_var($managementIp, FILTER_VALIDATE_IP) === false) {
    json_response(false, 'A valid management IP is required.');
}

$nodeId = ($input['node_id'] ?? '') === '' ? null : (int) $input['node_id'];
if ($nodeId !== null && db_fetch_one('SELECT id FROM nodes WHERE id = :id AND deleted_at IS NULL', ['id' => $nodeId]) === null) {
    json_response(false, 'Selected topology node does not exist.');
}

$snmpVersion = in_array($input['snmp_version'] ?? '', ['1', '2c', '3'], true) ? $input['snmp_version'] : '2c';
$ponPortCount = (int) ($input['pon_port_count'] ?? 1);
$onuMax = (int) ($input['onu_max'] ?? 64);
if ($ponPortCount < 1 || $ponPortCount > 64) {
    json_response(false, 'PON port count must be between 1 and 64.');
}
if ($onuMax < 1 || $onuMax > 256) {
    json_response(false, 'ONU max must be between 1 and 256.');
}

$data = [
    'node_id' => $nodeId,
    'model' => $input['model'],
    'management_ip' => $managementIp,
    'management_port' => ($input['management_port'] ?? '') === '' ? null : (int) $input['management_port'],
    'snmp_version' => $snmpVersion,
    'snmp_community' => ($input['snmp_community'] ?? '') === '' ? null : $input['snmp_community'],
    'ssh_username' => ($input['ssh_username'] ?? '') === '' ? null : $input['ssh_username'],
    'ssh_password' => ($input['ssh_password'] ?? '') === '' ? null : $input['ssh_password'],
    'pon_port_count' => $ponPortCount,
    'onu_max' => $onuMax,
    'poller_enabled' => isset($input['poller_enabled']) ? 1 : 0,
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
