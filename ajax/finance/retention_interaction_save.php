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

if (!auth_check()) {
    json_response(false, 'Session expired. Please log in again.', [], 401);
}
if (!auth_can('subscribers.manage')) {
    json_response(false, 'You do not have permission to log retention interactions.', [], 403);
}
csrf_require();

$input = trim_inputs($_POST);

$subscriberId = (int) ($input['subscriber_id'] ?? 0);
$type = strtolower(trim((string) ($input['interaction_type'] ?? '')));
$contactValue = trim((string) ($input['contact_value'] ?? ''));
$outcome = strtolower(trim((string) ($input['outcome'] ?? '')));
$notes = trim((string) ($input['notes'] ?? ''));

$validTypes = ['call', 'email', 'text'];
$validOutcomes = ['contacted', 'no_answer', 'promised_to_pay', 'callback_later', 'changed_provider', 'refused'];

if ($subscriberId <= 0) {
    json_response(false, 'Invalid subscriber.');
}

if (!in_array($type, $validTypes, true)) {
    json_response(false, 'Invalid interaction type.');
}

if (!in_array($outcome, $validOutcomes, true)) {
    json_response(false, 'Invalid interaction outcome.');
}

if ($contactValue === '') {
    json_response(false, 'The contact value is required.');
}

if (mb_strlen($contactValue) > 150) {
    json_response(false, 'The contact value must be at most 150 characters.');
}

if (mb_strlen($notes) > 2000) {
    json_response(false, 'The notes must be at most 2000 characters.');
}

$subscriber = db_fetch_one(
    'SELECT * FROM subscribers WHERE id = :id AND deleted_at IS NULL',
    ['id' => $subscriberId]
);

if ($subscriber === null) {
    json_response(false, 'Subscriber not found.');
}

$data = [
    'subscriber_id' => $subscriberId,
    'interaction_type' => $type,
    'contact_value' => $contactValue,
    'outcome' => $outcome,
    'notes' => $notes !== '' ? $notes : null,
];

try {
    $newId = db_insert('retention_interactions', audit_add_columns($data));

    $data['id'] = $newId;

    audit_log(
        'retention',
        'add',
        'Logged retention ' . $type . ' interaction with '
            . subscriber_full_name($subscriber) . ' (' . subscriber_account_id($subscriberId) . ')'
            . ' - outcome: ' . $outcome,
        null,
        audit_encode($data)
    );

    json_response(true, 'Interaction logged.', ['id' => $newId]);
} catch (Throwable $e) {
    json_response(false, 'Database error occurred.', [], 500);
}
