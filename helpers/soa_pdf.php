<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/db_helper.php';
require_once __DIR__ . '/company.php';
require_once __DIR__ . '/payments.php';

if (!function_exists('soa_render_html')) {
    /**
     * Render the SOA as a self-contained HTML string (inline CSS, no external
     * resources) suitable for both Dompdf and in-browser display.
     */
    function soa_render_html(array $data): string
    {
        $sub     = $data['subscriber'];
        $plan    = $data['plan'];
        $period  = $data['billing_period'];
        $payments = $data['payments'];
        $summary = $data['summary'];

        $accountId = $sub['account_id'] ?? '';
        $displayName = trim(
            (string) ($sub['first_name'] ?? '')
            . ' ' . (string) ($sub['last_name'] ?? '')
            . ((string) ($sub['suffix'] ?? '') !== '' ? ' ' . $sub['suffix'] : '')
        );
        $fullAddress = trim(implode(', ', array_filter([
            (string) ($sub['house_no'] ?? ''),
            (string) ($sub['street'] ?? ''),
            (string) ($sub['subdivision'] ?? ''),
            (string) ($sub['barangay'] ?? ''),
            (string) ($sub['city'] ?? ''),
            (string) ($sub['province'] ?? ''),
        ])));
        $contactPhone = (string) ($sub['mobile_number'] ?? $sub['phone'] ?? '');
        $expirationDate = (string) ($sub['expiration_date'] ?? '');
        $balanceDue = $summary['balance'];
        $isPaid = $balanceDue <= 0;
        $company = company_config();

        $paymentRows = '';
        foreach ($payments as $idx => $p) {
            $statusBadge = ($p['status'] === 'confirmed' || $p['status'] === 'remitted')
                ? '<span style="background:#dcfce7;color:#166534;padding:2px 8px;border-radius:10px;font-size:11px;font-weight:700;">Paid</span>'
                : '<span style="background:#fef3c7;color:#92400e;padding:2px 8px;border-radius:10px;font-size:11px;font-weight:700;">Pending</span>';
            $ref = $p['payment_reference'] !== '' ? htmlspecialchars($p['payment_reference']) : '—';
            $orNum = (string) ($p['or_number'] ?? '');
            $orDisplay = $orNum !== '' ? htmlspecialchars($orNum) : '—';
            $paymentRows .= '<tr>'
                . '<td style="padding:6px 8px;border-bottom:1px solid #e2e8f0;font-size:12px;">' . ($idx + 1) . '</td>'
                . '<td style="padding:6px 8px;border-bottom:1px solid #e2e8f0;font-size:12px;">' . date('M j, Y g:i A', strtotime($p['payment_date'])) . '</td>'
                . '<td style="padding:6px 8px;border-bottom:1px solid #e2e8f0;font-size:12px;font-weight:600;">PHP ' . number_format($p['amount'], 2) . '</td>'
                . '<td style="padding:6px 8px;border-bottom:1px solid #e2e8f0;font-size:12px;"><code style="background:#f1f5f9;padding:1px 4px;font-size:11px;">' . $orDisplay . '</code></td>'
                . '<td style="padding:6px 8px;border-bottom:1px solid #e2e8f0;font-size:12px;text-transform:capitalize;">' . htmlspecialchars(str_replace('ecash', 'E-Cash', $p['payment_mode'])) . '</td>'
                . '<td style="padding:6px 8px;border-bottom:1px solid #e2e8f0;font-size:12px;"><code style="background:#f1f5f9;padding:1px 4px;font-size:11px;">' . $ref . '</code></td>'
                . '<td style="padding:6px 8px;border-bottom:1px solid #e2e8f0;font-size:12px;">' . htmlspecialchars($p['source_label']) . '</td>'
                . '<td style="padding:6px 8px;border-bottom:1px solid #e2e8f0;font-size:12px;">' . $statusBadge . '</td>'
                . '</tr>';
        }

        $planName = $plan !== null ? htmlspecialchars($plan['name']) : 'No plan';
        $planSpeed = ($plan !== null && ($plan['speed'] ?? '') !== '') ? htmlspecialchars($plan['speed']) : '';
        $planCategory = $plan !== null ? htmlspecialchars($plan['category'] ?? '—') : '—';
        $monthlyFee = number_format($summary['monthly_fee'], 2);
        $periodStart = date('M j, Y', strtotime($period['start']));
        $periodEnd = date('M j, Y', strtotime($period['end']));
        $dueDate = $expirationDate !== '' ? date('M j, Y', strtotime($expirationDate)) : '—';
        $totalPaid = number_format($summary['total_paid'], 2);
        $balanceDisplay = number_format($balanceDue, 2);
        $balanceColor = $balanceDue > 0 ? '#dc2626' : '#16a34a';
        $dueDateStyle = $balanceDue > 0 ? 'color:#dc2626;font-weight:700;' : 'font-weight:700;';
        $companyName = htmlspecialchars($company['company_name'] ?? 'NoxRadius');
        $tagline = htmlspecialchars($company['tagline'] ?? 'Internet Service Provider');

        return '<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<style>
    * { margin: 0; padding: 0; box-sizing: border-box; }
    body { font-family: Helvetica, Arial, sans-serif; color: #1e293b; font-size: 13px; line-height: 1.5; }
    table { border-collapse: collapse; width: 100%; }
</style>
</head>
<body>
<div style="max-width:800px;margin:0 auto;padding:24px;">

    <!-- Header -->
    <div style="border-bottom:3px solid #2563eb;padding-bottom:12px;margin-bottom:20px;display:flex;justify-content:space-between;">
        <div>
            <div style="font-size:22px;font-weight:800;color:#2563eb;">' . $companyName . '</div>
            <div style="font-size:14px;font-weight:600;color:#475569;">Statement of Account</div>
        </div>
        <div style="text-align:right;">
            <div style="font-size:11px;color:#6b7280;">Account ID</div>
            <div style="font-size:18px;font-weight:700;">' . htmlspecialchars($accountId) . '</div>
            <div style="font-size:11px;color:#6b7280;margin-top:4px;">Generated: ' . date('M j, Y g:i A') . '</div>
        </div>
    </div>

    <!-- Subscriber Info + Status -->
    <table style="margin-bottom:16px;">
        <tr>
            <td style="width:70%;vertical-align:top;padding-right:12px;">
                <div style="border:1px solid #e2e8f0;border-radius:8px;padding:12px 16px;height:100%;">
                    <div style="font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:0.05em;color:#6b7280;margin-bottom:8px;">Subscriber Information</div>
                    <table style="width:100%;">
                        <tr>
                            <td style="width:50%;padding-right:8px;">
                                <div style="font-size:11px;color:#6b7280;">Name</div>
                                <div style="font-weight:600;">' . $displayName . '</div>
                            </td>
                            <td style="width:50%;">
                                <div style="font-size:11px;color:#6b7280;">Contact</div>
                                <div style="font-weight:600;">' . ($contactPhone !== '' ? htmlspecialchars($contactPhone) : '—') . '</div>
                            </td>
                        </tr>' . ($fullAddress !== '' ? '<tr><td colspan="2" style="padding-top:8px;"><div style="font-size:11px;color:#6b7280;">Address</div><div style="font-weight:600;">' . htmlspecialchars($fullAddress) . '</div></td></tr>' : '') . '
                    </table>
                </div>
            </td>
            <td style="width:30%;vertical-align:top;">
                <div style="border:1px solid #e2e8f0;border-radius:8px;padding:12px 16px;height:100%;">
                    <div style="font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:0.05em;color:#6b7280;margin-bottom:8px;">Account Status</div>
                    <div style="margin-bottom:8px;">
                        <span style="background:' . ($isPaid ? '#dcfce7' : '#fef2f2') . ';color:' . ($isPaid ? '#166534' : '#991b1b') . ';padding:4px 12px;border-radius:10px;font-weight:700;font-size:13px;">' . ($isPaid ? 'PAID' : 'UNPAID') . '</span>
                    </div>
                    <div style="font-size:11px;color:#6b7280;">Status</div>
                    <div style="font-weight:600;text-transform:capitalize;">' . htmlspecialchars((string) ($sub['status'] ?? '—')) . '</div>
                </div>
            </td>
        </tr>
    </table>

    <!-- Plan & Billing -->
    <div style="border:1px solid #e2e8f0;border-radius:8px;padding:12px 16px;margin-bottom:16px;">
        <div style="font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:0.05em;color:#6b7280;margin-bottom:8px;">Plan &amp; Billing Details</div>
        <table style="width:100%;">
            <tr>
                <td style="padding:2px 8px 2px 0;"><div style="font-size:11px;color:#6b7280;">Plan</div><div style="font-weight:600;">' . $planName . '</div></td>
                <td style="padding:2px 8px 2px 0;"><div style="font-size:11px;color:#6b7280;">Speed</div><div style="font-weight:600;">' . $planSpeed . '</div></td>
                <td style="padding:2px 8px 2px 0;"><div style="font-size:11px;color:#6b7280;">Monthly Fee</div><div style="font-weight:600;">PHP ' . $monthlyFee . '</div></td>
                <td style="padding:2px 0;"><div style="font-size:11px;color:#6b7280;">Category</div><div style="font-weight:600;">' . $planCategory . '</div></td>
            </tr>
            <tr>
                <td colspan="2" style="padding:6px 8px 2px 0;"><div style="font-size:11px;color:#6b7280;">Billing Period</div><div style="font-weight:600;">' . $periodStart . ' &mdash; ' . $periodEnd . '</div></td>
                <td colspan="2" style="padding:6px 0 2px 0;"><div style="font-size:11px;color:#6b7280;">Due Date</div><div style="' . $dueDateStyle . '">' . $dueDate . '</div></td>
            </tr>
        </table>
    </div>

    <!-- Payment History -->
    <div style="border:1px solid #e2e8f0;border-radius:8px;padding:12px 16px;margin-bottom:16px;">
        <div style="font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:0.05em;color:#6b7280;margin-bottom:8px;">Payment History</div>
        ' . (empty($payments)
            ? '<div style="text-align:center;color:#6b7280;padding:12px 0;">No payments recorded for this billing period.</div>'
            : '<table style="width:100%;border-collapse:collapse;">
                <thead>
                    <tr>
                        <th style="text-align:left;padding:6px 8px;border-bottom:2px solid #e2e8f0;font-size:10px;text-transform:uppercase;letter-spacing:0.05em;color:#6b7280;">#</th>
                        <th style="text-align:left;padding:6px 8px;border-bottom:2px solid #e2e8f0;font-size:10px;text-transform:uppercase;letter-spacing:0.05em;color:#6b7280;">Date</th>
                        <th style="text-align:left;padding:6px 8px;border-bottom:2px solid #e2e8f0;font-size:10px;text-transform:uppercase;letter-spacing:0.05em;color:#6b7280;">Amount</th>
                        <th style="text-align:left;padding:6px 8px;border-bottom:2px solid #e2e8f0;font-size:10px;text-transform:uppercase;letter-spacing:0.05em;color:#6b7280;">OR #</th>
                        <th style="text-align:left;padding:6px 8px;border-bottom:2px solid #e2e8f0;font-size:10px;text-transform:uppercase;letter-spacing:0.05em;color:#6b7280;">Mode</th>
                        <th style="text-align:left;padding:6px 8px;border-bottom:2px solid #e2e8f0;font-size:10px;text-transform:uppercase;letter-spacing:0.05em;color:#6b7280;">Reference</th>
                        <th style="text-align:left;padding:6px 8px;border-bottom:2px solid #e2e8f0;font-size:10px;text-transform:uppercase;letter-spacing:0.05em;color:#6b7280;">Source</th>
                        <th style="text-align:left;padding:6px 8px;border-bottom:2px solid #e2e8f0;font-size:10px;text-transform:uppercase;letter-spacing:0.05em;color:#6b7280;">Status</th>
                    </tr>
                </thead>
                <tbody>' . $paymentRows . '</tbody>
            </table>'
        ) . '
    </div>

    <!-- Summary -->
    <div style="border:1px solid #e2e8f0;border-radius:8px;padding:12px 16px;margin-bottom:16px;">
        <table style="width:100%;">
            <tr>
                <td style="width:33%;"><div style="font-size:11px;color:#6b7280;">Total Paid</div><div style="font-size:18px;font-weight:700;color:#16a34a;">PHP ' . $totalPaid . '</div></td>
                <td style="width:33%;text-align:center;"><div style="font-size:11px;color:#6b7280;">Balance Due</div><div style="font-size:18px;font-weight:700;color:' . $balanceColor . ';">PHP ' . $balanceDisplay . '</div></td>
                <td style="width:33%;text-align:right;"><div style="font-size:11px;color:#6b7280;">Next Due Date</div><div style="' . $dueDateStyle . '">' . $dueDate . '</div></td>
            </tr>
        </table>
    </div>

    <!-- Footer -->
    <div style="border-top:2px solid #e2e8f0;padding-top:12px;margin-top:16px;text-align:center;">
        <div style="font-size:11px;color:#6b7280;">This is a computer-generated Statement of Account. No signature required.</div>
        <div style="font-size:11px;color:#6b7280;margin-top:4px;">' . $companyName . ' &mdash; ' . $tagline . '</div>
    </div>

</div>
</body>
</html>';
    }
}

if (!function_exists('soa_generate_pdf')) {
    /**
     * Generate a SOA PDF for the given subscriber and save it to disk.
     *
     * @return string|null The relative file path on success, null on failure.
     */
    function soa_generate_pdf(int $subscriberId): ?string
    {
        $data = soa_data($subscriberId);
        if ($data === null) {
            return null;
        }

        $sub = $data['subscriber'];
        $accountId = $sub['account_id'] ?? ('ACCT-' . (100000 + $subscriberId));
        $safeAccountId = preg_replace('/[^A-Za-z0-9\-]/', '-', $accountId);
        $filename = 'SOA-' . $safeAccountId . '-' . date('Ymd') . '.pdf';
        $dir = __DIR__ . '/../resources/uploads/soa';

        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $relativePath = 'resources/uploads/soa/' . $filename;
        $absolutePath = $dir . '/' . $filename;

        try {
            $html = soa_render_html($data);

            $dompdf = new \Dompdf\Dompdf();
            $dompdf->loadHtml($html);
            $dompdf->setPaper('A4', 'portrait');
            $dompdf->render();

            file_put_contents($absolutePath, $dompdf->output());

            return $relativePath;
        } catch (\Throwable $e) {
            error_log('soa_generate_pdf failed for subscriber #' . $subscriberId . ': ' . $e->getMessage());
            return null;
        }
    }
}

if (!function_exists('soa_generate_payment_pdf')) {
    /**
     * Generate a SOA PDF scoped to a single payment and save it to disk.
     *
     * @return string|null The relative file path on success, null on failure.
     */
    function soa_generate_payment_pdf(int $subscriberId, int $paymentId, string $paymentSource): ?string
    {
        $data = soa_data($subscriberId, $paymentId, $paymentSource);
        if ($data === null) {
            return null;
        }

        $sub = $data['subscriber'];
        $accountId = $sub['account_id'] ?? ('ACCT-' . (100000 + $subscriberId));
        $safeAccountId = preg_replace('/[^A-Za-z0-9\-]/', '-', $accountId);
        $sourceTag = $paymentSource === 'office' ? 'OFF' : 'TECH';
        $filename = 'SOA-' . $safeAccountId . '-P' . $paymentId . '-' . $sourceTag . '-' . date('Ymd') . '.pdf';
        $dir = __DIR__ . '/../resources/uploads/soa';

        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $relativePath = 'resources/uploads/soa/' . $filename;
        $absolutePath = $dir . '/' . $filename;

        try {
            $html = soa_render_html($data);

            $dompdf = new \Dompdf\Dompdf();
            $dompdf->loadHtml($html);
            $dompdf->setPaper('A4', 'portrait');
            $dompdf->render();

            file_put_contents($absolutePath, $dompdf->output());

            return $relativePath;
        } catch (\Throwable $e) {
            error_log('soa_generate_payment_pdf failed for subscriber #' . $subscriberId . ' payment #' . $paymentId . ': ' . $e->getMessage());
            return null;
        }
    }
}

if (!function_exists('soa_pdf_path')) {
    /**
     * Return the full absolute path to the storage directory.
     */
    function soa_pdf_dir(): string
    {
        return __DIR__ . '/../resources/uploads/soa';
    }
}
