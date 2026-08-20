<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/auth.php';
require_once __DIR__ . '/../../helpers/csrf.php';
require_once __DIR__ . '/../../helpers/olt.php';
require_once __DIR__ . '/../../helpers/company.php';

auth_require_permission('networks.view');

$canManage = auth_can('networks.manage');

$olts = db_fetch_all(
    'SELECT * FROM olt_devices
     WHERE deleted_at IS NULL
     ORDER BY id'
);

$pageTitle = 'OLT Management';
$activePage = 'olt-management';
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>OLT Management - <?= htmlspecialchars(company_name()) ?></title>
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
                                <th>Device Type</th>
                                <th>Device Code</th>
                                <th>Model</th>
                                <th>Firmware</th>
                                <th>Management IP</th>
                                <th>Boards</th>
                                <th>PON Ports</th>
                                <th>ONU Max</th>
                                <th>Active</th>
                                <th>Last Polled</th>
                                <th>Last Poll Error</th>
                                <?php if ($canManage): ?><th style="width: 130px;">Actions</th><?php endif; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($olts as $olt): ?>
                                <tr data-id="<?= (int) $olt['id'] ?>"
                                    data-device-type="<?= htmlspecialchars($olt['device_type']) ?>"
                                    data-device-code="<?= htmlspecialchars($olt['device_code'] ?? '') ?>"
                                    data-model="<?= htmlspecialchars($olt['model']) ?>"
                                    data-firmware-version="<?= htmlspecialchars($olt['firmware_version'] ?? '') ?>"
                                    data-mgmt-ip="<?= htmlspecialchars($olt['management_ip']) ?>"
                                    data-mgmt-port="<?= $olt['management_port'] !== null ? (int) $olt['management_port'] : '' ?>"
                                    data-mgmt-protocol="<?= htmlspecialchars($olt['management_protocol']) ?>"
                                    data-username="<?= htmlspecialchars($olt['ssh_username'] ?? '') ?>"
                                    data-password="<?= htmlspecialchars($olt['ssh_password'] ?? '') ?>"
                                    data-pon-ports="<?= (int) $olt['pon_port_count'] ?>"
                                    data-number-of-boards="<?= (int) $olt['number_of_boards'] ?>"
                                    data-onu-max="<?= (int) $olt['onu_max'] ?>"
                                    data-is-active="<?= (int) $olt['is_active'] ?>"
                                    data-note="<?= htmlspecialchars($olt['note'] ?? '') ?>">
                                    <td></td>
                                    <?php $typeClass = match (strtoupper($olt['device_type'])) {
                                        'ZTE' => 'text-bg-primary',
                                        'HUAWEI' => 'text-bg-danger',
                                        'HIOSO' => 'text-bg-warning',
                                        'VSOL' => 'text-bg-success',
                                        default => 'text-bg-secondary',
                                    }; ?>
                                    <td><span class="badge <?= $typeClass ?>"><?= htmlspecialchars($olt['device_type']) ?></span></td>
                                    <td><code><?= htmlspecialchars($olt['device_code'] ?? '') ?></code></td>
                                    <td><?= htmlspecialchars($olt['model']) ?></td>
                                    <td><?= $olt['firmware_version'] !== null && $olt['firmware_version'] !== '' ? htmlspecialchars($olt['firmware_version']) : '<span class="text-muted-c">—</span>' ?></td>
                                    <td><code><?= htmlspecialchars($olt['management_ip']) ?></code></td>
                                    <td><?= (int) $olt['number_of_boards'] ?></td>
                                    <td><?= (int) $olt['pon_port_count'] ?></td>
                                    <td><?= (int) $olt['onu_max'] ?></td>
                                    <td>
                                        <?php $active = (int) $olt['is_active'] === 1; ?>
                                        <span class="badge bg-<?= $active ? 'success' : 'secondary' ?>"><?= $active ? 'Active' : 'Inactive' ?></span>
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
                        <label for="olt_device_type" class="form-label">Device Type <span class="text-danger">*</span></label>
                        <select class="form-select" id="olt_device_type" name="device_type" required>
                            <option value="VSOL" selected>VSOL</option>
                            <option value="ZTE">ZTE</option>
                            <option value="Huawei">Huawei</option>
                            <option value="HIOSO">HIOSO</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label for="device_code" class="form-label">Device Code <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="device_code" name="device_code" required placeholder="e.g. VSOL-01">
                    </div>
                    <div class="col-md-6">
                        <label for="model" class="form-label">Model <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="model" name="model" required placeholder="e.g. VSOL V1600GS-F">
                    </div>
                    <div class="col-md-6">
                        <label for="firmware_version" class="form-label">Firmware Version <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="firmware_version" name="firmware_version" required placeholder="e.g. V1.2.1">
                    </div>
                    <div class="col-md-6">
                        <label for="management_ip" class="form-label">Management IP Address <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="management_ip" name="management_ip" required placeholder="e.g. 10.0.0.1">
                    </div>
                    <div class="col-md-6">
                        <label for="management_protocol" class="form-label">Management Protocol <span class="text-danger">*</span></label>
                        <select class="form-select" id="management_protocol" name="management_protocol" required>
                            <option value="telnet" selected>telnet</option>
                            <option value="ssh">ssh</option>
                            <option value="snmp">snmp</option>
                            <option value="api">api</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label for="management_port" class="form-label">Management Port <span class="text-danger">*</span></label>
                        <input type="number" class="form-control" id="management_port" name="management_port" min="1" max="65535" required placeholder="23">
                    </div>
                    <div class="col-md-6">
                        <label for="username" class="form-label">Username <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="username" name="username" required autocomplete="off" placeholder="e.g. admin">
                    </div>
                    <div class="col-md-6">
                        <label for="password" class="form-label">Password <span class="text-danger">*</span></label>
                        <input type="password" class="form-control" id="password" name="password" required autocomplete="off">
                    </div>
                    <div class="col-md-6">
                        <label for="pon_port_count" class="form-label">Number of PON <span class="text-danger">*</span></label>
                        <input type="number" class="form-control" id="pon_port_count" name="pon_port_count" min="1" max="64" required value="1">
                    </div>
                    <div class="col-md-6">
                        <label for="number_of_boards" class="form-label">Number of Board <span class="text-danger">*</span></label>
                        <input type="number" class="form-control" id="number_of_boards" name="number_of_boards" min="1" max="32" required value="1">
                        <div class="form-text">GPON boards start at 0; the poller loops board 0 to number_of_boards-1 (e.g. <code>interface gpon 0/1</code>).</div>
                    </div>
                    <div class="col-md-6">
                        <label for="onu_max" class="form-label">ONU Max</label>
                        <input type="number" class="form-control" id="onu_max" name="onu_max" min="1" max="256" value="64">
                    </div>
                    <div class="col-md-6">
                        <div class="form-check form-switch mt-4">
                            <input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1" checked>
                            <label class="form-check-label" for="is_active">is_active</label>
                        </div>
                    </div>
                    <div class="col-12">
                        <label for="olt_note" class="form-label">Notes</label>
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
    window.NX_OLT_POLL_SIMULATE = false;

    $(function () {
        var table = $("#oltsTable").DataTable({
            columnDefs: [{ orderable: false, targets: 0 }, <?= $canManage ? '{ orderable: false, targets: -1 }' : '' ?>],
            order: [[3, "asc"]]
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
                $("#olt_device_type").val("VSOL");
                $("#management_protocol").val("telnet");
                $("#pon_port_count").val(1);
                $("#number_of_boards").val(1);
                $("#onu_max").val(64);
                $("#is_active").prop("checked", true);
            });

        $("#oltsTable").on("click", ".btn-edit", function () {
            var tr = $(this).closest("tr");
            $("#oltId").val(tr.data("id"));
            $("#olt_device_type").val(tr.data("device-type"));
            $("#device_code").val(tr.data("device-code"));
            $("#model").val(tr.data("model"));
            $("#firmware_version").val(tr.data("firmware-version"));
            $("#management_ip").val(tr.data("mgmt-ip"));
            $("#management_port").val(tr.data("mgmt-port") ? String(tr.data("mgmt-port")) : "");
            $("#management_protocol").val(tr.data("mgmt-protocol"));
            $("#username").val(tr.data("username"));
            $("#password").val(tr.data("password"));
            $("#pon_port_count").val(tr.data("pon-ports"));
            $("#number_of_boards").val(tr.data("number-of-boards") !== undefined ? tr.data("number-of-boards") : 1);
            $("#onu_max").val(tr.data("onu-max"));
            $("#is_active").prop("checked", parseInt(tr.data("is-active"), 10) === 1);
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