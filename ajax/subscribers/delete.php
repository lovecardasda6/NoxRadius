<?php

declare(strict_types=1);

require_once __DIR__ . '/../../bootstrap.php';

require_once __DIR__ . '/../../helpers/subscribers.php';

auth_require_permission('subscribers.manage');
csrf_require();

$id = (int) ($_POST['id'] ?? 0);
$remarks = trim((string) ($_POST['remarks'] ?? ''));

if ($id <= 0) {
    json_response(false, 'Invalid subscriber ID.');
}

try {
    $existing = db_fetch_one('SELECT * FROM subscribers WHERE id = :id AND deleted_at IS NULL', ['id' => $id]);

    if ($existing === null) {
        json_response(false, 'Subscriber not found.');
    }

    soft_delete('subscribers', $id, $remarks);
    audit_log('subscribers', 'delete', 'Deleted subscriber ' . subscriber_full_name($existing), audit_encode($existing), null);

    json_response(true, 'Subscriber deleted successfully.');
} catch (Throwable $e) {
    json_response(false, 'Database error occurred.', [], 500);
}
