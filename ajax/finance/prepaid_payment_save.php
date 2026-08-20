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
$planId = (int) ($input['plan_id'] ?? 0);
$amountRaw = (string) ($input['amount'] ?? '');
$mode = strtolower((string) ($input['payment_mode'] ?? ''));
$expirationRaw = (string) ($input['expiration_date'] ?? '');
$reference = mb_substr(trim((string) ($input['payment_reference'] ?? '')), 0, 100);
$provider = mb_substr(trim((string) ($input['provider_name'] ?? '')), 0, 100);
$cardHolder = mb_substr(trim((string) ($input['card_holder'] ?? '')), 0, 100);
$note = mb_substr(trim((string) ($input['notes'] ?? '')), 0, 255);
$useOr = (int) ($input['use_or'] ?? 0) === 1;

if ($subscriberId <= 0) {
    json_response(false, 'Please search and select a subscriber.');
}

if ($planId <= 0) {
    json_response(false, 'Please choose an internet plan.');
}

$subscriber = db_fetch_one(
    'SELECT s.id, s.first_name, s.plan_id, s.branch_id, s.phone,
            s.mobile_number, s.secondary_mobile_number, s.email,
            s.expiration_date, s.status, s.auth_type, s.mac_address,
            p.name AS plan_name
     FROM subscribers s
     LEFT JOIN internet_plans p ON p.id = s.plan_id AND p.deleted_at IS NULL
     WHERE s.id = :id AND s.deleted_at IS NULL',
    ['id' => $subscriberId]
);

if ($subscriber === null) {
    json_response(false, 'Subscriber not found or is no longer active.');
}

$plan = db_fetch_one(
    'SELECT * FROM internet_plans WHERE id = :id AND deleted_at IS NULL',
    ['id' => $planId]
);

if ($plan === null) {
    json_response(false, 'Internet plan not found.');
}

if (($plan['category'] ?? '') !== 'Prepaid' || (int) ($plan['duration_days'] ?? 0) < 1) {
    json_response(false, 'The selected plan is not a prepaid plan with a fixed duration.');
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

$expiration = prepaid_normalize_expiration($expirationRaw);
if ($expiration === null) {
    json_response(false, 'Please enter a valid expiration date.');
}

$expirationDay = substr($expiration, 0, 10);
if ($expirationDay < date('Y-m-d')) {
    json_response(false, 'Expiration date cannot be in the past.');
}

if (in_array($mode, ['ecash', 'card'], true) && $reference === '') {
    json_response(false, 'Payment reference is required for this mode.');
}

if ($mode === 'card' && $cardHolder === '') {
    json_response(false, 'Please enter the cardholder name.');
}

$receivedBy = (int) auth_user_id();

try {
    $days = max(1, (int) $plan['duration_days']);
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
        'plan_id' => $planId,
        'amount' => $amount,
        'payment_mode' => $mode,
        'notes' => $note !== '' ? $note : ('Prepaid ' . $plan['name'] . ' (+' . $days . ' day(s)), expires ' . $expiration),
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

    // Switch the subscriber to the selected prepaid plan, move the expiration
    // forward, reactivate, and re-sync FreeRADIUS so the plan's radcheck /
    // radreply attributes plus the Expiration check land on the PPPoE / IPoE
    // username.
    $extension = prepaid_apply_plan_extension($subscriber, $plan, $expiration, $receivedBy);

    $accountId = subscriber_account_id($subscriberId);
    $planName = (string) ($plan['name'] ?? '');
    $firstName = (string) $subscriber['first_name'];

    $message = payment_prepaid_receipt_message($firstName, $accountId, $planName, $amount, $expiration);
    $phones = payment_recipient_phones($subscriber);
    $sms = payment_send_receipts($phones, $message, $receivedBy);

    $emailParts = payment_prepaid_email_parts($firstName, $accountId, $planName, $amount, $expiration);
    $soaPath = soa_generate_pdf($subscriberId);
    $emailAttachments = $soaPath !== null ? [$soaPath] : [];
    $email = payment_send_email_receipt($subscriber, $emailParts['subject'], $emailParts['body'], $emailAttachments);

    audit_log(
        'payments',
        'add',
        'Recorded prepaid payment of PHP ' . number_format($amount, 2)
            . ' (' . strtoupper($mode) . ') from ' . $accountId
            . ' (subscriber #' . $subscriberId . ')'
            . '; prepaid ' . $days . ' day(s) on ' . $planName . ', expires ' . $expiration,
        null,
        audit_encode([
            'payment_id' => $paymentId,
            'subscriber_id' => $subscriberId,
            'plan_id' => $planId,
            'amount' => $amount,
            'payment_mode' => $mode,
            'payment_reference' => $reference,
            'provider_name' => $provider,
            'card_holder' => $cardHolder,
            'received_by' => $receivedBy,
            'prepaid_days' => $days,
            'expiration_date' => $expiration,
            'sms_sent' => $sms['sent'],
            'sms_failed' => $sms['failed'],
            'email_attempted' => $email['attempted'],
            'email_success' => $email['success'],
        ])
    );

    $message = 'Prepaid payment recorded. ' . $days . ' day(s) added, expires ' . $expiration . '. ';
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
        'plan_id' => $planId,
        'prepaid_extension' => $extension,
        'expiration_date' => $expiration,
        'sms' => $sms,
        'email' => $email,
    ]);
} catch (Throwable $e) {
    error_log('prepaid_payment_save error: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    json_response(false, 'Database error occurred.', [], 500);
}
