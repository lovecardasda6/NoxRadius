<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/auth.php';
require_once __DIR__ . '/../../helpers/csrf.php';
require_once __DIR__ . '/../../helpers/olt.php';
require_once __DIR__ . '/../../helpers/subscribers.php';
require_once __DIR__ . '/../../helpers/company.php';

auth_require_permission('networks.view');

$canManage = auth_can('networks.manage');
$canViewSubscriber = auth_can('subscribers.view');

$olts = db_fetch_all(
    'SELECT * FROM olt_devices
     WHERE deleted_at IS NULL
     ORDER BY id'
);

// Authorized: ACTIVE subscriber accounts only (suspended / disconnected accounts
// are simply not shown), each with the ONU information
// polled from the OLT mapped onto the subscriber profile. The mapping resolves a
// SINGLE current polled row (onu_link_status) per subscriber using BOTH identities:
//  - the ONT serial (fixed on the device, serial-first), and
//  - the ONU serial / PON-ONU slot as the tiebreaker and fallback when no serial
//    is stored.
// The correlated subquery picks the one polled row for the subscriber's serial —
// preferring the row with the freshest last_seen (the ONU's current slot, which
// the poller refreshes every poll) so a stale case-variant duplicate row can
// never make an online ONU look offline, and can never produce duplicate
// subscriber rows. The mapped row carries the live state, the optical info
// (ONU_Rx / OLT_Rx) and the Dying Gasp deregist reason.
$authorizedSubscribers = db_fetch_all(
    'SELECT s.id, s.first_name, s.middle_name, s.last_name, s.suffix,
            s.status, s.pppoe_username,
            so.id AS so_id, so.olt_id AS mapped_olt_id, so.pon_port AS mapped_pon_port,
            so.onu_index AS mapped_onu_index, so.ont_serial AS mapped_serial, so.authorized_at,
            ol.olt_id AS live_olt_id, ol.pon_port AS live_pon_port, ol.onu_index AS live_onu_index,
            ol.ont_serial AS live_serial,
            ol.state AS link_state, ol.raw_state AS link_raw,
            ol.last_seen AS link_last_seen, ol.last_change AS link_last_change,
            ol.last_regist_at, ol.last_deregist_at, ol.last_deregist_reason,
            ol.alive_time, ol.onu_rx, ol.olt_rx,
            o.device_code, o.device_type, o.model AS olt_model, o.management_ip AS olt_ip,
            EXISTS(
                SELECT 1 FROM radacct r
                WHERE r.username = s.pppoe_username
                  AND r.acctstoptime IS NULL
            ) AS radius_online
     FROM subscribers s
     LEFT JOIN subscriber_onu so ON so.subscriber_id = s.id
     LEFT JOIN onu_link_status ol ON (
            (so.ont_serial IS NOT NULL
             AND ol.ont_serial = so.ont_serial
             AND ol.olt_id = IFNULL(so.olt_id, ol.olt_id)
             AND ol.id = (
                 SELECT ol2.id
                 FROM onu_link_status ol2
                 WHERE ol2.ont_serial = so.ont_serial
                   AND ol2.olt_id = IFNULL(so.olt_id, ol2.olt_id)
                 ORDER BY ol2.last_seen DESC, ol2.id DESC
                 LIMIT 1
             ))
            OR (so.ont_serial IS NULL AND so.olt_id IS NOT NULL
                AND ol.olt_id = so.olt_id AND ol.pon_port = so.pon_port AND ol.onu_index = so.onu_index)
     )
     LEFT JOIN olt_devices o ON o.id = IFNULL(so.olt_id, ol.olt_id)
     WHERE s.deleted_at IS NULL AND s.status = "active"
     ORDER BY s.last_name, s.first_name, s.id'
);

$authorizedCount = count($authorizedSubscribers);
$authorizedOnline = 0;
$authorizedAlerts = 0;
$authorizedNoOlt = 0;
$authorizedNoLink = 0;
$radiusOnline = 0;
$radiusOffline = 0;
foreach ($authorizedSubscribers as &$sub) {
    $sub['full_name'] = subscriber_full_name($sub);
    $sub['account_id'] = 'ACCT-' . (100000 + (int) $sub['id']);
    $state = (string) ($sub['link_state'] ?? '');
    if ($sub['so_id'] === null) {
        $authorizedNoOlt++;
    } elseif ($state === '') {
        $authorizedNoLink++;
    } elseif ($state === 'online') {
        $authorizedOnline++;
    } else {
        $authorizedAlerts++;
    }
    if (!empty($sub['radius_online'])) {
        $radiusOnline++;
    } else {
        $radiusOffline++;
    }
}
unset($sub);

$oltTotals = ['online' => 0, 'alerts' => 0, 'unregistered' => 0, 'total' => 0];
foreach ($olts as $olt) {
    $oltId = (int) $olt['id'];
    $onus = db_fetch_all(
        'SELECT ol.*, so.subscriber_id
         FROM onu_link_status ol
         LEFT JOIN subscriber_onu so ON
                (ol.ont_serial IS NOT NULL AND so.ont_serial = ol.ont_serial)
                OR (ol.ont_serial IS NULL
                    AND so.olt_id = ol.olt_id AND so.pon_port = ol.pon_port AND so.onu_index = ol.onu_index)
         WHERE ol.olt_id = :olt
         ORDER BY ol.pon_port, ol.onu_index',
        ['olt' => $oltId]
    );
    foreach ($onus as $onu) {
        $state = (string) $onu['state'];
        if ($state === 'online') {
            $oltTotals['online']++;
        } else {
            $oltTotals['alerts']++;
        }
        if ($onu['subscriber_id'] === null) {
            $oltTotals['unregistered']++;
        }
        $oltTotals['total']++;
    }
}

$pageTitle = 'Monitoring';
$activePage = 'monitoring';
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Monitoring - <?= htmlspecialchars(company_name()) ?></title>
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
            <span class="text-muted-c small">ONUs connected to the OLT(s) — live link status from the network</span>
            <span class="d-flex align-items-center gap-2">
                <a class="btn btn-outline-secondary" href="<?= BASE_URL ?>/pages/networks/waiting-auth.php">
                    <i class="bi bi-shield-exclamation me-1"></i> Waiting Auth
                </a>
                <?php if ($canManage): ?>
                    <button class="btn btn-primary" id="pollAllBtn">
                        <i class="bi bi-arrow-repeat me-1"></i> Poll All OLTs
                    </button>
                <?php endif; ?>
            </span>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-md-6 col-xl-3">
                <div class="stat-tile">
                    <div class="stat-icon" style="background-color: #2563eb;"><i class="bi bi-hdd-stack-fill"></i></div>
                    <div class="stat-body">
                        <div class="stat-value"><?= count($olts) ?></div>
                        <div class="stat-label">OLT Devices</div>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-xl-3">
                <div class="stat-tile">
                    <div class="stat-icon" style="background-color: #16a34a;"><i class="bi bi-router"></i></div>
                    <div class="stat-body">
                        <div class="stat-value"><?= $oltTotals['total'] ?></div>
                        <div class="stat-label">Total ONUs</div>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-xl-3">
                <div class="stat-tile">
                    <div class="stat-icon" style="background-color: #16a34a;"><i class="bi bi-check-circle-fill"></i></div>
                    <div class="stat-body">
                        <div class="stat-value"><?= $oltTotals['online'] ?></div>
                        <div class="stat-label">OLT Online</div>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-xl-3">
                <div class="stat-tile">
                    <div class="stat-icon" style="background-color: #d97706;"><i class="bi bi-exclamation-triangle-fill"></i></div>
                    <div class="stat-body">
                        <div class="stat-value"><?= $oltTotals['alerts'] ?></div>
                        <div class="stat-label">OLT Alerts</div>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-xl-3">
                <div class="stat-tile">
                    <div class="stat-icon" style="background-color: #0891b2;"><i class="bi bi-person-check-fill"></i></div>
                    <div class="stat-body">
                        <div class="stat-value"><?= $authorizedCount ?></div>
                        <div class="stat-label">Authorized Accounts</div>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-xl-3">
                <div class="stat-tile">
                    <div class="stat-icon" style="background-color: #16a34a;"><i class="bi bi-wifi"></i></div>
                    <div class="stat-body">
                        <div class="stat-value"><?= $radiusOnline ?></div>
                        <div class="stat-label">RADIUS Online</div>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-xl-3">
                <div class="stat-tile">
                    <div class="stat-icon" style="background-color: #dc2626;"><i class="bi bi-wifi-off"></i></div>
                    <div class="stat-body">
                        <div class="stat-value"><?= $radiusOffline ?></div>
                        <div class="stat-label">RADIUS Offline</div>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-xl-3">
                <div class="stat-tile">
                    <div class="stat-icon" style="background-color: #7c3aed;"><i class="bi bi-person-x-fill"></i></div>
                    <div class="stat-body">
                        <div class="stat-value"><?= $oltTotals['unregistered'] ?></div>
                        <div class="stat-label">Unregistered ONUs</div>
                    </div>
                </div>
            </div>
        </div>

        <ul class="nav nav-tabs onu-tabs mb-3" id="monitorTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="tabAuthorizedBtn" type="button" role="tab" data-tab="authorized">
                    <i class="bi bi-person-check me-1"></i> Authorized
                    <span class="badge text-bg-success ms-1"><?= (int) $authorizedCount ?></span>
                </button>
            </li>
        </ul>

        <div id="sectionAuthorized">
            <div class="card">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <span><i class="bi bi-person-check me-1"></i> Authorized Subscriber Accounts
                        <span class="badge text-bg-success ms-1"><?= (int) $authorizedCount ?></span>
                    </span>
                    <span class="text-muted-c small">
                        <span class="badge bg-success"><?= (int) $authorizedOnline ?> online</span>
                        <span class="badge bg-warning text-dark"><?= (int) $authorizedAlerts ?> alerts</span>
                        <span class="badge bg-secondary"><?= (int) $authorizedNoLink ?> no data</span>
                        <span class="badge bg-secondary-subtle text-secondary border"><?= (int) $authorizedNoOlt ?> no ONU</span>
                    </span>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 w-100" id="authorizedTable">
                            <thead>
                                <tr>
                                    <th style="width: 50px;">#</th>
                                    <th>Account ID</th>
                                    <th>Subscriber</th>
                                    <th>Status</th>
                                    <th>OLT</th>
                                    <th>PON / ONU</th>
                                    <th>Serial</th>
                                    <th>RADIUS</th>
                                    <th>OLT Link</th>
                                    <th>Last Regist</th>
                                    <th>Last Deregist</th>
                                    <th>Deregist Reason</th>
                                    <th>Alive Time</th>
                                    <th>ONU Rx</th>
                                    <th>OLT Rx</th>
                                    <th style="width: 120px;">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($authorizedCount === 0): ?>
                                    <tr class="no-rows"><td colspan="16" class="text-center text-muted-c py-3">No active subscriber accounts.</td></tr>
                                <?php endif; ?>
                                <?php foreach ($authorizedSubscribers as $sub): ?>
                                    <?php
                                    $mapped = $sub['so_id'] !== null;
                                    $linkState = (string) ($sub['link_state'] ?? '');
                                    $hasLink = $linkState !== '';
                                    $ontSerial = trim((string) ($sub['mapped_serial'] ?? ''));
                                    $serialToShow = $ontSerial !== '' ? $ontSerial : trim((string) ($sub['live_serial'] ?? ''));
                                    $oltLabel = '';
                                    $oltSub = '';
                                    if ($mapped && $sub['mapped_olt_id'] !== null) {
                                        $oltLabel = (string) ($sub['device_code'] !== '' ? $sub['device_code'] : $sub['olt_model']);
                                        $oltSub = (string) ($sub['olt_ip'] ?? '');
                                    }
                                    $livePon = $hasLink && (int) ($sub['live_pon_port'] ?? 0) > 0 ? (int) $sub['live_pon_port'] : null;
                                    $liveOnu = $hasLink && (int) ($sub['live_onu_index'] ?? 0) > 0 ? (int) $sub['live_onu_index'] : null;
                                    $hasLiveSlot = $hasLink && (int) $sub['live_olt_id'] > 0 && $livePon !== null && $liveOnu !== null;
                                    $statusBadge = $sub['status'] === 'active' ? 'bg-success' : 'bg-warning text-dark';
                                    ?>
                                    <tr data-account-id="<?= (int) $sub['id'] ?>" data-subscriber-status="<?= htmlspecialchars((string) $sub['status'], ENT_QUOTES) ?>">
                                        <td></td>
                                        <td class="text-muted-c"><?= htmlspecialchars($sub['account_id']) ?></td>
                                        <td class="fw-semibold">
                                            <?php if ($canViewSubscriber): ?>
                                                <a href="<?= BASE_URL ?>/pages/subscribers/view.php?id=<?= (int) $sub['id'] ?>"><?= htmlspecialchars($sub['full_name']) ?></a>
                                            <?php else: ?>
                                                <?= htmlspecialchars($sub['full_name']) ?>
                                            <?php endif; ?>
                                            <div class="text-muted-c small"><?= htmlspecialchars($sub['pppoe_username']) ?></div>
                                        </td>
                                        <td><span class="badge <?= $statusBadge ?>"><?= htmlspecialchars(ucfirst((string) $sub['status'])) ?></span></td>
                                        <td>
                                            <?php if ($oltLabel !== ''): ?>
                                                <?= htmlspecialchars($oltLabel) ?>
                                                <?php if ($oltSub !== ''): ?><div class="text-muted-c small"><?= htmlspecialchars($oltSub) ?></div><?php endif; ?>
                                            <?php else: ?>
                                                <span class="text-muted-c">—</span>
                                            <?php endif; ?>
                                        </td>
                                        <td title="<?= $livePon !== null ? 'Current PON / ONU index reported by the OLT poll' : ($mapped ? 'Mapped PON / ONU index' : '') ?>">
                                            <?php if ($livePon !== null && $liveOnu !== null): ?>
                                                <?= $livePon ?> / <?= $liveOnu ?>
                                                <?php if ($mapped && $sub['mapped_pon_port'] !== null && $sub['mapped_onu_index'] !== null && ((int) $sub['mapped_pon_port'] !== $livePon || (int) $sub['mapped_onu_index'] !== $liveOnu)): ?>
                                                    <div class="text-muted-c small">mapped <?= (int) $sub['mapped_pon_port'] ?> / <?= (int) $sub['mapped_onu_index'] ?></div>
                                                <?php endif; ?>
                                            <?php elseif ($mapped && $sub['mapped_pon_port'] !== null && $sub['mapped_onu_index'] !== null): ?>
                                                <?= (int) $sub['mapped_pon_port'] ?> / <?= (int) $sub['mapped_onu_index'] ?>
                                            <?php else: ?>
                                                <span class="text-muted-c">—</span>
                                            <?php endif; ?>
                                        </td>
                                    <td>
                                        <?= $serialToShow !== '' ? '<code>' . htmlspecialchars($serialToShow) . '</code>' : '<span class="text-muted-c">&mdash;</span>' ?>
                                    </td>
                                    <td>
                                        <?php if (!empty($sub['radius_online'])): ?>
                                            <span class="badge bg-success" title="Subscriber has an active RADIUS session (FreeRADIUS online)"><i class="bi bi-wifi me-1"></i>Online</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger" title="No active RADIUS session (FreeRADIUS offline)"><i class="bi bi-wifi-off me-1"></i>Offline</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                            <?php if (!$mapped): ?>
                                                <span class="badge bg-secondary-subtle text-secondary border" title="No ONU is mapped to this subscriber.">No ONT</span>
                                            <?php elseif (!$hasLink): ?>
                                                <span class="badge bg-secondary" title="No polled link status for this ONU yet. Poll the OLT to refresh.">Unknown</span>
                                            <?php else: ?>
                                                <span class="badge" style="background-color: <?= olt_state_color($linkState) ?>;" title="<?= htmlspecialchars(olt_state_label($linkState)) ?><?= ($sub['link_raw'] ?? '') !== '' ? ' · raw: ' . htmlspecialchars((string) $sub['link_raw']) : '' ?>"><?= htmlspecialchars(olt_state_label($linkState)) ?></span>
                                                <?php if (($sub['link_raw'] ?? '') !== ''): ?>
                                                    <span class="text-muted-c small">(<?= htmlspecialchars((string) $sub['link_raw']) ?>)</span>
                                                <?php endif; ?>
                                                <?php if ($linkState !== 'online' && ($sub['last_deregist_reason'] ?? '') !== ''): ?>
                                                    <div class="small mt-1"><?= olt_deregist_badge((string) $sub['last_deregist_reason']) ?></div>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                            <?php if ($hasLink && $sub['link_last_seen'] !== null): ?>
                                                <div class="text-muted-c small"><?= htmlspecialchars((string) $sub['link_last_seen']) ?></div>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= $hasLink && $sub['last_regist_at'] !== null ? htmlspecialchars((string) $sub['last_regist_at']) : '<span class="text-muted-c">—</span>' ?></td>
                                        <td><?= $hasLink && $sub['last_deregist_at'] !== null ? htmlspecialchars((string) $sub['last_deregist_at']) : '<span class="text-muted-c">—</span>' ?></td>
                                        <td><?= $hasLink && $sub['last_deregist_reason'] !== null && $sub['last_deregist_reason'] !== '' ? olt_deregist_badge((string) $sub['last_deregist_reason']) : '<span class="text-muted-c">—</span>' ?></td>
                                        <td><?= $hasLink && $sub['alive_time'] !== null ? htmlspecialchars((string) $sub['alive_time']) : '<span class="text-muted-c">—</span>' ?></td>
                                        <td>
                                            <?= $hasLink && $sub['onu_rx'] !== null && $sub['onu_rx'] !== '' ? '<code>' . htmlspecialchars((string) $sub['onu_rx']) . ' dBm</code>' : '<span class="text-muted-c">—</span>' ?>
                                        </td>
                                        <td>
                                            <?= $hasLink && $sub['olt_rx'] !== null && $sub['olt_rx'] !== '' ? '<code>' . htmlspecialchars((string) $sub['olt_rx']) . ' dBm</code>' : '<span class="text-muted-c">—</span>' ?>
                                        </td>
                                        <td>
                                            <div class="d-flex gap-1">
                                                <?php if ($canViewSubscriber): ?>
                                                    <a class="icon-btn btn-view" href="<?= BASE_URL ?>/pages/subscribers/view.php?id=<?= (int) $sub['id'] ?>" title="View subscriber profile">
                                                        <i class="bi bi-eye"></i>
                                                    </a>
                                                <?php endif; ?>
                                                <?php if ($hasLiveSlot): ?>
                                                    <a class="icon-btn btn-view-onu" href="../../pages/networks/onu-info.php?olt_id=<?= (int) $sub['live_olt_id'] ?>&pon_port=<?= (int) $sub['live_pon_port'] ?>&onu_index=<?= (int) $sub['live_onu_index'] ?><?= $serialToShow !== '' ? '&ont_serial=' . rawurlencode($serialToShow) : '' ?>" title="View ONU info on the OLT">
                                                        <i class="bi bi-hdd-stack"></i>
                                                    </a>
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
    window.NX_CAN_MANAGE = <?= $canManage ? 'true' : 'false' ?>;
    window.BASE_URL = <?= json_encode(BASE_URL) ?>;

    $(function () {
        function nxToast(icon, title) {
            Swal.fire({ icon: icon, title: title, toast: true, position: "top-end", timer: 3000, showConfirmButton: false, timerProgressBar: true });
        }

        var currentMonitorTab = "authorized";

        // Authorized: subscriber-centric table
        var authorizedDt = null;
        $("#authorizedTable").each(function () {
            var table = $(this);
            if ($.fn.DataTable && table.find("tbody tr.no-rows").length === 0) {
                authorizedDt = table.DataTable({
                    pageLength: 10,
                    lengthChange: false,
                    order: [[2, "asc"]],
                    columnDefs: [{ orderable: false, targets: [0, 15] }],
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
        });

        function pollOlt(id, btn) {
            if (btn) { btn.prop("disabled", true); }
            $.ajax({
                url: "../../ajax/networks/olt_poll.php",
                method: "POST",
                data: { csrf_token: window.NX_CSRF, id: id, simulate: 0 },
                dataType: "json"
            })
                .done(function (res) {
                    nxToast(res && res.success ? "success" : "error", (res && res.message) || "Poll finished.");
                    setTimeout(function () { location.reload(); }, 900);
                })
                .fail(function () {
                    nxToast("error", "Poll request failed.");
                    if (btn) { btn.prop("disabled", false); }
                });
        }

        $(".btn-poll-olt").on("click", function () {
            pollOlt($(this).data("id"), $(this));
        });

        $("#pollAllBtn").on("click", function () {
            var btn = $(this);
            btn.prop("disabled", true);
            $.ajax({
                url: "../../ajax/networks/olt_poll_all.php",
                method: "POST",
                data: { csrf_token: window.NX_CSRF },
                dataType: "json"
            })
                .done(function (res) {
                    nxToast(res && res.success ? "success" : "error", (res && res.message) || "Poll finished.");
                    setTimeout(function () { location.reload(); }, 900);
                })
                .fail(function () {
                    nxToast("error", "Poll all request failed.");
                    btn.prop("disabled", false);
                });
        });
    });
</script>
</body>
</html>