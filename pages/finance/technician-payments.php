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

// Technicians with payments still pending collection ("to be received").
// Each row carries the pending subscriber payments so the acknowledge modal
// can be populated without an extra AJAX round trip.
$techs = [];
foreach (finance_pending_technicians() as $t) {
    $id = (int) $t['id'];
    $all = technician_payment_list($id);
    $pending = array_values(array_filter($all, static fn (array $p): bool => $p['status'] === 'collected'));

    if ($pending === []) {
        continue;
    }

    $name = trim((string) ($t['employee_name'] ?? '')) !== ''
        ? $t['employee_name']
        : (trim((string) ($t['full_name'] ?? '')) !== '' ? $t['full_name'] : (string) $t['username']);

    $techs[] = [
        'id' => $id,
        'name' => $name,
        'username' => (string) $t['username'],
        'count' => count($pending),
        'total' => round((float) array_sum(array_column($pending, 'amount')), 2),
        'first_date' => (string) $t['first_date'],
        'last_date' => (string) $t['last_date'],
        'payments' => array_map(static fn (array $p): array => [
            'subscriber' => (string) ($p['subscriber_name'] ?? $p['account_id']),
            'account_id' => (string) $p['account_id'],
            'amount' => round((float) $p['amount'], 2),
            'payment_date' => (string) $p['payment_date'],
        ], $pending),
    ];
}

$techCount = count($techs);
$pendingCount = (int) array_sum(array_column($techs, 'count'));
$pendingTotal = round((float) array_sum(array_column($techs, 'total')), 2);

$pageTitle = 'Technician Payments';
$activePage = 'finance-payments';
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Technician Payments - <?= htmlspecialchars(company_name()) ?></title>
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
            <div class="col-sm-4">
                <div class="card stat-tile">
                    <div class="card-body">
                        <div class="text-muted-c small">Technicians to Receive</div>
                        <div class="fs-3 fw-bold"><?= $techCount ?></div>
                    </div>
                </div>
            </div>
            <div class="col-sm-4">
                <div class="card stat-tile">
                    <div class="card-body">
                        <div class="text-muted-c small">Payments to Receive</div>
                        <div class="fs-3 fw-bold"><?= $pendingCount ?></div>
                    </div>
                </div>
            </div>
            <div class="col-sm-4">
                <div class="card stat-tile">
                    <div class="card-body">
                        <div class="text-muted-c small">Total to Receive</div>
                        <div class="fs-3 fw-bold">PHP <?= number_format($pendingTotal, 2) ?></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <span><i class="bi bi-wallet2 me-1"></i> Payments to be Received</span>
            </div>
            <div class="card-body p-4">
                <?php if ($techs === []): ?>
                    <div class="text-center text-muted-c py-5">
                        <i class="bi bi-check2-circle fs-1 d-block mb-2"></i>
                        No pending payments to receive. All collected cash has been acknowledged.
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table id="pendingTechsTable" class="table table-hover align-middle mb-0 w-100">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Technician</th>
                                    <th>Payments to Receive</th>
                                    <th>Total to Receive</th>
                                    <th>Collected Period</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($techs as $t): ?>
                                    <tr>
                                        <td></td>
                                        <td>
                                            <div class="fw-semibold"><?= htmlspecialchars($t['name']) ?></div>
                                            <div class="text-muted-c small"><?= htmlspecialchars($t['username']) ?></div>
                                        </td>
                                        <td><?= $t['count'] ?> payment(s)</td>
                                        <td data-order="<?= $t['total'] ?>" class="fw-semibold">PHP <?= number_format($t['total'], 2) ?></td>
                                        <td><?= htmlspecialchars(date('d/m/Y', strtotime($t['first_date']))) ?> - <?= htmlspecialchars(date('d/m/Y', strtotime($t['last_date']))) ?></td>
                                        <td class="d-flex gap-2">
                                            <a class="btn btn-sm btn-outline-secondary" href="<?= BASE_URL ?>/pages/finance/technician-payment-detail.php?technician_id=<?= $t['id'] ?>">
                                                <i class="bi bi-box-arrow-up-right me-1"></i>Open
                                            </a>
                                            <button type="button" class="btn btn-sm btn-success btn-view-remit"
                                                    data-id="<?= $t['id'] ?>"
                                                    data-name="<?= htmlspecialchars($t['name']) ?>"
                                                    data-total="<?= number_format($t['total'], 2, '.', '') ?>"
                                                    data-date-from="<?= htmlspecialchars($t['first_date']) ?>"
                                                    data-date-to="<?= htmlspecialchars($t['last_date']) ?>"
                                                    data-payments='<?= htmlspecialchars(json_encode($t['payments']), ENT_QUOTES) ?>'>
                                                <i class="bi bi-cash-coin me-1"></i>Acknowledge
                                            </button>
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

<!-- Remit (Acknowledge) Modal -->
<div class="modal fade" id="remitModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <form class="modal-content" id="remitForm" novalidate>
            <input type="hidden" name="technician_id" id="remitTechnicianId" value="">
            <input type="hidden" name="date_from" id="remitDateFrom" value="">
            <input type="hidden" name="date_to" id="remitDateTo" value="">
            <?= csrf_field() ?>
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-cash-coin me-1"></i> Payment Received</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="fw-semibold mb-2" id="remitTechName"></div>

                <div class="table-responsive mb-3">
                    <table class="table table-sm table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th style="width: 40px;">#</th>
                                <th>Subscriber Name / Account ID</th>
                                <th>Amount</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody id="remitPaymentsBody"></tbody>
                    </table>
                </div>

                <div class="alert alert-info py-2">
                    <div class="text-muted-c small">Expected total to clear</div>
                    <div class="fs-4 fw-bold" id="remitExpectedTotal">PHP 0.00</div>
                    <div class="text-muted-c small">This acknowledges that the technician turned over the collected cash.</div>
                </div>

                <div class="mb-3">
                    <label class="form-label" for="remitAmount">Amount Actually Turned Over (PHP) <span class="text-danger">*</span></label>
                    <input type="number" class="form-control" id="remitAmount" name="amount" step="0.01" min="0.01" inputmode="decimal" required>
                    <div class="form-text">If this does not match the expected total, the office will be asked to confirm.</div>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="remittanceRef">Reference (optional)</label>
                    <input type="text" class="form-control" id="remittanceRef" name="remittance_ref" maxlength="100">
                </div>
                <div class="mb-3">
                    <label class="form-label" for="remittanceNote">Discrepancy / Note (optional)</label>
                    <textarea class="form-control" id="remittanceNote" name="remittance_note" rows="2" maxlength="255"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-success" id="remitSubmitBtn">
                    <i class="bi bi-check2-circle me-1"></i>Confirm Payment Received
                </button>
            </div>
        </form>
    </div>
</div>

<div id="nxToast"></div>

<script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="../../assets/js/dashboard.js"></script>
<script src="../../assets/js/crud.js"></script>
<script>
    window.NX_CSRF = <?= json_encode(csrf_token()) ?>;
    window.NX_REMIT_URL = '<?= BASE_URL ?>/ajax/finance/payment_remit.php';
    $(function () {
        CRUD.initFinancePayments();
    });
</script>
</body>
</html>