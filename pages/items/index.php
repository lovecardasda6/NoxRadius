<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/auth.php';
require_once __DIR__ . '/../../helpers/csrf.php';
require_once __DIR__ . '/../../helpers/company.php';

auth_require_permission('items.view');

$canManage = auth_can('items.manage');

$tabs = [
    'items' => 'Items',
    'service' => 'Service',
    'internet-plan' => 'Internet Plan',
    'packages' => 'Packages',
    'others' => 'Others',
];

$activeTab = (string) ($_GET['tab'] ?? 'items');
if (!array_key_exists($activeTab, $tabs)) {
    $activeTab = 'items';
}

$plans = db_fetch_all(
    'SELECT p.id, p.name, p.category, p.duration_days, p.speed, p.monthly_fee, p.description, p.is_active,
            (SELECT GROUP_CONCAT(CONCAT(r.attribute_name, \' \', r.op, \' \', r.value) ORDER BY r.id SEPARATOR \' | \')
             FROM internet_plan_reply r
             WHERE r.internet_plan_id = p.id AND r.deleted_at IS NULL) AS radreply_preview
     FROM internet_plans p
     WHERE p.deleted_at IS NULL
     ORDER BY p.name'
);

$pageTitle = 'Items and Services';
$activePage = 'items-services';
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Items and Services - <?= htmlspecialchars(company_name()) ?></title>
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
        <div class="mb-3">
            <span class="text-muted-c small">Masterfile for sellable items, services, internet plans, packages, and other offerings</span>
        </div>

        <ul class="nav nav-tabs onu-tabs mb-3" role="tablist">
            <?php foreach ($tabs as $key => $label): ?>
                <li class="nav-item" role="presentation">
                    <a class="nav-link<?= $activeTab === $key ? ' active' : '' ?>" href="index.php?tab=<?= htmlspecialchars($key) ?>">
                        <?= htmlspecialchars($label) ?>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>

        <div class="tab-content">
            <?php if ($activeTab === 'internet-plan'): ?>
                <div class="tab-pane fade show active" role="tabpanel">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <span class="text-muted-c small">Manage internet plan offerings</span>
                        <?php if ($canManage): ?>
                            <a class="btn btn-primary" href="internet-plan-form.php">
                                <i class="bi bi-plus-lg"></i> Add New Internet Plan
                            </a>
                        <?php endif; ?>
                    </div>

                    <div class="card">
                        <div class="card-header d-flex align-items-center justify-content-between">
                            <span><i class="bi bi-wifi me-1"></i> Internet Plans</span>
                        </div>
                        <div class="card-body p-4">
                            <div class="table-responsive">
                                <table id="internetPlansTable" class="table table-hover align-middle mb-0 w-100">
                                    <thead>
                                        <tr>
                                            <th style="width: 50px;">#</th>
                                            <th>Plan Name</th>
                                            <th>Category</th>
                                            <th>Duration</th>
                                            <th>Speed</th>
                                            <th>Monthly Fee</th>
                                            <th>Description</th>
                                            <th>Radius Reply Attributes</th>
                                            <th>Status</th>
                                            <th style="width: 120px;">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($plans as $plan): ?>
                                            <tr>
                                                <td></td>
                                                <td class="fw-semibold"><?= htmlspecialchars($plan['name']) ?></td>
                                                <td>
                                                    <?php if (($plan['category'] ?? '') === 'Prepaid'): ?>
                                                        <span class="badge bg-info text-dark">Prepaid</span>
                                                    <?php else: ?>
                                                        <span class="badge bg-primary">Postpaid</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?php if (($plan['category'] ?? '') === 'Prepaid' && (int) ($plan['duration_days'] ?? 0) > 0): ?>
                                                        <span class="text-nowrap"><?= (int) $plan['duration_days'] ?> day(s)</span>
                                                    <?php else: ?>
                                                        <span class="text-muted-c">—</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?= $plan['speed'] !== '' ? htmlspecialchars($plan['speed']) : '<span class="text-muted-c">—</span>' ?></td>
                                                <td>&#8369; <?= number_format((float) $plan['monthly_fee'], 2) ?></td>
                                                <td><?= $plan['description'] !== '' ? htmlspecialchars($plan['description']) : '<span class="text-muted-c">—</span>' ?></td>
                                                <td>
                                                    <?php if (!empty($plan['radreply_preview'])): ?>
                                                        <span class="text-muted-c small" title="<?= htmlspecialchars((string) $plan['radreply_preview']) ?>"><?= htmlspecialchars(mb_strimwidth((string) $plan['radreply_preview'], 0, 45, '…')) ?></span>
                                                    <?php else: ?>
                                                        <span class="text-muted-c">—</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?php if ((int) $plan['is_active'] === 1): ?>
                                                        <span class="badge bg-success">Active</span>
                                                    <?php else: ?>
                                                        <span class="badge bg-secondary">Inactive</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?php if ($canManage): ?>
                                                        <div class="d-flex gap-1">
                                                            <a class="icon-btn btn-edit" href="internet-plan-form.php?id=<?= (int) $plan['id'] ?>" title="Edit">
                                                                <i class="bi bi-pencil"></i>
                                                            </a>
                                                            <button class="icon-btn text-danger btn-delete" data-id="<?= (int) $plan['id'] ?>" data-name="<?= htmlspecialchars($plan['name']) ?>" title="Delete">
                                                                <i class="bi bi-trash"></i>
                                                            </button>
                                                        </div>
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
            <?php else: ?>
                <div class="tab-pane fade show active" role="tabpanel">
                    <div class="card">
                        <div class="card-body text-center text-muted-c py-5">
                            <i class="bi <?= $activeTab === 'items' ? 'bi-box-seam' : ($activeTab === 'service' ? 'bi-wrench-adjustable' : ($activeTab === 'packages' ? 'bi-boxes' : 'bi-three-dots')) ?>" style="font-size: 2rem;"></i>
                            <p class="mt-2 mb-0"><?= htmlspecialchars($tabs[$activeTab]) ?> module is under construction and will be available soon.</p>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</main>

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
    initCrud('items');
</script>
</body>
</html>