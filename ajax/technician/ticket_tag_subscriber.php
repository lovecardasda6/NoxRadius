<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/auth.php';
require_once __DIR__ . '/../../helpers/csrf.php';
require_once __DIR__ . '/../../helpers/validation.php';
require_once __DIR__ . '/../../helpers/technician.php';
require_once __DIR__ . '/../../helpers/audit.php';
require_once __DIR__ . '/../../helpers/subscribers.php';

tech_require();
tech_require_permission('tickets.process');
csrf_require();

$input = trim_inputs($_POST);
$ticketId = (int) ($input['id'] ?? 0);
$subscriberId = (int) ($input['subscriber_id'] ?? 0);

if ($ticketId <= 0) {
    json_response(false, 'Invalid ticket ID.');
}

if ($subscriberId <= 0) {
    json_response(false, 'Please select a valid subscriber.');
}

$ticket = db_fetch_one('SELECT * FROM tickets WHERE id = :id AND deleted_at IS NULL', ['id' => $ticketId]);
if ($ticket === null) {
    json_response(false, 'Ticket not found.');
}

if (($ticket['type'] ?? '') !== 'install') {
    json_response(false, 'Only install tickets can have subscribers tagged.');
}

if ($ticket['subscriber_id'] !== null) {
    json_response(false, 'This ticket already has a subscriber linked.');
}

$subscriber = db_fetch_one('SELECT * FROM subscribers WHERE id = :id AND deleted_at IS NULL', ['id' => $subscriberId]);
if ($subscriber === null) {
    json_response(false, 'Subscriber not found.');
}

try {
    db_update('tickets', audit_update_columns(['subscriber_id' => $subscriberId]), 'id = :id', ['id' => $ticketId]);
    $new = db_fetch_one('SELECT * FROM tickets WHERE id = :id', ['id' => $ticketId]);
    audit_log('tickets', 'tag_subscriber', 'Tagged subscriber #' . $subscriberId . ' to ticket #' . $ticketId, audit_encode($ticket), audit_encode($new));

    $acctId = subscriber_account_id($subscriberId);
    $subName = trim($subscriber['first_name'] . ' ' . $subscriber['last_name']);

    json_response(true, $subName . ' (' . $acctId . ') linked to this ticket.', [
        'subscriber_id' => $subscriberId,
        'account_id' => $acctId,
        'subscriber_name' => $subName,
    ]);
} catch (Throwable $e) {
    json_response(false, 'Database error occurred.', [], 500);
}
