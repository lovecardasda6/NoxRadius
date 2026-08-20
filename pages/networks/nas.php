<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/auth.php';
require_once __DIR__ . '/../../helpers/csrf.php';
require_once __DIR__ . '/../../helpers/company.php';

auth_require_permission('networks.view');

$canManage = auth_can('networks.manage');

$nasList = db_fetch_all(
    'SELECT id, nasname, shortname, type, ports, secret, server, community, login_protocol, login_username, login_password, description
     FROM nas
     WHERE deleted_at IS NULL
     ORDER BY nasname'
);

$nasTypes = ['other', 'cisco', 'mikrotik', 'juniper', 'ruckus', 'ubiquiti', 'zte', 'huawei', 'alcatel'];

$loginProtocols = ['snmp', 'ssh', 'telnet', 'api'];

$pageTitle = 'NAS';
$activePage = 'nas';
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NAS - <?= htmlspecialchars(company_name()) ?></title>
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
        <div class="d-flex align-items-center justify-content-between mb-3">
            <span class="text-muted-c small">Manage NAS (RADIUS clients)</span>
            <?php if ($canManage): ?>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#nasModal" id="addNasBtn">
                    <i class="bi bi-plus-lg"></i> Add NAS
                </button>
            <?php endif; ?>
        </div>

        <div class="card">
            <div class="card-header d-flex align-items-center justify-content-between">
                <span>NAS / RADIUS Clients</span>
            </div>
            <div class="card-body p-4">
                <div class="table-responsive">
                    <table id="nasTable" class="table table-hover align-middle mb-0 w-100">
                        <thead>
                            <tr>
                                <th style="width: 50px;">#</th>
                                <th>NAS Name</th>
                                <th>Short Name</th>
                                <th>Type</th>
                                <th>Ports</th>
                                <th>Secret</th>
                                <th>Server</th>
                                <th>Login Protocol</th>
                                <th>Login Username</th>
                                <th>Login Password</th>
                                <th>Description</th>
                                <?php if ($canManage): ?><th style="width: 120px;">Actions</th><?php endif; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($nasList as $nas): ?>
                                <tr data-id="<?= (int) $nas['id'] ?>"
                                    data-nasname="<?= htmlspecialchars($nas['nasname']) ?>"
                                    data-shortname="<?= htmlspecialchars($nas['shortname'] ?? '') ?>"
                                    data-type="<?= htmlspecialchars($nas['type']) ?>"
                                    data-ports="<?= $nas['ports'] !== null ? (int) $nas['ports'] : '' ?>"
                                    data-secret="<?= htmlspecialchars($nas['secret']) ?>"
                                    data-server="<?= htmlspecialchars($nas['server'] ?? '') ?>"
                                    data-community="<?= htmlspecialchars($nas['community'] ?? '') ?>"
                                    data-login-protocol="<?= htmlspecialchars($nas['login_protocol'] ?? '') ?>"
                                    data-login-username="<?= htmlspecialchars($nas['login_username'] ?? '') ?>"
                                    data-login-password="<?= htmlspecialchars($nas['login_password'] ?? '') ?>"
                                    data-description="<?= htmlspecialchars($nas['description'] ?? '') ?>">
                                    <td></td>
                                    <td class="fw-semibold"><?= htmlspecialchars($nas['nasname']) ?></td>
                                    <td><?= $nas['shortname'] !== null && $nas['shortname'] !== '' ? htmlspecialchars($nas['shortname']) : '<span class="text-muted-c">—</span>' ?></td>
                                    <td><?= htmlspecialchars($nas['type']) ?></td>
                                    <td><?= $nas['ports'] !== null ? (int) $nas['ports'] : '<span class="text-muted-c">—</span>' ?></td>
                                    <td><code><?= htmlspecialchars($nas['secret']) ?></code></td>
                                    <td><?= $nas['server'] !== null && $nas['server'] !== '' ? htmlspecialchars($nas['server']) : '<span class="text-muted-c">—</span>' ?></td>
                                    <td><?= $nas['login_protocol'] !== null && $nas['login_protocol'] !== '' ? htmlspecialchars($nas['login_protocol']) : '<span class="text-muted-c">—</span>' ?></td>
                                    <td><?= $nas['login_username'] !== null && $nas['login_username'] !== '' ? htmlspecialchars($nas['login_username']) : '<span class="text-muted-c">—</span>' ?></td>
                                    <td><?= $nas['login_password'] !== null && $nas['login_password'] !== '' ? '<code>••••••</code>' : '<span class="text-muted-c">—</span>' ?></td>
                                    <td><?= $nas['description'] !== null && $nas['description'] !== '' ? htmlspecialchars($nas['description']) : '<span class="text-muted-c">—</span>' ?></td>
                                    <?php if ($canManage): ?>
                                        <td>
                                            <div class="d-flex gap-1">
                                                <a class="icon-btn btn-view" href="nas-view.php?id=<?= (int) $nas['id'] ?>" target="_blank" title="View details">
                                                    <i class="bi bi-eye"></i>
                                                </a>
                                                <button class="icon-btn btn-edit" data-id="<?= (int) $nas['id'] ?>" title="Edit">
                                                    <i class="bi bi-pencil"></i>
                                                </button>
                                                <button class="icon-btn text-danger btn-delete" data-id="<?= (int) $nas['id'] ?>" data-name="<?= htmlspecialchars($nas['nasname']) ?>" title="Delete">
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
</main>

<div class="modal fade" id="nasModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form class="modal-content" id="nasForm" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="id" id="nasId" value="">
            <div class="modal-header">
                <h5 class="modal-title" id="nasModalTitle">Add NAS</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="nasname" class="form-label">NAS Name (IP / hostname) <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="nasname" name="nasname" placeholder="e.g. 192.168.1.2" required>
                    </div>
                    <div class="col-md-6">
                        <label for="shortname" class="form-label">Short Name</label>
                        <input type="text" class="form-control" id="shortname" name="shortname" placeholder="e.g. router-1">
                    </div>
                    <div class="col-md-6">
                        <label for="type" class="form-label">Type</label>
                        <select class="form-select" id="type" name="type">
                            <?php foreach ($nasTypes as $t): ?>
                                <option value="<?= htmlspecialchars($t) ?>"><?= htmlspecialchars($t) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label for="ports" class="form-label">Ports</label>
                        <input type="number" class="form-control" id="ports" name="ports" min="0" step="1">
                    </div>
                    <div class="col-md-6">
                        <label for="secret" class="form-label">Shared Secret <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="password" class="form-control" id="secret" name="secret" value="" required>
                            <button class="btn btn-outline-secondary" type="button" id="toggleSecret" title="Toggle visibility">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label for="server" class="form-label">Server</label>
                        <input type="text" class="form-control" id="server" name="server" placeholder="Optional server address">
                    </div>
                    <div class="col-md-6">
                        <label for="community" class="form-label">Community</label>
                        <input type="text" class="form-control" id="community" name="community" placeholder="Optional SNMP community">
                    </div>
                    <div class="col-12">
                        <hr class="my-2">
                        <div class="text-muted-c small fw-semibold mb-2">Login Credentials <span class="fw-normal">(optional — direct device access)</span></div>
                    </div>
                    <div class="col-md-6">
                        <label for="login_protocol" class="form-label">Protocol</label>
                        <select class="form-select" id="login_protocol" name="login_protocol">
                            <option value="">— None —</option>
                            <?php foreach ($loginProtocols as $lp): ?>
                                <option value="<?= htmlspecialchars($lp) ?>"><?= htmlspecialchars($lp) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label for="login_username" class="form-label">Username</label>
                        <input type="text" class="form-control" id="login_username" name="login_username" placeholder="Optional login username">
                    </div>
                    <div class="col-md-6">
                        <label for="login_password" class="form-label">Password</label>
                        <div class="input-group">
                            <input type="password" class="form-control" id="login_password" name="login_password" placeholder="Optional login password">
                            <button class="btn btn-outline-secondary" type="button" id="toggleLoginPassword" title="Toggle visibility">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label for="description" class="form-label">Description</label>
                        <input type="text" class="form-control" id="description" name="description" placeholder="e.g. Core router">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary" id="nasSaveBtn">Save NAS</button>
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
    initCrud('nas');

    $(function () {
        var editId = new URLSearchParams(window.location.search).get("edit");
        if (editId) {
            var row = $("#nasTable tr[data-id='" + parseInt(editId, 10) + "']");
            if (row.length) {
                row.find(".btn-edit").trigger("click");
            }
        }
    });
</script>
</body>
</html>