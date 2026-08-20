<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/auth.php';
require_once __DIR__ . '/../../helpers/csrf.php';
require_once __DIR__ . '/../../helpers/company.php';

auth_require_permission('networks.view');

$canCreateTicket = auth_can('tickets.create');

$thresholdDbm = -23.0;

// ONU Rx readings above the threshold (stronger than -23 dBm) are reported as
// high. The reading is stored as a VARCHAR on the OLT output, so the numeric
// comparison is done in PHP (keeps the query portable across MySQL / SQLite).
$hrRows = db_fetch_all(
    'SELECT ol.id AS link_id, ol.olt_id, ol.pon_port, ol.onu_index,
            ol.ont_serial, ol.onu_rx, ol.olt_rx, ol.state AS link_state,
            ol.last_seen, ol.last_change,
            o.model AS olt_model, o.management_ip AS olt_ip,
            s.id AS subscriber_id, s.first_name, s.last_name, s.suffix,
            s.mobile_number, s.secondary_mobile_number,
            s.node_id, s.latitude AS sub_latitude, s.longitude AS sub_longitude,
            z.id AS zone_id, z.zone_code,
            n.id AS nap_id, n.name AS nap_name
     FROM onu_link_status ol
     JOIN olt_devices o ON o.id = ol.olt_id
     JOIN subscriber_onu so
            ON (ol.ont_serial IS NOT NULL AND so.ont_serial = ol.ont_serial)
            OR (ol.ont_serial IS NULL AND so.olt_id = ol.olt_id AND so.pon_port = ol.pon_port AND so.onu_index = ol.onu_index)
     JOIN subscribers s ON s.id = so.subscriber_id AND s.deleted_at IS NULL
     LEFT JOIN zones z ON z.id = s.zone_id AND z.deleted_at IS NULL
     LEFT JOIN nodes n ON n.id = s.node_id AND n.deleted_at IS NULL
     WHERE ol.onu_rx IS NOT NULL AND ol.onu_rx <> ""'
);

$highReadings = [];
foreach ($hrRows as $row) {
    $onuRx = trim((string) ($row['onu_rx'] ?? ''));
    if ($onuRx === '' || !is_numeric($onuRx)) {
        continue;
    }
    if ((float) $onuRx <= $thresholdDbm) {
        continue;
    }
    $highReadings[] = [
        'subscriber_id' => (int) $row['subscriber_id'],
        'name' => trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? '') . ($row['suffix'] ? ' ' . $row['suffix'] : '')),
        'zone_id' => $row['zone_id'] !== null ? (int) $row['zone_id'] : null,
        'zone_code' => $row['zone_id'] !== null ? (string) $row['zone_code'] : 'Unassigned',
        'olt_model' => (string) ($row['olt_model'] ?? ''),
        'olt_ip' => (string) ($row['olt_ip'] ?? ''),
        'pon_port' => (int) $row['pon_port'],
        'onu_index' => (int) $row['onu_index'],
        'ont_serial' => $row['ont_serial'] !== null ? (string) $row['ont_serial'] : '',
        'onu_rx' => $onuRx,
        'olt_rx' => trim((string) ($row['olt_rx'] ?? '')),
        'link_state' => (string) ($row['link_state'] ?? ''),
        'last_seen' => (string) ($row['last_seen'] ?? ''),
        'mobile_number' => (string) ($row['mobile_number'] ?? ''),
        'secondary_mobile_number' => (string) ($row['secondary_mobile_number'] ?? ''),
        'node_id' => $row['node_id'] !== null ? (int) $row['node_id'] : null,
        'nap_name' => $row['nap_name'] !== null ? (string) $row['nap_name'] : null,
        'latitude' => ($row['sub_latitude'] ?? '') !== '' ? (float) $row['sub_latitude'] : null,
        'longitude' => ($row['sub_longitude'] ?? '') !== '' ? (float) $row['sub_longitude'] : null,
    ];
}

usort($highReadings, function ($a, $b) {
    return (float) $b['onu_rx'] <=> (float) $a['onu_rx'];
});

$pageTitle = 'High Readings';
$activePage = 'high-readings';
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>High Readings - <?= htmlspecialchars(company_name()) ?></title>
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
            <span class="text-muted-c small">Subscribers whose ONU optical receive power is above <strong>-23 dBm</strong> (strong signal), from the latest OLT poll</span>
            <button class="btn btn-sm btn-outline-primary" id="refreshBtn">
                <i class="bi bi-arrow-clockwise me-1"></i> Refresh
            </button>
        </div>

        <div class="card">
            <div class="card-header">
                <span><i class="bi bi-arrow-up-right-square me-1"></i> High Readings</span>
                <?php if (count($highReadings) > 0): ?>
                    <span class="badge bg-warning text-dark ms-1"><?= count($highReadings) ?> subscriber<?= count($highReadings) !== 1 ? 's' : '' ?></span>
                <?php endif; ?>
            </div>
            <div class="card-body p-4">
                <div class="table-responsive">
                    <table id="hrTable" class="table table-hover align-middle mb-0 w-100">
                        <thead>
                            <tr>
                                <th style="width: 50px;">#</th>
                                <th>Subscriber</th>
                                <th>Zone</th>
                                <th>OLT</th>
                                <th>PON / ONU</th>
                                <th>ONT Serial</th>
                                <th>ONU Rx</th>
                                <th>OLT Rx</th>
                                <th>Last Seen</th>
                                <?php if ($canCreateTicket): ?>
                                    <th style="width: 100px;">Ticket</th>
                                <?php endif; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($highReadings as $sub): ?>
                                <tr>
                                    <td></td>
                                    <td>
                                        <a href="<?= BASE_URL ?>/pages/subscribers/view.php?id=<?= (int) $sub['subscriber_id'] ?>"><?= htmlspecialchars($sub['name']) ?></a>
                                        <div class="text-muted-c small">ACCT-<?= 100000 + (int) $sub['subscriber_id'] ?></div>
                                    </td>
                                    <td><span class="badge text-bg-light border"><i class="bi bi-geo-alt me-1"></i><?= htmlspecialchars($sub['zone_code']) ?></span></td>
                                    <td>
                                        <?= htmlspecialchars($sub['olt_model']) ?>
                                        <?php if ($sub['olt_ip'] !== ''): ?>
                                            <div class="text-muted-c small"><?= htmlspecialchars($sub['olt_ip']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= $sub['pon_port'] ?> / <?= $sub['onu_index'] ?></td>
                                    <td><?= $sub['ont_serial'] !== '' ? '<code>' . htmlspecialchars($sub['ont_serial']) . '</code>' : '<span class="text-muted-c">&mdash;</span>' ?></td>
                                    <td><span class="badge bg-warning text-dark"><code class="text-dark"><?= htmlspecialchars($sub['onu_rx']) ?> dBm</code></span></td>
                                    <td><?= $sub['olt_rx'] !== '' ? '<code>' . htmlspecialchars($sub['olt_rx']) . ' dBm</code>' : '<span class="text-muted-c">&mdash;</span>' ?></td>
                                    <td><?= htmlspecialchars($sub['last_seen']) ?></td>
                                    <?php if ($canCreateTicket): ?>
                                        <td>
                                            <?php $subDesc = 'High optical reading for ' . $sub['name'] . ' (ONU Rx ' . $sub['onu_rx'] . ' dBm, ONT ' . $sub['ont_serial'] . ', PON ' . $sub['pon_port'] . '/' . $sub['onu_index'] . ')'; ?>
                                            <a class="btn btn-sm btn-outline-danger d-inline-flex align-items-center gap-1"
                                               href="<?= BASE_URL ?>/pages/tickets/new.php?affected=<?= (int) $sub['subscriber_id'] ?>&desc=<?= rawurlencode($subDesc) ?>"
                                               title="Create a ticket for this subscriber">
                                                <i class="bi bi-tools"></i> Ticket
                                            </a>
                                        </td>
                                    <?php endif; ?>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (count($highReadings) === 0): ?>
                                <tr><td colspan="<?= $canCreateTicket ? 10 : 9 ?>" class="text-center text-muted-c py-4">No subscribers with readings above -23 dBm. Poll the OLTs to refresh the optical status.</td></tr>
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
<script src="../../assets/js/dashboard.js"></script>
<script>
    $(function () {
        var hasRows = <?= count($highReadings) > 0 ? 'true' : 'false' ?>;

        if (hasRows) {
            $("#hrTable").DataTable({
                pageLength: 10,
                lengthChange: false,
                order: [[6, "desc"]],
                columnDefs: [{ orderable: false, targets: 0 }],
                language: {
                    info: "Showing _START_ to _END_ of _TOTAL_ subscribers",
                    infoEmpty: "Showing 0 to 0 of 0 subscribers",
                    infoFiltered: "(filtered from _MAX_ total subscribers)"
                },
                drawCallback: function () {
                    var api = this.api();
                    api.column(0, { order: "applied" }).nodes().each(function (cell, i) {
                        cell.innerHTML = api.page.info().start + i + 1;
                    });
                }
            });
        }

        $("#refreshBtn").on("click", function () {
            location.reload();
        });
    });
</script>
</body>
</html>