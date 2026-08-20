<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/auth.php';
require_once __DIR__ . '/../../helpers/payments.php';
require_once __DIR__ . '/../../helpers/company.php';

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
$plan = $data['plan'];
$period = $data['billing_period'];
$payments = $data['payments'];
$summary = $data['summary'];
$accountId = $sub['account_id'];
$displayName = trim((string) $sub['first_name'] . ' ' . (string) $sub['last_name']
    . ((string) ($sub['suffix'] ?? '') !== '' ? ' ' . $sub['suffix'] : ''));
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
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Statement of Account - <?= htmlspecialchars(company_name()) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        :root { --primary: #2563eb; --text-muted: #6b7280; }
        body { font-family: 'Inter', sans-serif; background: #f8fafc; color: #1e293b; }
        .soa-container { max-width: 800px; margin: 0 auto; background: #fff; }
        .soa-header { border-bottom: 3px solid var(--primary); padding-bottom: 1rem; }
        .soa-company { font-size: 1.5rem; font-weight: 800; color: var(--primary); }
        .soa-title { font-size: 1.1rem; font-weight: 600; color: #475569; }
        .soa-section { border: 1px solid #e2e8f0; border-radius: 8px; padding: 1rem 1.25rem; margin-bottom: 1rem; }
        .soa-section-title { font-size: 0.75rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: var(--text-muted); margin-bottom: 0.5rem; }
        .soa-label { font-size: 0.8rem; color: var(--text-muted); }
        .soa-value { font-weight: 600; }
        .soa-table th { font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.05em; color: var(--text-muted); border-bottom: 2px solid #e2e8f0; }
        .soa-table td { font-size: 0.875rem; vertical-align: middle; }
        .soa-badge-paid { background: #dcfce7; color: #166534; padding: 0.25rem 0.75rem; border-radius: 9999px; font-weight: 700; font-size: 0.875rem; }
        .soa-badge-unpaid { background: #fef2f2; color: #991b1b; padding: 0.25rem 0.75rem; border-radius: 9999px; font-weight: 700; font-size: 0.875rem; }
        .soa-footer { border-top: 2px solid #e2e8f0; padding-top: 1rem; margin-top: 1.5rem; }
        .no-print { }
        @media print {
            .no-print { display: none !important; }
            body { background: #fff; }
            .soa-container { box-shadow: none; border: none; margin: 0; max-width: 100%; }
            .soa-section { break-inside: avoid; }
        }
    </style>
</head>
<body>
    <div class="no-print py-3">
        <div class="soa-container" style="padding: 0 1rem;">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <span class="text-muted small">Statement of Account for <?= htmlspecialchars($displayName) ?></span>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary" onclick="window.print();">
                        <i class="bi bi-printer me-1"></i>Print
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-secondary" onclick="window.close();">
                        <i class="bi bi-x-lg me-1"></i>Close
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div class="soa-container" style="padding: 2rem; box-shadow: 0 1px 3px rgba(0,0,0,0.1); min-height: 100vh;">
        <div class="soa-header d-flex justify-content-between align-items-start mb-4">
            <div>
                <div class="soa-company"><?= htmlspecialchars(company_name()) ?></div>
                <div class="soa-title">Statement of Account</div>
            </div>
            <div class="text-end">
                <div class="small text-muted">Account ID</div>
                <div class="fw-bold fs-5"><?= htmlspecialchars($accountId) ?></div>
                <div class="small text-muted mt-1">Generated: <?= date('M j, Y g:i A') ?></div>
            </div>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-md-8">
                <div class="soa-section h-100">
                    <div class="soa-section-title">Subscriber Information</div>
                    <div class="row g-2">
                        <div class="col-sm-6">
                            <div class="soa-label">Name</div>
                            <div class="soa-value"><?= htmlspecialchars($displayName) ?></div>
                        </div>
                        <div class="col-sm-6">
                            <div class="soa-label">Contact</div>
                            <div class="soa-value"><?= $contactPhone !== '' ? htmlspecialchars($contactPhone) : '<span class="text-muted">—</span>' ?></div>
                        </div>
                        <?php if ($fullAddress !== ''): ?>
                            <div class="col-12">
                                <div class="soa-label">Address</div>
                                <div class="soa-value"><?= htmlspecialchars($fullAddress) ?></div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="soa-section h-100">
                    <div class="soa-section-title">Account Status</div>
                    <div class="mb-2">
                        <span class="soa-badge-<?= $isPaid ? 'paid' : 'unpaid' ?>"><?= $isPaid ? 'PAID' : 'UNPAID' ?></span>
                    </div>
                    <div class="soa-label">Status</div>
                    <div class="soa-value text-capitalize"><?= htmlspecialchars((string) ($sub['status'] ?? '—')) ?></div>
                </div>
            </div>
        </div>

        <div class="soa-section mb-3">
            <div class="soa-section-title">Plan &amp; Billing Details</div>
            <div class="row g-2">
                <div class="col-sm-4">
                    <div class="soa-label">Plan</div>
                    <div class="soa-value"><?= $plan !== null ? htmlspecialchars($plan['name']) : '<span class="text-muted">No plan</span>' ?></div>
                </div>
                <?php if ($plan !== null && $plan['speed'] !== ''): ?>
                    <div class="col-sm-2">
                        <div class="soa-label">Speed</div>
                        <div class="soa-value"><?= htmlspecialchars($plan['speed']) ?></div>
                    </div>
                <?php endif; ?>
                <div class="col-sm-3">
                    <div class="soa-label">Monthly Fee</div>
                    <div class="soa-value">PHP <?= number_format($summary['monthly_fee'], 2) ?></div>
                </div>
                <div class="col-sm-3">
                    <div class="soa-label">Category</div>
                    <div class="soa-value"><?= $plan !== null ? htmlspecialchars($plan['category'] ?? '—') : '—' ?></div>
                </div>
                <div class="col-sm-6">
                    <div class="soa-label">Billing Period</div>
                    <div class="soa-value">
                        <?= date('M j, Y', strtotime($period['start'])) ?> &mdash; <?= date('M j, Y', strtotime($period['end'])) ?>
                    </div>
                </div>
                <div class="col-sm-6">
                    <div class="soa-label">Due Date</div>
                    <div class="soa-value <?= $balanceDue > 0 ? 'text-danger' : '' ?>">
                        <?= $expirationDate !== '' ? date('M j, Y', strtotime($expirationDate)) : '—' ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="soa-section mb-3">
            <div class="soa-section-title">Payment History</div>
            <?php if (count($payments) === 0): ?>
                <div class="text-muted text-center py-3">No payments recorded for this billing period.</div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table soa-table mb-0">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Date</th>
                                <th>Amount</th>
                                <th>Mode</th>
                                <th>Reference</th>
                                <th>Source</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($payments as $idx => $p): ?>
                                <tr>
                                    <td><?= $idx + 1 ?></td>
                                    <td><?= date('M j, Y g:i A', strtotime($p['payment_date'])) ?></td>
                                    <td class="fw-semibold">PHP <?= number_format($p['amount'], 2) ?></td>
                                    <td class="text-capitalize"><?= htmlspecialchars(str_replace('ecash', 'E-Cash', $p['payment_mode'])) ?></td>
                                    <td><?= $p['payment_reference'] !== '' ? '<code>' . htmlspecialchars($p['payment_reference']) . '</code>' : '<span class="text-muted">—</span>' ?></td>
                                    <td><?= htmlspecialchars($p['source_label']) ?></td>
                                    <td>
                                        <?php if ($p['status'] === 'confirmed' || $p['status'] === 'remitted'): ?>
                                            <span class="badge bg-success">Paid</span>
                                        <?php else: ?>
                                            <span class="badge bg-warning text-dark">Pending</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <div class="soa-section mb-3">
            <div class="row g-3 align-items-center">
                <div class="col-sm-4">
                    <div class="soa-label">Total Paid</div>
                    <div class="fs-5 fw-bold text-success">PHP <?= number_format($summary['total_paid'], 2) ?></div>
                </div>
                <div class="col-sm-4 text-center">
                    <div class="soa-label">Balance Due</div>
                    <div class="fs-5 fw-bold <?= $balanceDue > 0 ? 'text-danger' : 'text-success' ?>">
                        PHP <?= number_format($balanceDue, 2) ?>
                    </div>
                </div>
                <div class="col-sm-4 text-end">
                    <div class="soa-label">Next Due Date</div>
                    <div class="fw-bold <?= $balanceDue > 0 ? 'text-danger' : '' ?>">
                        <?= $expirationDate !== '' ? date('M j, Y', strtotime($expirationDate)) : '—' ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="soa-footer text-center text-muted small">
            <div>This is a computer-generated Statement of Account. No signature required.</div>
            <div class="mt-1"><?= htmlspecialchars(company_name()) ?> &mdash; <?= htmlspecialchars(company_config()['tagline'] ?? 'Internet Service Provider') ?></div>
        </div>
    </div>
</body>
</html>
