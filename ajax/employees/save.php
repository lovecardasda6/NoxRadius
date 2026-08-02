<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/auth.php';
require_once __DIR__ . '/../../helpers/csrf.php';
require_once __DIR__ . '/../../helpers/validation.php';
require_once __DIR__ . '/../../helpers/audit.php';

auth_require_permission('employees.manage');
csrf_require();

$input = trim_inputs($_POST);
$id = (int) ($input['id'] ?? 0);

if (($input['first_name'] ?? '') === '' || ($input['last_name'] ?? '') === '') {
    json_response(false, 'First name and last name are required.');
}

$email = $input['email'] ?? '';
if ($email !== '' && !validate_email($email)) {
    json_response(false, 'Please provide a valid email address.');
}

$branchId = (int) ($input['branch_id'] ?? 0);

if ($branchId > 0 && db_fetch_one('SELECT id FROM branches WHERE id = :id', ['id' => $branchId]) === null) {
    json_response(false, 'Selected branch does not exist.');
}

$data = [
    'branch_id' => $branchId > 0 ? $branchId : null,
    'first_name' => $input['first_name'],
    'last_name' => $input['last_name'],
    'email' => $email,
    'phone' => $input['phone'] ?? '',
    'position' => $input['position'] ?? '',
    'status' => ($input['status'] ?? 'active') === 'active' ? 'active' : 'inactive',
];

try {
    if ($id > 0) {
        $existing = db_fetch_one('SELECT * FROM employees WHERE id = :id AND deleted_at IS NULL', ['id' => $id]);

        if ($existing === null) {
            json_response(false, 'Employee not found.');
        }

        db_update('employees', audit_update_columns($data), 'id = :id', ['id' => $id]);

        $new = db_fetch_one('SELECT * FROM employees WHERE id = :id', ['id' => $id]);
        audit_log(
            'employees',
            'update',
            'Updated employee ' . $new['first_name'] . ' ' . $new['last_name'],
            audit_encode($existing),
            audit_encode($new)
        );

        json_response(true, 'Employee updated successfully.', ['id' => $id]);
    }

    $newId = db_insert('employees', audit_add_columns($data));
    $new = db_fetch_one('SELECT * FROM employees WHERE id = :id', ['id' => $newId]);
    audit_log(
        'employees',
        'add',
        'Added employee ' . $new['first_name'] . ' ' . $new['last_name'],
        null,
        audit_encode($new)
    );

    json_response(true, 'Employee added successfully.', ['id' => $newId]);
} catch (Throwable $e) {
    json_response(false, 'Database error occurred.', [], 500);
}
