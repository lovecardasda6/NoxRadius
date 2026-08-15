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

$subscriberId = (int) ($input['subscriber_id'] ?? 0);
$amountRaw = (string) ($input['amount'] ?? '');
$mode = strtolower((string) ($input['payment_mode'] ?? ''));
$reference = mb_substr(trim((string) ($input['payment_reference'] ?? '')), 0, 100);
$provider = mb_substr(trim((string) ($input['provider_name'] ?? '')), 0, 100);
$cardHolder = mb_substr(trim((string) ($input['card_holder'] ?? '')), 0, 100);
$note = mb_substr(trim((string) ($input['notes'] ?? '')), 0, 255);

if ($subscriberId <= 0) {
    json_response(false, 'Please search and select a subscriber.');
}

$subscriber = db_fetch_one(
    'SELECT s.id, s.first_name, s.plan_id, s.branch_id, s.phone,
            s.mobile_number, s.secondary_mobile_number,
            s.expiration_date, s.status,
            p.name AS plan_name,
            p.category AS plan_category, p.duration_days AS plan_duration_days
     FROM subscribers s
     LEFT JOIN internet_plans p ON p.id = s.plan_id AND p.deleted_at IS NULL
     WHERE s.id = :id AND s.deleted_at IS NULL',
    ['id' => $subscriberId]
);

if ($subscriber === null) {
    json_response(false, 'Subscriber not found or is no longer active.');
}

if (!in_array($mode, ['cash', 'ecash', 'card', 'other'], true)) {
    json_response(false, 'Please choose a valid payment mode.');
}

if ($amountRaw === '' || !preg_match('/^\d+(\.\d{1,2})?$/', $amountRaw)) {
    json_response(false, 'A valid amount is required.');
}

$amount = (float) $amountRaw;

if ($amount <= 0) {
    json_response(false, 'Amount must be greater than zero.');
}

if ($amount > 9999999.99) {
    json_response(false, 'Amount is too large.');
}

if (in_array($mode, ['ecash', 'card'], true) && $reference === '') {
    json_response(false, 'Payment reference is required for this mode.');
}

if ($mode === 'card' && $cardHolder === '') {
    json_response(false, 'Please enter the cardholder name.');
}

$receivedBy = (int) auth_user_id();

try {
    $paymentId = db_insert('office_payments', [
        'subscriber_id' => $subscriberId,
        'plan_id' => $subscriber['plan_id'] !== null ? (int) $subscriber['plan_id'] : null,
        'amount' => $amount,
        'payment_mode' => $mode,
        'payment_reference' => $reference !== '' ? $reference : null,
        'provider_name' => $provider !== '' ? $provider : null,
        'card_holder' => $cardHolder !== '' ? $cardHolder : null,
        'notes' => $note !== '' ? $note : null,
        'received_by' => $receivedBy,
        'branch_id' => $subscriber['branch_id'] !== null ? (int) $subscriber['branch_id'] : null,
        'status' => 'confirmed',
        'created_by' => $receivedBy,
    ]);

    // Prepaid plans: this payment buys a fixed number of service days, so
    // move the subscriber's expiration forward (and reactivate if expired).
    $extension = prepaid_apply_extension($subscriber, $receivedBy);

    $accountId = subscriber_account_id($subscriberId);
    $message = payment_receipt_message(
        (string) $subscriber['first_name'],
        $accountId,
        (string) ($subscriber['plan_name'] ?? ''),
        $amount
    );
    $phones = payment_recipient_phones($subscriber);
    $sms = payment_send_receipts($phones, $message, $receivedBy);

    audit_log(
        'payments',
        'add',
        'Recorded office payment of PHP ' . number_format($amount, 2)
            . ' (' . strtoupper($mode) . ') from ' . $accountId
            . ' (subscriber #' . $subscriberId . ')'
            . ($extension !== null
                ? '; prepaid +' . $extension['days'] . ' day(s), expires ' . $extension['to']
                : ''),
        null,
        audit_encode([
            'payment_id' => $paymentId,
            'subscriber_id' => $subscriberId,
            'amount' => $amount,
            'payment_mode' => $mode,
            'payment_reference' => $reference,
            'provider_name' => $provider,
            'card_holder' => $cardHolder,
            'received_by' => $receivedBy,
            'prepaid_extension' => $extension,
            'sms_sent' => $sms['sent'],
            'sms_failed' => $sms['failed'],
        ])
    );

    $message = 'Office payment recorded. ';
    if ($extension !== null) {
        $message .= 'Prepaid: +' . $extension['days'] . ' day(s), expires ' . $extension['to'] . '. ';
    }
    if ($sms['skipped']) {
        $message .= 'No registered contact number for SMS.';
    } elseif ($sms['failed'] > 0) {
        $message .= 'Receipt SMS: ' . $sms['sent'] . ' sent, ' . $sms['failed'] . ' failed.';
    } else {
        $message .= 'Receipt SMS sent to ' . $sms['sent'] . ' number(s).';
    }

    json_response(true, $message, [
        'payment_id' => $paymentId,
        'amount' => $amount,
        'payment_mode' => $mode,
        'prepaid_extension' => $extension,
        'sms' => $sms,
    ]);
} catch (Throwable $e) {
    json_response(false, 'Database error occurred.', [], 500);
}
