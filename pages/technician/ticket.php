<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/technician.php';
require_once __DIR__ . '/../../helpers/csrf.php';
require_once __DIR__ . '/../../helpers/olt.php';
require_once __DIR__ . '/../../helpers/subscribers.php';

tech_require();

$id = (int) ($_GET['id'] ?? 0);

$ticket = db_fetch_one(
    'SELECT t.*, CONCAT(s.first_name, " ", s.last_name) AS subscriber_name,
            CONCAT(e.first_name, " ", e.last_name) AS assigned_name,
            tm.name AS team_name,
            s.latitude, s.longitude, n.latitude AS node_latitude, n.longitude AS node_longitude
     FROM tickets t
     LEFT JOIN subscribers s ON s.id = t.subscriber_id AND s.deleted_at IS NULL
     LEFT JOIN nodes n ON n.id = s.node_id AND n.deleted_at IS NULL
     LEFT JOIN employees e ON e.id = t.assigned_to AND e.deleted_at IS NULL
     LEFT JOIN teams tm ON tm.id = t.team_id AND tm.deleted_at IS NULL
     WHERE t.id = :id AND t.deleted_at IS NULL',
    ['id' => $id]
);

if ($ticket === null) {
    header('Location: tickets.php');
    exit;
}

$affectedRows = db_fetch_all(
    'SELECT ts.id AS ts_id, ts.subscriber_id, s.first_name, s.middle_name, s.last_name, s.suffix,
            s.pppoe_username, s.status AS subscriber_status,
            s.latitude, s.longitude, s.port_number, s.general_address, s.mobile_number,
            n.latitude AS node_latitude, n.longitude AS node_longitude, n.name AS node_name,
            ts.link_state AS snap_state, ts.link_last_seen AS snap_last_seen,
            ts.link_checked_at AS snap_checked_at, ts.checked_by,
            u.full_name AS checked_by_name
     FROM ticket_subscribers ts
     JOIN subscribers s ON s.id = ts.subscriber_id AND s.deleted_at IS NULL
     LEFT JOIN nodes n ON n.id = s.node_id AND n.deleted_at IS NULL
     LEFT JOIN users u ON u.id = ts.checked_by
     WHERE ts.ticket_id = :ticket AND ts.deleted_at IS NULL
     ORDER BY ts.id',
    ['ticket' => $id]
);

$affectedIds = array_map('intval', array_column($affectedRows, 'subscriber_id'));
$liveHealth = subscriber_link_health_by_ids($affectedIds);

$healthCounts = ['online' => 0, 'offline' => 0, 'no_data' => 0];
foreach ($affectedRows as &$ar) {
    $ar['subscriber_name'] = subscriber_full_name($ar);
    $ar['account_id'] = subscriber_account_id((int) $ar['subscriber_id']);
    $live = $liveHealth[(int) $ar['subscriber_id']] ?? null;
    $ar['live_state'] = $live !== null && ($live['link_state'] ?? '') !== '' ? (string) $live['link_state'] : '';
    $ar['live_last_seen'] = $live !== null ? (string) ($live['link_last_seen'] ?? '') : '';
    $ar['live_serial'] = $live !== null ? (string) (($live['mapped_serial'] ?? '') !== '' ? $live['mapped_serial'] : ($live['live_serial'] ?? '')) : '';
    if ($ar['live_state'] === '') {
        $healthCounts['no_data']++;
    } elseif ($ar['live_state'] === 'online') {
        $healthCounts['online']++;
    } else {
        $healthCounts['offline']++;
    }
}
unset($ar);

$isGroupRepair = count($affectedRows) > 1;

$h = function (mixed $value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};

$gpsText = function (?string $lat, ?string $lng, ?string $nodeLat = null, ?string $nodeLng = null): string {
    if (($lat === null || $lat === '') && ($nodeLat === null || $nodeLat === '')) {
        return '';
    }
    $lat = ($lat === null || $lat === '') ? $nodeLat : $lat;
    $lng = ($lng === null || $lng === '') ? $nodeLng : $lng;
    return rtrim(rtrim((string) $lat, '0'), '.') . ', ' . rtrim(rtrim((string) $lng, '0'), '.');
};

$gpsPair = function (?string $lat, ?string $lng, ?string $nodeLat = null, ?string $nodeLng = null): array {
    $lat = ($lat === null || $lat === '') ? $nodeLat : $lat;
    $lng = ($lng === null || $lng === '') ? $nodeLng : $lng;
    return [$lat, $lng];
};

$statusBadge = match ($ticket['status']) {
    'open' => 'primary',
    'in_progress' => 'warning',
    'resolved' => 'success',
    'closed' => 'secondary',
    default => 'secondary',
};
$priBadge = match ($ticket['priority']) {
    'low' => 'secondary',
    'medium' => 'info',
    'high' => 'warning',
    'urgent' => 'danger',
    default => 'secondary',
};

$pageTitle = 'Execute Ticket #' . $id;
$activePage = 'tech-tickets';
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title><?= $h($ticket['subject']) ?> - NoxRadius Team</title>
    <meta name="theme-color" content="#0f172a">
    <link rel="manifest" href="../../assets/pwa/manifest.json">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" rel="stylesheet">
    <link href="../../assets/css/dashboard.css" rel="stylesheet">
    <link href="../../assets/css/technician.css" rel="stylesheet">
    <style>
        #techTicketMapModal .modal-dialog { width: 75vw; max-width: 75vw; height: 75vh; max-height: 75vh; margin: auto; }
        #techTicketMapModal .modal-content { display: flex; flex-direction: column; height: 100%; }
        #techTicketMapModal .modal-body { flex: 1 1 auto; padding: 0; overflow: hidden; }
        #techTicketMap { height: 100%; width: 100%; z-index: 1; }
        .gps-clickable { cursor: pointer; color: var(--bs-primary); text-decoration: none; }
        .gps-clickable:hover { text-decoration: underline; }
        .nx-map-pin { background: none; border: none; }
        @media (max-width: 991.98px) {
            #techTicketMapModal .modal-dialog { width: 95vw; max-width: 95vw; height: 90vh; max-height: 90vh; margin: 0; }
        }
    </style>
</head>
<body>

<?php include __DIR__ . '/_sidebar.php'; ?>

<main class="main">
    <?php include __DIR__ . '/_topbar.php'; ?>

    <div class="page-content">
        <div class="d-flex align-items-center justify-content-between mb-3">
            <a href="tickets.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left"></i> Back to Tickets</a>
            <span class="text-muted-c small">#<?= (int) $ticket['id'] ?></span>
        </div>

        <div class="row g-3">
            <div class="col-lg-4">
                <div class="card mb-3">
                    <div class="card-header d-flex align-items-center justify-content-between">
                        <span class="fw-semibold text-truncate me-2"><i class="bi bi-life-preserver me-1"></i> <?= $h($ticket['subject']) ?></span>
                        <div class="d-flex gap-2 flex-shrink-0">
                            <span class="badge bg-<?= $statusBadge ?>"><?= htmlspecialchars(str_replace('_', ' ', (string) $ticket['status'])) ?></span>
                            <span class="badge bg-<?= $priBadge ?>"><?= htmlspecialchars((string) $ticket['priority']) ?></span>
                        </div>
                    </div>
                    <div class="card-body">
                        <dl class="row mb-0">
                            <dt class="col-sm-5 col-xl-4"><?= $isGroupRepair ? 'Affected Group' : 'Subscriber' ?></dt>
                            <dd class="col-sm-7 col-xl-8">
                                <?php if ($isGroupRepair): ?>
                                    <span class="badge bg-primary"><i class="bi bi-people me-1"></i>Group Repair</span>
                                    <div class="text-muted-c small mt-1"><?= (int) count($affectedRows) ?> affected subscribers</div>
                                <?php elseif ($ticket['subscriber_id'] !== null): ?>
                                    <?= $h($ticket['subscriber_name']) ?>
                                <?php else: ?>
                                    <span class="text-muted-c">—</span>
                                <?php endif; ?>
                            </dd>

                            <?php
                                [$gpsLat, $gpsLng] = $gpsPair(
                                    $ticket['latitude'] === null ? null : (string) $ticket['latitude'],
                                    $ticket['longitude'] === null ? null : (string) $ticket['longitude'],
                                    $ticket['node_latitude'] === null ? null : (string) $ticket['node_latitude'],
                                    $ticket['node_longitude'] === null ? null : (string) $ticket['node_longitude']
                                );
                            ?>
                            <?php if ($gpsLat !== null && $gpsLng !== null): ?>
                                <dt class="col-sm-5 col-xl-4">Location</dt>
                                <dd class="col-sm-7 col-xl-8">
                                    <a href="#" class="gps-clickable" onclick="event.preventDefault(); NXTicketMap.openPin('<?= $h((string) $gpsLat) ?>', '<?= $h((string) $gpsLng) ?>', '<?= $h((string) ($ticket['subscriber_name'] ?? $ticket['subject'])) ?>');">
                                        <i class="bi bi-geo-alt me-1"></i><code class="small"><?= $h((string) $gpsLat) ?>, <?= $h((string) $gpsLng) ?></code>
                                    </a>
                                </dd>
                            <?php endif; ?>

                            <dt class="col-sm-5 col-xl-4">Category</dt>
                            <dd class="col-sm-7 col-xl-8"><?= $h($ticket['category']) ?></dd>

                            <dt class="col-sm-5 col-xl-4">Type</dt>
                            <dd class="col-sm-7 col-xl-8">
                                <span class="badge bg-<?= ($ticket['type'] ?? 'repair') === 'install' ? 'info' : 'secondary' ?>">
                                    <?= htmlspecialchars((string) ($ticket['type'] ?? 'repair')) ?>
                                </span>
                            </dd>

                            <?php if (($ticket['type'] ?? 'repair') === 'install'): ?>
                                <?php if (($ticket['contact_person'] ?? '') !== ''): ?>
                                    <dt class="col-sm-5 col-xl-4">Contact</dt>
                                    <dd class="col-sm-7 col-xl-8"><?= $h($ticket['contact_person']) ?><?= ($ticket['contact_number'] ?? '') !== '' ? ' · ' . $h($ticket['contact_number']) : '' ?></dd>
                                <?php endif; ?>
                                <?php if (($ticket['address'] ?? '') !== ''): ?>
                                    <dt class="col-sm-5 col-xl-4">Address</dt>
                                    <dd class="col-sm-7 col-xl-8"><?= $h($ticket['address']) ?></dd>
                                <?php endif; ?>
                                <?php if (($ticket['agent_name'] ?? '') !== ''): ?>
                                    <dt class="col-sm-5 col-xl-4">Agent</dt>
                                    <dd class="col-sm-7 col-xl-8"><?= $h($ticket['agent_name']) ?></dd>
                                <?php endif; ?>
                                <?php if (($ticket['remarks'] ?? '') !== ''): ?>
                                    <dt class="col-sm-5 col-xl-4">Remarks</dt>
                                    <dd class="col-sm-7 col-xl-8"><p class="mb-0 text-pre-wrap"><?= nl2br($h((string) $ticket['remarks'])) ?></p></dd>
                                <?php endif; ?>
                            <?php else: ?>
                                <dt class="col-sm-5 col-xl-4">Scheduled</dt>
                                <dd class="col-sm-7 col-xl-8"><?= $ticket['scheduled_at'] !== null ? htmlspecialchars(date('d/m/Y H:i', strtotime((string) $ticket['scheduled_at']))) : '<span class="text-muted-c">—</span>' ?></dd>
                            <?php endif; ?>

                            <dt class="col-sm-5 col-xl-4">Assigned To</dt>
                            <dd class="col-sm-7 col-xl-8">
                                <?php if ($ticket['assigned_to'] !== null): ?>
                                    <?= $h($ticket['assigned_name']) ?>
                                <?php elseif ($ticket['team_id'] !== null): ?>
                                    <span class="badge bg-primary"><?= $h($ticket['team_name']) ?></span>
                                <?php else: ?>
                                    <span class="text-muted-c">Unassigned</span>
                                <?php endif; ?>
                            </dd>

                            <dt class="col-sm-5 col-xl-4">Created</dt>
                            <dd class="col-sm-7 col-xl-8"><?= htmlspecialchars(date('d/m/Y H:i', strtotime((string) $ticket['created_at']))) ?></dd>

                            <?php if (($ticket['description'] ?? '') !== ''): ?>
                                <dt class="col-sm-5 col-xl-4">Description</dt>
                                <dd class="col-sm-7 col-xl-8"><p class="mb-0 text-pre-wrap"><?= nl2br($h((string) $ticket['description'])) ?></p></dd>
                            <?php endif; ?>
                        </dl>
                    </div>
                </div>

                <div class="card mb-3">
                    <div class="card-header">
                        <span class="fw-semibold"><i class="bi bi-clipboard2-pulse me-1"></i> Ticket Status</span>
                    </div>
                    <div class="card-body">
                        <label for="ticketStatus" class="form-label">Set Status</label>
                        <select class="form-select" id="ticketStatus">
                            <option value="">— Select —</option>
                            <?php
                            $ticketStatuses = [
                                'on_going'    => 'On-Going',
                                'delayed'     => 'Delayed',
                                'rescheduled' => 'Rescheduled',
                                'cancelled'   => 'Cancelled',
                                'escalate'    => 'Escalate',
                                'complete'    => 'Complete',
                            ];
                            foreach ($ticketStatuses as $val => $label):
                            ?>
                                <option value="<?= $val ?>" <?= ($ticket['ticket_status'] ?? '') === $val ? 'selected' : '' ?>><?= $label ?></option>
                            <?php endforeach; ?>
                        </select>
                        <div id="ticketStatusFeedback" class="form-text"></div>
                    </div>
                </div>
            </div>

            <div class="col-lg-8">
                <div class="card mb-3">
                    <div class="card-header">
                        <span><i class="bi bi-tools me-1"></i> Process Ticket</span>
                    </div>
                    <div class="card-body p-4">
                        <form id="processForm" novalidate>
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int) $ticket['id'] ?>">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="status" class="form-label">Status</label>
                                    <select class="form-select" id="status" name="status">
                                        <?php foreach (['open' => 'Open', 'in_progress' => 'In Progress', 'resolved' => 'Resolved', 'closed' => 'Closed'] as $val => $label): ?>
                                            <option value="<?= $val ?>" <?= $ticket['status'] === $val ? 'selected' : '' ?>><?= $label ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label for="priority" class="form-label">Priority</label>
                                    <select class="form-select" id="priority" name="priority">
                                        <?php foreach (['low' => 'Low', 'medium' => 'Medium', 'high' => 'High', 'urgent' => 'Urgent'] as $val => $label): ?>
                                            <option value="<?= $val ?>" <?= $ticket['priority'] === $val ? 'selected' : '' ?>><?= $label ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-12">
                                    <label for="description" class="form-label">Work / Resolution Notes</label>
                                    <textarea class="form-control" id="description" name="description" rows="3"><?= $h((string) $ticket['description']) ?></textarea>
                                    <div class="form-text" id="descriptionCounter">0 / 1000</div>
                                </div>
                            </div>
                            <div class="d-flex gap-2 mt-3">
                                <button type="submit" class="btn btn-primary" id="processSaveBtn"><i class="bi bi-check2"></i> Save</button>
                            </div>
                        </form>
                    </div>
                </div>

                <?php if (count($affectedRows) > 0): ?>
                    <div class="card mb-3">
                        <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2">
                            <span>
                                <i class="bi bi-people me-1"></i> Affected Subscribers
                                <span class="badge text-bg-secondary ms-1"><?= (int) count($affectedRows) ?></span>
                            </span>
                            <span class="d-flex align-items-center gap-2">
                                <span class="text-muted-c small">
                                    <span class="badge bg-success"><?= (int) $healthCounts['online'] ?> online</span>
                                    <span class="badge bg-warning text-dark"><?= (int) $healthCounts['offline'] ?> offline</span>
                                    <span class="badge bg-secondary"><?= (int) $healthCounts['no_data'] ?> no data</span>
                                </span>
                                <button class="btn btn-sm btn-primary" id="checkHealthBtn">
                                    <i class="bi bi-activity me-1"></i> Check Health
                                </button>
                            </span>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table id="affectedSubscribersTable" class="table table-hover align-middle mb-0 w-100">
                                    <thead>
                                        <tr>
                                            <th style="width: 50px;">#</th>
                                            <th>Subscriber</th>
                                            <th>NAP Name</th>
                                            <th>NAP Port #</th>
                                            <th>NAP Location</th>
                                            <th>GPS Coordinate</th>
                                            <th>Status</th>
                                            <th>Last Seen</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($affectedRows as $ar): ?>
                                            <tr>
                                                <td></td>
                                                <td class="fw-semibold">
                                                    <?= $h($ar['subscriber_name']) ?>
                                                    <div class="text-muted-c small"><?= $h($ar['account_id']) ?></div>
                                                </td>
                                                <td>
                                                    <?php if (($ar['node_name'] ?? '') !== ''): ?>
                                                        <?= $h($ar['node_name']) ?>
                                                    <?php else: ?>
                                                        <span class="text-muted-c">—</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?php if (($ar['port_number'] ?? '') !== ''): ?>
                                                        <?= $h($ar['port_number']) ?>
                                                    <?php else: ?>
                                                        <span class="text-muted-c">—</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?php if ($ar['node_latitude'] !== null && $ar['node_longitude'] !== null): ?>
                                                        <code class="small"><?= $h((string) $ar['node_latitude']) ?>, <?= $h((string) $ar['node_longitude']) ?></code>
                                                    <?php else: ?>
                                                        <span class="text-muted-c">—</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?php
                                                        [$subLat, $subLng] = $gpsPair(
                                                            $ar['latitude'] === null ? null : (string) $ar['latitude'],
                                                            $ar['longitude'] === null ? null : (string) $ar['longitude'],
                                                            $ar['node_latitude'] === null ? null : (string) $ar['node_latitude'],
                                                            $ar['node_longitude'] === null ? null : (string) $ar['node_longitude']
                                                        );
                                                    ?>
                                                    <?php if ($subLat !== null && $subLng !== null): ?>
                                                        <a href="#" class="gps-clickable" onclick="event.preventDefault(); NXTicketMap.openPin('<?= $h((string) $subLat) ?>', '<?= $h((string) $subLng) ?>', '<?= $h($ar['subscriber_name']) ?>');">
                                                            <code class="small"><?= $h((string) $subLat) ?>, <?= $h((string) $subLng) ?></code>
                                                        </a>
                                                    <?php else: ?>
                                                        <span class="text-muted-c">—</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?php if ($ar['live_state'] === ''): ?>
                                                        <span class="badge bg-secondary">No data</span>
                                                    <?php else: ?>
                                                        <span class="badge" style="background-color: <?= olt_state_color($ar['live_state']) ?>;"><?= $h(olt_state_label($ar['live_state'])) ?></span>
                                                        <?php if ($ar['live_state'] !== 'online' && ($ar['live_deregist_reason'] ?? '') !== ''): ?>
                                                            <div class="small mt-1"><?= olt_deregist_badge($ar['live_deregist_reason'] ?? null) ?></div>
                                                        <?php endif; ?>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?= ($ar['live_last_seen'] ?? '') !== '' ? $h(date('d/m/Y H:i', strtotime($ar['live_last_seen']))) : '<span class="text-muted-c">—</span>' ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>

<div id="nxToast"></div>

<div class="modal fade" id="techTicketMapModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h6 class="modal-title" id="techTicketMapModalLabel">Ticket Location</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div id="techTicketMap"></div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="../../assets/js/dashboard.js"></script>
<script src="../../assets/js/technician.js"></script>
<script src="../../assets/js/tech-ticket-map.js"></script>
<script src="../../assets/js/pwa-register.js"></script>
<script>
    window.NX_CSRF = <?= json_encode(csrf_token()) ?>;
    window.NX_TICKET_ID = <?= (int) $ticket['id'] ?>;
    window.NX_TICKET_PROCESS_URL = "<?= htmlspecialchars(BASE_URL) ?>/ajax/technician/ticket_process.php";
    window.NX_TICKET_HEALTH_URL = "<?= htmlspecialchars(BASE_URL) ?>/ajax/technician/ticket_health.php";
</script>
<script>
    $(function () {
        var descEl = document.getElementById("description");
        var counterEl = document.getElementById("descriptionCounter");
        function updateCounter() {
            var len = (descEl.value || "").length;
            counterEl.textContent = len + " / 1000";
            counterEl.className = "form-text" + (len > 1000 ? " text-danger" : "");
        }
        if (descEl) { descEl.addEventListener("input", updateCounter); updateCounter(); }

        $("#affectedSubscribersTable").each(function () {
            var table = $(this);
            if ($.fn.DataTable && table.find("tbody tr").length > 0) {
                table.DataTable({
                    pageLength: 10,
                    lengthChange: false,
                    order: [[1, "asc"]],
                    columnDefs: [{ orderable: false, targets: [0, 2, 3, 4, 5, 6, 7] }],
                    language: {
                        info: "Showing _START_ to _END_ of _TOTAL_ subscribers",
                        infoEmpty: "No affected subscribers",
                        infoFiltered: "(filtered from _MAX_)"
                    },
                    drawCallback: function () {
                        var api = this.api();
                        api.column(0, { order: "applied" }).nodes().each(function (cell, i) {
                            cell.innerHTML = api.page.info().start + i + 1;
                        });
                    }
                });
            }
        });

        $("#processForm").on("submit", function (e) {
            e.preventDefault();
            var btn = $("#processSaveBtn");
            btn.prop("disabled", true);
            $.ajax({
                url: window.NX_TICKET_PROCESS_URL,
                method: "POST",
                data: $(this).serialize(),
                dataType: "json"
            })
                .done(function (res) {
                    if (res && res.success) {
                        CRUD.toast("success", res.message || "Ticket updated!");
                        setTimeout(function () { location.reload(); }, 700);
                    } else {
                        CRUD.toast("error", (res && res.message) || "Failed to save.");
                        btn.prop("disabled", false);
                    }
                })
                .fail(function () {
                    CRUD.toast("error", "Failed to save.");
                    btn.prop("disabled", false);
                });
        });

        $("#checkHealthBtn").on("click", function () {
            var btn = $(this);
            btn.prop("disabled", true);
            $.ajax({
                url: window.NX_TICKET_HEALTH_URL,
                method: "POST",
                data: { csrf_token: window.NX_CSRF, id: window.NX_TICKET_ID },
                dataType: "json"
            })
                .done(function (res) {
                    if (res && res.success) {
                        CRUD.toast("success", res.message || "Health check recorded.");
                        setTimeout(function () { location.reload(); }, 800);
                    } else {
                        CRUD.toast("error", (res && res.message) || "Failed to run health check.");
                        btn.prop("disabled", false);
                    }
                })
                .fail(function () {
                    CRUD.toast("error", "Failed to run health check.");
                    btn.prop("disabled", false);
                });
        });

        $("#ticketStatus").on("change", function () {
            var val = $(this).val();
            var feedback = $("#ticketStatusFeedback");
            feedback.text("Saving...").removeClass("text-danger text-success");
            $.ajax({
                url: window.NX_TICKET_PROCESS_URL,
                method: "POST",
                data: { csrf_token: window.NX_CSRF, id: window.NX_TICKET_ID, ticket_status: val },
                dataType: "json"
            })
                .done(function (res) {
                    if (res && res.success) {
                        feedback.text("Saved").addClass("text-success").removeClass("text-danger");
                    } else {
                        feedback.text((res && res.message) || "Failed to save.").addClass("text-danger").removeClass("text-success");
                    }
                })
                .fail(function () {
                    feedback.text("Failed to save.").addClass("text-danger").removeClass("text-success");
                });
        });
    });
</script>
</body>
</html>
