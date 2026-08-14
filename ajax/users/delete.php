<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/auth.php';
require_once __DIR__ . '/../../helpers/csrf.php';
require_once __DIR__ . '/../../helpers/validation.php';
require_once __DIR__ . '/../../helpers/audit.php';

auth_require_permission('users.manage');
csrf_require();

$id = (int) ($_POST['id'] ?? 0);
$remarks = trim((string) ($_POST['remarks'] ?? ''));

if ($id <= 0) {
    json_response(false, 'Invalid user ID.');
}

$currentUserId = auth_user_id();
if ((int) $id === (int) $currentUserId) {
    json_response(false, 'You cannot delete your own account.');
}

try {
    $existing = db_fetch_one('SELECT * FROM users WHERE id = :id AND deleted_at IS NULL', ['id' => $id]);

    if ($existing === null) {
        json_response(false, 'User not found.');
    }

    if ((string) $existing['role'] === 'admin') {
        $activeAdmins = db_fetch_one(
            "SELECT COUNT(*) AS c FROM users WHERE role = 'admin' AND is_active = 1 AND id <> :id AND deleted_at IS NULL",
            ['id' => $id]
        )['c'];
        if ((int) $activeAdmins < 1) {
            json_response(false, 'Cannot delete the last active administrator.');
        }
    }

    soft_delete('users', $id, $remarks);
    db_update('employees', ['user_id' => null], 'user_id = :uid', ['uid' => $id]);
    audit_log('users', 'delete', 'Deleted user ' . $existing['username'], audit_encode($existing), null);

    json_response(true, 'User deleted successfully.');
} catch (Throwable $e) {
    json_response(false, 'Database error occurred.', [], 500);
}