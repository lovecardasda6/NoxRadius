<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/auth.php';
require_once __DIR__ . '/../../helpers/company.php';
require_once __DIR__ . '/../../helpers/soa_pdf.php';

auth_require_permission('payments.reconcile');

$subscriberId = (int) ($_GET['subscriber_id'] ?? 0);

if ($subscriberId <= 0) {
    http_response_code(400);
    exit('Invalid subscriber.');
}

$data = soa_data($subscriberId);

if ($data === null) {
    http_response_code(404);
    exit('Subscriber not found.');
}

$sub = $data['subscriber'];
$displayName = trim((string) $sub['first_name'] . ' ' . (string) $sub['last_name']
    . ((string) ($sub['suffix'] ?? '') !== '' ? ' ' . $sub['suffix'] : ''));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Statement of Account - <?= htmlspecialchars(company_name()) ?></title>
    <style>
        body { font-family: 'Segoe UI', Helvetica, Arial, sans-serif; background: #f8fafc; color: #1e293b; margin: 0; padding: 0; }
        .soa-toolbar { max-width: 800px; margin: 0 auto; padding: 12px 16px; }
        @media print {
            .soa-toolbar { display: none !important; }
            body { background: #fff; }
        }
    </style>
</head>
<body>
    <div class="soa-toolbar">
        <div style="display:flex;justify-content:space-between;align-items:center;">
            <span style="color:#6b7280;font-size:13px;">Statement of Account for <?= htmlspecialchars($displayName) ?></span>
            <div style="display:flex;gap:8px;">
                <button type="button" onclick="window.print();" style="padding:4px 12px;border:1px solid #d1d5db;background:#fff;border-radius:4px;font-size:13px;cursor:pointer;">Print</button>
                <button type="button" onclick="window.close();" style="padding:4px 12px;border:1px solid #d1d5db;background:#fff;border-radius:4px;font-size:13px;cursor:pointer;">Close</button>
            </div>
        </div>
    </div>
    <?= soa_render_html($data) ?>
</body>
</html>
