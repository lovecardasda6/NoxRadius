<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/auth.php';
require_once __DIR__ . '/../../helpers/csrf.php';
require_once __DIR__ . '/../../helpers/ip_configuration.php';
require_once __DIR__ . '/../../helpers/company.php';

auth_require_permission('internal.view');

$canManage = auth_can('internal.manage');

$tabs = [
    'issue' => 'Issue',
    'milestone' => 'Milestone',
    'ip-config' => 'IP Configuration',
    'others' => 'Others',
];

$activeTab = (string) ($_GET['tab'] ?? 'ip-config');
if (!array_key_exists($activeTab, $tabs)) {
    $activeTab = 'ip-config';
}

$ipConfigs = ip_config_list();

$pageTitle = 'Internal';
$activePage = 'internal';
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Internal - <?= htmlspecialchars(company_name()) ?></title>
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
            <span class="text-muted-c small">Internal operations: IP address planning, issues, milestones, and other internal records</span>
        </div>

        <ul class="nav nav-tabs onu-tabs mb-3" role="tablist">
            <?php foreach ($tabs as $key => $label): ?>
                <li class="nav-item" role="presentation">
                    <a class="nav-link<?= $activeTab === $key ? ' active' : '' ?>" href="internal.php?tab=<?= htmlspecialchars($key) ?>">
                        <?= htmlspecialchars($label) ?>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>

        <div class="tab-content">
            <?php if ($activeTab === 'ip-config'): ?>
                <div class="tab-pane fade show active" role="tabpanel">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <span class="text-muted-c small">Manage internal IP CIDR records</span>
                        <?php if ($canManage): ?>
                            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#ipConfigModal" id="addIpConfigBtn">
                                <i class="bi bi-plus-lg"></i> Add IP Configuration
                            </button>
                        <?php endif; ?>
                    </div>

                    <div class="card">
                        <div class="card-header d-flex align-items-center justify-content-between">
                            <span><i class="bi bi-hdd-network me-1"></i> IP Configuration</span>
                        </div>
                        <div class="card-body p-4">
                            <div class="table-responsive">
                                <table id="ipConfigsTable" class="table table-hover align-middle mb-0 w-100">
                                    <thead>
                                        <tr>
                                            <th style="width: 50px;">#</th>
                                            <th>CIDR Notation</th>
                                            <th>IP Range From</th>
                                            <th>IP Range To</th>
                                            <th>Notes</th>
                                            <?php if ($canManage): ?><th style="width: 150px;">Actions</th><?php endif; ?>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($ipConfigs as $ipc): ?>
                                            <tr>
                                                <td></td>
                                                <td class="fw-semibold"><code><?= htmlspecialchars($ipc['cidr']) ?></code></td>
                                                <td><?= $ipc['ip_range_from'] !== null && $ipc['ip_range_from'] !== '' ? htmlspecialchars($ipc['ip_range_from']) : '<span class="text-muted-c">—</span>' ?></td>
                                                <td><?= $ipc['ip_range_to'] !== null && $ipc['ip_range_to'] !== '' ? htmlspecialchars($ipc['ip_range_to']) : '<span class="text-muted-c">—</span>' ?></td>
                                                <td><?= $ipc['notes'] !== null && $ipc['notes'] !== '' ? htmlspecialchars($ipc['notes']) : '<span class="text-muted-c">—</span>' ?></td>
                                                <?php if ($canManage): ?>
                                                    <td>
                                                        <div class="d-flex gap-1">
                                                            <a class="icon-btn btn-view-ip" href="ip-config-view.php?id=<?= (int) $ipc['id'] ?>" title="View">
                                                                <i class="bi bi-eye"></i>
                                                            </a>
                                                            <button class="icon-btn btn-edit-ip" data-id="<?= (int) $ipc['id'] ?>" data-cidr="<?= htmlspecialchars($ipc['cidr'], ENT_QUOTES) ?>" data-from="<?= htmlspecialchars((string) ($ipc['ip_range_from'] ?? ''), ENT_QUOTES) ?>" data-to="<?= htmlspecialchars((string) ($ipc['ip_range_to'] ?? ''), ENT_QUOTES) ?>" data-notes="<?= htmlspecialchars((string) ($ipc['notes'] ?? ''), ENT_QUOTES) ?>" title="Edit">
                                                                <i class="bi bi-pencil"></i>
                                                            </button>
                                                            <button class="icon-btn text-danger btn-delete-ip" data-id="<?= (int) $ipc['id'] ?>" data-cidr="<?= htmlspecialchars($ipc['cidr']) ?>" title="Delete">
                                                                <i class="bi bi-trash"></i>
                                                            </button>
                                                        </div>
                                                    </td>
                                                <?php endif; ?>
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
                            <i class="bi <?= $activeTab === 'issue' ? 'bi-exclamation-diamond' : ($activeTab === 'milestone' ? 'bi-flag' : 'bi-three-dots') ?>" style="font-size: 2rem;"></i>
                            <p class="mt-2 mb-0"><?= htmlspecialchars($tabs[$activeTab]) ?> module is under construction and will be available soon.</p>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</main>

<div class="modal fade" id="ipConfigModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form class="modal-content" id="ipConfigForm" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="id" id="ipConfigId" value="">
            <div class="modal-header">
                <h5 class="modal-title" id="ipConfigModalTitle">Add IP Configuration</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-12">
                        <label for="cidr" class="form-label">CIDR Notation <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="cidr" name="cidr" maxlength="64" placeholder="e.g. 192.168.10.0/24" required>
                        <div class="form-text">Network address with prefix length.</div>
                    </div>
                    <div class="col-6">
                        <label for="ipRangeFrom" class="form-label">IP Range From</label>
                        <input type="text" class="form-control" id="ipRangeFrom" name="ip_range_from" maxlength="45" placeholder="e.g. 192.168.10.10">
                        <div class="form-text">Start of the usable range.</div>
                    </div>
                    <div class="col-6">
                        <label for="ipRangeTo" class="form-label">IP Range To</label>
                        <input type="text" class="form-control" id="ipRangeTo" name="ip_range_to" maxlength="45" placeholder="e.g. 192.168.10.250">
                        <div class="form-text">End of the usable range.</div>
                    </div>
                    <div class="col-12">
                        <label for="notes" class="form-label">Notes</label>
                        <textarea class="form-control" id="ip_notes" name="notes" rows="3" maxlength="2000" placeholder="Purpose of this subnet, VLAN, location, etc."></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary" id="ipConfigSaveBtn">Save IP Configuration</button>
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
    initCrud('internal');
</script>
</body>
</html>