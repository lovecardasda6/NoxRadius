<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/auth.php';
require_once __DIR__ . '/../../helpers/csrf.php';
require_once __DIR__ . '/../../helpers/company.php';

auth_require_permission('employees.view');

$canManage = auth_can('employees.manage');

$employees = db_fetch_all(
    'SELECT e.id, e.first_name, e.last_name, e.email, e.phone, e.position, e.status, e.user_id,
            u.username, u.role AS user_role,
            b.id AS branch_id, b.name AS branch_name
     FROM employees e
     LEFT JOIN users u ON u.id = e.user_id AND u.deleted_at IS NULL
     LEFT JOIN branches b ON b.id = e.branch_id
     WHERE e.deleted_at IS NULL
     ORDER BY e.last_name, e.first_name'
);
$branches = db_fetch_all('SELECT id, name FROM branches WHERE status = "active" AND deleted_at IS NULL ORDER BY name');
$roles = db_fetch_all('SELECT id, name FROM roles WHERE deleted_at IS NULL AND is_active = 1 ORDER BY name');

$pageTitle = 'Employees';
$activePage = 'employees';
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employees - <?= htmlspecialchars(company_name()) ?></title>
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
            <span class="text-muted-c small">Manage employees and branch assignment</span>
            <?php if ($canManage): ?>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#employeeModal" id="addEmployeeBtn">
                    <i class="bi bi-plus-lg"></i> Add Employee
                </button>
            <?php endif; ?>
        </div>

        <div class="card">
            <div class="card-header d-flex align-items-center justify-content-between">
                <span>Employees</span>
            </div>
            <div class="card-body p-4">
                <div class="table-responsive">
                    <table id="employeesTable" class="table table-hover align-middle mb-0 w-100">
                        <thead>
                            <tr>
                                <th style="width: 50px;">#</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Phone</th>
                                <th>Position</th>
                                <th>Branch</th>
                                <th>User</th>
                                <th>Status</th>
                                <?php if ($canManage): ?><th style="width: 120px;">Actions</th><?php endif; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($employees as $emp): ?>
                                <tr>
                                    <td></td>
                                    <td class="fw-semibold"><?= htmlspecialchars($emp['first_name'] . ' ' . $emp['last_name']) ?></td>
                                    <td><?= htmlspecialchars($emp['email']) ?></td>
                                    <td><?= htmlspecialchars($emp['phone']) ?></td>
                                    <td><?= htmlspecialchars($emp['position']) ?></td>
                                    <td><?= $emp['branch_name'] !== null ? htmlspecialchars($emp['branch_name']) : '<span class="text-muted-c">Unassigned</span>' ?></td>
                                    <td>
                                        <?php if ($emp['user_id'] !== null): ?>
                                            <span class="badge bg-info text-dark"><?= htmlspecialchars((string) $emp['username']) ?></span>
                                        <?php else: ?>
                                            <span class="text-muted-c">No account</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php $active = $emp['status'] === 'active'; ?>
                                        <span class="badge bg-<?= $active ? 'success' : 'secondary' ?>"><?= htmlspecialchars($emp['status']) ?></span>
                                    </td>
                                    <?php if ($canManage): ?>
                                        <td>
                                            <div class="d-flex gap-1">
                                                <button class="icon-btn btn-edit"
                                                        data-id="<?= (int) $emp['id'] ?>"
                                                        data-username="<?= htmlspecialchars((string) $emp['username']) ?>"
                                                        data-role="<?= htmlspecialchars((string) $emp['user_role']) ?>"
                                                        data-has-account="<?= $emp['user_id'] !== null ? '1' : '0' ?>"
                                                        title="Edit">
                                                    <i class="bi bi-pencil"></i>
                                                </button>
                                                <button class="icon-btn text-danger btn-delete" data-id="<?= (int) $emp['id'] ?>" data-name="<?= htmlspecialchars($emp['first_name'] . ' ' . $emp['last_name']) ?>" title="Delete">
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

<div class="modal fade" id="employeeModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form class="modal-content" id="employeeForm" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="id" id="employeeId" value="">
            <div class="modal-header">
                <h5 class="modal-title" id="employeeModalTitle">Add Employee</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="first_name" class="form-label">First Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="first_name" name="first_name" required>
                    </div>
                    <div class="col-md-6">
                        <label for="last_name" class="form-label">Last Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="last_name" name="last_name" required>
                    </div>
                    <div class="col-md-6">
                        <label for="email" class="form-label">Email</label>
                        <input type="email" class="form-control" id="email" name="email">
                    </div>
                    <div class="col-md-6">
                        <label for="phone" class="form-label">Phone</label>
                        <input type="text" class="form-control" id="phone" name="phone">
                    </div>
                    <div class="col-md-6">
                        <label for="position" class="form-label">Position</label>
                        <input type="text" class="form-control" id="position" name="position">
                    </div>
                    <div class="col-md-6">
                        <label for="branch_id" class="form-label">Assign to Branch</label>
                        <select class="form-select" id="branch_id" name="branch_id">
                            <option value="">— Unassigned —</option>
                            <?php foreach ($branches as $branch): ?>
                                <option value="<?= (int) $branch['id'] ?>"><?= htmlspecialchars($branch['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label for="status" class="form-label">Status</label>
                        <select class="form-select" id="status" name="status">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                    <div class="col-12">
                        <hr class="my-2">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" id="has_account" name="has_account" value="1" checked>
                            <label class="form-check-label fw-semibold" for="has_account">
                                Create / manage a login account for this employee
                            </label>
                        </div>
                        <div class="small text-muted-c mb-2">Employee and user are created together — no separate user form.</div>
                        <div id="accountFields" class="bg-light border rounded p-3">
                            <div class="row g-3">
                                <div class="col-md-4">
                                    <label for="username" class="form-label">Username <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="username" name="username" autocomplete="off">
                                </div>
                                <div class="col-md-4">
                                    <label for="role" class="form-label">Role</label>
                                    <select class="form-select" id="role" name="role">
                                        <?php foreach ($roles as $role): ?>
                                            <option value="<?= htmlspecialchars($role['name']) ?>"><?= htmlspecialchars($role['name']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label for="password" class="form-label">Password</label>
                                    <input type="password" class="form-control" id="password" name="password" autocomplete="new-password">
                                    <div class="form-text" id="passwordHelp">Min 8 characters. Leave blank on edit to keep the current password.</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary" id="employeeSaveBtn">Save Employee</button>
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
    window.NX_BRANCHES = <?= json_encode($branches) ?>;
    window.NX_ROLES = <?= json_encode(array_map(fn($r) => $r['name'], $roles)) ?>;
    initCrud('employees');
</script>
</body>
</html>