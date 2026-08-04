<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/auth.php';
require_once __DIR__ . '/../../helpers/csrf.php';
require_once __DIR__ . '/../../helpers/audit.php';

auth_require_permission('tickets.manage');
csrf_require();

$input = trim_inputs($_POST);
$id = (int) ($input['id'] ?? 0);

if (($input['subject'] ?? '') === '') {
    json_response(false, 'Subject is required.');
}

$subscriberId = (int) ($input['subscriber_id'] ?? 0);
if ($subscriberId > 0 && db_fetch_one('SELECT id FROM subscribers WHERE id = :id AND deleted_at IS NULL', ['id' => $subscriberId]) === null) {
    json_response(false, 'Selected subscriber does not exist.');
}

$validStatuses = ['open', 'in_progress', 'resolved', 'closed'];
$status = in_array($input['status'] ?? '', $validStatuses, true) ? $input['status'] : 'open';

$validPriorities = ['low', 'medium', 'high', 'urgent'];
$priority = in_array($input['priority'] ?? '', $validPriorities, true) ? $input['priority'] : 'medium';

$validCategories = ['billing', 'technical', 'installation', 'internal', 'other'];
$category = in_array($input['category'] ?? '', $validCategories, true) ? $input['category'] : 'other';

$assignedTo = (int) ($input['assigned_to'] ?? 0);

$data = [
    'subscriber_id' => $subscriberId > 0 ? $subscriberId : null,
    'subject' => $input['subject'],
    'description' => $input['description'] ?? '',
    'status' => $status,
    'priority' => $priority,
    'category' => $category,
    'assigned_to' => $assignedTo > 0 ? $assignedTo : null,
    'resolved_at' => $status === 'resolved' ? date('Y-m-d H:i:s') : null,
];

try {
    if ($id > 0) {
        $existing = db_fetch_one('SELECT * FROM tickets WHERE id = :id AND deleted_at IS NULL', ['id' => $id]);
        if ($existing === null) {
            json_response(false, 'Ticket not found.');
        }

        db_update('tickets', audit_update_columns($data), 'id = :id', ['id' => $id]);
        $new = db_fetch_one('SELECT * FROM tickets WHERE id = :id', ['id' => $id]);
        audit_log('tickets', 'update', 'Updated ticket #' . $id . ': ' . $data['subject'], audit_encode($existing), audit_encode($new));

        json_response(true, 'Ticket updated successfully.', ['id' => $id]);
    }

    $newId = db_insert('tickets', audit_add_columns($data));
    $new = db_fetch_one('SELECT * FROM tickets WHERE id = :id', ['id' => $newId]);
    audit_log('tickets', 'add', 'Created ticket #' . $newId . ': ' . $data['subject'], null, audit_encode($new));

    json_response(true, 'Ticket created successfully.', ['id' => $newId]);
} catch (Throwable $e) {
    json_response(false, 'Database error occurred.', [], 500);
}
