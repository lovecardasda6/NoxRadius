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

// Affected subscribers (multiple) captured on the Repair tab. Every ID must be a
// real subscriber. An empty / missing list means "no affected subscribers".
$syncAffected = is_array($input['affected_subscribers'] ?? null);
$affected = [];
if ($syncAffected) {
    foreach ($input['affected_subscribers'] as $val) {
        $sid = (int) $val;
        if ($sid > 0) {
            $affected[] = $sid;
        }
    }
    $affected = array_values(array_unique($affected));
    if ($affected !== []) {
        $in = implode(',', $affected);
        $found = db_fetch_all('SELECT id FROM subscribers WHERE id IN (' . $in . ') AND deleted_at IS NULL');
        $foundIds = array_map('intval', array_column($found, 'id'));
        foreach ($affected as $sid) {
            if (!in_array($sid, $foundIds, true)) {
                json_response(false, 'One of the affected subscribers does not exist.');
            }
        }
    }
}

/**
 * Sync the ticket's affected-subscriber list (soft-delete removed rows, restore
 * or insert added ones). Snapshots are preserved when a subscriber is re-added.
 */
function ticket_sync_affected_subscribers(int $ticketId, array $subscriberIds): void
{
    $subscriberIds = array_values(array_unique(array_filter(array_map('intval', $subscriberIds), fn($v) => $v > 0)));
    $userId = auth_user_id();
    $now = date('Y-m-d H:i:s');

    $active = db_fetch_all(
        'SELECT id, subscriber_id FROM ticket_subscribers WHERE ticket_id = :ticket AND deleted_at IS NULL',
        ['ticket' => $ticketId]
    );
    $activeBySub = [];
    foreach ($active as $row) {
        $activeBySub[(int) $row['subscriber_id']] = (int) $row['id'];
    }

    foreach ($activeBySub as $subId => $rowId) {
        if (!in_array($subId, $subscriberIds, true)) {
            db_update('ticket_subscribers', [
                'updated_by' => $userId,
                'deleted_at' => $now,
                'deleted_by' => $userId,
                'deleted_remarks' => null,
            ], 'id = :id', ['id' => $rowId]);
        }
    }

    foreach ($subscriberIds as $subId) {
        if (isset($activeBySub[$subId])) {
            continue;
        }
        $soft = db_fetch_one(
            'SELECT id FROM ticket_subscribers
             WHERE ticket_id = :ticket AND subscriber_id = :sub AND deleted_at IS NOT NULL
             ORDER BY id DESC LIMIT 1',
            ['ticket' => $ticketId, 'sub' => $subId]
        );
        if ($soft !== null) {
            db_update('ticket_subscribers', [
                'updated_by' => $userId,
                'deleted_at' => null,
                'deleted_by' => null,
                'deleted_remarks' => null,
            ], 'id = :id', ['id' => (int) $soft['id']]);
        } else {
            db_insert('ticket_subscribers', [
                'ticket_id' => $ticketId,
                'subscriber_id' => $subId,
                'created_by' => $userId,
            ]);
        }
    }
}

$validStatuses = ['open', 'in_progress', 'resolved', 'closed'];
$status = in_array($input['status'] ?? '', $validStatuses, true) ? $input['status'] : 'open';

$validPriorities = ['low', 'medium', 'high', 'urgent'];
$priority = in_array($input['priority'] ?? '', $validPriorities, true) ? $input['priority'] : 'medium';

$validCategories = ['billing', 'technical', 'installation', 'internal', 'other'];
$category = in_array($input['category'] ?? '', $validCategories, true) ? $input['category'] : 'other';

$validTypes = ['repair', 'install', 'internal'];
$type = in_array($input['type'] ?? '', $validTypes, true) ? $input['type'] : 'repair';

// Install tickets have no Status / Category fields in the UI: they default to
// Open and are stored under the Installation category.
// Internal tickets default to Open under the Internal category.
if ($type === 'install') {
    $status = 'open';
    $category = 'installation';
} elseif ($type === 'internal') {
    $status = 'open';
    $category = 'internal';
}

$assignedTo = (int) ($input['assigned_to'] ?? 0);
$branchId = (int) ($input['branch_id'] ?? 0);
$teamId = (int) ($input['team_id'] ?? 0);

// Team must exist, be active, and belong to the ticket's branch when set.
if ($teamId > 0) {
    $team = db_fetch_one(
        'SELECT id, branch_id FROM teams WHERE id = :id AND deleted_at IS NULL AND is_active = 1',
        ['id' => $teamId]
    );
    if ($team === null) {
        json_response(false, 'Selected team does not exist or is inactive.');
    }
    if ($branchId > 0 && (int) $team['branch_id'] > 0 && (int) $team['branch_id'] !== $branchId) {
        json_response(false, 'Selected team does not belong to the assigned branch.');
    }
}

$scheduledAt = trim((string) ($input['scheduled_at'] ?? ''));
if ($scheduledAt !== '') {
    $scheduledAt = date('Y-m-d H:i:s', strtotime($scheduledAt));
} else {
    $scheduledAt = null;
}

$subject = trim((string) ($input['subject'] ?? ''));
if ($type === 'install') {
    // Install tickets don't have a Subject field in the UI; derive one from the
    // contact person so the list always has a meaningful subject.
    if ($subject === '') {
        $installContact = trim((string) ($input['contact_person'] ?? ''));
        $subject = $installContact !== '' ? 'Install - ' . $installContact : 'Install ticket';
    }
} elseif ($type === 'internal') {
    if ($subject === '') {
        $subject = 'Internal ticket';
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
    'branch_id' => $branchId > 0 ? $branchId : null,
    'agent_name' => $type === 'install' ? trim((string) ($input['agent_name'] ?? '')) : null,
    'remarks' => $type === 'install' ? trim((string) ($input['remarks'] ?? '')) : null,
    'assigned_to' => $assignedTo > 0 ? $assignedTo : null,
    'team_id' => $teamId > 0 ? $teamId : null,
    'resolved_at' => $status === 'resolved' ? date('Y-m-d H:i:s') : null,
];

if ($type === 'install') {
    $locationRaw = trim((string) ($input['install_location'] ?? ''));
    if ($locationRaw !== '') {
        $parts = array_map('trim', explode(',', $locationRaw));
        $lng = $parts[0] ?? '';
        $lat = $parts[1] ?? '';
        $data['location_longitude'] = ($lng !== '' && is_numeric($lng)) ? (float) $lng : null;
        $data['location_latitude'] = ($lat !== '' && is_numeric($lat)) ? (float) $lat : null;
    } else {
        $data['location_longitude'] = null;
        $data['location_latitude'] = null;
    }
}

try {
    if ($id > 0) {
        $existing = db_fetch_one('SELECT * FROM tickets WHERE id = :id AND deleted_at IS NULL', ['id' => $id]);
        if ($existing === null) {
            json_response(false, 'Ticket not found.');
        }

        db_update('tickets', audit_update_columns($data), 'id = :id', ['id' => $id]);
        if ($syncAffected) {
            ticket_sync_affected_subscribers($id, $affected);
        }
        $new = db_fetch_one('SELECT * FROM tickets WHERE id = :id', ['id' => $id]);
        audit_log('tickets', 'update', 'Updated ticket #' . $id . ': ' . $data['subject'], audit_encode($existing), audit_encode($new));

        json_response(true, 'Ticket updated successfully.', ['id' => $id]);
    }

    $newId = db_insert('tickets', audit_add_columns($data));
    if ($syncAffected) {
        ticket_sync_affected_subscribers($newId, $affected);
    }
    $new = db_fetch_one('SELECT * FROM tickets WHERE id = :id', ['id' => $newId]);
    audit_log('tickets', 'add', 'Created ticket #' . $newId . ': ' . $data['subject'], null, audit_encode($new));

    json_response(true, 'Ticket created successfully.', ['id' => $newId]);
} catch (Throwable $e) {
    json_response(false, 'Database error occurred.', [], 500);
}
