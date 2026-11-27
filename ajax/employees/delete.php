<?php

declare(strict_types=1);

require_once __DIR__ . '/../../bootstrap.php';

auth_require_permission('employees.manage');
csrf_require();

$id = (int) ($_POST['id'] ?? 0);
$remarks = trim((string) ($_POST['remarks'] ?? ''));

if ($id <= 0) {
    json_response(false, 'Invalid employee ID.');
}

try {
    $existing = db_fetch_one('SELECT * FROM employees WHERE id = :id AND deleted_at IS NULL', ['id' => $id]);

    if ($existing === null) {
        json_response(false, 'Employee not found.');
    }

    soft_delete('employees', $id, $remarks);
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
