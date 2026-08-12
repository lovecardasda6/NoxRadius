<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/auth.php';
require_once __DIR__ . '/../../helpers/csrf.php';
require_once __DIR__ . '/../../helpers/validation.php';
require_once __DIR__ . '/../../helpers/audit.php';
require_once __DIR__ . '/../../helpers/subscribers.php';
require_once __DIR__ . '/../../helpers/freeradius.php';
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

if (($subscriber['auth_type'] ?? 'pppoe') === 'ipoe' && trim((string) ($subscriber['mac_address'] ?? '')) === '') {
    json_response(false, 'No device MAC address set. Enter it in the Network / Radius tab before pushing IPoE configuration.');
}

$fullName = subscriber_full_name($subscriber);

try {
    $result = freeradius_sync_subscriber($subscriber);
} catch (Throwable $e) {
    json_response(false, 'Pushing RADIUS configuration failed.', ['error' => $e->getMessage()], 500);
}

$device = null;
$deviceCommand = null;

if (($subscriber['auth_type'] ?? 'pppoe') === 'pppoe' && ($subscriber['auth_field'] ?? 'radius') === 'device' && (int) ($subscriber['device_nas_id'] ?? 0) > 0) {
    $nas = db_fetch_one(
        'SELECT id, nasname, shortname, login_protocol, login_username, login_password FROM nas WHERE id = :id AND deleted_at IS NULL',
        ['id' => (int) $subscriber['device_nas_id']]
    );

    if ($nas === null) {
        json_response(false, 'Network details and RADIUS configuration saved, but the selected NAS was not found.', [], 500);
    }

    $profileName = 'default';
    if ((int) ($subscriber['ppp_profile_id'] ?? 0) > 0) {
        $profile = db_fetch_one('SELECT name FROM nas_ppp_profiles WHERE id = :id AND deleted_at IS NULL', ['id' => (int) $subscriber['ppp_profile_id']]);
        if ($profile !== null) {
            $profileName = $profile['name'];
        }
    }

    $deviceCommand = mikrotik_ppp_secret_command(
        (string) $subscriber['pppoe_username'],
        (string) $subscriber['radius_password'],
        $profileName
    );

    $nasLogin = [
        'host' => (string) $nas['nasname'],
        'username' => (string) ($nas['login_username'] ?? ''),
        'password' => (string) ($nas['login_password'] ?? ''),
    ];

    try {
        $device = mikrotik_execute($nas, $deviceCommand);
    } catch (Throwable $e) {
        audit_log('subscribers', 'update', 'Failed to push PPP secret to NAS ' . $nas['nasname'] . ' for ' . $fullName . ': ' . $e->getMessage(), null, ['command' => $deviceCommand, 'nas_login' => $nasLogin]);
        json_response(false, 'Network details and RADIUS configuration saved, but pushing the PPP secret to the NAS failed: ' . $e->getMessage() . ' NAS login used: username "' . $nasLogin['username'] . '", password "' . $nasLogin['password'] . '".', ['command' => $deviceCommand, 'nas_login' => $nasLogin], 500);
    }

    if ($device['error'] !== '') {
        audit_log('subscribers', 'update', 'NAS rejected the PPP secret push for ' . $fullName . ' on ' . $nas['nasname'], null, ['command' => $deviceCommand, 'output' => $device['error'], 'nas_login' => $nasLogin]);
        json_response(false, 'Network details and RADIUS configuration saved, but the NAS rejected the PPP secret command. NAS login used: username "' . $nasLogin['username'] . '", password "' . $nasLogin['password'] . '".', ['command' => $deviceCommand, 'output' => $device['error'], 'nas_login' => $nasLogin], 500);
    }

    audit_log('subscribers', 'update', 'Pushed PPP secret to NAS ' . $nas['nasname'] . ' for ' . $fullName . '.', null, ['command' => $deviceCommand, 'output' => $device['output']]);
}

audit_log('subscribers', 'update', 'Pushed RADIUS configuration for ' . $fullName . ' (' . $result['username'] . ') to radcheck/radreply.', null, ['username' => $result['username'], 'auth_type' => $result['auth_type'], 'radcheck' => $result['checks'], 'radreply' => $result['replies']]);

json_response(true, 'RADIUS configuration pushed to radcheck/radreply.', [
    'username' => $result['username'],
    'radcheck' => $result['checks'],
    'radreply' => $result['replies'],
    'device_command' => $deviceCommand,
    'device_output' => $device['output'] ?? null,
]);
