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

$technicianId = (int) ($_GET['technician_id'] ?? 0);

$tech = null;
if ($technicianId > 0) {
    $tech = db_fetch_one(
        'SELECT u.id, u.username, u.full_name,
                CONCAT(e.first_name, " ", e.last_name) AS employee_name
         FROM users u
         LEFT JOIN employees e ON e.user_id = u.id AND e.deleted_at IS NULL
         WHERE u.id = :id AND u.deleted_at IS NULL',
        ['id' => $technicianId]
    );
}

if ($tech === null) {
    header('Location: ' . BASE_URL . '/pages/finance/technician-payments.php');
    exit;
}

$techName = trim((string) ($tech['employee_name'] ?? '')) !== ''
    ? $tech['employee_name']
    : (trim((string) ($tech['full_name'] ?? '')) !== '' ? $tech['full_name'] : $tech['username']);

$payments = technician_payment_list($technicianId);

$pending = array_values(array_filter($payments, static fn (array $p): bool => ($p['status'] ?? '') === 'collected'));
$pendingPayments = array_map(static fn (array $p): array => [
    'subscriber' => (string) ($p['subscriber_name'] ?? $p['account_id']),
    'account_id' => (string) $p['account_id'],
    'amount' => round((float) $p['amount'], 2),
    'payment_date' => (string) $p['payment_date'],
], $pending);

$totalPending = 0.0;
$totalRemitted = 0.0;
foreach ($payments as $p) {
    if (($p['status'] ?? '') === 'remitted') {
        $totalRemitted += (float) $p['amount'];
    } else {
        $totalPending += (float) $p['amount'];
    }
}

$pendingDates = array_column($pending, 'payment_date');
$pendingDateFrom = $pendingDates !== [] ? substr((string) min($pendingDates), 0, 10) : '';
$pendingDateTo = $pendingDates !== [] ? substr((string) max($pendingDates), 0, 10) : '';
$pendingTotal = round($totalPending, 2);

$pageTitle = 'Technician Payment Detail';
$activePage = 'finance-payments';
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Technician Payment Detail - <?= htmlspecialchars(company_name()) ?></title>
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
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/pages/finance/technician-payments.php">Technician Payments</a></li>
                <li class="breadcrumb-item active" aria-current="page"><?= htmlspecialchars($techName) ?></li>
            </ol>
        </nav>

        <div class="row g-3 mb-3">
            <div class="col-md-4">
                <div class="card stat-card h-100">
                    <div class="card-body">
                        <div class="stat-label text-muted-c">Total Collected</div>
                        <div class="stat-value">PHP <?= number_format($totalPending + $totalRemitted, 2) ?></div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card stat-card h-100">
                    <div class="card-body">
                        <div class="stat-label text-muted-c">Pending Remittance</div>
                        <div class="stat-value text-warning">PHP <?= number_format($totalPending, 2) ?></div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card stat-card h-100">
                    <div class="card-body">
                        <div class="stat-label text-muted-c">Remitted</div>
                        <div class="stat-value text-success">PHP <?= number_format($totalRemitted, 2) ?></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                <span><i class="bi bi-person-workspace me-1"></i> <?= htmlspecialchars($techName) ?> — Payments Received (<?= count($payments) ?>)</span>
                <?php if ($pending !== []): ?>
                    <button type="button" class="btn btn-sm btn-success btn-view-remit"
                            data-id="<?= (int) $technicianId ?>"
                            data-name="<?= htmlspecialchars($techName) ?>"
                            data-total="<?= number_format($pendingTotal, 2, '.', '') ?>"
                            data-date-from="<?= htmlspecialchars($pendingDateFrom) ?>"
                            data-date-to="<?= htmlspecialchars($pendingDateTo) ?>"
                            data-payments='<?= htmlspecialchars(json_encode($pendingPayments), ENT_QUOTES) ?>'>
                        <i class="bi bi-cash-coin me-1"></i>Acknowledge Payment Received
                    </button>
                <?php endif; ?>
            </div>
            <div class="card-body p-4">
                <div class="table-responsive">
                    <table id="techPaymentDetailTable" class="table table-hover align-middle mb-0 w-100">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Subscriber Name / Account-ID</th>
                                <th>Plan</th>
                                <th>Amount</th>
                                <th>Date Time</th>
                                <th>Team</th>
                                <th>Notes</th>
                                <th>Status</th>
                                <th>Proof</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($payments as $p): ?>
                                <tr>
                                    <td></td>
                                    <td>
                                        <div class="fw-semibold"><?= htmlspecialchars($p['subscriber_name'] ?? '—') ?></div>
                                        <div class="text-muted-c small"><?= htmlspecialchars($p['account_id']) ?></div>
                                    </td>
                                    <td><?= htmlspecialchars((string) ($p['plan_name'] ?? '—')) ?></td>
                                    <td data-order="<?= (float) $p['amount'] ?>" class="fw-semibold">PHP <?= number_format((float) $p['amount'], 2) ?></td>
                                    <td data-order="<?= htmlspecialchars($p['payment_date']) ?>"><?= htmlspecialchars(date('d/m/Y H:i', strtotime((string) $p['payment_date']))) ?></td>
                                    <td>
                                        <?php $team = $p['team'] ?? ['leader_id' => null, 'leader_name' => null, 'members' => []]; ?>
                                        <?php if ($team['leader_id'] !== null || $team['members'] !== []): ?>
                                            <?php if ($team['leader_id'] !== null): ?>
                                                <div class="small fw-semibold"><i class="bi bi-star-fill text-warning me-1"></i><?= htmlspecialchars((string) ($team['leader_name'] ?? '—')) ?></div>
                                            <?php endif; ?>
                                            <?php foreach ($team['members'] as $m): ?>
                                                <div class="small text-muted-c ms-3"><i class="bi bi-person-fill me-1"></i><?= htmlspecialchars($m['name']) ?></div>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <span class="text-muted-c">—</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-muted-c"><?= htmlspecialchars((string) ($p['notes'] ?? '—')) ?></td>
                                    <td>
                                        <?php if ($p['status'] === 'remitted'): ?>
                                            <span class="badge bg-success"><i class="bi bi-check2-circle me-1"></i>Remitted</span>
                                        <?php else: ?>
                                            <span class="badge bg-warning text-dark"><i class="bi bi-hourglass-split me-1"></i>Collected</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if (!empty($p['has_signature'])): ?>
                                            <button type="button" class="btn btn-sm btn-outline-primary btn-view-proof"
                                                    data-payment-id="<?= (int) $p['id'] ?>"
                                                    data-subscriber="<?= htmlspecialchars($p['subscriber_name'] ?? $p['account_id']) ?>">
                                                <i class="bi bi-pen me-1"></i>View Proof
                                            </button>
                                        <?php else: ?>
                                            <span class="text-muted-c">—</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</main>

<!-- Proof View Modal -->
<div class="modal fade" id="proofModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-pen me-1"></i> Payment Proof</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="fw-semibold mb-2" id="proofSubscriber"></div>
                <div class="mb-3">
                    <div class="text-muted-c small mb-1">Client Signature</div>
                    <img id="proofSignature" class="img-fluid border rounded d-none" alt="Client signature">
                </div>
                <div>
                    <div class="text-muted-c small mb-1">Proof Images</div>
                    <div id="proofImagesRow" class="d-flex flex-wrap gap-2"></div>
                </div>
            </div>
        </div>
    </div>
</div>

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
    window.NX_PROOFS_URL = '<?= BASE_URL ?>/ajax/finance/payment_proofs.php';
    window.NX_REMIT_URL = '<?= BASE_URL ?>/ajax/finance/payment_remit.php';
    $(function () {
        CRUD.initTechPaymentDetail();
    });
</script>
</body>
</html>