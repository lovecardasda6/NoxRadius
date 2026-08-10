<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/auth.php';
require_once __DIR__ . '/../../helpers/csrf.php';
require_once __DIR__ . '/../../helpers/validation.php';
require_once __DIR__ . '/../../helpers/audit.php';
require_once __DIR__ . '/../../helpers/subscribers.php';

// Health checks are performed by technicians while processing a ticket
// (tickets.process). Admins managing the ticket can also run them.
if (!auth_can('tickets.process') && !auth_can('tickets.manage')) {
    http_response_code(403);
    exit('Forbidden');
}

csrf_require();

$input = trim_inputs($_POST);
$id = (int) ($input['id'] ?? 0);

if ($id <= 0) {
    json_response(false, 'Invalid ticket ID.');
}

$ticket = db_fetch_one('SELECT * FROM tickets WHERE id = :id AND deleted_at IS NULL', ['id' => $id]);
if ($ticket === null) {
    json_response(false, 'Ticket not found.');
}

$affected = db_fetch_all(
    'SELECT ts.id AS row_id, ts.subscriber_id, ts.link_state, ts.link_last_seen, ts.link_checked_at
     FROM ticket_subscribers ts
     WHERE ts.ticket_id = :ticket AND ts.deleted_at IS NULL
     ORDER BY ts.id',
    ['ticket' => $id]
);

if ($affected === []) {
    json_response(false, 'This ticket has no affected subscribers to check.', ['checked' => 0]);
}

$subscriberIds = array_map('intval', array_column($affected, 'subscriber_id'));
$health = subscriber_link_health_by_ids($subscriberIds);

$online = 0;
$offline = 0;
$noData = 0;
$now = date('Y-m-d H:i:s');
$userId = auth_user_id();

try {
    foreach ($affected as $row) {
        $live = $health[(int) $row['subscriber_id']] ?? null;
        $state = $live !== null && ($live['link_state'] ?? '') !== '' ? (string) $live['link_state'] : null;
        $lastSeen = $live !== null && ($live['link_last_seen'] ?? '') !== '' ? (string) $live['link_last_seen'] : null;

        db_update('ticket_subscribers', [
            'link_state' => $state,
            'link_last_seen' => $lastSeen,
            'link_checked_at' => $now,
            'checked_by' => $userId,
            'updated_by' => $userId,
        ], 'id = :id', ['id' => (int) $row['row_id']]);

        if ($state === null) {
            $noData++;
        } elseif ($state === 'online') {
            $online++;
        } else {
            $offline++;
        }
    }

    audit_log(
        'tickets',
        'update',
        'Health check on ticket #' . $id . ': ' . $online . ' online, ' . $offline . ' offline, ' . $noData . ' no data',
        null,
        ['ticket_id' => $id, 'online' => $online, 'offline' => $offline, 'no_data' => $noData, 'checked_at' => $now]
    );

    json_response(true, 'Health check recorded.', [
        'checked' => count($affected),
        'online' => $online,
        'offline' => $offline,
        'no_data' => $noData,
    ]);
} catch (Throwable $e) {
    json_response(false, 'Database error occurred.', [], 500);
}
