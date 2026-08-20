<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/auth.php';
require_once __DIR__ . '/../../helpers/csrf.php';
require_once __DIR__ . '/../../helpers/company.php';

auth_require_permission('users.view');

$canManage = auth_can('users.manage');

$users = db_fetch_all(
    'SELECT u.id, u.username, u.full_name, u.role, u.is_active, u.last_login_at,
            u.branch_id, b.name AS branch_name,
            e.id AS employee_id, e.branch_id AS employee_branch_id,
            CONCAT(e.first_name, " ", e.last_name) AS employee_name
     FROM users u
     LEFT JOIN branches b ON b.id = u.branch_id AND b.deleted_at IS NULL
     LEFT JOIN employees e ON e.id = (
        SELECT e2.id FROM employees e2
        WHERE e2.user_id = u.id AND e2.deleted_at IS NULL
        ORDER BY e2.id LIMIT 1
     )
     WHERE u.deleted_at IS NULL
     ORDER BY u.username'
);

$roles = db_fetch_all('SELECT name FROM roles WHERE deleted_at IS NULL AND is_active = 1 ORDER BY name');

$branches = db_fetch_all('SELECT id, name FROM branches WHERE status = "active" AND deleted_at IS NULL ORDER BY name');

$currentUser = auth_user_id();
$pageTitle = 'Users';
$activePage = 'users';
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Users - <?= htmlspecialchars(company_name()) ?></title>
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
            <span class="text-muted-c small">Manage system user accounts</span>
            <?php if ($canManage): ?>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#userModal" id="addUserBtn">
                    <i class="bi bi-person-plus"></i> Add User
                </button>
            <?php endif; ?>
        </div>

        <div class="card">
            <div class="card-header d-flex align-items-center justify-content-between">
                <span>Users</span>
            </div>
            <div class="card-body p-4">
                <div class="table-responsive">
                    <table id="usersTable" class="table table-hover align-middle mb-0 w-100">
                        <thead>
                            <tr>
                                <th style="width: 50px;">#</th>
                                <th>Username</th>
                                <th>Full Name</th>
                                <th>Branch</th>
                                <th>Employee</th>
                                <th>Role</th>
                                <th>Status</th>
                                <th>Last Login</th>
                                <?php if ($canManage): ?><th style="width: 120px;">Actions</th><?php endif; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $user): ?>
                                <tr>
                                    <td></td>
                                    <td class="fw-semibold">
                                        <?= htmlspecialchars($user['username']) ?>
                                        <?php if ((int) $user['id'] === (int) $currentUser): ?>
                                            <span class="badge bg-info">You</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= $user['full_name'] !== null && $user['full_name'] !== '' ? htmlspecialchars($user['full_name']) : '<span class="text-muted-c">—</span>' ?></td>
                                    <td>
                                        <?= $user['branch_name'] !== null ? htmlspecialchars($user['branch_name']) : '<span class="text-muted-c">—</span>' ?>
                                    </td>
                                    <td>
                                        <?php if ($user['employee_id'] !== null): ?>
                                            <span class="badge bg-info text-dark"><?= htmlspecialchars((string) $user['employee_name']) ?></span>
                                        <?php else: ?>
                                            <span class="text-muted-c">No employee</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><span class="badge bg-<?= $user['role'] === 'admin' ? 'danger' : ($user['role'] === 'staff' || $user['role'] === 'field_leader' ? 'primary' : 'secondary') ?>"><?= htmlspecialchars($user['role']) ?></span></td>
                                    <td>
                                        <?php $active = (int) $user['is_active'] === 1; ?>
                                        <span class="badge bg-<?= $active ? 'success' : 'secondary' ?>"><?= $active ? 'Active' : 'Inactive' ?></span>
                                    </td>
                                    <td><?= $user['last_login_at'] ? htmlspecialchars($user['last_login_at']) : '—' ?></td>
                                    <?php if ($canManage): ?>
                                        <td>
                                            <div class="d-flex gap-1">
                                                <button class="icon-btn btn-edit"
                                                        data-id="<?= (int) $user['id'] ?>"
                                                        data-username="<?= htmlspecialchars($user['username']) ?>"
                                                        data-full-name="<?= htmlspecialchars((string) $user['full_name']) ?>"
                                                        data-role="<?= htmlspecialchars($user['role']) ?>"
                                                        data-active="<?= (int) $user['is_active'] ?>"
                                                        data-branch-id="<?= $user['branch_id'] !== null ? (int) $user['branch_id'] : '' ?>"
                                                        data-branch-name="<?= htmlspecialchars((string) $user['branch_name']) ?>"
                                                        data-employee-id="<?= $user['employee_id'] !== null ? (int) $user['employee_id'] : '' ?>"
                                                        data-employee-name="<?= htmlspecialchars((string) $user['employee_name']) ?>"
                                                        data-employee-branch-id="<?= $user['employee_branch_id'] !== null ? (int) $user['employee_branch_id'] : '' ?>"
                                                        title="Edit"
                                                    <?= (int) $user['id'] === (int) $currentUser ? 'disabled' : '' ?>>
                                                    <i class="bi bi-pencil"></i>
                                                </button>
                                                <button class="icon-btn text-danger btn-delete" data-id="<?= (int) $user['id'] ?>" data-name="<?= htmlspecialchars($user['username']) ?>" title="Delete"
                                                    <?= (int) $user['id'] === (int) $currentUser ? 'disabled' : '' ?>>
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

<div class="modal fade" id="userModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form class="modal-content" id="userForm" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="id" id="userId" value="">
            <div class="modal-header">
                <h5 class="modal-title" id="userModalTitle">Add User</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="username" class="form-label">Username <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="username" name="username" required autocomplete="off">
                    </div>
                    <div class="col-12">
                        <label for="full_name" class="form-label">Full Name</label>
                        <input type="hidden" id="employee_id" name="employee_id" value="">
                        <div class="input-group">
                            <input type="text" class="form-control" id="full_name" name="full_name" placeholder="Type a name or connect an employee" autocomplete="off">
                            <button type="button" class="btn btn-outline-primary" id="connectEmployeeBtn" title="Link to an employee">
                                <i class="bi bi-person-lines-fill"></i> Connect
                            </button>
                            <button type="button" class="btn btn-outline-secondary" id="clearEmployeeBtn" title="Unlink employee">
                                <i class="bi bi-x-lg"></i>
                            </button>
                        </div>
                        <div class="form-text">Optional. Auto-filled and read-only when linked to an employee.</div>
                    </div>
                    <div class="col-md-6">
                        <label for="branch_id" class="form-label">Branch <span class="text-danger">*</span></label>
                        <select class="form-select" id="branch_id" name="branch_id" required>
                            <option value="">— Select Branch —</option>
                            <?php foreach ($branches as $branch): ?>
                                <option value="<?= (int) $branch['id'] ?>"><?= htmlspecialchars($branch['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <div class="form-text" id="branchHelp">Required. Auto-filled when linked to an employee.</div>
                    </div>
                    <div class="col-md-6">
                        <label for="role" class="form-label">Role <span class="text-danger">*</span></label>
                        <select class="form-select" id="role" name="role" required>
                            <?php foreach ($roles as $role): ?>
                                <option value="<?= htmlspecialchars($role['name']) ?>"><?= htmlspecialchars(ucfirst($role['name'])) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label for="is_active" class="form-label">Status</label>
                        <select class="form-select" id="is_active" name="is_active">
                            <option value="1">Active</option>
                            <option value="0">Inactive</option>
                        </select>
                    </div>
                    <div class="col-12">
                        <label for="password" class="form-label">Password</label>
                        <input type="password" class="form-control" id="password" name="password" autocomplete="new-password">
                        <div class="form-text" id="passwordHelp">Required when adding a user. Leave blank when editing to keep the current password. Minimum 8 characters.</div>
                    </div>
                    <div class="col-12">
                        <label for="pin" class="form-label">Portal PIN</label>
                        <input type="password" class="form-control" id="pin" name="pin" autocomplete="new-password" inputmode="numeric">
                        <div class="form-text">4 to 6 numeric digits used by the technician portal sign-in (field / technician roles). Leave blank to keep the current PIN or to not set one.</div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary" id="userSaveBtn">Save User</button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="employeePickerModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Select Employee</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <input type="text" class="form-control mb-3" id="employeeSearchInput" placeholder="Type to search by name, position, or branch...">
                <div class="table-responsive">
                    <table id="employeePickerTable" class="table table-hover align-middle mb-0 w-100">
                        <thead>
                            <tr>
                                <th style="width: 50px;">#</th>
                                <th>Employee</th>
                                <th>Position</th>
                                <th>Branch</th>
                                <th style="width: 100px;">Action</th>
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
    window.NX_CURRENT_USER = <?= json_encode((int) $currentUser) ?>;
    window.NX_BRANCHES = <?= json_encode(array_map(fn($b) => ['id' => (int) $b['id'], 'name' => $b['name']], $branches)) ?>;
    initCrud('users');
</script>
</body>
</html>