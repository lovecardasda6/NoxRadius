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

$payments = finance_payment_proofs_list();

$pageTitle = 'Payment Proofs';
$activePage = 'finance-proofs';
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Proofs - <?= htmlspecialchars(company_name()) ?></title>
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
        <div class="card">
            <div class="card-header">
                <span><i class="bi bi-pen me-1"></i> Payment Proofs</span>
            </div>
            <div class="card-body p-4">
                <div class="table-responsive">
                    <table id="financeProofsTable" class="table table-hover align-middle mb-0 w-100">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Subscriber Name / Account-ID</th>
                                <th>Collected By</th>
                                <th>Amount</th>
                                <th>Date Time</th>
                                <th>Status</th>
                                <th>Proof</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($payments as $p): ?>
                                <?php
                                $collector = trim((string) ($p['collector_name'] ?? '')) !== ''
                                    ? $p['collector_name']
                                    : (trim((string) ($p['collector_user_name'] ?? '')) !== '' ? $p['collector_user_name'] : '—');
                                ?>
                                <tr>
                                    <td></td>
                                    <td>
                                        <div class="fw-semibold"><?= htmlspecialchars($p['subscriber_name'] ?? '—') ?></div>
                                        <div class="text-muted-c small"><?= htmlspecialchars($p['account_id']) ?></div>
                                    </td>
                                    <td><?= htmlspecialchars((string) $collector) ?></td>
                                    <td data-order="<?= (float) $p['amount'] ?>" class="fw-semibold">PHP <?= number_format((float) $p['amount'], 2) ?></td>
                                    <td data-order="<?= htmlspecialchars($p['payment_date']) ?>"><?= htmlspecialchars(date('d/m/Y H:i', strtotime((string) $p['payment_date']))) ?></td>
                                    <td>
                                        <?php if ($p['status'] === 'remitted'): ?>
                                            <span class="badge bg-success"><i class="bi bi-check2-circle me-1"></i>Remitted</span>
                                        <?php else: ?>
                                            <span class="badge bg-warning text-dark"><i class="bi bi-hourglass-split me-1"></i>Collected</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($p['has_signature']): ?>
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
    $(function () {
        CRUD.initFinanceProofs();
    });
</script>
</body>
</html>