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
require_once __DIR__ . '/../../helpers/soa_pdf.php';

if (!auth_check()) {
    json_response(false, 'Session expired. Please log in again.', [], 401);
}
if (!auth_can('payments.reconcile')) {
    json_response(false, 'You do not have permission to record payments.', [], 403);
}
csrf_require();

$input = trim_inputs($_POST);

$subscriberId = (int) ($input['subscriber_id'] ?? 0);
$amountRaw = (string) ($input['amount'] ?? '');
$mode = strtolower((string) ($input['payment_mode'] ?? ''));
$reference = mb_substr(trim((string) ($input['payment_reference'] ?? '')), 0, 100);
$provider = mb_substr(trim((string) ($input['provider_name'] ?? '')), 0, 100);
$cardHolder = mb_substr(trim((string) ($input['card_holder'] ?? '')), 0, 100);
$note = mb_substr(trim((string) ($input['notes'] ?? '')), 0, 255);
$useOr = (int) ($input['use_or'] ?? 0) === 1;

if ($subscriberId <= 0) {
    json_response(false, 'Please search and select a subscriber.');
}

$subscriber = db_fetch_one(
    'SELECT s.id, s.first_name, s.plan_id, s.branch_id, s.phone,
            s.mobile_number, s.secondary_mobile_number, s.email,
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
    $orNumber = null;
    if ($useOr) {
        $orCfg = company_config();
        $orPrefix = trim((string) ($orCfg['or_prefix'] ?? 'OR'));
        $orFrom   = (int) ($orCfg['or_from'] ?? 1);
        $orTo     = (int) ($orCfg['or_to'] ?? 9999);
        $orNumber = or_generate($orPrefix, $orFrom, $orTo);
    }

    $paymentId = db_insert('transactions', [
        'subscriber_id' => $subscriberId,
        'plan_id' => $subscriber['plan_id'] !== null ? (int) $subscriber['plan_id'] : null,
        'amount' => $amount,
        'payment_mode' => $mode,
        'notes' => $note !== '' ? $note : null,
        'collector_id' => $receivedBy,
        'status' => 'paid',
        'source' => 'office',
        'is_remitted' => 0,
        'or_number' => $orNumber,
    ]);

    if ($mode !== 'cash') {
        db_insert('transaction_mode_information', [
            'transaction_id' => $paymentId,
            'payment_reference' => $reference !== '' ? $reference : null,
            'provider' => $provider !== '' ? $provider : null,
            'cardholder_name' => $cardHolder !== '' ? $cardHolder : null,
        ]);
    }

    // Prepaid plans: this payment buys a fixed number of service days, so
    // move the subscriber's expiration forward (and reactivate if expired).
    $extension = prepaid_apply_extension($subscriber, $receivedBy);

    // Postpaid plans: extend the billing period by 1 calendar month.
    $postpaidExtension = postpaid_apply_extension($subscriber, $receivedBy);

    $accountId = subscriber_account_id($subscriberId);
    $planName = (string) ($subscriber['plan_name'] ?? '');
    $firstName = (string) $subscriber['first_name'];

    // SMS receipt — use postpaid-aware message when applicable.
    $expiresAt = $postpaidExtension !== null ? $postpaidExtension['to'] : ($extension !== null ? $extension['to'] : '');
    if ($postpaidExtension !== null) {
        $smsMessage = payment_postpaid_receipt_message($firstName, $accountId, $planName, $amount, $expiresAt);
    } elseif ($extension !== null) {
        $smsMessage = payment_receipt_message($firstName, $accountId, $planName, $amount);
    } else {
        $smsMessage = payment_receipt_message($firstName, $accountId, $planName, $amount);
    }
    $phones = payment_recipient_phones($subscriber);
    $sms = payment_send_receipts($phones, $smsMessage, $receivedBy);

    // Email receipt.
    $emailParts = $postpaidExtension !== null
        ? payment_postpaid_email_parts($firstName, $accountId, $planName, $amount, $expiresAt)
        : payment_prepaid_email_parts($firstName, $accountId, $planName, $amount, $expiresAt);
    $soaPath = soa_generate_pdf($subscriberId);
    $emailAttachments = $soaPath !== null ? [$soaPath] : [];
    $email = payment_send_email_receipt($subscriber, $emailParts['subject'], $emailParts['body'], $emailAttachments);

    audit_log(
        'payments',
        'add',
        'Recorded payment of PHP ' . number_format($amount, 2)
            . ' (' . strtoupper($mode) . ') from ' . $accountId
            . ' (subscriber #' . $subscriberId . ')'
            . ($extension !== null
                ? '; prepaid +' . $extension['days'] . ' day(s), expires ' . $extension['to']
                : '')
            . ($postpaidExtension !== null
                ? '; postpaid renewed until ' . $postpaidExtension['to']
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
            'postpaid_extension' => $postpaidExtension,
            'sms_sent' => $sms['sent'],
            'sms_failed' => $sms['failed'],
            'email_attempted' => $email['attempted'],
            'email_success' => $email['success'],
        ])
    );

    $message = 'Payment recorded. ';
    if ($extension !== null) {
        $message .= 'Prepaid: +' . $extension['days'] . ' day(s), expires ' . $extension['to'] . '. ';
    }
    if ($postpaidExtension !== null) {
        $message .= 'Next due date: ' . date('M j, Y', strtotime($postpaidExtension['to'])) . '. ';
    }
    if ($sms['skipped']) {
        $message .= 'No registered contact number for SMS.';
    } elseif ($sms['queued'] > 0) {
        $message .= 'Receipt SMS queued for ' . $sms['queued'] . ' number(s).';
    } elseif ($sms['failed'] > 0) {
        $message .= 'Receipt SMS: ' . $sms['failed'] . ' failed to queue.';
    }
    if ($email['skipped']) {
        $message .= ' No email (' . $email['error'] . ').';
    } elseif (!empty($email['queued'])) {
        $message .= ' Email receipt queued.';
    } elseif ($email['attempted'] && !$email['success']) {
        $message .= ' Email receipt failed to queue.';
    }

    json_response(true, $message, [
        'payment_id' => $paymentId,
        'amount' => $amount,
        'payment_mode' => $mode,
        'prepaid_extension' => $extension,
        'postpaid_extension' => $postpaidExtension,
        'sms' => $sms,
        'email' => $email,
    ]);
} catch (Throwable $e) {
    error_log('office_payment_save error: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    json_response(false, 'Database error occurred.', [], 500);
}
