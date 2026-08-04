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

$zoneCode = trim($input['zone_code'] ?? '');
if ($zoneCode === '') {
    json_response(false, 'Zone code is required.');
}
if (mb_strlen($zoneCode) > 50) {
    json_response(false, 'Zone code must be 50 characters or fewer.');
}

$duplicate = db_fetch_one(
    'SELECT id FROM zones WHERE zone_code = :code AND deleted_at IS NULL AND id != :id',
    ['code' => $zoneCode, 'id' => $id]
);
if ($duplicate !== null) {
    json_response(false, 'Zone code already exists.');
}

$data = [
    'zone_code' => $zoneCode,
    'zone_description' => $input['zone_description'] ?? '',
];

try {
    if ($id > 0) {
        $existing = db_fetch_one('SELECT * FROM zones WHERE id = :id AND deleted_at IS NULL', ['id' => $id]);
        if ($existing === null) {
            json_response(false, 'Zone not found.');
        }
        db_update('zones', audit_update_columns($data), 'id = :id', ['id' => $id]);
        $new = db_fetch_one('SELECT * FROM zones WHERE id = :id', ['id' => $id]);
        audit_log('zones', 'update', 'Updated zone ' . $new['zone_code'], audit_encode($existing), audit_encode($new));
        json_response(true, 'Zone updated.', ['id' => $id]);
    }

    $newId = db_insert('zones', audit_add_columns($data));
    $new = db_fetch_one('SELECT * FROM zones WHERE id = :id', ['id' => $newId]);
    audit_log('zones', 'add', 'Added zone ' . $new['zone_code'], null, audit_encode($new));
    json_response(true, 'Zone added.', ['id' => $newId]);
} catch (Throwable $e) {
    json_response(false, 'Database error occurred.', [], 500);
}
