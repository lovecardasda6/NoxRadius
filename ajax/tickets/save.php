<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/auth.php';
require_once __DIR__ . '/../../helpers/csrf.php';
require_once __DIR__ . '/../../helpers/validation.php';
require_once __DIR__ . '/../../helpers/audit.php';

csrf_require();

$input = trim_inputs($_POST);
$id = (int) ($input['id'] ?? 0);

// Create (id = 0) is an admin capability; updating/processing an existing ticket
// (id > 0) is reserved for managers. Technicians cannot create new tickets.
if ($id > 0) {
    auth_require_permission('tickets.manage');
} else {
    auth_require_permission('tickets.create');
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

$validTypes = ['repair', 'install'];
$type = in_array($input['type'] ?? '', $validTypes, true) ? $input['type'] : 'repair';

// Install tickets have no Status / Category fields in the UI: they default to
// Open and are stored under the Installation category.
if ($type === 'install') {
    $status = 'open';
    $category = 'installation';
}

$assignedTo = (int) ($input['assigned_to'] ?? 0);

$scheduledAt = trim((string) ($input['scheduled_at'] ?? ''));
if ($scheduledAt !== '') {
    $scheduledAt = date('Y-m-d H:i:s', strtotime($scheduledAt));
} else {
    $scheduledAt = null;
}

$branchId = (int) ($input['branch_id'] ?? 0);
$planId = (int) ($input['plan_id'] ?? 0);

$subject = trim((string) ($input['subject'] ?? ''));
if ($type === 'install') {
    if ($subject === '') {
        json_response(false, 'Subject is required.');
    }
} else {
    // Repair tickets don't have a subject field; derive one from the subscriber.
    $repairSub = $subscriberId > 0
        ? db_fetch_one('SELECT CONCAT(first_name, " ", last_name) AS name FROM subscribers WHERE id = :id', ['id' => $subscriberId])
        : null;
    $subject = $subject !== '' ? $subject : ($repairSub !== null ? 'Repair - ' . $repairSub['name'] : 'Repair ticket');
}

$data = [
    'subscriber_id' => $subscriberId > 0 ? $subscriberId : null,
    'subject' => $subject,
    'description' => $input['description'] ?? '',
    'status' => $status,
    'priority' => $priority,
    'category' => $category,
    'type' => $type,
    'scheduled_at' => $scheduledAt,
    'contact_person' => $type === 'install' ? trim((string) ($input['contact_person'] ?? '')) : null,
    'contact_number' => $type === 'install' ? trim((string) ($input['contact_number'] ?? '')) : null,
    'address' => $type === 'install' ? trim((string) ($input['address'] ?? '')) : null,
    'branch_id' => $type === 'install' && $branchId > 0 ? $branchId : null,
    'plan_id' => $planId > 0 ? $planId : null,
    'agent_name' => $type === 'install' ? trim((string) ($input['agent_name'] ?? '')) : null,
    'remarks' => $type === 'install' ? trim((string) ($input['remarks'] ?? '')) : null,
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
