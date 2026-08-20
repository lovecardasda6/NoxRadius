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

$id = (int) ($_GET['id'] ?? 0);

$nas = db_fetch_one(
    'SELECT id, nasname, shortname, type, ports, secret, server, community, login_protocol, login_username, login_password, description, created_at, updated_at
     FROM nas
     WHERE id = :id AND deleted_at IS NULL',
    ['id' => $id]
);

if ($nas === null) {
    header('Location: nas.php');
    exit;
}

$profiles = db_fetch_all(
    'SELECT id, name
     FROM nas_ppp_profiles
     WHERE nas_id = :id AND deleted_at IS NULL
     ORDER BY name',
    ['id' => $nas['id']]
);

$pageTitle = 'NAS - ' . $nas['nasname'];
$activePage = 'nas';

$h = function (mixed $value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};

$fmt = function (mixed $value): string {
    return $value !== null && $value !== '' ? htmlspecialchars((string) $value) : '—';
};

$field = function (string $label, string $value): string {
    return '<div class="col-md-6 mb-3">
                <div class="text-muted-c small text-uppercase">' . htmlspecialchars($label) . '</div>
                <div class="fw-medium">' . $value . '</div>
            </div>';
};
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $h($nas['nasname']) ?> - <?= htmlspecialchars(company_name()) ?></title>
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
        <div class="d-flex align-items-center justify-content-between mb-3">
            <span class="text-muted-c small">Networks &rsaquo; NAS &rsaquo; <strong><?= $h($nas['nasname']) ?></strong></span>
            <div class="d-flex gap-2">
                <?php if ($canManage): ?>
                    <a href="nas.php?edit=<?= (int) $nas['id'] ?>" class="btn btn-outline-primary" title="Edit this NAS">
                        <i class="bi bi-pencil"></i> Edit
                    </a>
                <?php endif; ?>
                <a href="nas.php" class="btn btn-outline-secondary">
                    <i class="bi bi-arrow-left"></i> Back to NAS
                </a>
            </div>
        </div>

        <div class="card mb-4">
            <div class="card-header d-flex align-items-center justify-content-between">
                <span><i class="bi bi-router me-1"></i> NAS Details</span>
                <span class="badge text-bg-secondary">RADIUS Client</span>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <?= $field('NAS Name (IP / hostname)', '<code class="fw-semibold">' . $h($nas['nasname']) . '</code>') ?>
                    <?= $field('Short Name', $fmt($nas['shortname'])) ?>
                    <?= $field('Type', $fmt($nas['type'])) ?>
                    <?= $field('Ports', $nas['ports'] !== null ? (string) (int) $nas['ports'] : '—') ?>
                    <?= $field('Shared Secret', '<code>' . $h($nas['secret']) . '</code>') ?>
                    <?= $field('Server', $fmt($nas['server'])) ?>
                    <?= $field('Community', $fmt($nas['community'])) ?>
                    <?= $field('Description', $fmt($nas['description'])) ?>
                </div>
            </div>
        </div>

        <div class="card mb-4">
            <div class="card-header">
                <span><i class="bi bi-key me-1"></i> Login Credentials <span class="text-muted-c small fw-normal">(direct device access)</span></span>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <?= $field('Protocol', $fmt($nas['login_protocol'])) ?>
                    <?= $field('Username', $fmt($nas['login_username'])) ?>
                    <div class="col-md-6 mb-3">
                        <div class="text-muted-c small text-uppercase">Password</div>
                        <div class="fw-medium">
                            <?php if ($nas['login_password'] !== null && $nas['login_password'] !== ''): ?>
                                <span class="d-inline-flex align-items-center gap-2">
                                    <code id="viewLoginPassword">••••••</code>
                                    <button type="button" class="icon-btn" id="toggleViewLoginPassword" title="Toggle visibility">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                </span>
                            <?php else: ?>
                                —
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card mb-4">
            <div class="card-header d-flex align-items-center justify-content-between">
                <span><i class="bi bi-list-check me-1"></i> PPP Profiles <span class="text-muted-c small fw-normal">(MikroTik /ppp profile)</span></span>
                <?php if ($canManage): ?>
                    <button type="button" class="btn btn-sm btn-primary" id="addPppProfileBtn" title="Add a MikroTik PPP profile">
                        <i class="bi bi-plus-lg"></i> Add Profile
                    </button>
                <?php endif; ?>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table id="nasPppProfilesTable" class="table table-hover align-middle mb-0 w-100">
                        <thead>
                            <tr>
                                <th style="width: 50px;">#</th>
                                <th>Name</th>
                                <?php if ($canManage): ?><th style="width: 120px;">Actions</th><?php endif; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($profiles as $p): ?>
                                <tr data-id="<?= (int) $p['id'] ?>"
                                    data-name="<?= htmlspecialchars($p['name']) ?>">
                                    <td></td>
                                    <td class="fw-semibold"><?= htmlspecialchars($p['name']) ?></td>
                                    <?php if ($canManage): ?>
                                        <td>
                                            <div class="d-flex gap-1">
                                                <button class="icon-btn btn-edit" data-id="<?= (int) $p['id'] ?>" title="Edit">
                                                    <i class="bi bi-pencil"></i>
                                                </button>
                                                <button class="icon-btn text-danger btn-delete" data-id="<?= (int) $p['id'] ?>" data-name="<?= htmlspecialchars($p['name']) ?>" title="Delete">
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

        <div class="card">
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="text-muted-c small">Created: <strong><?= $nas['created_at'] !== null ? $h(date('d/m/Y H:i', strtotime((string) $nas['created_at']))) : '—' ?></strong></div>
                    </div>
                    <div class="col-md-6">
                        <div class="text-muted-c small">Updated: <strong><?= ($nas['updated_at'] ?? null) !== null ? $h(date('d/m/Y H:i', strtotime((string) $nas['updated_at']))) : '—' ?></strong></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<div class="modal fade" id="pppProfileModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form class="modal-content" id="pppProfileForm" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="id" id="pppProfileId" value="">
            <input type="hidden" name="nas_id" value="<?= (int) $nas['id'] ?>">
            <div class="modal-header">
                <h5 class="modal-title" id="pppProfileModalTitle">Add PPP Profile</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label for="ppp_name" class="form-label">Profile Name <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="ppp_name" name="name" placeholder="e.g. default" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary" id="pppProfileSaveBtn">Save Profile</button>
            </div>
        </form>
    </div>
</div>

<div id="nxToast"></div>

<script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="../../assets/js/dashboard.js"></script>
<script src="../../assets/js/crud.js"></script>
<script>
    window.NX_CSRF = <?= json_encode(csrf_token()) ?>;
    initCrud('nasProfiles');

    $(function () {
        var password = <?= json_encode($nas['login_password'] ?? '') ?>;

        $("#toggleViewLoginPassword").on("click", function () {
            var btn = $(this);
            if ($("#viewLoginPassword").text() === "••••••") {
                $("#viewLoginPassword").text(password);
                btn.find("i").removeClass("bi-eye").addClass("bi-eye-slash");
            } else {
                $("#viewLoginPassword").text("••••••");
                btn.find("i").removeClass("bi-eye-slash").addClass("bi-eye");
            }
        });
    });
</script>
</body>
</html>