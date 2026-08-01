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

$id = (int) ($_POST['id'] ?? 0);

if ($id <= 0) {
    json_response(false, 'Invalid employee ID.');
}

try {
    $existing = db_fetch_one('SELECT * FROM employees WHERE id = :id', ['id' => $id]);

    if ($existing === null) {
        json_response(false, 'Employee not found.');
    }

    db_delete('employees', 'id = :id', ['id' => $id]);
    audit_log(
        'employees',
        'delete',
        'Deleted employee ' . $existing['first_name'] . ' ' . $existing['last_name'],
        audit_encode($existing),
        null
    );

    json_response(true, 'Employee deleted successfully.');
} catch (Throwable $e) {
    json_response(false, 'Database error occurred.', [], 500);
}
