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

$vlanId = (int) ($input['vlan_id'] ?? 0);
if ($vlanId < 1 || $vlanId > 4094) {
    json_response(false, 'VLAN ID must be between 1 and 4094.');
}

$name = trim($input['name'] ?? '');
if (mb_strlen($name) > 100) {
    json_response(false, 'VLAN name must be 100 characters or fewer.');
}

$duplicate = db_fetch_one(
    'SELECT id FROM vlans WHERE vlan_id = :vlan AND deleted_at IS NULL AND id != :id',
    ['vlan' => $vlanId, 'id' => $id]
);
if ($duplicate !== null) {
    json_response(false, 'VLAN ID already exists.');
}

$data = [
    'vlan_id' => $vlanId,
    'name' => $name,
    'description' => trim($input['description'] ?? ''),
];

try {
    if ($id > 0) {
        $existing = db_fetch_one('SELECT * FROM vlans WHERE id = :id AND deleted_at IS NULL', ['id' => $id]);
        if ($existing === null) {
            json_response(false, 'VLAN not found.');
        }
        db_update('vlans', audit_update_columns($data), 'id = :id', ['id' => $id]);
        $new = db_fetch_one('SELECT * FROM vlans WHERE id = :id', ['id' => $id]);
        audit_log('vlans', 'update', 'Updated VLAN ' . $new['vlan_id'], audit_encode($existing), audit_encode($new));
        json_response(true, 'VLAN updated.', ['id' => $id]);
    }

    $newId = db_insert('vlans', audit_add_columns($data));
    $new = db_fetch_one('SELECT * FROM vlans WHERE id = :id', ['id' => $newId]);
    audit_log('vlans', 'add', 'Added VLAN ' . $new['vlan_id'], null, audit_encode($new));
    json_response(true, 'VLAN added.', ['id' => $newId]);
} catch (Throwable $e) {
    json_response(false, 'Database error occurred.', [], 500);
}
