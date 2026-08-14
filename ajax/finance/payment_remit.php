<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/auth.php';
require_once __DIR__ . '/../../helpers/csrf.php';
require_once __DIR__ . '/../../helpers/validation.php';
require_once __DIR__ . '/../../helpers/audit.php';
require_once __DIR__ . '/../../helpers/payments.php';

auth_require_permission('payments.reconcile');
csrf_require();

$input = trim_inputs($_POST);

$techUserId = (int) ($input['technician_id'] ?? 0);
$from = (string) ($input['date_from'] ?? '');
$to = (string) ($input['date_to'] ?? '');
$amountRaw = (string) ($input['amount'] ?? '');
$note = mb_substr(trim((string) ($input['remittance_note'] ?? '')), 0, 255);
$ref = mb_substr(trim((string) ($input['remittance_ref'] ?? '')), 0, 100);

if ($techUserId <= 0) {
    json_response(false, 'Please select a technician.');
}

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
    json_response(false, 'A valid date range is required.');
}

if ($from > $to) {
    json_response(false, 'The start date must not be after the end date.');
}

if ($amountRaw === '' || !preg_match('/^\d+(\.\d{1,2})?$/', $amountRaw)) {
    json_response(false, 'Please enter the amount actually turned over.');
}

$amount = (float) $amountRaw;

if ($amount <= 0) {
    json_response(false, 'Amount must be greater than zero.');
}

try {
    $result = payment_remit($techUserId, $from, $to, $amount, (int) auth_user_id(), $note, $ref);

    audit_log(
        'payments',
        'remit',
        'Acknowledged ' . $result['count'] . ' payment(s) totalling PHP '
            . number_format($result['total'], 2) . ' turned over as PHP '
            . number_format($result['handed_over'], 2)
            . ($result['matched'] ? '' : ' (amount mismatch recorded)')
            . ' for technician #' . $techUserId . ' [' . $from . ' - ' . $to . ']',
        null,
        audit_encode($result)
    );

    if ($result['count'] === 0) {
        json_response(false, 'No pending payments found for this technician and date range.');
    }

    $message = 'Acknowledged ' . $result['count'] . ' payment(s) totalling PHP '
        . number_format($result['total'], 2) . '.';

    if (!$result['matched']) {
        $message = 'Acknowledged with mismatch: system total is PHP '
            . number_format($result['total'], 2) . ' but PHP '
            . number_format($result['handed_over'], 2) . ' was turned over. '
            . 'The discrepancy was recorded.';
    }

    json_response(true, $message, $result);
} catch (Throwable $e) {
    json_response(false, 'Database error occurred.', [], 500);
}
