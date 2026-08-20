<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/auth.php';
require_once __DIR__ . '/../../helpers/csrf.php';
require_once __DIR__ . '/../../helpers/payments.php';
require_once __DIR__ . '/../../helpers/company.php';

auth_require_permission('payments.reconcile');

$companyCfg = company_config();
$orEnabled = (int) ($companyCfg['or_enabled'] ?? 0);
$orPrefix  = (string) ($companyCfg['or_prefix'] ?? 'OR');
$orFrom    = (int) ($companyCfg['or_from'] ?? 1000);
$orTo      = (int) ($companyCfg['or_to'] ?? 9999);
$orCurrent = (int) ($companyCfg['or_current'] ?? $orFrom);

$todayStr = date('Y-m-d');
$dateFrom = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($_GET['date_from'] ?? '')) ? (string) $_GET['date_from'] : $todayStr;
$dateTo = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($_GET['date_to'] ?? '')) ? (string) $_GET['date_to'] : $todayStr;
if ($dateFrom > $dateTo) {
    $dateFrom = $todayStr;
    $dateTo = $todayStr;
}
$accountId = (int) ($_GET['account_id'] ?? 0);

$sourceFilter = (string) ($_GET['source'] ?? '');
if (!in_array($sourceFilter, ['office', 'technician', ''], true)) {
    $sourceFilter = '';
}

$statusFilter = (string) ($_GET['status'] ?? '');
if (!in_array($statusFilter, ['paid', 'cancelled', ''], true)) {
    $statusFilter = '';
}

// All customer payments across every source
$payments = finance_paid_customers_list($dateFrom, $dateTo, $accountId > 0 ? $accountId : null);
$today = finance_daily_summary();
$accounts = finance_handling_accounts();
$prepaidPlans = prepaid_plan_list();

// Apply source / status filters
if ($sourceFilter !== '' || $statusFilter !== '') {
    $filtered = [];
    foreach ($payments as $p) {
        if ($sourceFilter !== '' && $p['source'] !== $sourceFilter) {
            continue;
        }
        if ($statusFilter !== '' && $p['status'] !== $statusFilter) {
            continue;
        }
        $filtered[] = $p;
    }
    $payments = $filtered;
}

$authUser = auth_user();
$currentUserName = trim((string) ($authUser['full_name'] ?? '')) !== ''
    ? (string) $authUser['full_name']
    : (string) ($authUser['username'] ?? '—');

foreach ($payments as $i => $p) {
    if ($p['source'] === 'office') {
        $payments[$i]['created_by_label'] = (string) ($p['received_by_name'] ?? '—');
        $payments[$i]['created_by_tech'] = false;
    } else {
        $remittedName = trim((string) ($p['remitted_by_name'] ?? ''));
        $payments[$i]['created_by_label'] = $remittedName !== '' ? $remittedName : $currentUserName;
        $payments[$i]['created_by_tech'] = true;
    }

    $expiration = (string) ($p['subscriber_expiration'] ?? '');
    $planCat = (string) ($p['plan_category'] ?? '');
    $durationDays = (int) ($p['plan_duration_days'] ?? 0);
    $payDate = (string) ($p['payment_date'] ?? '');

    if ($expiration !== '') {
        $expTs = strtotime($expiration);
        if ($planCat === 'Prepaid' && $durationDays > 0) {
            $payments[$i]['billing_start'] = date('Y-m-d', $expTs - ($durationDays * 86400));
            $payments[$i]['billing_end'] = date('Y-m-d', $expTs);
        } elseif ($planCat === 'Postpaid') {
            $payments[$i]['billing_start'] = date('Y-m-d', strtotime('-1 month', $expTs));
            $payments[$i]['billing_end'] = date('Y-m-d', $expTs);
        } else {
            $payments[$i]['billing_start'] = date('Y-m-d', strtotime($payDate));
            $payments[$i]['billing_end'] = date('Y-m-d', $expTs);
        }
    } else {
        $payments[$i]['billing_start'] = date('Y-m-d', strtotime($payDate));
        $payments[$i]['billing_end'] = date('Y-m-d', strtotime($payDate));
    }
}

$totalPaid = round((float) array_sum(array_column($payments, 'amount')), 2);
$pending = array_values(array_filter($payments, static fn (array $p): bool => $p['status'] === 'pending'));
$pendingTotal = round((float) array_sum(array_column($pending, 'amount')), 2);

$pageTitle = 'Transactions';
$activePage = 'finance-transactions';
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transactions - <?= htmlspecialchars(company_name()) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link href="../../assets/css/dashboard.css" rel="stylesheet">
</head>
<body>

<?php include __DIR__ . '/../../templates/partials/sidebar.php'; ?>

<main class="main">
    <?php include __DIR__ . '/../../templates/partials/topbar.php'; ?>

    <div class="page-content">
        <div class="row g-3 mb-3">
            <div class="col-sm">
                <div class="card stat-tile">
                    <div class="card-body">
                        <div class="text-muted-c small">Collected Today (<?= htmlspecialchars(date('d/m/Y', strtotime($today['date']))) ?>)</div>
                        <div class="fs-3 fw-bold">PHP <?= number_format($today['total'], 2) ?></div>
                        <div class="text-muted-c small"><?= $today['count'] ?> payment(s)</div>
                    </div>
                </div>
            </div>
            <div class="col-sm">
                <div class="card stat-tile">
                    <div class="card-body">
                        <div class="text-muted-c small">On-Cash Today</div>
                        <div class="fs-4 fw-bold">PHP <?= number_format($today['on_cash'], 2) ?></div>
                        <div class="text-muted-c small"><i class="bi bi-cash me-1"></i>Cash collected</div>
                    </div>
                </div>
            </div>
            <div class="col-sm">
                <div class="card stat-tile">
                    <div class="card-body">
                        <div class="text-muted-c small">E-Cash Today</div>
                        <div class="fs-4 fw-bold">PHP <?= number_format($today['ecash'], 2) ?></div>
                        <div class="text-muted-c small"><i class="bi bi-phone me-1"></i>GCash / Maya / bank</div>
                    </div>
                </div>
            </div>
            <div class="col-sm">
                <div class="card stat-tile">
                    <div class="card-body">
                        <div class="text-muted-c small">Card Payment Today</div>
                        <div class="fs-4 fw-bold">PHP <?= number_format($today['card'], 2) ?></div>
                        <div class="text-muted-c small"><i class="bi bi-credit-card me-1"></i>Card transactions</div>
                    </div>
                </div>
            </div>
            <div class="col-sm">
                <div class="card stat-tile">
                    <div class="card-body">
                        <div class="text-muted-c small">Other Today</div>
                        <div class="fs-4 fw-bold">PHP <?= number_format($today['other'], 2) ?></div>
                        <div class="text-muted-c small"><i class="bi bi-three-dots me-1"></i>Other modes</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header d-flex align-items-center justify-content-between">
                <span><i class="bi bi-receipt me-1"></i> Paid Customers</span>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="orConfigBtn" title="Official Receipt Settings">
                        <i class="bi bi-hash me-1"></i>Transactions #
                    </button>
                    <button type="button" class="btn btn-sm btn-primary" id="recordPrepaidPaymentBtn">
                        <i class="bi bi-sim me-1"></i>Prepaid Payment
                    </button>
                    <button type="button" class="btn btn-sm btn-primary" id="recordOfficePaymentBtn">
                        <i class="bi bi-receipt me-1"></i>PostPaid Payment
                    </button>
                </div>
            </div>
            <div class="card-body p-4">
                <form method="get" action="transactions.php" class="row g-2 align-items-end mb-3" id="financeFilterForm" autocomplete="off">
                    <div class="col-auto">
                        <label class="form-label small text-muted-c mb-1" for="financeDateFrom">From</label>
                        <input type="date" class="form-control form-control-sm" id="financeDateFrom" name="date_from" value="<?= htmlspecialchars($dateFrom) ?>">
                    </div>
                    <div class="col-auto">
                        <label class="form-label small text-muted-c mb-1" for="financeDateTo">To</label>
                        <input type="date" class="form-control form-control-sm" id="financeDateTo" name="date_to" value="<?= htmlspecialchars($dateTo) ?>">
                    </div>
                    <div class="col-auto">
                        <label class="form-label small text-muted-c mb-1" for="financeAccountFilter">Admin / Collector</label>
                        <select class="form-select form-select-sm" id="financeAccountFilter" name="account_id">
                            <option value="0">All accounts</option>
                            <?php foreach ($accounts as $acc): ?>
                                <option value="<?= (int) $acc['id'] ?>" <?= $accountId === (int) $acc['id'] ? 'selected' : '' ?>><?= htmlspecialchars($acc['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-auto">
                        <label class="form-label small text-muted-c mb-1" for="txSourceFilter">Source</label>
                        <select class="form-select form-select-sm" id="txSourceFilter" name="source">
                            <option value="">All sources</option>
                            <option value="office" <?= $sourceFilter === 'office' ? 'selected' : '' ?>>Office</option>
                            <option value="technician" <?= $sourceFilter === 'technician' ? 'selected' : '' ?>>Technician</option>
                        </select>
                    </div>
                    <div class="col-auto">
                        <label class="form-label small text-muted-c mb-1" for="txStatusFilter">Status</label>
                        <select class="form-select form-select-sm" id="txStatusFilter" name="status">
                            <option value="">All statuses</option>
                            <option value="pending" <?= $statusFilter === 'pending' ? 'selected' : '' ?>>Pending</option>
                            <option value="confirmed" <?= $statusFilter === 'confirmed' ? 'selected' : '' ?>>Confirmed</option>
                            <option value="remitted" <?= $statusFilter === 'remitted' ? 'selected' : '' ?>>Remitted</option>
                        </select>
                    </div>
                    <div class="col-auto">
                        <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-funnel me-1"></i>Apply</button>
                    </div>
                    <div class="col-auto">
                        <a href="transactions.php" class="btn btn-sm btn-outline-secondary"><i class="bi bi-calendar-today me-1"></i>Today</a>
                    </div>
                    <div class="col-auto ms-auto text-muted-c small align-self-center">
                        <?= count($payments) ?> payment(s) for <?= htmlspecialchars($dateFrom) ?> to <?= htmlspecialchars($dateTo) ?><?= $accountId > 0 ? ' (' . htmlspecialchars((string) ($accounts[$accountId]['name'] ?? 'selected account')) . ')' : '' ?>
                    </div>
                </form>
                <?php if ($payments === []): ?>
                    <div class="text-center text-muted-c py-5">
                        <i class="bi bi-cash-coin fs-1 d-block mb-2"></i>
                        No customer payments have been recorded yet.
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table id="financePaidCustomersTable" class="table table-hover align-middle mb-0 w-100">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Subscriber Name / Account-ID</th>
                                    <th>OR #</th>
                                    <th>Source</th>
                                    <th>Amount</th>
                                    <th>Date Time</th>
                                    <th>Billing Period</th>
                                    <th>Created By</th>
                                    <th>Status</th>
                                    <th style="width: 80px;">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($payments as $p): ?>
                                    <tr>
                                        <td></td>
                                        <td>
                                            <div class="fw-semibold"><?= htmlspecialchars($p['subscriber_name']) ?></div>
                                            <div class="text-muted-c small"><?= htmlspecialchars($p['account_id']) ?></div>
                                        </td>
                                        <td>
                                            <?php $orNum = (string) ($p['or_number'] ?? ''); ?>
                                            <?php if ($orNum !== ''): ?>
                                                <code><?= htmlspecialchars($orNum) ?></code>
                                            <?php else: ?>
                                                <span class="text-muted-c">—</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($p['source'] === 'office'): ?>
                                                <span class="badge bg-secondary"><i class="bi bi-shop me-1"></i><?= htmlspecialchars($p['source_label']) ?></span>
                                            <?php else: ?>
                                                <button type="button" class="btn btn-sm btn-outline-info text-dark btn-view-team"
                                                        data-collector="<?= htmlspecialchars($p['collector_name'] ?? '—') ?>"
                                                        data-team='<?= htmlspecialchars(json_encode($p['team'] ?? ['leader_id' => null, 'leader_name' => null, 'members' => []]), ENT_QUOTES) ?>'>
                                                    <i class="bi bi-person-workspace me-1"></i><?= htmlspecialchars($p['source_label']) ?>
                                                </button>
                                            <?php endif; ?>
                                        </td>
                                        <td data-order="<?= (float) $p['amount'] ?>" class="fw-semibold">PHP <?= number_format((float) $p['amount'], 2) ?></td>
                                        <td data-order="<?= htmlspecialchars($p['payment_date']) ?>"><?= htmlspecialchars(date('d/m/Y H:i', strtotime((string) $p['payment_date']))) ?></td>
                                        <td>
                                            <?php
                                            $bStart = $p['billing_start'] ?? '';
                                            $bEnd = $p['billing_end'] ?? '';
                                            if ($bStart !== '' && $bEnd !== '' && $bStart !== $bEnd) {
                                                echo htmlspecialchars(date('M d, Y', strtotime($bStart)) . ' – ' . date('M d, Y', strtotime($bEnd)));
                                            } elseif ($bStart !== '') {
                                                echo htmlspecialchars(date('M d, Y', strtotime($bStart)));
                                            } else {
                                                echo '—';
                                            }
                                            ?>
                                        </td>
                                        <td>
                                            <?= htmlspecialchars($p['created_by_label']) ?>
                                            <?php if ($p['created_by_tech']): ?>
                                                <span class="badge bg-warning text-dark ms-1" title="Collected by a field technician">by tech</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($p['status'] === 'remitted'): ?>
                                                <span class="badge bg-success"><i class="bi bi-check2-circle me-1"></i>Remitted</span>
                                            <?php elseif ($p['status'] === 'confirmed'): ?>
                                                <span class="badge bg-primary"><i class="bi bi-check2-all me-1"></i>Confirmed</span>
                                            <?php else: ?>
                                                <span class="badge bg-warning text-dark"><i class="bi bi-hourglass-split me-1"></i>Pending</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <a class="icon-btn" href="<?= BASE_URL ?>/pages/finance/soa.php?subscriber_id=<?= (int) $p['subscriber_id'] ?>" target="_blank" title="Statement of Account">
                                                <i class="bi bi-file-earmark-text"></i>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>

<!-- Record Office Payment Modal -->
<div class="modal fade" id="officePaymentModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <form id="officePaymentForm" novalidate>
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-receipt me-1"></i> PostPaid Payment</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="subscriber_id" id="officeSubscriberId">

                    <div class="mb-3">
                        <label class="form-label">Subscriber <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="text" class="form-control" id="officeSubscriberDisplay" readonly
                                   placeholder="Tap Search to find a subscriber...">
                            <button type="button" class="btn btn-primary" id="btnOfficeSubscriberSearch">
                                <i class="bi bi-search me-1"></i>Search Subscriber
                            </button>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="officePlan">Subscriber Plan</label>
                        <input type="text" class="form-control" id="officePlan" readonly>
                    </div>

                    <div class="mb-3 d-none" id="officePrepaidHint"></div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="officeAmount">Amount (PHP) <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" id="officeAmount" name="amount" step="0.01" min="0.01" inputmode="decimal" required>
                            <div class="form-text">May be a partial payment (e.g. half of the monthly fee).</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="officePaymentMode">Payment Mode <span class="text-danger">*</span></label>
                            <select class="form-select" id="officePaymentMode" name="payment_mode" required>
                                <option value="cash">On-Cash</option>
                                <option value="ecash">E-Cash</option>
                                <option value="card">Card Payment</option>
                                <option value="other">Other</option>
                            </select>
                        </div>
                    </div>

                    <div class="row g-3 office-mode-fields d-none">
                        <div class="col-md-6">
                            <label class="form-label" for="officePaymentReference">Payment Reference <span class="text-danger" id="officeRefRequired">*</span></label>
                            <input type="text" class="form-control" id="officePaymentReference" name="payment_reference" maxlength="100"
                                   placeholder="Transaction / reference number">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="officeProvider">Provider / Channel</label>
                            <input type="text" class="form-control" id="officeProvider" name="provider_name" maxlength="100"
                                   placeholder="e.g. GCash, Maya, BPI, Visa, Mastercard">
                        </div>
                    </div>

                    <div class="mb-3 mt-3 office-card-holder d-none">
                        <label class="form-label" for="officeCardHolder">Cardholder Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="officeCardHolder" name="card_holder" maxlength="100"
                               placeholder="Name printed on the card">
                    </div>

                    <div class="mb-3 mt-3 p-3 bg-primary bg-opacity-10 border border-primary border-2 rounded-3">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" id="officeUseOr" name="use_or" value="1" style="cursor:pointer;">
                            <label class="form-check-label fw-bold fs-6" for="officeUseOr"><i class="bi bi-hash me-1"></i>Generate Official Receipt (OR) #</label>
                        </div>
                        <div class="text-muted-c small mt-1">When enabled, an OR number will be assigned to this transaction.</div>
                    </div>

                    <div class="mb-3 mt-3">
                        <label class="form-label" for="officeNotes">Notes (optional)</label>
                        <input type="text" class="form-control" id="officeNotes" name="notes" maxlength="255">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="officePaymentSaveBtn">
                        <i class="bi bi-check2-circle me-1"></i>Save Payment
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Office Subscriber Picker Modal -->
<div class="modal fade" id="officeSubscriberPickerModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-people me-1"></i> Select Subscriber</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <input type="text" class="form-control mb-3" id="officeSubscriberPickerSearch"
                       placeholder="Search subscriber name or account ID..." autocomplete="off">
                <div class="table-responsive">
                    <table id="officeSubscriberPickerTable" class="table table-hover align-middle mb-0 w-100">
                        <thead>
                            <tr>
                                <th style="width: 40px;">#</th>
                                <th>Subscriber Name / Account ID</th>
                                <th>Plan</th>
                                <th>Monthly Fee</th>
                                <th>Expiration</th>
                                <th style="width: 90px;">Action</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
            </div>
        </div>
    </div>
</div>

<!-- Prepaid Payment Modal -->
<div class="modal fade" id="prepaidPaymentModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <form id="prepaidPaymentForm" novalidate>
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-sim me-1"></i> Prepaid Payment</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="subscriber_id" id="prepaidSubscriberId">

                    <div class="mb-3">
                        <label class="form-label">Subscriber <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="text" class="form-control" id="prepaidSubscriberDisplay" readonly
                                   placeholder="Tap Search to find a subscriber...">
                            <button type="button" class="btn btn-primary" id="btnPrepaidSubscriberSearch">
                                <i class="bi bi-search me-1"></i>Search Subscriber
                            </button>
                        </div>
                        <div id="prepaidSubscriberInfo" class="mt-2"></div>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="prepaidPaymentMode">Payment Mode <span class="text-danger">*</span></label>
                            <select class="form-select" id="prepaidPaymentMode" name="payment_mode" required>
                                <option value="cash">On-Cash</option>
                                <option value="ecash">E-Cash</option>
                                <option value="card">Card Payment</option>
                                <option value="other">Other</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="prepaidPlan">Internet Plan <span class="text-danger">*</span></label>
                            <select class="form-select" id="prepaidPlan" name="plan_id" required>
                                <option value="">Select a prepaid plan...</option>
                                <?php foreach ($prepaidPlans as $pp): ?>
                                    <option value="<?= (int) $pp['id'] ?>"
                                            data-price="<?= number_format((float) $pp['price'], 2, '.', '') ?>"
                                            data-days="<?= (int) $pp['duration_days'] ?>">
                                        <?= htmlspecialchars($pp['name']) ?> - PHP <?= number_format((float) $pp['price'], 2) ?> (<?= (int) $pp['duration_days'] ?> day(s))
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="form-text">Only prepaid plans with a fixed duration are listed.</div>
                        </div>
                    </div>

                    <div class="row g-3 mt-1">
                        <div class="col-md-4">
                            <label class="form-label" for="prepaidAmount">Amount (PHP) <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" id="prepaidAmount" name="amount" step="0.01" min="0.01" inputmode="decimal" required>
                            <div class="form-text">Auto-filled from the selected plan; adjustable.</div>
                        </div>
                        <div class="col-md-8">
                            <label class="form-label" for="prepaidExpiration">Expiration Date &amp; Time <span class="text-danger">*</span></label>
                            <input type="datetime-local" class="form-control" id="prepaidExpiration" name="expiration_date" required>
                            <div class="form-text" id="prepaidExpirationHint">Auto-filled as today + plan duration. You may set it manually.</div>
                        </div>
                    </div>

                    <div class="row g-3 mt-1 prepaid-mode-fields d-none">
                        <div class="col-md-6">
                            <label class="form-label" for="prepaidPaymentReference">Payment Reference <span class="text-danger" id="prepaidRefRequired">*</span></label>
                            <input type="text" class="form-control" id="prepaidPaymentReference" name="payment_reference" maxlength="100"
                                   placeholder="Transaction / reference number">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="prepaidProvider">Provider / Channel</label>
                            <input type="text" class="form-control" id="prepaidProvider" name="provider_name" maxlength="100"
                                   placeholder="e.g. GCash, Maya, BPI, Visa, Mastercard">
                        </div>
                    </div>

                    <div class="mb-3 mt-3 prepaid-card-holder d-none">
                        <label class="form-label" for="prepaidCardHolder">Cardholder Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="prepaidCardHolder" name="card_holder" maxlength="100"
                               placeholder="Name printed on the card">
                    </div>

                    <div class="mb-3 mt-3 p-3 bg-primary bg-opacity-10 border border-primary border-2 rounded-3">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" id="prepaidUseOr" name="use_or" value="1" style="cursor:pointer;">
                            <label class="form-check-label fw-bold fs-6" for="prepaidUseOr"><i class="bi bi-hash me-1"></i>Generate Official Receipt (OR) #</label>
                        </div>
                        <div class="text-muted-c small mt-1">When enabled, an OR number will be assigned to this transaction.</div>
                    </div>

                    <div class="mb-3 mt-3">
                        <label class="form-label" for="prepaidNotes">Notes (optional)</label>
                        <input type="text" class="form-control" id="prepaidNotes" name="notes" maxlength="255">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="prepaidPaymentSaveBtn">
                        <i class="bi bi-check2-circle me-1"></i>Save Payment
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Prepaid Subscriber Picker Modal -->
<div class="modal fade" id="prepaidSubscriberPickerModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-people me-1"></i> Select Subscriber</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <input type="text" class="form-control mb-3" id="prepaidSubscriberPickerSearch"
                       placeholder="Search subscriber name or account ID..." autocomplete="off">
                <div class="table-responsive">
                    <table id="prepaidSubscriberPickerTable" class="table table-hover align-middle mb-0 w-100">
                        <thead>
                            <tr>
                                <th style="width: 40px;">#</th>
                                <th>Subscriber Name / Account ID</th>
                                <th>Plan</th>
                                <th>Monthly Fee</th>
                                <th>Expiration</th>
                                <th style="width: 90px;">Action</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
            </div>
        </div>
    </div>
</div>

<!-- Collecting Team Modal -->
<div class="modal fade" id="teamModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-people me-1"></i> Collecting Team</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="fw-semibold mb-2" id="teamCollector"></div>
                <div class="text-muted-c small mb-2">Team composition on collection day</div>
                <div id="teamComposition"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<div id="nxToast"></div>

<!-- OR Config Modal -->
<div class="modal fade" id="orConfigModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="orConfigForm" novalidate>
                <?= csrf_field() ?>
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-hash me-1"></i> Official Receipt (OR) Settings</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" id="orEnabled" name="or_enabled" value="1">
                            <label class="form-check-label" for="orEnabled">Enable OR Number Generation</label>
                        </div>
                        <div class="form-text">When enabled, each new transaction will be assigned an official receipt number.</div>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label" for="orPrefix">Prefix</label>
                            <input type="text" class="form-control" id="orPrefix" name="or_prefix" maxlength="20" value="<?= htmlspecialchars($orPrefix) ?>">
                            <div class="form-text">e.g. OR, ORA, ORB</div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="orFrom">From Number</label>
                            <input type="number" class="form-control" id="orFrom" name="or_from" min="1" value="<?= $orFrom ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="orTo">To Number</label>
                            <input type="number" class="form-control" id="orTo" name="or_to" min="1" value="<?= $orTo ?>">
                        </div>
                    </div>
                    <div class="mt-3 p-2 bg-light rounded">
                        <div class="small text-muted-c">Preview: <strong id="orPreview"><?= htmlspecialchars($orPrefix) ?>-<?= $orCurrent ?></strong></div>
                        <div class="small text-muted-c">Next number to assign: <strong><?= $orCurrent ?></strong> (<?= $orEnabled ? 'enabled' : 'disabled' ?>)</div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="orConfigSaveBtn">
                        <i class="bi bi-check-lg me-1"></i>Save Settings
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="../../assets/js/dashboard.js"></script>
<script src="../../assets/js/crud.js"></script>
<script>
    window.NX_CSRF = <?= json_encode(csrf_token()) ?>;
    window.NX_OFFICE_SEARCH_URL = '<?= BASE_URL ?>/ajax/finance/subscriber_search.php';
    window.NX_OFFICE_PAYMENT_SAVE_URL = '<?= BASE_URL ?>/ajax/finance/office_payment_save.php';
    window.NX_PREPAID_SAVE_URL = '<?= BASE_URL ?>/ajax/finance/prepaid_payment_save.php';
    window.NX_SOA_URL = '<?= BASE_URL ?>/pages/finance/soa.php';
    $(function () {
        CRUD.initTable("#financePaidCustomersTable", {
            order: [[5, "desc"]],
            columnDefs: [{ orderable: false, targets: [0, 9] }]
        });
        CRUD.initOfficePayment();
        CRUD.initPrepaidPayment();
        CRUD.initFinanceTeamView();

        $("#orConfigBtn").on("click", function () {
            $("#orConfigModal").modal("show");
        });

        $("#orPrefix, #orFrom, #orTo").on("input", function () {
            var prefix = ($("#orPrefix").val() || "OR").trim();
            var current = parseInt($("#orFrom").val(), 10) || 1000;
            $("#orPreview").text(prefix + "-" + current);
        });

        $("#orConfigForm").on("submit", function (e) {
            e.preventDefault();
            var btn = $("#orConfigSaveBtn");
            btn.prop("disabled", true);
            $.ajax({
                url: "../../ajax/finance/or_config_save.php",
                method: "POST",
                data: $(this).serialize(),
                dataType: "json"
            })
                .done(function (res) {
                    if (res && res.success) {
                        $("#orConfigModal").modal("hide");
                        Swal.fire({ icon: "success", title: res.message || "Saved!", toast: true, position: "top-end", timer: 2500, showConfirmButton: false, timerProgressBar: true });
                        setTimeout(function () { location.reload(); }, 700);
                    } else {
                        Swal.fire({ icon: "error", title: (res && res.message) || "Failed to save.", toast: true, position: "top-end", timer: 2500, showConfirmButton: false });
                        btn.prop("disabled", false);
                    }
                })
                .fail(function () {
                    Swal.fire({ icon: "error", title: "Failed to save.", toast: true, position: "top-end", timer: 2500, showConfirmButton: false });
                    btn.prop("disabled", false);
                });
        });
    });
</script>
</body>
</html>
