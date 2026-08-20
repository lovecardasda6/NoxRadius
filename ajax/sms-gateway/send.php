<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/auth.php';
require_once __DIR__ . '/../../helpers/csrf.php';
require_once __DIR__ . '/../../helpers/validation.php';
require_once __DIR__ . '/../../helpers/audit.php';
require_once __DIR__ . '/../../helpers/sms_gateway.php';
require_once __DIR__ . '/../../helpers/message_queue.php';

auth_require_permission('sms_gateway.manage');
csrf_require();

$input = trim_inputs($_POST);

$recipient = $input['recipient'] ?? '';
$recipientsRaw = $input['recipients'] ?? ($recipient !== '' ? $recipient : '');
$message = $input['message'] ?? '';
$blastZone = trim((string) ($input['blast_zone'] ?? ''));
$blastZoneIdRaw = trim((string) ($input['blast_zone_id'] ?? ''));
$blastZoneId = $blastZoneIdRaw !== '' && ctype_digit($blastZoneIdRaw) ? (int) $blastZoneIdRaw : null;
$isBlast = $blastZone !== '';

$recipients = sms_parse_recipients($recipientsRaw);

if (count($recipients) === 0) {
    json_response(false, 'At least one valid recipient phone number is required.');
}

if ($message === '') {
    json_response(false, 'Message is required.');
}

if (mb_strlen($message) > 160) {
    json_response(false, 'Message must not exceed 160 characters.');
}

if ($isBlast && mb_strlen($blastZone) > 100) {
    json_response(false, 'Blast zone is invalid.');
}

$config = sms_gateway_config();

if ($config === null) {
    json_response(false, 'SMS gateway is not configured. Save the gateway configuration first.');
}

if ((int) ($config['is_active'] ?? 0) !== 1) {
    json_response(false, 'SMS gateway is disabled. Enable it in the gateway configuration first.');
}

try {
    $queued = 0;

    foreach ($recipients as $recipientNumber) {
        message_queue_push('sms', $recipientNumber, $message, null, auth_user_id());
        $queued++;
    }

    $total = count($recipients);

    audit_log(
        'sms_gateway',
        'add',
        'Queued SMS to ' . $total . ' recipient(s) via bulk send: ' . $queued . ' queued',
        null,
        audit_encode(['recipients' => $recipients, 'queued' => $queued])
    );

    if ($isBlast) {
        sms_blast_record($blastZoneId, $blastZone, $message, $total, $queued, 0);
    }

    json_response(true, 'All ' . $total . ' SMS message(s) queued for delivery.', [
        'total' => $total,
        'queued' => $queued,
    ]);
} catch (Throwable $e) {
    json_response(false, 'Database error occurred.', [], 500);
}
