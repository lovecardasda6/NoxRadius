<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/auth.php';
require_once __DIR__ . '/../../helpers/csrf.php';
require_once __DIR__ . '/../../helpers/validation.php';
require_once __DIR__ . '/../../helpers/audit.php';

auth_require_permission('items.manage');
csrf_require();

$id = (int) ($_POST['id'] ?? 0);
$remarks = trim((string) ($_POST['remarks'] ?? ''));

if ($id <= 0) {
    json_response(false, 'Invalid internet plan ID.');
}

try {
    $existing = db_fetch_one('SELECT * FROM internet_plans WHERE id = :id AND deleted_at IS NULL', ['id' => $id]);

    if ($existing === null) {
        json_response(false, 'Internet plan not found.');
    }

    soft_delete('internet_plans', $id, $remarks);
    db_delete('internet_plan_reply', 'internet_plan_id = :id', ['id' => $id]);
    audit_log('internet_plans', 'delete', 'Deleted internet plan ' . $existing['name'], audit_encode($existing), null);

    json_response(true, 'Internet plan deleted successfully.');
} catch (Throwable $e) {
    json_response(false, 'Database error occurred.', [], 500);
}
