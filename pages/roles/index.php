<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/auth.php';
require_once __DIR__ . '/../../helpers/permissions.php';
require_once __DIR__ . '/../../helpers/csrf.php';
require_once __DIR__ . '/../../helpers/company.php';

auth_require_permission('roles.view');

$canManage = auth_can('roles.manage');

$roles = db_fetch_all(
    'SELECT r.id, r.name, r.description, r.is_system, r.is_active,
            (SELECT COUNT(*) FROM users u WHERE u.role = r.name AND u.deleted_at IS NULL) AS user_count
     FROM roles r
     WHERE r.deleted_at IS NULL
     ORDER BY r.is_system DESC, r.name'
);

$rolePerms = [];
foreach ($roles as $role) {
    $rolePerms[(int) $role['id']] = array_column(
        db_fetch_all('SELECT permission FROM role_permissions WHERE role_id = :role_id', ['role_id' => $role['id']]),
        'permission'
    );
}

$catalog = permissions_catalog();
$pageTitle = 'Roles';
$activePage = 'roles';
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Roles - <?= htmlspecialchars(company_name()) ?></title>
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
            <span class="text-muted-c small">Create roles and assign module permissions</span>
            <?php if ($canManage): ?>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#roleModal" id="addRoleBtn">
                    <i class="bi bi-plus-lg"></i> Add Role
                </button>
            <?php endif; ?>
        </div>

        <div class="card">
            <div class="card-header d-flex align-items-center justify-content-between">
                <span>Roles &amp; Permissions</span>
            </div>
            <div class="card-body p-4">
                <div class="table-responsive">
                    <table id="rolesTable" class="table table-hover align-middle mb-0 w-100">
                        <thead>
                            <tr>
                                <th style="width: 50px;">#</th>
                                <th>Role</th>
                                <th>Description</th>
                                <th>Users</th>
                                <th>Type</th>
                                <th>Status</th>
                                <?php if ($canManage): ?><th style="width: 120px;">Actions</th><?php endif; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($roles as $role): ?>
                                <tr>
                                    <td></td>
                                    <td class="fw-semibold"><?= htmlspecialchars($role['name']) ?></td>
                                    <td><?= htmlspecialchars($role['description']) ?></td>
                                    <td><?= (int) $role['user_count'] ?></td>
                                    <td>
                                        <span class="badge bg-<?= (int) $role['is_system'] === 1 ? 'dark' : 'info' ?>"><?= (int) $role['is_system'] === 1 ? 'System' : 'Custom' ?></span>
                                    </td>
                                    <td>
                                        <?php $active = (int) $role['is_active'] === 1; ?>
                                        <span class="badge bg-<?= $active ? 'success' : 'secondary' ?>"><?= $active ? 'Active' : 'Inactive' ?></span>
                                    </td>
                                    <?php if ($canManage): ?>
                                        <td>
                                            <div class="d-flex gap-1">
                                                <button class="icon-btn btn-edit" data-id="<?= (int) $role['id'] ?>" title="Edit">
                                                    <i class="bi bi-pencil"></i>
                                                </button>
                                                <button class="icon-btn text-danger btn-delete" data-id="<?= (int) $role['id'] ?>" data-name="<?= htmlspecialchars($role['name']) ?>" title="Delete"
                                                    <?= (int) $role['is_system'] === 1 ? 'disabled' : '' ?>>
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

<div class="modal fade" id="roleModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form class="modal-content" id="roleForm" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="id" id="roleId" value="">
            <div class="modal-header">
                <h5 class="modal-title" id="roleModalTitle">Add Role</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="role_name" class="form-label">Role Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="role_name" name="name" required autocomplete="off">
                        <div class="form-text">Lowercase letters, numbers and underscores (e.g. support_manager).</div>
                    </div>
                    <div class="col-md-6">
                        <label for="is_active" class="form-label">Status</label>
                        <select class="form-select" id="is_active" name="is_active">
                            <option value="1">Active</option>
                            <option value="0">Inactive</option>
                        </select>
                    </div>
                    <div class="col-12">
                        <label for="description" class="form-label">Description</label>
                        <input type="text" class="form-control" id="description" name="description">
                    </div>
                </div>
                <hr>
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="form-label mb-0">Module Permissions</span>
                    <span class="form-text small" id="permLockedNote"></span>
                </div>
                <div class="row g-3" id="permGrid">
                    <?php foreach ($catalog as $module => $perms): ?>
                        <div class="col-md-6">
                            <div class="border rounded p-2 h-100">
                                <div class="form-label mb-1 text-capitalize"><?= htmlspecialchars($module) ?></div>
                                <?php foreach ($perms as $p): ?>
                                    <?php $label = str_ends_with($p, '.manage') ? 'Manage' : 'View'; ?>
                                    <div class="form-check">
                                        <input class="form-check-input perm-check" type="checkbox" name="permissions[]" value="<?= htmlspecialchars($p) ?>" id="perm_<?= htmlspecialchars($p) ?>">
                                        <label class="form-check-label small" for="perm_<?= htmlspecialchars($p) ?>"><?= $label ?></label>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary" id="roleSaveBtn">Save Role</button>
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
    window.NX_ROLE_PERMS = <?= json_encode($rolePerms) ?>;
    window.NX_ROLE_SYSTEM = <?= json_encode(array_column($roles, 'is_system', 'id')) ?>;
    initCrud('roles');
</script>
</body>
</html>