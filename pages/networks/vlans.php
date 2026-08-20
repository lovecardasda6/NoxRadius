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

$vlans = db_fetch_all(
    'SELECT * FROM vlans WHERE deleted_at IS NULL ORDER BY vlan_id'
);

$pageTitle = 'VLANs';
$activePage = 'vlans';
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>VLANs - <?= htmlspecialchars(company_name()) ?></title>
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
            <span class="text-muted-c small">Manage the VLAN-ID inventory used across the network</span>
            <?php if ($canManage): ?>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#vlanModal" id="addVlanBtn">
                    <i class="bi bi-plus-lg"></i> Add VLAN
                </button>
            <?php endif; ?>
        </div>

        <div class="card mb-4">
            <div class="card-header d-flex align-items-center justify-content-between">
                <span><i class="bi bi-ethernet me-1"></i> VLANs</span>
            </div>
            <div class="card-body p-4">
                <div class="table-responsive">
                    <table id="vlansTable" class="table table-hover align-middle mb-0 w-100">
                        <thead>
                            <tr>
                                <th style="width: 50px;">#</th>
                                <th>VLAN ID</th>
                                <th>Name</th>
                                <th>Description</th>
                                <th>Created</th>
                                <?php if ($canManage): ?><th style="width: 100px;">Actions</th><?php endif; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($vlans as $vlan): ?>
                                <tr data-id="<?= (int) $vlan['id'] ?>"
                                    data-vlan-number="<?= (int) $vlan['vlan_id'] ?>"
                                    data-vlan-name="<?= htmlspecialchars($vlan['name'] ?? '') ?>"
                                    data-vlan-description="<?= htmlspecialchars($vlan['description'] ?? '') ?>">
                                    <td></td>
                                    <td class="fw-semibold"><code><?= (int) $vlan['vlan_id'] ?></code></td>
                                    <td><?= $vlan['name'] !== '' ? htmlspecialchars($vlan['name']) : '<span class="text-muted-c">&mdash;</span>' ?></td>
                                    <td><?= $vlan['description'] !== '' ? htmlspecialchars($vlan['description']) : '<span class="text-muted-c">&mdash;</span>' ?></td>
                                    <td><?= $vlan['created_at'] !== null ? htmlspecialchars($vlan['created_at']) : '<span class="text-muted-c">&mdash;</span>' ?></td>
                                    <?php if ($canManage): ?>
                                        <td>
                                            <div class="d-flex gap-1">
                                                <button class="icon-btn btn-edit" data-id="<?= (int) $vlan['id'] ?>" title="Edit">
                                                    <i class="bi bi-pencil"></i>
                                                </button>
                                                <button class="icon-btn text-danger btn-delete" data-id="<?= (int) $vlan['id'] ?>" data-name="<?= htmlspecialchars('VLAN ' . $vlan['vlan_id']) ?>" title="Delete">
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

<div class="modal fade" id="vlanModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form class="modal-content" id="vlanForm" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="id" id="vlanId" value="">
            <div class="modal-header">
                <h5 class="modal-title" id="vlanModalTitle">Add VLAN</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label for="vlan_number" class="form-label">VLAN ID <span class="text-danger">*</span></label>
                    <input type="number" class="form-control" id="vlan_number" name="vlan_id" required min="1" max="4094" placeholder="e.g. 1">
                    <div class="form-text">VLAN number between 1 and 4094.</div>
                </div>
                <div class="mb-3">
                    <label for="vlan_name" class="form-label">VLAN Name</label>
                    <input type="text" class="form-control" id="vlan_name" name="name" maxlength="100" placeholder="e.g. Management VLAN">
                </div>
                <div class="mb-0">
                    <label for="vlan_description" class="form-label">Description</label>
                    <textarea class="form-control" id="vlan_description" name="description" rows="3" placeholder="Optional description"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary" id="vlanSaveBtn">Save VLAN</button>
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
<script>
    window.NX_CSRF = <?= json_encode(csrf_token()) ?>;

    $(function () {
        var table = $("#vlansTable").DataTable({
            columnDefs: [{ orderable: false, targets: 0 }, <?= $canManage ? '{ orderable: false, targets: -1 }' : '' ?>],
            order: [[1, "asc"]]
        });
        table.on("order.dt search.dt", function () {
            table.column(0, { search: "applied", order: "applied" }).nodes().each(function (cell, i) {
                cell.innerHTML = i + 1;
            });
        }).draw();

        $("#addVlanBtn").on("click", function () {
            $("#vlanForm")[0].reset();
            $("#vlanId").val("");
            $("#vlanModalTitle").text("Add VLAN");
        });

        $("#vlansTable").on("click", ".btn-edit", function () {
            var tr = $(this).closest("tr");
            $("#vlanId").val(tr.data("id"));
            $("#vlan_number").val(tr.data("vlan-number"));
            $("#vlan_name").val(tr.data("vlan-name"));
            $("#vlan_description").val(tr.data("vlan-description"));
            $("#vlanModalTitle").text("Edit VLAN");
            $("#vlanModal").modal("show");
        });

        $("#vlanForm").on("submit", function (e) {
            e.preventDefault();
            var btn = $("#vlanSaveBtn");
            btn.prop("disabled", true);
            $.ajax({
                url: "../../ajax/networks/vlan_save.php",
                method: "POST",
                data: $(this).serialize(),
                dataType: "json"
            })
                .done(function (res) {
                    if (res && res.success) {
                        $("#vlanModal").modal("hide");
                        Swal.fire({ icon: "success", title: res.message, toast: true, position: "top-end", timer: 2500, showConfirmButton: false, timerProgressBar: true });
                        setTimeout(function () { location.reload(); }, 700);
                    } else {
                        Swal.fire({ icon: "error", title: (res && res.message) || "Failed to save.", toast: true, position: "top-end", timer: 2500, showConfirmButton: false, timerProgressBar: true });
                        btn.prop("disabled", false);
                    }
                })
                .fail(function () {
                    Swal.fire({ icon: "error", title: "Failed to save.", toast: true, position: "top-end", timer: 2500, showConfirmButton: false, timerProgressBar: true });
                    btn.prop("disabled", false);
                });
        });

        $("#vlansTable").on("click", ".btn-delete", function () {
            var id = $(this).data("id");
            var name = $(this).data("name");
            Swal.fire({
                title: "Delete VLAN?",
                text: name,
                icon: "warning",
                showCancelButton: true,
                confirmButtonText: "Delete"
            }).then(function (result) {
                if (!result.isConfirmed) return;
                $.ajax({
                    url: "../../ajax/networks/vlan_delete.php",
                    method: "POST",
                    data: { csrf_token: window.NX_CSRF, id: id },
                    dataType: "json"
                })
                    .done(function (res) {
                        Swal.fire({ icon: res.success ? "success" : "error", title: res.message || "Done.", toast: true, position: "top-end", timer: 2500, showConfirmButton: false, timerProgressBar: true });
                        setTimeout(function () { location.reload(); }, 700);
                    });
            });
        });
    });
</script>
</body>
</html>