<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/auth.php';
require_once __DIR__ . '/../../helpers/csrf.php';
require_once __DIR__ . '/../../helpers/freeradius.php';
require_once __DIR__ . '/../../helpers/company.php';

auth_require_permission('items.manage');

$id = (int) ($_GET['id'] ?? 0);

$formPlan = [
    'name' => '',
    'category' => 'Postpaid',
    'duration_days' => '',
    'monthly_fee' => '',
    'speed' => '',
    'description' => '',
    'is_active' => 1,
];

$isEdit = false;

if ($id > 0) {
    $plan = db_fetch_one('SELECT * FROM internet_plans WHERE id = :id AND deleted_at IS NULL', ['id' => $id]);
    if ($plan === null) {
        header('Location: index.php?tab=internet-plan');
        exit;
    }
    $formPlan = $plan;
    $isEdit = true;
}

$pageTitle = $isEdit ? 'Edit Internet Plan' : 'Add New Internet Plan';
$activePage = 'items-services';
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?> - <?= htmlspecialchars(company_name()) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="../../assets/css/dashboard.css" rel="stylesheet">
</head>
<body>

<?php include __DIR__ . '/../../templates/partials/sidebar.php'; ?>

<main class="main">
    <?php include __DIR__ . '/../../templates/partials/topbar.php'; ?>

    <div class="page-content">
        <div class="mb-2">
            <a href="index.php?tab=internet-plan" class="btn btn-sm btn-outline-secondary">
                <i class="bi bi-arrow-left"></i> Return to Internet Plan
            </a>
        </div>
        <div class="mb-3">
            <h5 class="mb-0"><?= htmlspecialchars($pageTitle) ?></h5>
            <span class="text-muted-c small"><?= $isEdit ? 'Update internet plan details' : 'Create a new internet plan offering' ?></span>
        </div>

        <form id="planForm" method="post" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="id" id="planId" value="<?= $isEdit ? (int) $formPlan['id'] : '' ?>">

            <div class="card mb-4">
                <div class="card-header"><i class="bi bi-wifi"></i> Plan Details</div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="name" class="form-label">Plan Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="name" name="name" value="<?= htmlspecialchars($formPlan['name']) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label for="monthly_fee" class="form-label">Price (PHP) <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" id="monthly_fee" name="monthly_fee" min="0" max="99999999.99" step="0.01" value="<?= htmlspecialchars((string) $formPlan['monthly_fee']) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label for="category" class="form-label">Category <span class="text-danger">*</span></label>
                            <select class="form-select" id="category" name="category">
                                <option value="Postpaid" <?= ($formPlan['category'] ?? 'Postpaid') === 'Postpaid' ? 'selected' : '' ?>>Postpaid</option>
                                <option value="Prepaid" <?= ($formPlan['category'] ?? 'Postpaid') === 'Prepaid' ? 'selected' : '' ?>>Prepaid</option>
                            </select>
                            <div class="form-text">Postpaid = recurring monthly billing; Prepaid = upfront / load-based.</div>
                        </div>
                        <div class="col-md-6" id="durationDaysField">
                            <label for="duration_days" class="form-label">Duration (Days)</label>
                            <input type="number" class="form-control" id="duration_days" name="duration_days" min="1" step="1" value="<?= (int) ($formPlan['duration_days'] ?? 0) > 0 ? (int) $formPlan['duration_days'] : '' ?>">
                            <div class="form-text">For Prepaid plans: how many service days one payment of this plan's price buys (e.g. 3 for a 3-day load).</div>
                        </div>
                        <div class="col-md-6">
                            <label for="speed" class="form-label">Speed</label>
                            <input type="text" class="form-control" id="speed" name="speed" maxlength="50" value="<?= htmlspecialchars($formPlan['speed']) ?>" placeholder="e.g. 100 Mbps">
                            <div class="form-text">Visual representation only.</div>
                        </div>
                        <div class="col-md-6">
                            <label for="is_active" class="form-label">is Active</label>
                            <select class="form-select" id="is_active" name="is_active">
                                <option value="1" <?= (int) $formPlan['is_active'] === 1 ? 'selected' : '' ?>>Active</option>
                                <option value="0" <?= (int) $formPlan['is_active'] === 0 ? 'selected' : '' ?>>Inactive</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label for="description" class="form-label">Description</label>
                            <textarea class="form-control" id="description" name="description" rows="3"><?= htmlspecialchars($formPlan['description']) ?></textarea>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-header"><i class="bi bi-shield-check"></i> Radius Check Attributes</div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-2" id="checkAttrsTable">
                            <thead>
                                <tr>
                                    <th style="width: 35%">Attribute</th>
                                    <th style="width: 15%">op</th>
                                    <th style="width: 40%">Value</th>
                                    <th style="width: 10%"></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $checkRows = freeradius_plan_check_attributes($formPlan);
                                if (count($checkRows) === 0) {
                                    $checkRows[] = ['attribute_name' => '', 'op' => ':=', 'value' => ''];
                                }
                                foreach ($checkRows as $cr):
                                ?>
                                <tr>
                                    <td>
                                        <input type="text" class="form-control form-control-sm check-attr" name="check_attribute[]" value="<?= htmlspecialchars($cr['attribute_name']) ?>" placeholder="Attribute name">
                                    </td>
                                    <td>
                                        <select class="form-select form-select-sm check-op" name="check_op[]">
                                            <?php foreach ([':=', '==', '=', '+=', '!=', '>=', '>', '<=', '<'] as $op): ?>
                                            <option value="<?= $op ?>" <?= $cr['op'] === $op ? 'selected' : '' ?>><?= $op ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </td>
                                    <td>
                                        <input type="text" class="form-control form-control-sm check-value" name="check_value[]" value="<?= htmlspecialchars($cr['value']) ?>" placeholder="Value">
                                    </td>
                                    <td>
                                        <button type="button" class="btn btn-sm btn-outline-danger remove-check-row" title="Remove row"><i class="bi bi-trash"></i></button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-primary" id="addCheckRow"><i class="bi bi-plus-lg"></i> Add Check Attribute</button>
                    <div class="form-text mt-2">
                        Each row is pushed to <code>radcheck</code> for subscribers on this plan (e.g. <code>Simultaneous-Use := 1</code>).
                        Rows with empty Attribute or Value are ignored.
                    </div>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-header"><i class="bi bi-arrow-return-right"></i> Radius Reply Attributes</div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-2" id="replyAttrsTable">
                            <thead>
                                <tr>
                                    <th style="width: 35%">Attribute</th>
                                    <th style="width: 15%">op</th>
                                    <th style="width: 40%">Value</th>
                                    <th style="width: 10%"></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $replyRows = freeradius_plan_reply_attributes($formPlan);
                                if (count($replyRows) === 0) {
                                    $replyRows[] = ['attribute_name' => '', 'op' => '=', 'value' => ''];
                                }
                                foreach ($replyRows as $rr):
                                ?>
                                <tr>
                                    <td>
                                        <input type="text" class="form-control form-control-sm reply-attr" name="attr_attribute[]" value="<?= htmlspecialchars($rr['attribute_name']) ?>" placeholder="Attribute name">
                                    </td>
                                    <td>
                                        <select class="form-select form-select-sm reply-op" name="attr_op[]">
                                            <?php foreach (['=', ':=', '==', '+='] as $op): ?>
                                            <option value="<?= $op ?>" <?= $rr['op'] === $op ? 'selected' : '' ?>><?= $op ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </td>
                                    <td>
                                        <input type="text" class="form-control form-control-sm reply-value" name="attr_value[]" value="<?= htmlspecialchars($rr['value']) ?>" placeholder="Value">
                                    </td>
                                    <td>
                                        <button type="button" class="btn btn-sm btn-outline-danger remove-reply-row" title="Remove row"><i class="bi bi-trash"></i></button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-primary" id="addReplyRow"><i class="bi bi-plus-lg"></i> Add Reply Attribute</button>
                    <div class="form-text mt-2">
                        Each row is pushed to <code>radreply</code> for subscribers on this plan (e.g. <code>Mikrotik-Rate-Limit = 20M/20M</code>).
                        Rows with empty Attribute or Value are ignored.
                    </div>
                </div>
            </div>

            <div class="d-flex justify-content-end gap-2 mb-4">
                <?php if ($isEdit): ?>
                <button type="submit" class="btn btn-primary" id="planSaveBtn">
                    <i class="bi bi-check-lg"></i> Save Changes
                </button>
                <?php else: ?>
                <button type="submit" class="btn btn-outline-primary" id="planSaveNewBtn" data-action="save_new">
                    <i class="bi bi-plus-circle"></i> Save and Create New Plan
                </button>
                <button type="submit" class="btn btn-primary" id="planSaveBtn" data-action="save_profile">
                    <i class="bi bi-save"></i> Save Plan and View
                </button>
                <?php endif; ?>
            </div>
        </form>
    </div>
</main>

<div id="nxToast"></div>

<script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="../../assets/js/dashboard.js"></script>
<script src="../../assets/js/crud.js"></script>
<script>
    window.NX_CSRF = <?= json_encode(csrf_token()) ?>;
    initCrud('planForm');

    (function () {
        var cat = document.getElementById('category');
        var durWrap = document.getElementById('durationDaysField');
        var dur = document.getElementById('duration_days');
        if (!cat || !durWrap || !dur) return;
        function sync() {
            var prepaid = cat.value === 'Prepaid';
            durWrap.classList.toggle('d-none', !prepaid);
            if (!prepaid) dur.value = '';
        }
        cat.addEventListener('change', sync);
        sync();
    })();
</script>
</body>
</html>