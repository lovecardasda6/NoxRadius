<?php

declare(strict_types=1);

require_once __DIR__ . '/../../bootstrap.php';

auth_require_permission('networks.manage');
csrf_require();

$id = (int) ($_POST['id'] ?? 0);
$remarks = trim((string) ($_POST['remarks'] ?? ''));

if ($id <= 0) {
    json_response(false, 'Invalid cable ID.');
}

try {
    $existing = db_fetch_one('SELECT * FROM cables WHERE id = :id AND deleted_at IS NULL', ['id' => $id]);

    if ($existing === null) {
        json_response(false, 'Cable not found.');
    }

    soft_delete('cables', $id, $remarks);
    audit_log('cables', 'delete', 'Deleted fiber cable ' . ($existing['code'] ?: ('#' . $id)), audit_encode($existing), null);

    json_response(true, 'Fiber cable deleted successfully.');
} catch (Throwable $e) {
    json_response(false, 'Database error occurred.', [], 500);
}
