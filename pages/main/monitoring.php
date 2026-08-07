<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/auth.php';
require_once __DIR__ . '/../../helpers/csrf.php';
require_once __DIR__ . '/../../helpers/olt.php';

auth_require_permission('networks.view');

$alarms = db_fetch_all(
    'SELECT ol.*, o.model AS olt_model, o.management_ip AS olt_ip,
            so.subscriber_id, s.first_name, s.last_name, s.suffix
     FROM onu_link_status ol
     JOIN olt_devices o ON o.id = ol.olt_id
     LEFT JOIN subscriber_onu so
            ON so.olt_id = ol.olt_id AND so.pon_port = ol.pon_port AND so.onu_index = ol.onu_index
     LEFT JOIN subscribers s ON s.id = so.subscriber_id AND s.deleted_at IS NULL
     WHERE ol.state != "online"
     ORDER BY ol.last_change DESC'
);

foreach ($alarms as $i => $alarm) {
    $alarms[$i]['subscriber_name'] = $alarm['subscriber_id'] !== null
        ? trim(($alarm['first_name'] ?? '') . ' ' . ($alarm['last_name'] ?? ''))
        : '';
}

$onus = db_fetch_all(
    'SELECT ol.*, o.model AS olt_model, o.management_ip AS olt_ip, o.node_id AS olt_node_id,
            so.subscriber_id, s.first_name, s.last_name, s.suffix
     FROM onu_link_status ol
     JOIN olt_devices o ON o.id = ol.olt_id
     LEFT JOIN subscriber_onu so
            ON so.olt_id = ol.olt_id AND so.pon_port = ol.pon_port AND so.onu_index = ol.onu_index
     LEFT JOIN subscribers s ON s.id = so.subscriber_id AND s.deleted_at IS NULL
     ORDER BY ol.olt_id, ol.pon_port, ol.onu_index'
);

foreach ($onus as $i => $onu) {
    $onus[$i]['subscriber_name'] = $onu['subscriber_id'] !== null
        ? trim(($onu['first_name'] ?? '') . ' ' . ($onu['last_name'] ?? ''))
        : '';
}

$totalOnus = (int) (db_fetch_one('SELECT COUNT(*) AS c FROM onu_link_status')['c'] ?? 0);
$powerCount = (int) (db_fetch_one('SELECT COUNT(*) AS c FROM onu_link_status WHERE state = "offline_po"')['c'] ?? 0);
$losCount = (int) (db_fetch_one('SELECT COUNT(*) AS c FROM onu_link_status WHERE state = "offline_los"')['c'] ?? 0);
$waitAuthCount = (int) (db_fetch_one('SELECT COUNT(*) AS c FROM onu_link_status WHERE state = "wait_auth"')['c'] ?? 0);
$alarmCount = count($alarms);
$hasAlarms = $alarmCount > 0;

$pageTitle = 'Monitoring';
$activePage = 'monitoring';
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Monitoring - NoxRadius</title>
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
            <span class="text-muted-c small">Active offline ONUs — dying gasp (power), LOS / fiber cut, and connection loss</span>
            <div class="d-flex gap-2">
                <a class="btn btn-sm btn-danger" href="<?= BASE_URL ?>/pages/networks/los-subscribers.php">
                    <i class="bi bi-signal-slash me-1"></i> LOS Subscribers
                </a>
                <button class="btn btn-sm btn-outline-primary" id="refreshBtn">
                    <i class="bi bi-arrow-clockwise me-1"></i> Refresh
                </button>
            </div>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-6 col-md-3">
                <div class="stat-tile monitor-tile active" data-filter="">
                    <div class="stat-icon" style="background-color: #dc2626;"><i class="bi bi-exclamation-octagon-fill"></i></div>
                    <div class="stat-body">
                        <div class="stat-value"><?= $alarmCount ?></div>
                        <div class="stat-label">Active Alarms</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="stat-tile monitor-tile" data-filter="offline_po">
                    <div class="stat-icon" style="background-color: #7c3aed;"><i class="bi bi-power"></i></div>
                    <div class="stat-body">
                        <div class="stat-value"><?= $powerCount ?></div>
                        <div class="stat-label">Offline · Power</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="stat-tile monitor-tile" data-filter="offline_los">
                    <div class="stat-icon" style="background-color: #b91c1c;"><i class="bi bi-activity"></i></div>
                    <div class="stat-body">
                        <div class="stat-value"><?= $losCount ?></div>
                        <div class="stat-label">Offline · LOS</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <a class="stat-tile monitor-tile text-decoration-none" href="<?= BASE_URL ?>/pages/networks/waiting-auth.php">
                    <div class="stat-icon" style="background-color: #d97706;"><i class="bi bi-shield-exclamation"></i></div>
                    <div class="stat-body">
                        <div class="stat-value"><?= $waitAuthCount ?></div>
                        <div class="stat-label">Waiting Auth</div>
                    </div>
                </a>
            </div>
            <div class="col-6 col-md-3">
                <div class="stat-tile monitor-tile" data-filter="">
                    <div class="stat-icon" style="background-color: #2563eb;"><i class="bi bi-hdd-stack-fill"></i></div>
                    <div class="stat-body">
                        <div class="stat-value"><?= $totalOnus ?></div>
                        <div class="stat-label">ONUs Tracked</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <span><i class="bi bi-exclamation-triangle me-1"></i> OLT Alarms (Dying Gasp / LOS)</span>
            </div>
            <div class="card-body p-4">
                <div class="table-responsive">
                    <table id="monitorTable" class="table table-hover align-middle mb-0 w-100" data-page-length="25">
                        <thead>
                            <tr>
                                <th style="width: 50px;">#</th>
                                <th>OLT</th>
                                <th>PON / ONU</th>
                                <th>ONT Serial</th>
                                <th>State</th>
                                <th>Raw State</th>
                                <th>Subscriber</th>
                                <th>Last Change</th>
                                <th style="width: 110px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($alarms as $i => $alarm): ?>
                                <tr data-state="<?= htmlspecialchars((string) $alarm['state']) ?>">
                                    <td></td>
                                    <td>
                                        <?= htmlspecialchars($alarm['olt_model']) ?>
                                        <?php if ($alarm['olt_ip'] !== null && $alarm['olt_ip'] !== ''): ?>
                                            <div class="text-muted-c small"><?= htmlspecialchars($alarm['olt_ip']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= (int) $alarm['pon_port'] ?> / <?= (int) $alarm['onu_index'] ?></td>
                                    <td><?= $alarm['ont_serial'] !== null ? htmlspecialchars($alarm['ont_serial']) : '<span class="text-muted-c">—</span>' ?></td>
                                    <td><span class="badge" style="background-color: <?= olt_state_color((string) $alarm['state']) ?>;"><?= htmlspecialchars(olt_state_label((string) $alarm['state'])) ?></span></td>
                                    <td><?= htmlspecialchars((string) ($alarm['raw_state'] ?? '—')) ?></td>
                                    <td>
                                        <?php if ($alarm['subscriber_id'] !== null): ?>
                                            <a href="<?= BASE_URL ?>/pages/subscribers/view.php?id=<?= (int) $alarm['subscriber_id'] ?>"><?= htmlspecialchars($alarm['subscriber_name']) ?></a>
                                        <?php else: ?>
                                            <span class="text-muted-c">Unmapped</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= htmlspecialchars((string) $alarm['last_change']) ?></td>
                                    <td>
                                        <a class="icon-btn btn-view" href="<?= BASE_URL ?>/pages/networks/onu-info.php?olt_id=<?= (int) $alarm['olt_id'] ?>&pon_port=<?= (int) $alarm['pon_port'] ?>&onu_index=<?= (int) $alarm['onu_index'] ?>" title="View OLT information">
                                            <i class="bi bi-hdd-stack-fill"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (count($alarms) === 0): ?>
                                <tr><td colspan="9" class="text-center text-muted-c py-4">No active alarms. Poll an OLT to start collecting link states.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="card mt-4">
            <div class="card-header d-flex align-items-center justify-content-between">
                <span><i class="bi bi-hdd-stack-fill me-1"></i> All ONUs</span>
                <span class="badge bg-primary"><?= $totalOnus ?> ONU<?= $totalOnus !== 1 ? 's' : '' ?></span>
            </div>
            <div class="card-body p-4">
                <div class="table-responsive">
                    <table id="allOnusTable" class="table table-hover align-middle mb-0 w-100" data-page-length="25">
                        <thead>
                            <tr>
                                <th style="width: 50px;">#</th>
                                <th>OLT</th>
                                <th>PON / ONU</th>
                                <th>ONT Serial</th>
                                <th>State</th>
                                <th>Raw State</th>
                                <th>Subscriber</th>
                                <th>Last Seen</th>
                                <th>Last Change</th>
                                <th style="width: 110px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($onus as $onu): ?>
                                <tr data-state="<?= htmlspecialchars((string) $onu['state']) ?>">
                                    <td></td>
                                    <td>
                                        <?= htmlspecialchars($onu['olt_model']) ?>
                                        <?php if ($onu['olt_ip'] !== null && $onu['olt_ip'] !== ''): ?>
                                            <div class="text-muted-c small"><?= htmlspecialchars($onu['olt_ip']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= (int) $onu['pon_port'] ?> / <?= (int) $onu['onu_index'] ?></td>
                                    <td><?= $onu['ont_serial'] !== null ? htmlspecialchars($onu['ont_serial']) : '<span class="text-muted-c">—</span>' ?></td>
                                    <td><span class="badge" style="background-color: <?= olt_state_color((string) $onu['state']) ?>;"><?= htmlspecialchars(olt_state_label((string) $onu['state'])) ?></span></td>
                                    <td><?= htmlspecialchars((string) ($onu['raw_state'] ?? '—')) ?></td>
                                    <td>
                                        <?php if ($onu['subscriber_id'] !== null): ?>
                                            <a href="<?= BASE_URL ?>/pages/subscribers/view.php?id=<?= (int) $onu['subscriber_id'] ?>"><?= htmlspecialchars($onu['subscriber_name']) ?></a>
                                        <?php else: ?>
                                            <span class="text-muted-c">Unmapped</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= $onu['last_seen'] !== null ? htmlspecialchars($onu['last_seen']) : '<span class="text-muted-c">—</span>' ?></td>
                                    <td><?= $onu['last_change'] !== null ? htmlspecialchars($onu['last_change']) : '<span class="text-muted-c">—</span>' ?></td>
                                    <td>
                                        <a class="icon-btn btn-view" href="<?= BASE_URL ?>/pages/networks/onu-info.php?olt_id=<?= (int) $onu['olt_id'] ?>&pon_port=<?= (int) $onu['pon_port'] ?>&onu_index=<?= (int) $onu['onu_index'] ?>" title="View OLT information">
                                            <i class="bi bi-hdd-stack-fill"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if ($totalOnus === 0): ?>
                                <tr><td colspan="10" class="text-center text-muted-c py-4">No ONUs tracked yet. Poll an OLT to start collecting ONUs.</td></tr>
                            <?php endif; ?>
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
    $(function () {
        var activeFilter = '';
        var hasRows = <?= $hasAlarms ? 'true' : 'false' ?>;

        $.fn.dataTable.ext.search.push(function (settings, searchData, dataIndex) {
            if (!activeFilter) return true;
            var node = settings.aoData[dataIndex].nTr;
            return $(node).attr('data-state') === activeFilter;
        });

        if (hasRows) {
            var table = $("#monitorTable").DataTable({
                columnDefs: [{ orderable: false, targets: 0 }],
                order: [[7, "desc"]]
            });
            table.on("order.dt search.dt", function () {
                table.column(0, { search: "applied", order: "applied" }).nodes().each(function (cell, i) {
                    cell.innerHTML = i + 1;
                });
            }).draw();

            $(".monitor-tile").on("click", function () {
                var $tile = $(this);
                activeFilter = $tile.data("filter") || '';
                $(".monitor-tile").removeClass("active");
                $tile.addClass("active");
                table.draw();
            });
        }

        $("#refreshBtn").on("click", function () {
            location.reload();
        });

        setTimeout(function () {
            location.reload();
        }, 60000);

        var hasOnus = <?= $totalOnus > 0 ? 'true' : 'false' ?>;
        if (hasOnus) {
            var onuTable = $("#allOnusTable").DataTable({
                columnDefs: [{ orderable: false, targets: 0 }],
                order: [[1, "asc"], [2, "asc"]]
            });
            onuTable.on("order.dt search.dt", function () {
                onuTable.column(0, { search: "applied", order: "applied" }).nodes().each(function (cell, i) {
                    cell.innerHTML = i + 1;
                });
            }).draw();
        }
    });
</script>
</body>
</html>
