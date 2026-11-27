<?php

declare(strict_types=1);

require_once __DIR__ . '/../../bootstrap.php';

auth_require_permission('tickets.manage');
csrf_require();

$id = (int) ($_POST['id'] ?? 0);
$remarks = trim((string) ($_POST['remarks'] ?? ''));

if ($id <= 0) {
    json_response(false, 'Invalid ticket ID.');
}

try {
    $existing = db_fetch_one('SELECT * FROM tickets WHERE id = :id AND deleted_at IS NULL', ['id' => $id]);
    if ($existing === null) {
        json_response(false, 'Ticket not found.');
    }

    soft_delete('tickets', $id, $remarks);
    audit_log('tickets', 'delete', 'Deleted ticket #' . $id . ': ' . $existing['subject'], audit_encode($existing), null);

    json_response(true, 'Ticket deleted successfully.');
} catch (Throwable $e) {
    json_response(false, 'Database error occurred.', [], 500);
}
