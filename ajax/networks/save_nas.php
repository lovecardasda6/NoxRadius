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

if (($input['nasname'] ?? '') === '') {
    json_response(false, 'NAS name is required.');
}

$secret = $input['secret'] ?? '';
if ($secret === '') {
    json_response(false, 'Shared secret is required.');
}

$type = $input['type'] ?? 'other';
if ($type === '') {
    $type = 'other';
}

$ports = ($input['ports'] ?? '') === '' ? null : (int) $input['ports'];

$loginProtocol = trim((string) ($input['login_protocol'] ?? ''));
$allowedProtocols = ['snmp', 'ssh', 'telnet', 'api'];
if ($loginProtocol !== '' && !in_array($loginProtocol, $allowedProtocols, true)) {
    $loginProtocol = '';
}

$data = [
    'nasname' => $input['nasname'],
    'shortname' => $input['shortname'] ?? '',
    'type' => $type,
    'ports' => $ports,
    'secret' => $secret,
    'server' => $input['server'] ?? '',
    'community' => $input['community'] ?? '',
    'login_protocol' => $loginProtocol !== '' ? $loginProtocol : null,
    'login_username' => ($input['login_username'] ?? '') !== '' ? $input['login_username'] : null,
    'login_password' => ($input['login_password'] ?? '') !== '' ? $input['login_password'] : null,
    'description' => $input['description'] ?? '',
];

try {
    if ($id > 0) {
        $existing = db_fetch_one('SELECT * FROM nas WHERE id = :id AND deleted_at IS NULL', ['id' => $id]);

        if ($existing === null) {
            json_response(false, 'NAS not found.');
        }

        db_update('nas', audit_update_columns($data), 'id = :id', ['id' => $id]);

        $new = db_fetch_one('SELECT * FROM nas WHERE id = :id', ['id' => $id]);
        audit_log('nas', 'update', 'Updated NAS ' . $new['nasname'], audit_encode($existing), audit_encode($new));

        json_response(true, 'NAS updated successfully.', ['id' => $id]);
    }

    $newId = db_insert('nas', audit_add_columns($data));
    $new = db_fetch_one('SELECT * FROM nas WHERE id = :id', ['id' => $newId]);
    audit_log('nas', 'add', 'Added NAS ' . $new['nasname'], null, audit_encode($new));

    json_response(true, 'NAS added successfully.', ['id' => $newId]);
} catch (Throwable $e) {
    json_response(false, 'Database error occurred.', [], 500);
}
