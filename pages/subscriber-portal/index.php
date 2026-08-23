<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/csrf.php';
require_once __DIR__ . '/../../helpers/validation.php';
require_once __DIR__ . '/../../helpers/subscriber_portal.php';
require_once __DIR__ . '/../../helpers/company.php';

sub_portal_require();

$me = sub_portal_user();
$accounts = sub_portal_linked_accounts((int) $me['id']);

$statusColors = [
    'active' => 'success',
    'pending' => 'warning',
    'suspended' => 'secondary',
    'disconnected' => 'danger',
];

$pageTitle = 'My Accounts';
$activePage = 'sub-accounts';
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#2563eb">
    <link rel="manifest" href="../../assets/pwa/subscriber-manifest.json">
    <title>My Accounts - <?= htmlspecialchars(company_name()) ?> Subscriber Portal</title>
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
        <?php if ($accounts === []): ?>
            <div class="card">
                <div class="card-body text-center py-5">
                    <i class="bi bi-person-plus-fill text-muted-c" style="font-size: 2.5rem;"></i>
                    <h5 class="mt-3 mb-1">No accounts linked yet</h5>
                    <p class="text-muted-c mb-4">
                        Click the <strong>+ Account</strong> button above and enter your Account ID number
                        to link your internet account.
                    </p>
                    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addAccountModal">
                        <i class="bi bi-plus-lg me-1"></i> Add your first Account
                    </button>
                </div>
            </div>
        <?php else: ?>
            <div class="row g-3">
                <?php foreach ($accounts as $index => $account): ?>
                    <?php
                        $subscriberId = (int) $account['id'];
                        $accountId = subscriber_account_id($subscriberId);
                        $statusBadge = $statusColors[$account['status']] ?? 'secondary';
                    ?>
                    <div class="col-12 col-md-6 col-xl-4">
                        <a class="card h-100 text-decoration-none"
                           href="<?= htmlspecialchars(BASE_URL) ?>/pages/subscriber-portal/account.php?id=<?= $subscriberId ?>"
                           style="color: inherit; display: block; transition: box-shadow .15s ease, border-color .15s ease;">
                            <div class="card-body">
                                <div class="d-flex align-items-start justify-content-between gap-2">
                                    <div>
                                        <div class="fw-bold fs-6"><?= htmlspecialchars(subscriber_full_name($account)) ?></div>
                                        <code class="small"><?= htmlspecialchars($accountId) ?></code>
                                    </div>
                                    <span class="badge bg-<?= $statusBadge ?> text-uppercase">
                                        <?= htmlspecialchars((string) $account['status']) ?>
                                    </span>
                                </div>
                                <hr class="my-3">
                                <dl class="row small mb-0">
                                    <dt class="col-5 fw-normal text-muted-c">Plan</dt>
                                    <dd class="col-7 mb-1 fw-semibold">
                                        <?= $account['plan_name'] !== null
                                            ? htmlspecialchars($account['plan_name'] . (($account['plan_speed'] ?? '') !== '' ? ' · ' . $account['plan_speed'] : ''))
                                            : '<span class="text-muted-c">No plan</span>' ?>
                                    </dd>
                                    <dt class="col-5 fw-normal text-muted-c">Monthly Fee</dt>
                                    <dd class="col-7 mb-1 fw-semibold">
                                        <?= $account['plan_fee'] !== null ? 'PHP ' . number_format((float) $account['plan_fee'], 2) : '&mdash;' ?>
                                    </dd>
                                    <dt class="col-5 fw-normal text-muted-c">Due Date</dt>
                                    <dd class="col-7 mb-0 fw-semibold">
                                        <?= ($account['expiration_date'] ?? '') !== ''
                                            ? htmlspecialchars(date('M j, Y', strtotime((string) $account['expiration_date'])))
                                            : '&mdash;' ?>
                                    </dd>
                                </dl>
                            </div>
                            <div class="card-footer d-flex align-items-center justify-content-between small">
                                <span class="text-muted-c">View profile, payments &amp; SOA</span>
                                <i class="bi bi-arrow-right"></i>
                            </div>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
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
