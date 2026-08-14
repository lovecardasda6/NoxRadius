<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/technician.php';
require_once __DIR__ . '/../../helpers/csrf.php';
require_once __DIR__ . '/../../helpers/payments.php';

tech_require();
tech_require_permission('payments.collect');

$techUserId = tech_user_id();
$payments = technician_payment_list((int) $techUserId);
$summary = technician_payment_summary((int) $techUserId);
$today = technician_payment_summary((int) $techUserId, date('Y-m-d'), date('Y-m-d'));

$pageTitle = 'Payment Received';
$activePage = 'tech-billing';
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Payment Received - NoxRadius Field</title>
    <meta name="theme-color" content="#0f172a">
    <link rel="manifest" href="../../assets/pwa/manifest.json">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link href="../../assets/css/dashboard.css" rel="stylesheet">
    <link href="../../assets/css/technician.css" rel="stylesheet">
</head>
<body>

<?php include __DIR__ . '/_sidebar.php'; ?>

<main class="main">
    <?php include __DIR__ . '/_topbar.php'; ?>

    <div class="page-content">
        <div class="row g-3 mb-3">
            <div class="col-sm-4">
                <div class="card stat-tile">
                    <div class="card-body">
                        <div class="text-muted-c small">Amount Received Today</div>
                        <div class="fs-3 fw-bold">PHP <?= number_format($today['total'], 2) ?></div>
                    </div>
                </div>
            </div>
            <div class="col-sm-4">
                <div class="card stat-tile">
                    <div class="card-body">
                        <div class="text-muted-c small">Pending Clearance</div>
                        <div class="fs-3 fw-bold">PHP <?= number_format($summary['collected'], 2) ?></div>
                    </div>
                </div>
            </div>
            <div class="col-sm-4">
                <div class="card stat-tile">
                    <div class="card-body">
                        <div class="text-muted-c small">Total Received</div>
                        <div class="fs-3 fw-bold">PHP <?= number_format($summary['total'], 2) ?></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header d-flex align-items-center justify-content-between">
                <span><i class="bi bi-wallet2 me-1"></i> Payment Received</span>
                <button class="btn btn-sm btn-primary" id="addPaymentBtn" type="button">
                    <i class="bi bi-plus-lg me-1"></i>Add Payment
                </button>
            </div>
            <div class="card-body p-4">
                <div class="table-responsive">
                    <table id="techPaymentsTable" class="table table-hover align-middle mb-0 w-100">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Subscriber Name / Account-ID</th>
                                <th>Amount</th>
                                <th>Date Time</th>
                                <th>Proof (Signature)</th>
                                <th>Status</th>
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
                                    <td data-order="<?= (float) $p['amount'] ?>" class="fw-semibold">PHP <?= number_format((float) $p['amount'], 2) ?></td>
                                    <td data-order="<?= htmlspecialchars($p['payment_date']) ?>"><?= htmlspecialchars(date('d/m/Y H:i', strtotime((string) $p['payment_date']))) ?></td>
                                    <td>
                                        <?php if ($p['has_signature']): ?>
                                            <button type="button" class="btn btn-sm btn-outline-primary btn-view-proof"
                                                    data-signature="<?= htmlspecialchars(base64_encode((string) $p['signature_data'])) ?>"
                                                    data-payment-id="<?= (int) $p['id'] ?>"
                                                    data-subscriber="<?= htmlspecialchars($p['subscriber_name'] ?? $p['account_id']) ?>">
                                                <i class="bi bi-pen me-1"></i>View Proof
                                            </button>
                                        <?php else: ?>
                                            <span class="text-muted-c">—</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($p['status'] === 'remitted'): ?>
                                            <span class="badge bg-success"><i class="bi bi-check2-circle me-1"></i>Remitted</span>
                                        <?php else: ?>
                                            <span class="badge bg-warning text-dark"><i class="bi bi-hourglass-split me-1"></i>Collected</span>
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

<!-- Add Payment Modal -->
<div class="modal fade" id="paymentModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <form id="paymentForm" novalidate>
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-cash-coin me-1"></i> Add Payment</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="subscriber_id" id="paymentSubscriberId">
                    <input type="hidden" name="signature_data" id="paymentSignatureData">

                    <div class="mb-3">
                        <label class="form-label">Subscriber <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="text" class="form-control" id="paymentSubscriberDisplay" readonly
                                   placeholder="Tap Search to find a subscriber...">
                            <button type="button" class="btn btn-primary" id="btnSearchSubscriber">
                                <i class="bi bi-search me-1"></i>Search Subscriber
                            </button>
                        </div>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="paymentPlan">Subscriber Plan</label>
                            <input type="text" class="form-control" id="paymentPlan" readonly>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="paymentAmount">Amount (PHP) <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" id="paymentAmount" name="amount" step="0.01" min="0.01" inputmode="decimal" required>
                        </div>
                    </div>

                    <div class="mb-3 mt-3">
                        <label class="form-label" for="paymentNotes">Notes (optional)</label>
                        <input type="text" class="form-control" id="paymentNotes" name="notes" maxlength="255">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Client Signature <span class="text-danger">*</span></label>
                        <div class="signature-wrap">
                            <canvas id="signatureCanvas" width="700" height="220"></canvas>
                            <div class="d-flex align-items-center mt-2">
                                <span class="text-muted-c small">Have the client sign above with their finger.</span>
                                <button type="button" class="btn btn-sm btn-outline-secondary ms-auto" id="clearSignatureBtn">
                                    <i class="bi bi-eraser me-1"></i>Clear
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Proof Images <span class="text-muted-c small">(optional, max 5)</span></label>
                        <input type="file" class="form-control" id="paymentProofInput" accept="image/*" multiple>
                        <div class="d-flex flex-wrap gap-2 mt-2" id="proofPreviewRow"></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="paymentSaveBtn">
                        <i class="bi bi-check2-circle me-1"></i>Save Payment
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Subscriber Picker Modal -->
<div class="modal fade" id="subscriberPickerModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-people me-1"></i> Select Subscriber</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <input type="text" class="form-control mb-3" id="subscriberPickerSearch"
                       placeholder="Search subscriber name or account ID..." autocomplete="off">
                <div class="table-responsive">
                    <table id="subscriberPickerTable" class="table table-hover align-middle mb-0 w-100">
                        <thead>
                            <tr>
                                <th style="width: 40px;">#</th>
                                <th>Subscriber Name / Account ID</th>
                                <th>Plan</th>
                                <th>Monthly Fee</th>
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
                    <img id="proofSignature" class="img-fluid border rounded" alt="Client signature">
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
<script src="../../assets/js/technician.js"></script>
<script src="../../assets/js/pwa-register.js"></script>
<script>
    window.NX_CSRF = <?= json_encode(csrf_token()) ?>;
    window.NX_PAYMENT_SEARCH_URL = '<?= BASE_URL ?>/ajax/technician/payment_subscriber_search.php';
    window.NX_PAYMENT_SAVE_URL = '<?= BASE_URL ?>/ajax/technician/payment_save.php';
    window.NX_PROOFS_URL = '<?= BASE_URL ?>/ajax/technician/payment_proofs.php';
    $(function () {
        Tech.initPayments();
    });
</script>
</body>
</html>
