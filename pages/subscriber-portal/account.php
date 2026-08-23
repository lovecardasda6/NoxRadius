<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/csrf.php';
require_once __DIR__ . '/../../helpers/validation.php';
require_once __DIR__ . '/../../helpers/subscriber_portal.php';
require_once __DIR__ . '/../../helpers/payments.php';
require_once __DIR__ . '/../../helpers/company.php';

sub_portal_require();

$me = sub_portal_user();
$subscriberId = (int) ($_GET['id'] ?? 0);

if ($subscriberId < 1 || !sub_portal_can_access_subscriber((int) $me['id'], $subscriberId)) {
    header('Location: ' . BASE_URL . '/pages/subscriber-portal/index.php');
    exit;
}

$subscriber = db_fetch_one(
    'SELECT s.*, p.name AS plan_name, p.speed AS plan_speed,
            p.monthly_fee AS plan_fee, p.category AS plan_category
     FROM subscribers s
     LEFT JOIN internet_plans p ON p.id = s.plan_id AND p.deleted_at IS NULL
     WHERE s.id = :id AND s.deleted_at IS NULL',
    ['id' => $subscriberId]
);

if ($subscriber === null) {
    header('Location: ' . BASE_URL . '/pages/subscriber-portal/index.php');
    exit;
}

$accountId = subscriber_account_id($subscriberId);
$fullName = subscriber_full_name($subscriber);

$payments = db_fetch_all(
    'SELECT t.id, t.amount, t.date_time, t.payment_mode, t.status, t.source,
            t.period_from, t.period_to, t.or_number, t.notes,
            tmi.payment_reference, tmi.provider, tmi.cardholder_name
     FROM transactions t
     LEFT JOIN transaction_mode_information tmi ON tmi.transaction_id = t.id
     WHERE t.subscriber_id = :sid AND t.deleted_at IS NULL AND t.status = \'paid\'
     ORDER BY t.date_time DESC, t.id DESC',
    ['sid' => $subscriberId]
);

$soa = soa_data($subscriberId);

$statusColors = [
    'active' => 'success',
    'pending' => 'warning',
    'suspended' => 'secondary',
    'disconnected' => 'danger',
];

$addressParts = array_filter([
    trim((string) ($subscriber['house_no'] ?? '')),
    trim((string) ($subscriber['street'] ?? '')),
    trim((string) ($subscriber['subdivision'] ?? '')),
    trim((string) ($subscriber['barangay'] ?? '')),
    trim((string) ($subscriber['city'] ?? '')),
    trim((string) ($subscriber['province'] ?? '')),
], fn($v) => $v !== '');

$pageTitle = $accountId;
$activePage = 'sub-accounts';
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#2563eb">
    <link rel="manifest" href="../../assets/pwa/subscriber-manifest.json">
    <title><?= htmlspecialchars($fullName . ' · ' . $pageTitle) ?> - <?= htmlspecialchars(company_name()) ?> Subscriber Portal</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="../../assets/css/dashboard.css" rel="stylesheet">
</head>
<body>

<?php include __DIR__ . '/_sidebar.php'; ?>

<main class="main">
    <?php include __DIR__ . '/_topbar.php'; ?>

    <div class="page-content">
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
            <div>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb small mb-1">
                        <li class="breadcrumb-item">
                            <a href="<?= htmlspecialchars(BASE_URL) ?>/pages/subscriber-portal/index.php">My Accounts</a>
                        </li>
                        <li class="breadcrumb-item active"><?= htmlspecialchars($accountId) ?></li>
                    </ol>
                </nav>
                <h5 class="mb-0 fw-bold"><?= htmlspecialchars($fullName) ?></h5>
            </div>
            <?php if (!empty($payments)): ?>
                <span class="badge bg-success-subtle text-success-emphasis border border-success-subtle px-3 py-2">
                    <i class="bi bi-check-circle-fill me-1"></i><?= count($payments) ?> payment<?= count($payments) === 1 ? '' : 's' ?> recorded
                </span>
            <?php endif; ?>
        </div>

        <ul class="nav nav-tabs mb-0" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="profile-tab" data-bs-toggle="tab" data-bs-target="#profile-pane"
                        type="button" role="tab"><i class="bi bi-person-vcard me-1"></i> Profile</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="payments-tab" data-bs-toggle="tab" data-bs-target="#payments-pane"
                        type="button" role="tab"><i class="bi bi-cash-stack me-1"></i> Payments</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="soa-tab" data-bs-toggle="tab" data-bs-target="#soa-pane"
                        type="button" role="tab"><i class="bi bi-receipt me-1"></i> Statement of Account</button>
            </li>
        </ul>

        <div class="tab-content border border-top-0 p-3 bg-body-tertiary" style="--bs-bg-opacity: 1;">
            <!-- ===================== PROFILE ===================== -->
            <div class="tab-pane fade show active" id="profile-pane" role="tabpanel" aria-labelledby="profile-tab">
                <div class="row g-3">
                    <div class="col-12 col-lg-6">
                        <div class="card h-100 mb-0">
                            <div class="card-header"><i class="bi bi-person-badge me-1"></i> Personal Information</div>
                            <div class="card-body">
                                <dl class="row small mb-0">
                                    <dt class="col-5 fw-normal text-muted-c">Full Name</dt>
                                    <dd class="col-7 fw-semibold"><?= htmlspecialchars($fullName) ?></dd>
                                    <dt class="col-5 fw-normal text-muted-c">Account ID</dt>
                                    <dd class="col-7 fw-semibold"><code><?= htmlspecialchars($accountId) ?></code></dd>
                                    <dt class="col-5 fw-normal text-muted-c">Email</dt>
                                    <dd class="col-7 fw-semibold"><?= ($subscriber['email'] ?? '') !== '' ? htmlspecialchars((string) $subscriber['email']) : '&mdash;' ?></dd>
                                    <dt class="col-5 fw-normal text-muted-c">Mobile / Phone</dt>
                                    <dd class="col-7 fw-semibold"><?= ($subscriber['phone'] ?? '') !== '' ? htmlspecialchars((string) $subscriber['phone']) : '&mdash;' ?></dd>
                                    <dt class="col-5 fw-normal text-muted-c">Client Type</dt>
                                    <dd class="col-7 fw-semibold"><?= htmlspecialchars((string) ($subscriber['client_type'] ?? 'Residential')) ?></dd>
                                </dl>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-lg-6">
                        <div class="card h-100 mb-0">
                            <div class="card-header"><i class="bi bi-wifi me-1"></i> Service Information</div>
                            <div class="card-body">
                                <dl class="row small mb-0">
                                    <dt class="col-5 fw-normal text-muted-c">Status</dt>
                                    <dd class="col-7">
                                        <span class="badge bg-<?= $statusColors[$subscriber['status']] ?? 'secondary' ?> text-uppercase">
                                            <?= htmlspecialchars((string) $subscriber['status']) ?>
                                        </span>
                                    </dd>
                                    <dt class="col-5 fw-normal text-muted-c">Plan</dt>
                                    <dd class="col-7 fw-semibold"><?= $subscriber['plan_name'] !== null ? htmlspecialchars((string) $subscriber['plan_name']) : '&mdash;' ?></dd>
                                    <dt class="col-5 fw-normal text-muted-c">Speed</dt>
                                    <dd class="col-7 fw-semibold"><?= ($subscriber['plan_speed'] ?? '') !== '' ? htmlspecialchars((string) $subscriber['plan_speed']) : '&mdash;' ?></dd>
                                    <dt class="col-5 fw-normal text-muted-c">Monthly Fee</dt>
                                    <dd class="col-7 fw-semibold"><?= $subscriber['plan_fee'] !== null ? 'PHP ' . number_format((float) $subscriber['plan_fee'], 2) : '&mdash;' ?></dd>
                                    <dt class="col-5 fw-normal text-muted-c">Expiration / Due</dt>
                                    <dd class="col-7 fw-semibold"><?= ($subscriber['expiration_date'] ?? '') !== '' ? htmlspecialchars(date('M j, Y', strtotime((string) $subscriber['expiration_date']))) : '&mdash;' ?></dd>
                                </dl>
                            </div>
                        </div>
                    </div>
                    <div class="col-12">
                        <div class="card mb-0">
                            <div class="card-header"><i class="bi bi-geo-alt me-1"></i> Service Address</div>
                            <div class="card-body py-3">
                                <?php if ($addressParts !== []): ?>
                                    <?= htmlspecialchars(implode(', ', $addressParts)) ?>
                                <?php else: ?>
                                    <span class="text-muted-c">No address on file.</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ===================== PAYMENTS ===================== -->
            <div class="tab-pane fade" id="payments-pane" role="tabpanel" aria-labelledby="payments-tab">
                <div class="card mb-0">
                    <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2">
                        <span><i class="bi bi-cash-stack me-1"></i> Payment History</span>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0 w-100">
                                <thead>
                                    <tr>
                                        <th style="width: 60px;">#</th>
                                        <th>Date &amp; Time</th>
                                        <th>Amount</th>
                                        <th>OR #</th>
                                        <th>Mode</th>
                                        <th>Reference</th>
                                        <th>Paid Via</th>
                                        <th>Covered Period</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($payments as $index => $payment): ?>
                                        <tr>
                                            <td><?= $index + 1 ?></td>
                                            <td class="fw-semibold"><?= htmlspecialchars(date('M j, Y g:i A', strtotime((string) $payment['date_time']))) ?></td>
                                            <td class="fw-bold text-success">PHP <?= number_format((float) $payment['amount'], 2) ?></td>
                                            <td><code><?= ($payment['or_number'] ?? '') !== '' ? htmlspecialchars((string) $payment['or_number']) : '&mdash;' ?></code></td>
                                            <td class="text-capitalize"><?= htmlspecialchars(str_replace('ecash', 'E-Cash', (string) $payment['payment_mode'])) ?></td>
                                            <td><?= ($payment['payment_reference'] ?? '') !== '' ? '<code>' . htmlspecialchars((string) $payment['payment_reference']) . '</code>' : '&mdash;' ?></td>
                                            <td><?= $payment['source'] === 'office' ? 'Office' : 'Technician' ?></td>
                                            <td class="small">
                                                <?php if (($payment['period_from'] ?? '') !== '' && ($payment['period_to'] ?? '') !== ''): ?>
                                                    <?= htmlspecialchars(date('M j, Y', strtotime((string) $payment['period_from']))) ?>
                                                    &ndash;
                                                    <?= htmlspecialchars(date('M j, Y', strtotime((string) $payment['period_to']))) ?>
                                                <?php else: ?>
                                                    &mdash;
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                    <?php if ($payments === []): ?>
                                        <tr>
                                            <td colspan="8" class="text-center text-muted-c py-4">No payments recorded yet.</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ===================== SOA ===================== -->
            <div class="tab-pane fade" id="soa-pane" role="tabpanel" aria-labelledby="soa-tab">
                <?php if ($soa !== null): ?>
                    <?php
                        $summary = $soa['summary'];
                        $balance = (float) $summary['balance'];
                        $isPaid = $balance <= 0;
                        $periodStart = date('M j, Y', strtotime((string) $soa['billing_period']['start']));
                        $periodEnd = date('M j, Y', strtotime((string) $soa['billing_period']['end']));
                    ?>
                    <div class="row g-3">
                        <div class="col-12 col-md-4">
                            <div class="card stat-tile mb-0">
                                <div class="stat-icon" style="background-color: #2563eb;"><i class="bi bi-receipt"></i></div>
                                <div class="stat-body">
                                    <div class="stat-value">PHP <?= number_format((float) $summary['monthly_fee'], 2) ?></div>
                                    <div class="stat-label">Monthly Fee</div>
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-md-4">
                            <div class="card stat-tile mb-0">
                                <div class="stat-icon" style="background-color: #16a34a;"><i class="bi bi-cash-coin"></i></div>
                                <div class="stat-body">
                                    <div class="stat-value">PHP <?= number_format((float) $summary['total_paid'], 2) ?></div>
                                    <div class="stat-label">Total Paid</div>
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-md-4">
                            <div class="card stat-tile mb-0">
                                <div class="stat-icon" style="background-color: <?= $isPaid ? '#16a34a' : '#dc2626' ?>;">
                                    <i class="bi <?= $isPaid ? 'bi-check-circle' : 'bi-exclamation-circle' ?>"></i>
                                </div>
                                <div class="stat-body">
                                    <div class="stat-value" style="color: <?= $isPaid ? '#16a34a' : '#dc2626' ?>;">
                                        PHP <?= number_format(abs($balance), 2) ?>
                                    </div>
                                    <div class="stat-label"><?= $isPaid ? 'No Balance — PAID' : 'Balance Due — UNPAID' ?></div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card mt-3 mb-0">
                        <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2">
                            <span><i class="bi bi-journal-text me-1"></i> Current Billing Period</span>
                            <span class="badge <?= $isPaid ? 'bg-success' : 'bg-danger' ?> fs-6 px-3 py-2">
                                <?= $isPaid ? 'PAID' : 'UNPAID' ?>
                            </span>
                        </div>
                        <div class="card-body">
                            <dl class="row small mb-0">
                                <dt class="col-6 col-md-3 fw-normal text-muted-c">Billing Period</dt>
                                <dd class="col-6 col-md-3 fw-semibold"><?= htmlspecialchars($periodStart) ?> &mdash; <?= htmlspecialchars($periodEnd) ?></dd>
                                <dt class="col-6 col-md-3 fw-normal text-muted-c">Due Date</dt>
                                <dd class="col-6 col-md-3 fw-semibold" style="<?= $isPaid ? '' : 'color:#dc2626;' ?>">
                                    <?= ($subscriber['expiration_date'] ?? '') !== ''
                                        ? htmlspecialchars(date('M j, Y', strtotime((string) $subscriber['expiration_date'])))
                                        : '&mdash;' ?>
                                </dd>
                                <dt class="col-6 col-md-3 fw-normal text-muted-c">Payments in Period</dt>
                                <dd class="col-6 col-md-3 fw-semibold"><?= count($soa['payments']) ?></dd>
                                <dt class="col-6 col-md-3 fw-normal text-muted-c">Plan</dt>
                                <dd class="col-6 col-md-3 fw-semibold">
                                    <?= $soa['plan'] !== null
                                        ? htmlspecialchars($soa['plan']['name'] . (($soa['plan']['speed'] ?? '') !== '' ? ' · ' . $soa['plan']['speed'] : ''))
                                        : 'No plan' ?>
                                </dd>
                            </dl>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="card mb-0">
                        <div class="card-body text-center py-4 text-muted-c">
                            <i class="bi bi-receipt me-1"></i> Statement of Account is not available for this account.
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="../../assets/js/dashboard.js"></script>
<script src="../../assets/js/subscriber-portal.js"></script>
<script src="../../assets/js/subscriber-pwa.js"></script>
<script>
    window.NX_CSRF = <?= json_encode(csrf_token()) ?>;
    window.NX_PORTAL_ADD_ACCOUNT_URL = "<?= htmlspecialchars(BASE_URL) ?>/ajax/subscriber-portal/add_account.php";
    window.NX_PORTAL_LOGIN_URL = "<?= htmlspecialchars(BASE_URL) ?>/pages/subscriber-portal/login.php";
</script>
</body>
</html>
