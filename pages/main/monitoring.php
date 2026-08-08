<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/auth.php';
require_once __DIR__ . '/../../helpers/csrf.php';
require_once __DIR__ . '/../../helpers/olt.php';
require_once __DIR__ . '/../../helpers/subscribers.php';

auth_require_permission('networks.view');

$canManage = auth_can('networks.manage');
$canTag = auth_can('subscribers.manage');
$canViewSubscriber = auth_can('subscribers.view');

$olts = db_fetch_all(
    'SELECT * FROM olt_devices
     WHERE deleted_at IS NULL
     ORDER BY id'
);

$oltsWithOnus = [];
$oltTotals = ['online' => 0, 'alerts' => 0, 'unregistered' => 0, 'total' => 0];
foreach ($olts as $olt) {
    $oltId = (int) $olt['id'];
    $onus = db_fetch_all(
        'SELECT ol.*,
                so.id AS so_id, so.subscriber_id, so.ont_serial AS mapped_serial,
                s.first_name, s.middle_name, s.last_name, s.suffix, s.status AS subscriber_status
         FROM onu_link_status ol
         LEFT JOIN subscriber_onu so ON
                (ol.ont_serial IS NOT NULL AND so.ont_serial = ol.ont_serial)
                OR (ol.ont_serial IS NULL
                    AND so.olt_id = ol.olt_id AND so.pon_port = ol.pon_port AND so.onu_index = ol.onu_index)
         LEFT JOIN subscribers s ON s.id = so.subscriber_id AND s.deleted_at IS NULL
         WHERE ol.olt_id = :olt
         ORDER BY ol.pon_port, ol.onu_index',
        ['olt' => $oltId]
    );
    $summary = ['online' => 0, 'alerts' => 0, 'unregistered' => 0];
    foreach ($onus as &$onu) {
        $state = (string) $onu['state'];
        if ($state === 'online') {
            $summary['online']++;
            $oltTotals['online']++;
        } else {
            $summary['alerts']++;
            $oltTotals['alerts']++;
        }
        if ($onu['subscriber_id'] === null) {
            $summary['unregistered']++;
            $oltTotals['unregistered']++;
        }
        $onu['subscriber_name'] = $onu['subscriber_id'] !== null ? subscriber_full_name($onu) : '';
        $oltTotals['total']++;
    }
    unset($onu);
    $summary['total'] = count($onus);
    $oltsWithOnus[] = ['olt' => $olt, 'onus' => $onus, 'summary' => $summary];
}

$oltTotals['authorized'] = $oltTotals['total'] - $oltTotals['unregistered'];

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
                        <div class="stat-label">Online</div>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-xl-3">
                <div class="stat-tile">
                    <div class="stat-icon" style="background-color: #d97706;"><i class="bi bi-exclamation-triangle-fill"></i></div>
                    <div class="stat-body">
                        <div class="stat-value"><?= $oltTotals['alerts'] ?></div>
                        <div class="stat-label">Alerts (offline / LOS)</div>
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
                    <span class="badge text-bg-success ms-1"><?= (int) $oltTotals['authorized'] ?></span>
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="tabUnauthorizedBtn" type="button" role="tab" data-tab="unauthorized">
                    <i class="bi bi-person-x me-1"></i> Unauthorized
                    <span class="badge bg-unregistered ms-1"><?= (int) $oltTotals['unregistered'] ?></span>
                </button>
            </li>
        </ul>

        <?php if (count($oltsWithOnus) === 0): ?>
            <div class="card">
                <div class="card-body text-center text-muted-c py-5">
                    <i class="bi bi-hdd-stack" style="font-size: 2rem;"></i>
                    <p class="mt-2 mb-0">No OLT devices registered. Add one under OLT Management.</p>
                </div>
            </div>
        <?php endif; ?>

        <?php foreach ($oltsWithOnus as $entry): ?>
            <?php $olt = $entry['olt']; $onus = $entry['onus']; $summary = $entry['summary']; ?>
            <div class="card mb-4 olt-card" id="oltCard-<?= (int) $olt['id'] ?>">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <span>
                        <i class="bi bi-hdd-stack-fill me-1"></i>
                        <?= htmlspecialchars((string) ($olt['device_code'] !== '' ? $olt['device_code'] : $olt['model'])) ?>
                        <span class="badge ms-1 text-bg-secondary"><?= htmlspecialchars($olt['device_type']) ?></span>
                        <span class="text-muted-c small ms-2"><?= htmlspecialchars($olt['model']) ?> · <code><?= htmlspecialchars($olt['management_ip']) ?></code></span>
                    </span>
                    <span class="d-flex align-items-center gap-2">
                        <span class="text-muted-c small">
                            <span class="badge bg-success"><?= $summary['online'] ?> online</span>
                            <span class="badge bg-warning text-dark"><?= $summary['alerts'] ?> alerts</span>
                            <span class="badge bg-unregistered"><?= $summary['unregistered'] ?> unregistered</span>
                        </span>
                        <?php if ($canManage): ?>
                            <button class="btn btn-sm btn-outline-primary btn-poll-olt" data-id="<?= (int) $olt['id'] ?>" title="Poll this OLT now">
                                <i class="bi bi-arrow-repeat"></i> Poll
                            </button>
                        <?php endif; ?>
                    </span>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 w-100 olt-onu-table" id="onuTable-<?= (int) $olt['id'] ?>"
                               data-olt-id="<?= (int) $olt['id'] ?>">
                            <thead>
                                <tr>
                                    <th style="width: 50px;">#</th>
                                    <th>PON</th>
                                    <th>ONU</th>
                                    <th>Serial</th>
                                    <th>Subscriber</th>
                                    <th>State</th>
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
                                <?php if (count($onus) === 0): ?>
                                    <tr class="no-rows"><td colspan="13" class="text-center text-muted-c py-3">No ONUs discovered yet. Poll this OLT to pull connected ONUs.</td></tr>
                                <?php endif; ?>
                                <?php foreach ($onus as $onu): ?>
                                    <tr class="onu-row"
                                        data-olt-id="<?= (int) $olt['id'] ?>"
                                        data-pon-port="<?= (int) $onu['pon_port'] ?>"
                                        data-onu-index="<?= (int) $onu['onu_index'] ?>"
                                        data-ont-serial="<?= htmlspecialchars((string) ($onu['ont_serial'] ?? ''), ENT_QUOTES) ?>"
                                        data-state="<?= htmlspecialchars((string) $onu['state'], ENT_QUOTES) ?>"
                                        data-mapped="<?= $onu['subscriber_id'] !== null ? '1' : '0' ?>">
                                        <td></td>
                                        <td><?= (int) $onu['pon_port'] ?></td>
                                        <td><?= (int) $onu['onu_index'] ?></td>
                                        <td><code><?= htmlspecialchars((string) ($onu['ont_serial'] ?? '—')) ?></code></td>
                                        <td>
                                            <?php if ($onu['subscriber_id'] !== null): ?>
                                                <?php if ($canViewSubscriber): ?>
                                                    <a href="<?= BASE_URL ?>/pages/subscribers/view.php?id=<?= (int) $onu['subscriber_id'] ?>"><?= htmlspecialchars((string) $onu['subscriber_name']) ?></a>
                                                <?php else: ?>
                                                    <?= htmlspecialchars((string) $onu['subscriber_name']) ?>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                <span class="badge bg-unregistered">Unregistered</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="badge" style="background-color: <?= olt_state_color((string) $onu['state']) ?>;"><?= htmlspecialchars(olt_state_label((string) $onu['state'])) ?></span>
                                            <?php if ($onu['raw_state'] !== null && $onu['raw_state'] !== ''): ?>
                                                <span class="text-muted-c small">(<?= htmlspecialchars($onu['raw_state']) ?>)</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= $onu['last_regist_at'] !== null ? htmlspecialchars($onu['last_regist_at']) : '<span class="text-muted-c">—</span>' ?></td>
                                        <td><?= $onu['last_deregist_at'] !== null ? htmlspecialchars($onu['last_deregist_at']) : '<span class="text-muted-c">—</span>' ?></td>
                                        <td><?= $onu['last_deregist_reason'] !== null && $onu['last_deregist_reason'] !== '' ? htmlspecialchars($onu['last_deregist_reason']) : '<span class="text-muted-c">—</span>' ?></td>
                                        <td><?= $onu['alive_time'] !== null ? htmlspecialchars($onu['alive_time']) : '<span class="text-muted-c">—</span>' ?></td>
                                        <td>
                                            <?= $onu['onu_rx'] !== null && $onu['onu_rx'] !== '' ? '<code>' . htmlspecialchars($onu['onu_rx']) . ' dBm</code>' : '<span class="text-muted-c">—</span>' ?>
                                        </td>
                                        <td>
                                            <?= $onu['olt_rx'] !== null && $onu['olt_rx'] !== '' ? '<code>' . htmlspecialchars($onu['olt_rx']) . ' dBm</code>' : '<span class="text-muted-c">—</span>' ?>
                                        </td>
                                        <?php if ($onu['subscriber_id'] !== null): ?>
                                            <td>
                                                <a class="btn btn-sm btn-outline-secondary btn-view-onu"
                                                   href="../../pages/networks/onu-info.php?olt_id=<?= (int) $olt['id'] ?>&pon_port=<?= (int) $onu['pon_port'] ?>&onu_index=<?= (int) $onu['onu_index'] ?><?= ($onu['ont_serial'] ?? '') !== '' ? '&ont_serial=' . rawurlencode((string) $onu['ont_serial']) : '' ?>">
                                                    <i class="bi bi-eye"></i> View
                                                </a>
                                            </td>
                                        <?php else: ?>
                                            <td>
                                                <?php if ($canTag): ?>
                                                    <a class="btn btn-sm btn-outline-primary btn-map-onu"
                                                       href="../../pages/networks/onu-info.php?olt_id=<?= (int) $olt['id'] ?>&pon_port=<?= (int) $onu['pon_port'] ?>&onu_index=<?= (int) $onu['onu_index'] ?><?= ($onu['ont_serial'] ?? '') !== '' ? '&ont_serial=' . rawurlencode((string) $onu['ont_serial']) : '' ?>"
                                                       title="Open ONU details to map a subscriber">
                                                        <i class="bi bi-person-plus"></i> Map
                                                    </a>
                                                <?php else: ?>
                                                    <span class="text-muted-c small">Unregistered</span>
                                                <?php endif; ?>
                                            </td>
                                        <?php endif; ?>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>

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
        $.fn.dataTable.ext.search.push(function (settings, data, dataIndex) {
            if (currentMonitorTab === "all") { return true; }
            var $tr = $(settings.aoData[dataIndex].nTr);
            var mapped = $tr.attr("data-mapped");
            if (currentMonitorTab === "authorized") {
                return mapped === "1";
            }
            if (currentMonitorTab === "unauthorized") {
                return mapped === "0";
            }
            return true;
        });

        $(".olt-onu-table").each(function () {
            var table = $(this);
            if ($.fn.DataTable && table.find("tbody tr.no-rows").length === 0) {
                var dt = table.DataTable({
                    pageLength: 10,
                    lengthChange: false,
                    order: [[1, "asc"], [2, "asc"]],
                    columnDefs: [{ orderable: false, targets: [0, 6, 8, 9, 10, 12] }],
                    language: {
                        info: "Showing _START_ to _END_ of _TOTAL_ ONUs",
                        infoEmpty: "Showing 0 to 0 of 0 ONUs",
                        infoFiltered: "(filtered from _MAX_ total ONUs)"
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

        function applyMonitorTab(tab) {
            currentMonitorTab = tab;
            $("#monitorTabs .nav-link").removeClass("active").filter("[data-tab='" + tab + "']").addClass("active");
            $(".olt-onu-table").each(function () {
                var table = $(this);
                if ($.fn.DataTable && table.find("tbody tr.no-rows").length === 0) {
                    try { table.DataTable().draw(); } catch (e) { /* not initialised */ }
                }
            });
        }

        $("#monitorTabs .nav-link").on("click", function () {
            applyMonitorTab($(this).data("tab"));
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

        $(".onu-row").on("click", function (e) {
            if ($(e.target).closest("button, a").length > 0) { return; }
            var oltId = $(this).data("olt-id");
            var ponPort = $(this).data("pon-port");
            var onuIndex = $(this).data("onu-index");
            var ontSerial = $(this).data("ont-serial") || "";
            if (oltId && ponPort && onuIndex) {
                var serialQ = ontSerial ? "&ont_serial=" + encodeURIComponent(ontSerial) : "";
                window.location.href = "../../pages/networks/onu-info.php?olt_id=" + oltId + "&pon_port=" + ponPort + "&onu_index=" + onuIndex + serialQ;
            }
        });
    });
</script>
</body>
</html>
