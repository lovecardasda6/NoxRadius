<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/auth.php';
require_once __DIR__ . '/../../helpers/csrf.php';
require_once __DIR__ . '/../../helpers/validation.php';
require_once __DIR__ . '/../../helpers/technician.php';
require_once __DIR__ . '/../../helpers/teams.php';
require_once __DIR__ . '/../../helpers/audit.php';
require_once __DIR__ . '/../../helpers/payments.php';

tech_require();
tech_require_permission('payments.collect');
csrf_require();

$input = trim_inputs($_POST);
$techUserId = tech_user_id();

$subscriberId = (int) ($input['subscriber_id'] ?? 0);
$amountRaw = (string) ($input['amount'] ?? '');
$signature = trim((string) ($input['signature_data'] ?? ''));
$notes = mb_substr(trim((string) ($input['notes'] ?? '')), 0, 255);
$proofs = $input['proof_images'] ?? [];
$proofs = is_array($proofs) ? array_values($proofs) : [];

if ($subscriberId <= 0) {
    json_response(false, 'Please search and select a subscriber.');
}

$subscriber = db_fetch_one(
    'SELECT s.id, s.first_name, s.plan_id, s.branch_id, s.phone,
            s.mobile_number, s.secondary_mobile_number,
            s.expiration_date, s.status,
            p.name AS plan_name, p.monthly_fee AS plan_fee,
            p.category AS plan_category, p.duration_days AS plan_duration_days
     FROM subscribers s
     LEFT JOIN internet_plans p ON p.id = s.plan_id AND p.deleted_at IS NULL
     WHERE s.id = :id AND s.deleted_at IS NULL',
    ['id' => $subscriberId]
);

if ($subscriber === null) {
    json_response(false, 'Subscriber not found or is no longer active.');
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

$dataUrlPattern = '/^data:image\/(png|jpeg|jpg|webp|gif);base64,[a-z0-9+\/=\s]+$/i';

if ($signature === '' || preg_match($dataUrlPattern, $signature) !== 1) {
    json_response(false, 'Client signature is required. Have the client sign the pad.');
}

if (strlen($signature) > 2 * 1024 * 1024) {
    json_response(false, 'Signature image is too large.');
}

if (count($proofs) > 5) {
    json_response(false, 'A maximum of 5 proof images is allowed.');
}

foreach ($proofs as $proof) {
    if (!is_string($proof) || $proof === '' || preg_match($dataUrlPattern, $proof) !== 1) {
        json_response(false, 'One of the proof images is invalid.');
    }
    if (strlen($proof) > 6 * 1024 * 1024) {
        json_response(false, 'One of the proof images is too large (max ~6 MB).');
    }
}

$now = date('Y-m-d H:i:s');

// Tag the payment with the day's team composition (leader + members) recorded
// by this field leader, so the record keeps a snapshot of who collected it.
$teamLeaderId = null;
$teamMemberIds = [];
foreach (technicians_for_date((int) $techUserId, date('Y-m-d')) as $row) {
    if ($row['team_role'] === 'leader') {
        $teamLeaderId = (int) $row['employee_id'];
    } else {
        $teamMemberIds[] = (int) $row['employee_id'];
    }
}
$teamMemberIds = array_values(array_unique($teamMemberIds));

try {
    $paymentId = db_insert('technician_payments', [
        'subscriber_id' => $subscriberId,
        'plan_id' => $subscriber['plan_id'],
        'amount' => $amount,
        'payment_date' => $now,
        'collected_by' => $techUserId,
        'branch_id' => $subscriber['branch_id'] !== null ? (int) $subscriber['branch_id'] : null,
        'signature_data' => $signature,
        'team_leader_id' => $teamLeaderId,
        'team_member_ids' => $teamMemberIds !== [] ? json_encode($teamMemberIds) : null,
        'notes' => $notes !== '' ? $notes : null,
        'status' => 'collected',
        'created_by' => $techUserId,
    ]);

    foreach ($proofs as $proof) {
        db_insert('technician_payment_proofs', [
            'payment_id' => $paymentId,
            'image_data' => $proof,
            'created_by' => $techUserId,
        ]);
    }

    // Prepaid plans: this payment buys a fixed number of service days, so
    // move the subscriber's expiration forward (and reactivate if expired).
    $extension = prepaid_apply_extension($subscriber, $techUserId);

    $accountId = subscriber_account_id($subscriberId);
    $message = payment_receipt_message(
        (string) $subscriber['first_name'],
        $accountId,
        (string) ($subscriber['plan_name'] ?? ''),
        $amount
    );
    $phones = payment_recipient_phones($subscriber);
    $sms = payment_send_receipts($phones, $message, $techUserId);

    audit_log(
        'payments',
        'add',
        'Collected payment of PHP ' . number_format($amount, 2)
            . ' from ' . $accountId . ' (subscriber #' . $subscriberId . ')'
            . ($extension !== null
                ? '; prepaid +' . $extension['days'] . ' day(s), expires ' . $extension['to']
                : ''),
        null,
        audit_encode([
            'payment_id' => $paymentId,
            'subscriber_id' => $subscriberId,
            'amount' => $amount,
            'collected_by' => $techUserId,
            'team_leader_id' => $teamLeaderId,
            'team_member_ids' => $teamMemberIds,
            'prepaid_extension' => $extension,
            'sms_sent' => $sms['sent'],
            'sms_failed' => $sms['failed'],
        ])
    );

    $message = 'Payment recorded. ';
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
        'prepaid_extension' => $extension,
        'sms' => $sms,
    ]);
} catch (Throwable $e) {
    json_response(false, 'Database error occurred.', [], 500);
}
