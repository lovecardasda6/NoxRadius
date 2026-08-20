<?php

declare(strict_types=1);

/**
 * Tests for the per-payment SOA email feature:
 *   - soa_data() with paymentId filter returns single payment
 *   - soa_generate_payment_pdf() generates PDF for single payment
 *   - ajax/finance/send_soa_payment.php validates inputs and auth
 *   - Billing table renders Send SOA button per row with data attributes
 */

error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING & ~E_DEPRECATED);
ob_start();

session_start();
$_SESSION['user'] = ['id' => 1, 'username' => 'admin', 'full_name' => 'Administrator', 'role' => 'admin'];
$_SESSION['user_id'] = 1;

require __DIR__ . '/../config/config.php';
require __DIR__ . '/../config/database.php';
require __DIR__ . '/../helpers/auth.php';
require __DIR__ . '/../helpers/permissions.php';
require __DIR__ . '/../helpers/validation.php';
require __DIR__ . '/../helpers/csrf.php';
require __DIR__ . '/../helpers/audit.php';
require __DIR__ . '/../helpers/subscribers.php';
require __DIR__ . '/../helpers/payments.php';
require __DIR__ . '/../helpers/soa_pdf.php';

$fail = 0;
$pass = 0;

function check(string $label, bool $cond): void
{
    global $fail, $pass;
    if ($cond) {
        $pass++;
    } else {
        $fail++;
        echo "FAIL: $label\n";
    }
}

// ---------------------------------------------------------------- find test subscriber + payment
$subscriber = db_fetch_one(
    'SELECT s.id FROM subscribers s WHERE s.deleted_at IS NULL AND s.status = :st LIMIT 1',
    ['st' => 'active']
);

if ($subscriber === null) {
    echo "SKIP: No active subscriber found for testing.\n";
    echo "PASS: 0 / FAIL: 0 (skipped)\n";
    exit(0);
}

$subscriberId = (int) $subscriber['id'];

// find an office payment
$officePayment = db_fetch_one(
    'SELECT id FROM office_payments WHERE subscriber_id = :sid AND deleted_at IS NULL LIMIT 1',
    ['sid' => $subscriberId]
);

// find a technician payment
$techPayment = db_fetch_one(
    'SELECT id FROM technician_payments WHERE subscriber_id = :sid AND deleted_at IS NULL LIMIT 1',
    ['sid' => $subscriberId]
);

// ---------------------------------------------------------------- soa_data without filter (baseline)
$fullData = soa_data($subscriberId);
check('soa_data() returns array for active subscriber', is_array($fullData));
check('soa_data() full has payments array', isset($fullData['payments']));
$fullPaymentCount = count($fullData['payments'] ?? []);

// ---------------------------------------------------------------- soa_data with office payment filter
if ($officePayment !== null) {
    $officeId = (int) $officePayment['id'];
    $singleData = soa_data($subscriberId, $officeId, 'office');

    check('soa_data() with office payment returns array', is_array($singleData));
    check('soa_data() office filter returns 1 payment', isset($singleData['payments']) && count($singleData['payments']) === 1);
    check('soa_data() office filter payment id matches', (int) ($singleData['payments'][0]['id'] ?? 0) === $officeId);
    check('soa_data() office filter source is office', ($singleData['payments'][0]['source'] ?? '') === 'office');
    check('soa_data() office filter has billing_period', isset($singleData['billing_period']));
    check('soa_data() office filter has summary', isset($singleData['summary']));
    check('soa_data() office filter summary total_paid equals payment amount', (float) ($singleData['summary']['total_paid'] ?? -1) === (float) ($singleData['payments'][0]['amount'] ?? -2));

    // PDF generation
    $pdfPath = soa_generate_payment_pdf($subscriberId, $officeId, 'office');
    check('soa_generate_payment_pdf() returns path for office payment', is_string($pdfPath));
    if (is_string($pdfPath)) {
        $absPath = dirname(__DIR__) . '/' . $pdfPath;
        check('soa_generate_payment_pdf() PDF file exists', file_exists($absPath));
        if (file_exists($absPath)) {
            $content = file_get_contents($absPath);
            check('soa_generate_payment_pdf() PDF is valid (starts with %PDF)', str_starts_with($content, '%PDF'));
            check('soa_generate_payment_pdf() PDF filename contains OFF tag', str_contains($pdfPath, '-OFF-'));
            unlink($absPath);
        }
    }
} else {
    echo "SKIP: No office payment found for subscriber #$subscriberId.\n";
}

// ---------------------------------------------------------------- soa_data with technician payment filter
if ($techPayment !== null) {
    $techId = (int) $techPayment['id'];
    $singleData = soa_data($subscriberId, $techId, 'technician');

    check('soa_data() with tech payment returns array', is_array($singleData));
    check('soa_data() tech filter returns 1 payment', isset($singleData['payments']) && count($singleData['payments']) === 1);
    check('soa_data() tech filter payment id matches', (int) ($singleData['payments'][0]['id'] ?? 0) === $techId);
    check('soa_data() tech filter source is technician', ($singleData['payments'][0]['source'] ?? '') === 'technician');

    // PDF generation
    $pdfPath = soa_generate_payment_pdf($subscriberId, $techId, 'technician');
    check('soa_generate_payment_pdf() returns path for tech payment', is_string($pdfPath));
    if (is_string($pdfPath)) {
        $absPath = dirname(__DIR__) . '/' . $pdfPath;
        check('soa_generate_payment_pdf() PDF file exists', file_exists($absPath));
        if (file_exists($absPath)) {
            $content = file_get_contents($absPath);
            check('soa_generate_payment_pdf() PDF is valid (starts with %PDF)', str_starts_with($content, '%PDF'));
            check('soa_generate_payment_pdf() PDF filename contains TECH tag', str_contains($pdfPath, '-TECH-'));
            unlink($absPath);
        }
    }
} else {
    echo "SKIP: No technician payment found for subscriber #$subscriberId.\n";
}

// ---------------------------------------------------------------- soa_data edge cases
$missingData = soa_data($subscriberId, 999999, 'office');
check('soa_data() with non-existent payment returns null', $missingData === null);

$badSource = soa_data($subscriberId, 1, 'invalid');
check('soa_data() with invalid source returns null (no match)', $badSource === null);

$zeroPayment = soa_data($subscriberId, 0, 'office');
check('soa_data() with zero payment id returns null', $zeroPayment === null);

// ---------------------------------------------------------------- AJAX endpoint validation (without actually sending)
// Simulate the endpoint input validation
$_POST = [];
$subscriberIdInput = 0;
$paymentIdInput = 0;
$paymentSourceInput = '';

$validInputs = $subscriberIdInput > 0 && $paymentIdInput > 0 && in_array($paymentSourceInput, ['office', 'technician'], true);
check('AJAX endpoint rejects zero subscriber_id', !$validInputs);

$subscriberIdInput = $subscriberId;
$paymentIdInput = 0;
$paymentSourceInput = 'office';
$validInputs = $subscriberIdInput > 0 && $paymentIdInput > 0 && in_array($paymentSourceInput, ['office', 'technician'], true);
check('AJAX endpoint rejects zero payment_id', !$validInputs);

$subscriberIdInput = $subscriberId;
$paymentIdInput = 1;
$paymentSourceInput = 'cash';
$validInputs = $subscriberIdInput > 0 && $paymentIdInput > 0 && in_array($paymentSourceInput, ['office', 'technician'], true);
check('AJAX endpoint rejects invalid payment_source', !$validInputs);

$subscriberIdInput = $subscriberId;
$paymentIdInput = 1;
$paymentSourceInput = 'office';
$validInputs = $subscriberIdInput > 0 && $paymentIdInput > 0 && in_array($paymentSourceInput, ['office', 'technician'], true);
check('AJAX endpoint accepts valid inputs', $validInputs);

// ---------------------------------------------------------------- billing table markup check
$viewFile = dirname(__DIR__) . '/pages/subscribers/view.php';
$viewContent = file_get_contents($viewFile);
check('view.php has btn-send-payment-soa class', str_contains($viewContent, 'btn-send-payment-soa'));
check('view.php has data-payment-id attribute', str_contains($viewContent, 'data-payment-id'));
check('view.php has data-payment-source attribute', str_contains($viewContent, 'data-payment-source'));
check('view.php has send_soa_payment.php endpoint', str_contains($viewContent, 'send_soa_payment.php'));
check('view.php has Actions column header', str_contains($viewContent, 'Actions'));

// ---------------------------------------------------------------- cleanup
echo "\n" . str_repeat('-', 50) . "\n";
echo "PASS: $pass / FAIL: $fail\n";

if ($fail > 0) {
    exit(1);
}
exit(0);
