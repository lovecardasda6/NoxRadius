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

$id = (int) ($_POST['id'] ?? 0);
$remarks = trim((string) ($_POST['remarks'] ?? ''));

if ($id <= 0) {
    json_response(false, 'Invalid branch ID.');
}

try {
    $existing = db_fetch_one('SELECT * FROM branches WHERE id = :id AND deleted_at IS NULL', ['id' => $id]);

    if ($existing === null) {
        json_response(false, 'Branch not found.');
    }

    soft_delete('branches', $id, $remarks);
    audit_log('branches', 'delete', 'Deleted branch ' . $existing['name'], audit_encode($existing), null);

    json_response(true, 'Branch deleted successfully.');
} catch (Throwable $e) {
    json_response(false, 'Database error occurred.', [], 500);
}
