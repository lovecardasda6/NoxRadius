<?php

declare(strict_types=1);

require_once __DIR__ . '/../../bootstrap.php';
require_once __DIR__ . '/../../helpers/tr069.php';

auth_require_permission('networks.view');

$canManage = auth_can('networks.manage');
$e = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

$devices = db_fetch_all(
    'SELECT d.*,
            (SELECT COUNT(*) FROM acs_tasks t WHERE t.device_id = d.id AND t.status = \'pending\') AS pending_tasks
     FROM acs_devices d
     WHERE d.deleted_at IS NULL
     ORDER BY d.last_contact_at DESC, d.id DESC'
);

$onlineCount = 0;
foreach ($devices as $device) {
    if (!empty($device['last_contact_at']) && strtotime((string) $device['last_contact_at']) >= time() - ACS_ONLINE_WINDOW_SECONDS) {
        $onlineCount++;
    }
}

$pageTitle = 'ACS (TR-069)';
$activePage = 'acs-devices';
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ACS (TR-069) - <?= $e(company_name()) ?></title>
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
        <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap gap-2">
            <span class="text-muted-c small">
                Auto Configuration Server for ONU/CPE devices (TR-069 / CWMP).
                Point the device ACS URL to <code><?= $e(acs_cwmp_url()) ?></code>
            </span>
            <div class="d-flex gap-2">
                <span class="badge text-bg-success"><?= (int) $onlineCount ?> online</span>
                <span class="badge text-bg-secondary"><?= count($devices) ?> total</span>
            </div>
        </div>

        <div class="card mb-4">
            <div class="card-header d-flex align-items-center justify-content-between">
                <span><i class="bi bi-cloud-check me-1"></i> Managed Devices</span>
            </div>
            <div class="card-body p-4">
                <div class="table-responsive">
                    <table id="acsDevicesTable" class="table table-hover align-middle mb-0 w-100">
                        <thead>
                            <tr>
                                <th style="width: 50px;">#</th>
                                <th>Device</th>
                                <th>Manufacturer / Model</th>
                                <th>Last Inform</th>
                                <th>Last Contact</th>
                                <th>IP</th>
                                <th>Queued</th>
                                <th>Status</th>
                                <th style="width: 110px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($devices as $device): ?>
                                <?php
                                $isOnline = !empty($device['last_contact_at'])
                                    && strtotime((string) $device['last_contact_at']) >= time() - ACS_ONLINE_WINDOW_SECONDS;
                                ?>
                                <tr data-id="<?= (int) $device['id'] ?>"
                                    data-name="<?= $e(acs_device_label($device)) ?>">
                                    <td></td>
                                    <td>
                                        <a class="fw-semibold" href="acs-device.php?id=<?= (int) $device['id'] ?>">
                                            <?= $e($device['serial_number']) ?>
                                        </a>
                                        <div class="text-muted-c small"><?= $e($device['product_class']) ?> · OUI <?= $e($device['oui']) ?></div>
                                    </td>
                                    <td>
                                        <?= $device['manufacturer'] !== null ? $e($device['manufacturer']) : '<span class="text-muted-c">&mdash;</span>' ?>
                                        <?php if ($device['model_name'] !== null): ?><div class="text-muted-c small"><?= $e($device['model_name']) ?></div><?php endif; ?>
                                    </td>
                                    <td><?= $device['last_inform_at'] !== null ? $e($device['last_inform_at']) : '<span class="text-muted-c">&mdash;</span>' ?></td>
                                    <td><?= $device['last_contact_at'] !== null ? $e($device['last_contact_at']) : '<span class="text-muted-c">&mdash;</span>' ?></td>
                                    <td><?= $device['last_ip'] !== null ? $e($device['last_ip']) : '<span class="text-muted-c">&mdash;</span>' ?></td>
                                    <td>
                                        <?php if ((int) $device['pending_tasks'] > 0): ?>
                                            <span class="badge text-bg-warning"><?= (int) $device['pending_tasks'] ?></span>
                                        <?php else: ?>
                                            <span class="text-muted-c">&mdash;</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge <?= $isOnline ? 'text-bg-success' : 'text-bg-secondary' ?>">
                                            <?= $isOnline ? 'Online' : 'Offline' ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="d-flex gap-1">
                                            <a class="icon-btn" href="acs-device.php?id=<?= (int) $device['id'] ?>" title="View">
                                                <i class="bi bi-eye"></i>
                                            </a>
                                            <?php if ($canManage): ?>
                                                <button class="icon-btn text-danger btn-delete" data-id="<?= (int) $device['id'] ?>" data-name="<?= $e(acs_device_label($device)) ?>" title="Remove">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</main>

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
        var table = $("#acsDevicesTable").DataTable({
            columnDefs: [{ orderable: false, targets: 0 }, { orderable: false, targets: -1 }],
            order: [[4, "desc"]],
            pageLength: 25
        });
        table.on("order.dt search.dt", function () {
            table.column(0, { search: "applied", order: "applied" }).nodes().each(function (cell, i) {
                cell.innerHTML = i + 1;
            });
        }).draw();

        $("#acsDevicesTable").on("click", ".btn-delete", function () {
            var id = $(this).data("id");
            var name = $(this).data("name");
            Swal.fire({
                title: "Remove device?",
                text: name + " will be soft-deleted and its pending tasks cancelled.",
                icon: "warning",
                showCancelButton: true,
                confirmButtonText: "Remove"
            }).then(function (result) {
                if (!result.isConfirmed) return;
                $.ajax({
                    url: "../../ajax/networks/acs_device_delete.php",
                    method: "POST",
                    data: { csrf_token: window.NX_CSRF, id: id },
                    dataType: "json"
                }).done(function (res) {
                    Swal.fire({ icon: res.success ? "success" : "error", title: res.message || "Done.", toast: true, position: "top-end", timer: 2500, showConfirmButton: false, timerProgressBar: true });
                    if (res.success) {
                        setTimeout(function () { location.reload(); }, 700);
                    }
                });
            });
        });
    });
</script>
</body>
</html>
