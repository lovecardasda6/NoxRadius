<?php

declare(strict_types=1);

session_start();

// Telnet sessions can take up to ~37 s in worst-case (connect + login + command timeouts).
// Raise the execution limit so PHP does not kill the script mid-flight.
set_time_limit(90);

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/auth.php';
require_once __DIR__ . '/../../helpers/csrf.php';
require_once __DIR__ . '/../../helpers/validation.php';
require_once __DIR__ . '/../../helpers/audit.php';
require_once __DIR__ . '/../../helpers/subscribers.php';
require_once __DIR__ . '/../../helpers/mikrotik.php';

auth_require_permission('subscribers.manage');

$input = trim_inputs($_POST);
$id = (int) ($input['id'] ?? 0);
if ($id <= 0) {
    json_response(false, 'Invalid subscriber.');
}

$subscriber = db_fetch_one('SELECT * FROM subscribers WHERE id = :id AND deleted_at IS NULL', ['id' => $id]);
if ($subscriber === null) {
    json_response(false, 'Subscriber not found.');
}

if (($subscriber['auth_type'] ?? 'pppoe') !== 'pppoe' || ($subscriber['auth_field'] ?? 'radius') !== 'device') {
    json_response(false, 'Subscriber authentication field is not set to In-Device Secret.');
}

$nasId = (int) ($subscriber['device_nas_id'] ?? 0);
if ($nasId <= 0) {
    json_response(false, 'No NAS device selected for In-Device Secret authentication.');
}

$nas = db_fetch_one(
    'SELECT id, nasname, shortname, login_protocol, login_username, login_password FROM nas WHERE id = :id AND deleted_at IS NULL',
    ['id' => $nasId]
);

if ($nas === null) {
    json_response(false, 'The selected NAS device was not found.', [], 500);
}

$profileName = 'default';
if ((int) ($subscriber['ppp_profile_id'] ?? 0) > 0) {
    $profile = db_fetch_one('SELECT name FROM nas_ppp_profiles WHERE id = :id AND deleted_at IS NULL', ['id' => (int) $subscriber['ppp_profile_id']]);
    if ($profile !== null) {
        $profileName = (string) $profile['name'];
    }
}

$deviceCommand = mikrotik_ppp_secret_command(
    (string) $subscriber['pppoe_username'],
    (string) $subscriber['radius_password'],
    $profileName
);

$fullName = subscriber_full_name($subscriber);
$nasLogin = [
    'host' => (string) $nas['nasname'],
    'username' => (string) ($nas['login_username'] ?? ''),
    'password' => (string) ($nas['login_password'] ?? ''),
];

try {
    $device = mikrotik_execute($nas, $deviceCommand);
} catch (Throwable $e) {
    audit_log('subscribers', 'update', 'Failed to execute PPP command on NAS ' . $nas['nasname'] . ' for ' . $fullName . ': ' . $e->getMessage(), null, ['command' => $deviceCommand, 'nas_login' => $nasLogin]);
    json_response(false, 'Executing PPP command on NAS failed: ' . $e->getMessage() . ' NAS login used: username "' . $nasLogin['username'] . '", password "' . $nasLogin['password'] . '".', ['command' => $deviceCommand, 'nas_login' => $nasLogin], 500);
}

if (($device['error'] ?? '') !== '') {
    audit_log('subscribers', 'update', 'NAS rejected the PPP command execution for ' . $fullName . ' on ' . $nas['nasname'], null, ['command' => $deviceCommand, 'output' => $device['error'], 'nas_login' => $nasLogin]);
    json_response(false, 'The NAS rejected the PPP command. NAS login used: username "' . $nasLogin['username'] . '", password "' . $nasLogin['password'] . '".', ['command' => $deviceCommand, 'output' => $device['error'], 'nas_login' => $nasLogin], 500);
}

audit_log('subscribers', 'update', 'Executed PPP command on NAS ' . $nas['nasname'] . ' for ' . $fullName . '.', null, ['command' => $deviceCommand, 'output' => $device['output'] ?? '']);

json_response(true, 'PPP command executed on NAS successfully.', [
    'command' => $deviceCommand,
    'output' => $device['output'] ?? null,
]);
