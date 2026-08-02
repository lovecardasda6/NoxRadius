<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/auth.php';
require_once __DIR__ . '/../../helpers/csrf.php';
require_once __DIR__ . '/../../helpers/validation.php';
require_once __DIR__ . '/../../helpers/audit.php';

auth_require_permission('branches.manage');
csrf_require();

$input = trim_inputs($_POST);
$id = (int) ($input['id'] ?? 0);

if (($input['name'] ?? '') === '' || ($input['code'] ?? '') === '') {
    json_response(false, 'Name and Code are required.');
}

$data = [
    'name' => $input['name'],
    'code' => strtoupper($input['code']),
    'address' => $input['address'] ?? '',
    'city' => $input['city'] ?? '',
    'status' => ($input['status'] ?? 'active') === 'active' ? 'active' : 'inactive',
];

try {
    if ($id > 0) {
        $existing = db_fetch_one('SELECT * FROM branches WHERE id = :id AND deleted_at IS NULL', ['id' => $id]);

        if ($existing === null) {
            json_response(false, 'Branch not found.');
        }

        db_update('branches', audit_update_columns($data), 'id = :id', ['id' => $id]);

        $new = db_fetch_one('SELECT * FROM branches WHERE id = :id', ['id' => $id]);
        audit_log('branches', 'update', 'Updated branch ' . $new['name'], audit_encode($existing), audit_encode($new));

        json_response(true, 'Branch updated successfully.', ['id' => $id]);
    }

    $newId = db_insert('branches', audit_add_columns($data));
    $new = db_fetch_one('SELECT * FROM branches WHERE id = :id', ['id' => $newId]);
    audit_log('branches', 'add', 'Added branch ' . $new['name'], null, audit_encode($new));

    json_response(true, 'Branch added successfully.', ['id' => $newId]);
} catch (Throwable $e) {
    json_response(false, 'Database error occurred.', [], 500);
}
