<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/auth.php';
require_once __DIR__ . '/../../helpers/csrf.php';
require_once __DIR__ . '/../../helpers/olt.php';

auth_require_permission('networks.view');

$canManage = auth_can('networks.manage');

$olts = db_fetch_all(
    'SELECT o.*, n.name AS node_name
     FROM olt_devices o
     LEFT JOIN nodes n ON n.id = o.node_id
     WHERE o.deleted_at IS NULL
     ORDER BY o.id'
);

$oltNodes = db_fetch_all(
    'SELECT id, name, type FROM nodes WHERE deleted_at IS NULL AND type = "OLT" ORDER BY name'
);

$pageTitle = 'OLT Management';
$activePage = 'olt-management';
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>OLT Management - NoxRadius</title>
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
            <span class="text-muted-c small">Manage GPON OLT devices and poll ONU link status (dying gasp / LOS)</span>
            <?php if ($canManage): ?>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#oltModal" id="addOltBtn">
                    <i class="bi bi-plus-lg"></i> Add OLT Device
                </button>
            <?php endif; ?>
        </div>

        <div class="card mb-4">
            <div class="card-header d-flex align-items-center justify-content-between">
                <span><i class="bi bi-hdd-stack-fill me-1"></i> OLT Devices</span>
            </div>
            <div class="card-body p-4">
                <div class="table-responsive">
                    <table id="oltsTable" class="table table-hover align-middle mb-0 w-100">
                        <thead>
                            <tr>
                                <th style="width: 50px;">#</th>
                                <th>Node</th>
                                <th>Model</th>
                                <th>Management IP</th>
                                <th>PON Ports</th>
                                <th>ONU Max</th>
                                <th>Poller</th>
                                <th>Last Polled</th>
                                <th>Last Poll Error</th>
                                <?php if ($canManage): ?><th style="width: 130px;">Actions</th><?php endif; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($olts as $olt): ?>
                                <tr data-id="<?= (int) $olt['id'] ?>"
                                    data-node-id="<?= $olt['node_id'] !== null ? (int) $olt['node_id'] : '' ?>"
                                    data-node-name="<?= htmlspecialchars($olt['node_name'] ?? '') ?>"
                                    data-model="<?= htmlspecialchars($olt['model']) ?>"
                                    data-mgmt-ip="<?= htmlspecialchars($olt['management_ip']) ?>"
                                    data-mgmt-port="<?= $olt['management_port'] !== null ? (int) $olt['management_port'] : '' ?>"
                                    data-snmp-version="<?= htmlspecialchars($olt['snmp_version']) ?>"
                                    data-snmp-community="<?= htmlspecialchars($olt['snmp_community'] ?? '') ?>"
                                    data-ssh-user="<?= htmlspecialchars($olt['ssh_username'] ?? '') ?>"
                                    data-ssh-pass="<?= htmlspecialchars($olt['ssh_password'] ?? '') ?>"
                                    data-pon-ports="<?= (int) $olt['pon_port_count'] ?>"
                                    data-onu-max="<?= (int) $olt['onu_max'] ?>"
                                    data-poller="<?= (int) $olt['poller_enabled'] ?>"
                                    data-note="<?= htmlspecialchars($olt['note'] ?? '') ?>">
                                    <td></td>
                                    <td class="fw-semibold"><?= $olt['node_name'] !== null ? htmlspecialchars($olt['node_name']) : '<span class="text-muted-c">—</span>' ?></td>
                                    <td><?= htmlspecialchars($olt['model']) ?></td>
                                    <td><code><?= htmlspecialchars($olt['management_ip']) ?></code></td>
                                    <td><?= (int) $olt['pon_port_count'] ?></td>
                                    <td><?= (int) $olt['onu_max'] ?></td>
                                    <td>
                                        <?php $poll = (int) $olt['poller_enabled'] === 1; ?>
                                        <span class="badge bg-<?= $poll ? 'success' : 'secondary' ?>"><?= $poll ? 'Enabled' : 'Disabled' ?></span>
                                    </td>
                                    <td><?= $olt['last_polled_at'] !== null ? htmlspecialchars($olt['last_polled_at']) : '<span class="text-muted-c">Never</span>' ?></td>
                                    <td>
                                        <?php if ($olt['last_poll_error'] !== null && $olt['last_poll_error'] !== ''): ?>
                                            <span class="text-danger small" title="<?= htmlspecialchars($olt['last_poll_error']) ?>"><?= htmlspecialchars(mb_substr($olt['last_poll_error'], 0, 40)) ?></span>
                                        <?php else: ?>
                                            <span class="text-muted-c">—</span>
                                        <?php endif; ?>
                                    </td>
                                    <?php if ($canManage): ?>
                                        <td>
                                            <div class="d-flex gap-1">
                                                <button class="icon-btn btn-poll" data-id="<?= (int) $olt['id'] ?>" title="Poll Now">
                                                    <i class="bi bi-arrow-repeat"></i>
                                                </button>
                                                <button class="icon-btn btn-edit" data-id="<?= (int) $olt['id'] ?>" title="Edit">
                                                    <i class="bi bi-pencil"></i>
                                                </button>
                                                <button class="icon-btn text-danger btn-delete" data-id="<?= (int) $olt['id'] ?>" data-name="<?= htmlspecialchars($olt['model'] . ' (' . $olt['management_ip'] . ')') ?>" title="Delete">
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

<div class="modal fade" id="oltModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form class="modal-content" id="oltForm" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="id" id="oltId" value="">
            <div class="modal-header">
                <h5 class="modal-title" id="oltModalTitle">Add OLT Device</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="olt_node_id" class="form-label">Topology Node</label>
                        <select class="form-select" id="olt_node_id" name="node_id">
                            <option value="">Select OLT node...</option>
                            <?php foreach ($oltNodes as $n): ?>
                                <option value="<?= (int) $n['id'] ?>"><?= htmlspecialchars($n['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <div class="form-text">Optional link to an OLT node in the Networks &rsaquo; Nodes page.</div>
                    </div>
                    <div class="col-md-6">
                        <label for="model" class="form-label">Model <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="model" name="model" required placeholder="e.g. VSOL V1600GS-F">
                    </div>
                    <div class="col-md-6">
                        <label for="management_ip" class="form-label">Management IP <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="management_ip" name="management_ip" required placeholder="e.g. 10.0.0.1">
                    </div>
                    <div class="col-md-6">
                        <label for="management_port" class="form-label">Management Port</label>
                        <input type="number" class="form-control" id="management_port" name="management_port" min="1" max="65535" placeholder="161">
                    </div>
                    <div class="col-md-4">
                        <label for="snmp_version" class="form-label">SNMP Version</label>
                        <select class="form-select" id="snmp_version" name="snmp_version">
                            <option value="2c" selected>2c</option>
                            <option value="1">1</option>
                            <option value="3">3</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label for="snmp_community" class="form-label">SNMP Community</label>
                        <input type="text" class="form-control" id="snmp_community" name="snmp_community" placeholder="public">
                    </div>
                    <div class="col-md-4">
                        <label for="pon_port_count" class="form-label">PON Ports</label>
                        <input type="number" class="form-control" id="pon_port_count" name="pon_port_count" min="1" max="64" value="1">
                    </div>
                    <div class="col-md-6">
                        <label for="ssh_username" class="form-label">SSH Username</label>
                        <input type="text" class="form-control" id="ssh_username" name="ssh_username" autocomplete="off">
                    </div>
                    <div class="col-md-6">
                        <label for="ssh_password" class="form-label">SSH Password</label>
                        <input type="password" class="form-control" id="ssh_password" name="ssh_password" autocomplete="off">
                    </div>
                    <div class="col-md-6">
                        <label for="onu_max" class="form-label">ONU Max</label>
                        <input type="number" class="form-control" id="onu_max" name="onu_max" min="1" max="256" value="64">
                    </div>
                    <div class="col-md-6">
                        <div class="form-check form-switch mt-4">
                            <input class="form-check-input" type="checkbox" id="poller_enabled" name="poller_enabled" value="1" checked>
                            <label class="form-check-label" for="poller_enabled">Poller Enabled</label>
                        </div>
                    </div>
                    <div class="col-12">
                        <label for="olt_note" class="form-label">Note</label>
                        <textarea class="form-control" id="olt_note" name="note" rows="2"></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary" id="oltSaveBtn">Save OLT</button>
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
    window.NX_OLT_POLL_SIMULATE = <?= function_exists('snmp2_real_walk') ? 'false' : 'true' ?>;

    $(function () {
        var table = $("#oltsTable").DataTable({
            columnDefs: [{ orderable: false, targets: 0 }, <?= $canManage ? '{ orderable: false, targets: -1 }' : '' ?>],
            order: [[1, "asc"]]
        });
        table.on("order.dt search.dt", function () {
            table.column(0, { search: "applied", order: "applied" }).nodes().each(function (cell, i) {
                cell.innerHTML = i + 1;
            });
        }).draw();

            $("#addOltBtn").on("click", function () {
                $("#oltForm")[0].reset();
                $("#oltId").val("");
                $("#oltModalTitle").text("Add OLT Device");
                $("#pon_port_count").val(1);
                $("#onu_max").val(64);
                $("#snmp_version").val("2c");
                $("#poller_enabled").prop("checked", true);
            });

        $("#oltsTable").on("click", ".btn-edit", function () {
            var tr = $(this).closest("tr");
            $("#oltId").val(tr.data("id"));
            $("#olt_node_id").val(tr.data("node-id") ? String(tr.data("node-id")) : "");
            $("#model").val(tr.data("model"));
            $("#management_ip").val(tr.data("mgmt-ip"));
            $("#management_port").val(tr.data("mgmt-port") ? String(tr.data("mgmt-port")) : "");
            $("#snmp_version").val(tr.data("snmp-version"));
            $("#snmp_community").val(tr.data("snmp-community"));
            $("#ssh_username").val(tr.data("ssh-user"));
            $("#ssh_password").val(tr.data("ssh-pass"));
            $("#pon_port_count").val(tr.data("pon-ports"));
            $("#onu_max").val(tr.data("onu-max"));
            $("#poller_enabled").prop("checked", parseInt(tr.data("poller"), 10) === 1);
            $("#olt_note").val(tr.data("note"));
            $("#oltModalTitle").text("Edit OLT");
            $("#oltModal").modal("show");
        });

        $("#oltForm").on("submit", function (e) {
            e.preventDefault();
            var btn = $("#oltSaveBtn");
            btn.prop("disabled", true);
            $.ajax({
                url: "../../ajax/networks/olt_save.php",
                method: "POST",
                data: $(this).serialize(),
                dataType: "json"
            })
                .done(function (res) {
                    if (res && res.success) {
                        $("#oltModal").modal("hide");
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

        $("#oltsTable").on("click", ".btn-poll", function () {
            var id = $(this).data("id");
            var btn = $(this);
            btn.prop("disabled", true);
            $.ajax({
                url: "../../ajax/networks/olt_poll.php",
                method: "POST",
                data: { csrf_token: window.NX_CSRF, id: id, simulate: window.NX_OLT_POLL_SIMULATE ? 1 : 0 },
                dataType: "json"
            })
                .done(function (res) {
                    btn.prop("disabled", false);
                    Swal.fire({
                        icon: res && res.success ? "success" : "error",
                        title: (res && res.message) || "Poll finished.",
                        toast: true, position: "top-end", timer: 3000, showConfirmButton: false, timerProgressBar: true
                    });
                    setTimeout(function () { location.reload(); }, 800);
                })
                .fail(function () {
                    btn.prop("disabled", false);
                    Swal.fire({ icon: "error", title: "Poll request failed.", toast: true, position: "top-end", timer: 3000, showConfirmButton: false, timerProgressBar: true });
                });
        });

        $("#oltsTable").on("click", ".btn-delete", function () {
            var id = $(this).data("id");
            var name = $(this).data("name");
            Swal.fire({
                title: "Delete OLT?",
                text: name,
                icon: "warning",
                showCancelButton: true,
                confirmButtonText: "Delete"
            }).then(function (result) {
                if (!result.isConfirmed) return;
                $.ajax({
                    url: "../../ajax/networks/olt_delete.php",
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
