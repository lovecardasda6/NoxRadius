<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/auth.php';
require_once __DIR__ . '/../../helpers/csrf.php';
require_once __DIR__ . '/../../helpers/validation.php';
require_once __DIR__ . '/../../helpers/audit.php';

auth_require_permission('roles.manage');
csrf_require();

$id = (int) ($_POST['id'] ?? 0);
$remarks = trim((string) ($_POST['remarks'] ?? ''));

if ($id <= 0) {
    json_response(false, 'Invalid role ID.');
}

try {
    $existing = db_fetch_one('SELECT * FROM roles WHERE id = :id AND deleted_at IS NULL', ['id' => $id]);

    if ($existing === null) {
        json_response(false, 'Role not found.');
    }

    if ((int) $existing['is_system'] === 1) {
        json_response(false, 'System roles cannot be deleted.');
    }

    $inUse = db_fetch_one('SELECT COUNT(*) AS c FROM users WHERE role = :role AND deleted_at IS NULL', ['role' => $existing['name']]);
    if ((int) $inUse['c'] > 0) {
        json_response(false, 'Cannot delete a role that is assigned to users. Reassign those users first.');
    }

    soft_delete('roles', $id, $remarks);
    audit_log('roles', 'delete', 'Deleted role ' . $existing['name'], audit_encode($existing), null);

    json_response(true, 'Role deleted successfully.');
} catch (Throwable $e) {
    json_response(false, 'Database error occurred.', [], 500);
}