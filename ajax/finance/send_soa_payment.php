<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/auth.php';
require_once __DIR__ . '/../../helpers/csrf.php';
require_once __DIR__ . '/../../helpers/validation.php';
require_once __DIR__ . '/../../helpers/company.php';
require_once __DIR__ . '/../../helpers/audit.php';
require_once __DIR__ . '/../../helpers/subscribers.php';
require_once __DIR__ . '/../../helpers/payments.php';
require_once __DIR__ . '/../../helpers/soa_pdf.php';

if (!auth_check()) {
    json_response(false, 'Session expired. Please log in again.', [], 401);
}
if (!auth_can('payments.reconcile')) {
    json_response(false, 'You do not have permission to send SOA.', [], 403);
}
csrf_require();

$input = trim_inputs($_POST);

$subscriberId = (int) ($input['subscriber_id'] ?? 0);
$paymentId = (int) ($input['payment_id'] ?? 0);
$paymentSource = trim((string) ($input['payment_source'] ?? ''));

if ($subscriberId <= 0) {
    json_response(false, 'Invalid subscriber ID.');
}
if ($paymentId <= 0) {
    json_response(false, 'Invalid payment ID.');
}
if (!in_array($paymentSource, ['office', 'technician'], true)) {
    json_response(false, 'Invalid payment source.');
}

try {
    $subscriber = db_fetch_one(
        'SELECT s.*, p.name AS plan_name, p.speed AS plan_speed, p.monthly_fee AS plan_fee
         FROM subscribers s
         LEFT JOIN internet_plans p ON p.id = s.plan_id AND p.deleted_at IS NULL
         WHERE s.id = :id AND s.deleted_at IS NULL',
        ['id' => $subscriberId]
    );

    if ($subscriber === null) {
        json_response(false, 'Subscriber not found.');
    }

    $email = trim((string) ($subscriber['email'] ?? ''));
    if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        json_response(false, 'No valid email address on file for this subscriber.');
    }

    $config = email_gateway_config();
    if (!$config || (int) $config['is_active'] !== 1) {
        json_response(false, 'Email gateway is not configured or inactive.');
    }

    $soaPath = soa_generate_payment_pdf($subscriberId, $paymentId, $paymentSource);
    if ($soaPath === null) {
        json_response(false, 'Failed to generate SOA PDF for this payment.');
    }

    $name = subscriber_full_name($subscriber);
    $accountId = subscriber_account_id($subscriberId);

    $subject = 'Statement of Account - ' . $accountId . ' (Payment #' . $paymentId . ')';
    $body = '<p>Dear ' . htmlspecialchars($name) . ',</p>'
        . '<p>Please find attached your Statement of Account (' . $accountId . ') for payment #' . $paymentId . '.</p>'
        . '<p>If you have any questions, feel free to contact us.</p>'
        . '<p>Thank you for your continued patronage.</p>';

    $emailResult = payment_send_email_receipt($subscriber, $subject, $body, [$soaPath]);

    audit_log(
        'finance',
        'process',
        'Sent SOA via email for payment #' . $paymentId . ' (' . $paymentSource . ') to ' . $name . ' (' . $email . ')',
        null,
        ['subscriber_id' => $subscriberId, 'account_id' => $accountId, 'email' => $email, 'payment_id' => $paymentId, 'payment_source' => $paymentSource]
    );

    json_response(true, 'SOA for payment #' . $paymentId . ' has been queued for delivery to ' . $email . '.');
} catch (Throwable $e) {
    error_log('send_soa_payment error: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    json_response(false, 'Database error occurred.', [], 500);
}
