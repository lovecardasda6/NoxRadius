<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/csrf.php';
require_once __DIR__ . '/../../helpers/validation.php';
require_once __DIR__ . '/../../helpers/technician.php';
require_once __DIR__ . '/../../helpers/audit.php';

tech_require();
tech_require_permission('tickets.process');
csrf_require();

$input = trim_inputs($_POST);
$userId = tech_user_id();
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

$validTicketStatuses = ['on_going', 'delayed', 'rescheduled', 'cancelled', 'escalate', 'complete'];
$hasTicketStatus = array_key_exists('ticket_status', $input);
$ticketStatus = $hasTicketStatus
    ? (in_array($input['ticket_status'], $validTicketStatuses, true) ? $input['ticket_status'] : null)
    : ($existing['ticket_status'] ?? null);

$data = [
    'status' => $status,
    'priority' => $priority,
    'description' => $input['description'] ?? $existing['description'],
    'resolved_at' => $status === 'resolved' ? date('Y-m-d H:i:s') : ($status !== 'resolved' && $existing['status'] === 'resolved' ? null : $existing['resolved_at']),
];

if ($hasTicketStatus) {
    $data['ticket_status'] = $ticketStatus;
}

try {
    db_update('tickets', audit_update_columns($data), 'id = :id', ['id' => $id]);
    $new = db_fetch_one('SELECT * FROM tickets WHERE id = :id', ['id' => $id]);
    audit_log('tickets', 'process', 'Processed ticket #' . $id . ' -> ' . $status, audit_encode($existing), audit_encode($new));

    json_response(true, 'Ticket processed successfully.', ['id' => $id, 'status' => $status]);
} catch (Throwable $e) {
    json_response(false, 'Database error occurred.', [], 500);
}
