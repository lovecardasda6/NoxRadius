<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/auth.php';
require_once __DIR__ . '/../../helpers/csrf.php';
require_once __DIR__ . '/../../helpers/validation.php';
require_once __DIR__ . '/../../helpers/audit.php';
require_once __DIR__ . '/../../helpers/ping_monitor.php';

auth_require_permission('cron_jobs.manage');
csrf_require();

$input = trim_inputs($_POST);

$id = (int) ($input['id'] ?? 0);
$name = trim((string) ($input['name'] ?? ''));
$target = trim((string) ($input['target'] ?? ''));
$packetCount = (int) ($input['packet_count'] ?? 0);
$intervalSeconds = (int) ($input['interval_seconds'] ?? 0);
$timeoutAction = trim((string) ($input['timeout_action'] ?? ''));
$successAction = trim((string) ($input['success_action'] ?? ''));
$isActive = isset($input['is_active']) && $input['is_active'] !== '' ? 1 : 0;

if ($name === '') {
    json_response(false, 'The device name field is required.');
}

if (mb_strlen($name) > 100) {
    json_response(false, 'The device name must be at most 100 characters.');
}

if ($target === '') {
    json_response(false, 'The ping target field is required.');
}

if (mb_strlen($target) > 255) {
    json_response(false, 'The ping target must be at most 255 characters.');
}

if ($packetCount < 1 || $packetCount > 100) {
    json_response(false, 'Packet count must be between 1 and 100.');
}

if ($intervalSeconds < 5 || $intervalSeconds > 86400) {
    json_response(false, 'Interval must be between 5 seconds and 24 hours.');
}

$existing = $id > 0 ? ping_target_get($id) : null;

if ($id > 0 && $existing === null) {
    json_response(false, 'Ping target not found.');
}

$data = [
    'name' => $name,
    'target' => $target,
    'packet_count' => $packetCount,
    'interval_seconds' => $intervalSeconds,
    'timeout_action' => $timeoutAction !== '' ? $timeoutAction : null,
    'success_action' => $successAction !== '' ? $successAction : null,
    'is_active' => $isActive,
];

if ($existing !== null) {
    ping_target_save($data, $id);
    audit_log(
        'ping_monitor',
        'update',
        'Updated ping target "' . $name . '"',
        audit_encode($existing),
        audit_encode($data)
    );
    json_response(true, 'Ping target updated!', ['id' => $id]);
}

$newId = ping_target_save($data);

audit_log(
    'ping_monitor',
    'add',
    'Added ping target "' . $name . '"',
    null,
    audit_encode($data)
);

json_response(true, 'Ping target created!', ['id' => $newId]);
