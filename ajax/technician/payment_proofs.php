<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/csrf.php';
require_once __DIR__ . '/../../helpers/validation.php';
require_once __DIR__ . '/../../helpers/technician.php';
require_once __DIR__ . '/../../helpers/payments.php';

tech_require();
tech_require_permission('payments.collect');
csrf_require();

$paymentId = (int) ($_GET['payment_id'] ?? 0);

if ($paymentId <= 0) {
    json_response(false, 'Invalid payment.');
}

$payment = db_fetch_one(
    'SELECT id, subscriber_id, collected_by, signature_data
     FROM technician_payments
     WHERE id = :id AND deleted_at IS NULL',
    ['id' => $paymentId]
);

if ($payment === null || (int) $payment['collected_by'] !== (int) tech_user_id()) {
    json_response(false, 'Payment not found.');
}

json_response(true, '', [
    'signature' => (string) $payment['signature_data'],
    'proofs' => payment_proofs_for($paymentId),
]);
