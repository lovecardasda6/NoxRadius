<?php

declare(strict_types=1);

require_once __DIR__ . '/../../bootstrap.php';

auth_require_permission('networks.manage');
csrf_require();

$id = (int) ($_POST['id'] ?? 0);
$remarks = trim((string) ($_POST['remarks'] ?? ''));

if ($id <= 0) {
    json_response(false, 'Invalid node ID.');
}

try {
    $existing = db_fetch_one('SELECT * FROM nodes WHERE id = :id AND deleted_at IS NULL', ['id' => $id]);

    if ($existing === null) {
        json_response(false, 'Node not found.');
    }

    soft_delete('nodes', $id, $remarks);
    audit_log('nodes', 'delete', 'Deleted node ' . $existing['name'], audit_encode($existing), null);

    json_response(true, 'Node deleted successfully.');
} catch (Throwable $e) {
    json_response(false, 'Database error occurred.', [], 500);
}
