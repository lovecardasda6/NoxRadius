<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/auth.php';
require_once __DIR__ . '/../../helpers/csrf.php';
require_once __DIR__ . '/../../helpers/validation.php';
require_once __DIR__ . '/../../helpers/audit.php';

// "Processing" is performed by technicians (staff) on existing tickets: they may update
// the status, priority, assignment and description, but they cannot create or delete.
auth_require_permission('tickets.process');
csrf_require();

$input = trim_inputs($_POST);
$id = (int) ($input['id'] ?? 0);

if ($id <= 0) {
    json_response(false, 'Invalid ticket ID.');
}

$existing = db_fetch_one('SELECT * FROM tickets WHERE id = :id AND deleted_at IS NULL', ['id' => $id]);
if ($existing === null) {
    json_response(false, 'Ticket not found.');
}

$validStatuses = ['open', 'in_progress', 'resolved', 'closed'];
$status = in_array($input['status'] ?? $existing['status'], $validStatuses, true) ? $input['status'] : $existing['status'];

$validPriorities = ['low', 'medium', 'high', 'urgent'];
$priority = in_array($input['priority'] ?? $existing['priority'], $validPriorities, true) ? $input['priority'] : $existing['priority'];

$assignedTo = (int) ($input['assigned_to'] ?? 0);

$data = [
    'status' => $status,
    'priority' => $priority,
    'assigned_to' => $assignedTo > 0 ? $assignedTo : null,
    'description' => $input['description'] ?? $existing['description'],
    'resolved_at' => $status === 'resolved' ? date('Y-m-d H:i:s') : null,
];

try {
    db_update('tickets', audit_update_columns($data), 'id = :id', ['id' => $id]);
    $new = db_fetch_one('SELECT * FROM tickets WHERE id = :id', ['id' => $id]);
    audit_log('tickets', 'process', 'Processed ticket #' . $id . ' -> ' . $status, audit_encode($existing), audit_encode($new));

    json_response(true, 'Ticket processed successfully.', ['id' => $id]);
} catch (Throwable $e) {
    json_response(false, 'Database error occurred.', [], 500);
}