<?php

declare(strict_types=1);

require_once __DIR__ . '/../../../bootstrap.php';

require_once __DIR__ . '/../../../helpers/olt.php';
require_once __DIR__ . '/../../../helpers/subscribers.php';
require_once __DIR__ . '/../../../helpers/freeradius.php';
require_once __DIR__ . '/../../../helpers/monitoring.php';

auth_require_permission('networks.view');

if (!defined('NX_CRM_MONITORING')) {
    define('NX_CRM_MONITORING', true);
}

$canManage = auth_can('networks.manage');
$canViewSubscriber = auth_can('subscribers.view');

$view = monitoring_normalize_view(trim((string) ($_GET['view'] ?? 'all')));
$activeTab = trim((string) ($_GET['tab'] ?? 'authorized')) === 'unauthorized' ? 'unauthorized' : 'authorized';
$oltFilter = monitoring_normalize_olt_id($_GET['olt'] ?? null);
$ponFilter = monitoring_normalize_pon($_GET['pon'] ?? null);
if ($oltFilter === 0) {
    $ponFilter = 0;
}

// Authorized rows are subscriber-mapped ONUs. The serial is the fixed identity;
// PON/ONU is the fallback when a serial is not stored. The correlated subquery
// keeps one current polled row per serial, matching the existing Monitoring page.
$authorizedRows = db_fetch_all(
    'SELECT s.id, s.first_name, s.middle_name, s.last_name, s.suffix,
            s.status, s.pppoe_username, s.auth_type, s.mac_address,
            so.id AS so_id, so.olt_id AS mapped_olt_id, so.pon_port AS mapped_pon_port,
            so.onu_index AS mapped_onu_index, so.ont_serial AS mapped_serial, so.authorized_at,
            ol.olt_id AS live_olt_id, ol.pon_port AS live_pon_port, ol.onu_index AS live_onu_index,
            ol.ont_serial AS live_serial, ol.mac_address AS live_mac,
            ol.state AS link_state, ol.raw_state AS link_raw,
            ol.last_seen AS link_last_seen, ol.last_change AS link_last_change,
            ol.last_regist_at, ol.last_deregist_at, ol.last_deregist_reason,
            ol.alive_time, ol.onu_rx, ol.olt_rx,
            o.device_code, o.model AS olt_model, o.management_ip AS olt_ip
     FROM subscribers s
     INNER JOIN subscriber_onu so ON so.subscriber_id = s.id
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
     LEFT JOIN olt_devices o ON o.id = IFNULL(so.olt_id, ol.olt_id) AND o.deleted_at IS NULL
     WHERE s.deleted_at IS NULL
     ORDER BY s.last_name, s.first_name, s.id'
);

// Unauthorized rows are polled ONUs with no subscriber mapping. This mirrors
// the existing Unauthorized ONU page and stays read-only.
$unauthorizedRows = db_fetch_all(
    'SELECT ol.id, ol.olt_id, ol.pon_port, ol.onu_index, ol.ont_serial, ol.mac_address,
            ol.state AS link_state, ol.raw_state AS link_raw,
            ol.last_seen AS link_last_seen, ol.last_change AS link_last_change,
            ol.last_deregist_at, ol.last_deregist_reason, ol.onu_rx, ol.olt_rx,
            o.device_code, o.model AS olt_model, o.management_ip AS olt_ip
     FROM onu_link_status ol
     INNER JOIN olt_devices o ON o.id = ol.olt_id AND o.deleted_at IS NULL
     LEFT JOIN subscriber_onu so
            ON (ol.ont_serial IS NOT NULL AND so.ont_serial = ol.ont_serial)
            OR (ol.ont_serial IS NULL AND so.olt_id = ol.olt_id AND so.pon_port = ol.pon_port AND so.onu_index = ol.onu_index)
     WHERE so.id IS NULL
     ORDER BY o.device_code, ol.pon_port, ol.onu_index'
);

$oltOptions = db_fetch_all(
    'SELECT id, device_code, model, management_ip, pon_port_count, is_active
     FROM olt_devices
     WHERE deleted_at IS NULL
     ORDER BY device_code, model, id'
);

$oltOptionIds = array_map(static fn(array $olt): int => (int) $olt['id'], $oltOptions);
if ($oltFilter !== 0 && !in_array($oltFilter, $oltOptionIds, true)) {
    $oltFilter = 0;
    $ponFilter = 0;
}

$ponOptionsByOlt = monitoring_pon_options_by_olt($authorizedRows, $oltOptions);
$ponOptions = $oltFilter > 0 ? ($ponOptionsByOlt[$oltFilter] ?? []) : [];
if ($ponFilter !== 0 && !in_array($ponFilter, $ponOptions, true)) {
    $ponFilter = 0;
}

foreach ($authorizedRows as &$row) {
    $row['full_name'] = subscriber_full_name($row);
    $row['account_id'] = subscriber_account_id((int) $row['id']);
    $row['radius_username'] = freeradius_username($row);
    $row['link_state'] = strtolower(trim((string) ($row['link_state'] ?? '')));
    $row['olt_online'] = $row['link_state'] === 'online';
    $row['offline_cause'] = monitoring_offline_cause($row);
    $row['radius_active'] = false;
    $row['radius_started_at'] = '';
    $row['auth_result'] = monitoring_auth_result(null);
    $row['auth_date'] = '';
    $row['mismatch_label'] = '';
}
unset($row);

foreach ($unauthorizedRows as &$row) {
    $row['link_state'] = strtolower(trim((string) ($row['link_state'] ?? '')));
    $row['offline_cause'] = monitoring_offline_cause($row);
}
unset($row);

// Resolve RADIUS sessions and latest auth attempts in batches to avoid N+1
// queries. freeradius_username() keeps this ready for the future IPoE mode.
$radiusUsernames = [];
foreach ($authorizedRows as $row) {
    $username = trim((string) ($row['radius_username'] ?? ''));
    if ($username !== '') {
        $radiusUsernames[$username] = $username;
    }
}
$radiusUsernames = array_values($radiusUsernames);

$radiusActive = [];
$radiusAuth = [];
if ($radiusUsernames !== []) {
    $placeholders = [];
    $params = [];
    foreach ($radiusUsernames as $index => $username) {
        $key = ':ru' . $index;
        $placeholders[] = $key;
        $params[$key] = $username;
    }
    $inSql = implode(', ', $placeholders);

    $activeRows = db_fetch_all(
        'SELECT username, COUNT(*) AS active_sessions, MAX(acctstarttime) AS started_at
         FROM radacct
         WHERE acctstoptime IS NULL
           AND deleted_at IS NULL
           AND username IN (' . $inSql . ')
         GROUP BY username',
        $params
    );
    foreach ($activeRows as $activeRow) {
        $radiusActive[(string) $activeRow['username']] = [
            'active_sessions' => (int) ($activeRow['active_sessions'] ?? 0),
            'started_at' => (string) ($activeRow['started_at'] ?? ''),
        ];
    }

    $authRows = db_fetch_all(
        'SELECT username, reply, authdate
         FROM radpostauth
         WHERE deleted_at IS NULL
           AND username IN (' . $inSql . ')
         ORDER BY authdate DESC, id DESC',
        $params
    );
    foreach ($authRows as $authRow) {
        $username = (string) $authRow['username'];
        if (!isset($radiusAuth[$username])) {
            $radiusAuth[$username] = [
                'reply' => (string) ($authRow['reply'] ?? ''),
                'authdate' => (string) ($authRow['authdate'] ?? ''),
            ];
        }
    }
}

foreach ($authorizedRows as &$row) {
    $username = (string) ($row['radius_username'] ?? '');
    if (isset($radiusActive[$username])) {
        $row['radius_active'] = true;
        $row['radius_started_at'] = (string) ($radiusActive[$username]['started_at'] ?? '');
    }
    if (isset($radiusAuth[$username])) {
        $row['auth_result'] = monitoring_auth_result($radiusAuth[$username]['reply'] ?? null);
        $row['auth_date'] = (string) ($radiusAuth[$username]['authdate'] ?? '');
    }

    if ($row['olt_online'] && !$row['radius_active']) {
        $row['mismatch_label'] = 'OLT online / RADIUS offline';
    } elseif (!$row['olt_online'] && $row['radius_active']) {
        $row['mismatch_label'] = 'OLT offline / RADIUS online';
    } elseif ($row['olt_online'] && $row['auth_result']['label'] === 'Rejected') {
        $row['mismatch_label'] = 'OLT online / Auth rejected';
    }
}
unset($row);

$scopedAuthorizedRows = monitoring_filter_olt_pon($authorizedRows, $oltFilter, $ponFilter);
$authorizedTotalCount = count($authorizedRows);

$filterNow = new DateTimeImmutable('now');
$filterCounts = [];
foreach (monitoring_filter_views() as $filterView) {
    $filterCounts[$filterView] = count(monitoring_filter_rows($scopedAuthorizedRows, $filterView, $filterNow));
}

$filteredAuthorized = monitoring_filter_rows($scopedAuthorizedRows, $view, $filterNow);
$authorizedCount = count($scopedAuthorizedRows);
$unauthorizedCount = count($unauthorizedRows);
$oltOnlineCount = count(array_filter($scopedAuthorizedRows, static fn(array $row): bool => (bool) ($row['olt_online'] ?? false)));
$radiusOnlineCount = count(array_filter($scopedAuthorizedRows, static fn(array $row): bool => (bool) ($row['radius_active'] ?? false)));
$mismatchCount = count(array_filter($scopedAuthorizedRows, static fn(array $row): bool => (string) ($row['mismatch_label'] ?? '') !== ''));

$filterLabels = [
    'all' => 'All',
    'online' => 'Online',
    'long_offline' => 'Long Offline',
    'high_reading' => 'High Reading',
    'los_wired' => 'LOS / Wired Down',
];

$oltFilterLabel = '';
foreach ($oltOptions as $olt) {
    if ((int) $olt['id'] !== $oltFilter) {
        continue;
    }

    $oltFilterLabel = trim((string) ($olt['device_code'] ?? ''));
    if ($oltFilterLabel === '') {
        $oltFilterLabel = trim((string) ($olt['model'] ?? ''));
    }
    if ($oltFilterLabel === '') {
        $oltFilterLabel = 'OLT #' . (int) $olt['id'];
    }
    break;
}

$monitoringUrl = static function (array $overrides = []) use ($view, $activeTab, $oltFilter, $ponFilter): string {
    $params = array_merge([
        'view' => $view,
        'tab' => $activeTab,
        'olt' => $oltFilter > 0 ? $oltFilter : null,
        'pon' => $ponFilter > 0 ? $ponFilter : null,
    ], $overrides);

    $params = array_filter($params, static fn($value): bool => $value !== null && $value !== '' && $value !== 0);

    return '?' . http_build_query($params);
};

$pageTitle = 'Monitoring';
$activePage = 'crm-monitoring';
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
    <link href="../../../assets/css/dashboard.css" rel="stylesheet">
</head>
<body>

<?php include __DIR__ . '/../../../templates/partials/sidebar.php'; ?>

<main class="main">
    <?php include __DIR__ . '/../../../templates/partials/topbar.php'; ?>

    <div class="page-content">
        <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap gap-2">
            <span class="text-muted-c small">OLT-side ONU readings cross-checked with RADIUS sessions and authentication attempts.</span>
            <span class="d-flex align-items-center gap-2">
                <a class="btn btn-outline-secondary btn-sm" href="<?= htmlspecialchars($monitoringUrl(), ENT_QUOTES) ?>">
                    <i class="bi bi-arrow-clockwise me-1"></i> Refresh
                </a>
                <?php if ($canManage): ?>
                    <button class="btn btn-primary btn-sm" id="pollAllBtn">
                        <i class="bi bi-arrow-repeat me-1"></i> Poll All OLTs
                    </button>
                <?php endif; ?>
            </span>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-md-6 col-xl-3">
                <div class="stat-tile">
                    <div class="stat-icon" style="background-color: #2563eb;"><i class="bi bi-person-check-fill"></i></div>
                    <div class="stat-body">
                        <div class="stat-value"><?= $authorizedCount ?></div>
                        <div class="stat-label">Authorized ONUs</div>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-xl-3">
                <div class="stat-tile">
                    <div class="stat-icon" style="background-color: #16a34a;"><i class="bi bi-wifi"></i></div>
                    <div class="stat-body">
                        <div class="stat-value"><?= $oltOnlineCount ?></div>
                        <div class="stat-label">OLT Online</div>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-xl-3">
                <div class="stat-tile">
                    <div class="stat-icon" style="background-color: #dc2626;"><i class="bi bi-wifi-off"></i></div>
                    <div class="stat-body">
                        <div class="stat-value"><?= $authorizedCount - $oltOnlineCount ?></div>
                        <div class="stat-label">OLT Not Online</div>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-xl-3">
                <div class="stat-tile">
                    <div class="stat-icon" style="background-color: #0891b2;"><i class="bi bi-shield-check"></i></div>
                    <div class="stat-body">
                        <div class="stat-value"><?= $radiusOnlineCount ?></div>
                        <div class="stat-label">RADIUS Online</div>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-xl-3">
                <div class="stat-tile">
                    <div class="stat-icon" style="background-color: #d97706;"><i class="bi bi-shield-exclamation"></i></div>
                    <div class="stat-body">
                        <div class="stat-value"><?= $authorizedCount - $radiusOnlineCount ?></div>
                        <div class="stat-label">RADIUS Offline</div>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-xl-3">
                <div class="stat-tile">
                    <div class="stat-icon" style="background-color: #7c3aed;"><i class="bi bi-arrow-left-right"></i></div>
                    <div class="stat-body">
                        <div class="stat-value"><?= $mismatchCount ?></div>
                        <div class="stat-label">OLT / RADIUS Mismatch</div>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-xl-3">
                <div class="stat-tile">
                    <div class="stat-icon" style="background-color: #f97316;"><i class="bi bi-graph-up-arrow"></i></div>
                    <div class="stat-body">
                        <div class="stat-value"><?= $filterCounts['high_reading'] ?></div>
                        <div class="stat-label">High Readings</div>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-xl-3">
                <div class="stat-tile">
                    <div class="stat-icon" style="background-color: #6b7280;"><i class="bi bi-shield-slash"></i></div>
                    <div class="stat-body">
                        <div class="stat-value"><?= $unauthorizedCount ?></div>
                        <div class="stat-label">Unauthorized ONUs</div>
                    </div>
                </div>
            </div>
        </div>

        <ul class="nav nav-tabs mb-3" id="monitorTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link<?= $activeTab === 'authorized' ? ' active' : '' ?>" id="tabAuthorizedBtn" type="button" role="tab" data-bs-toggle="tab" data-bs-target="#paneAuthorized" aria-controls="paneAuthorized" aria-selected="<?= $activeTab === 'authorized' ? 'true' : 'false' ?>">
                    <i class="bi bi-person-check me-1"></i> Authorized
                    <span class="badge text-bg-success ms-1"><?= $authorizedCount ?></span>
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link<?= $activeTab === 'unauthorized' ? ' active' : '' ?>" id="tabUnauthorizedBtn" type="button" role="tab" data-bs-toggle="tab" data-bs-target="#paneUnauthorized" aria-controls="paneUnauthorized" aria-selected="<?= $activeTab === 'unauthorized' ? 'true' : 'false' ?>">
                    <i class="bi bi-shield-slash me-1"></i> Unauthorized
                    <span class="badge text-bg-danger ms-1"><?= $unauthorizedCount ?></span>
                </button>
            </li>
        </ul>

        <div class="tab-content" id="monitorTabsContent">
            <div class="tab-pane fade<?= $activeTab === 'authorized' ? ' show active' : '' ?>" id="paneAuthorized" role="tabpanel" aria-labelledby="tabAuthorizedBtn" tabindex="0">
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2">
                    <span class="text-muted-c small">All subscriber-mapped ONUs, regardless of online/offline state.</span>
                    <span class="d-flex align-items-center gap-1 flex-wrap">
                        <?php foreach ($filterLabels as $filterKey => $filterLabel): ?>
                            <a class="btn btn-sm <?= $view === $filterKey ? 'btn-primary' : 'btn-outline-secondary' ?>"
                               href="<?= htmlspecialchars($monitoringUrl(['view' => $filterKey]), ENT_QUOTES) ?>">
                                <?= htmlspecialchars($filterLabel) ?>
                                <span class="badge <?= $view === $filterKey ? 'text-bg-light' : 'text-bg-secondary' ?> ms-1"><?= (int) ($filterCounts[$filterKey] ?? 0) ?></span>
                            </a>
                        <?php endforeach; ?>
                    </span>
                </div>

                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
                    <form class="d-flex align-items-center gap-2 flex-wrap" method="get">
                        <input type="hidden" name="tab" value="authorized">
                        <input type="hidden" name="view" value="<?= htmlspecialchars($view, ENT_QUOTES) ?>">
                        <label class="small text-muted-c mb-0" for="oltFilter">OLT</label>
                        <select class="form-select form-select-sm" id="oltFilter" name="olt" style="width: auto; min-width: 170px;">
                            <option value="">All OLTs</option>
                            <?php foreach ($oltOptions as $olt): ?>
                                <?php
                                $oltOptionLabel = trim((string) ($olt['device_code'] ?? ''));
                                if ($oltOptionLabel === '') {
                                    $oltOptionLabel = trim((string) ($olt['model'] ?? ''));
                                }
                                if ($oltOptionLabel === '') {
                                    $oltOptionLabel = 'OLT #' . (int) $olt['id'];
                                }
                                if ((int) ($olt['is_active'] ?? 1) === 0) {
                                    $oltOptionLabel .= ' (inactive)';
                                }
                                ?>
                                <option value="<?= (int) $olt['id'] ?>"<?= $oltFilter === (int) $olt['id'] ? ' selected' : '' ?>><?= htmlspecialchars($oltOptionLabel) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <label class="small text-muted-c mb-0" for="ponFilter">PON</label>
                        <select class="form-select form-select-sm" id="ponFilter" name="pon" style="width: auto; min-width: 120px;"<?= $oltFilter === 0 ? ' disabled' : '' ?>>
                            <option value="">All PONs</option>
                            <?php foreach ($ponOptions as $pon): ?>
                                <option value="<?= (int) $pon ?>"<?= $ponFilter === (int) $pon ? ' selected' : '' ?>>PON <?= (int) $pon ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button class="btn btn-sm btn-primary" type="submit">
                            <i class="bi bi-funnel me-1"></i> Apply
                        </button>
                        <?php if ($oltFilter > 0): ?>
                            <a class="btn btn-sm btn-outline-secondary" href="<?= htmlspecialchars($monitoringUrl(['view' => 'all', 'olt' => null, 'pon' => null]), ENT_QUOTES) ?>">Reset</a>
                        <?php endif; ?>
                    </form>
                    <?php if ($oltFilter > 0): ?>
                        <span class="badge text-bg-info">
                            <?= htmlspecialchars($oltFilterLabel) ?><?= $ponFilter > 0 ? ' · PON ' . (int) $ponFilter : '' ?>
                            · <?= (int) $authorizedCount ?> of <?= (int) $authorizedTotalCount ?>
                        </span>
                    <?php endif; ?>
                </div>

                <?php include __DIR__ . '/authorized.php'; ?>
            </div>

            <div class="tab-pane fade<?= $activeTab === 'unauthorized' ? ' show active' : '' ?>" id="paneUnauthorized" role="tabpanel" aria-labelledby="tabUnauthorizedBtn" tabindex="0">
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2">
                    <span class="text-muted-c small">ONUs detected on the OLT that are not mapped to a subscriber yet.</span>
                    <a class="btn btn-outline-secondary btn-sm" href="<?= BASE_URL ?>/pages/networks/unauthorized-onu.php">
                        <i class="bi bi-box-arrow-up-right me-1"></i> Open Unauthorized ONU
                    </a>
                </div>

                <?php include __DIR__ . '/unauthorized.php'; ?>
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
<script src="../../../assets/js/dashboard.js"></script>
<script>
    window.NX_CSRF = <?= json_encode(csrf_token()) ?>;
    window.BASE_URL = <?= json_encode(BASE_URL) ?>;
    window.NX_PON_OPTIONS = <?= json_encode($ponOptionsByOlt, JSON_FORCE_OBJECT) ?>;

    $(function () {
        function monitoringToast(icon, title) {
            Swal.fire({ icon: icon, title: title, toast: true, position: "top-end", timer: 3000, showConfirmButton: false, timerProgressBar: true });
        }

        var oltSelect = document.getElementById("oltFilter");
        var ponSelect = document.getElementById("ponFilter");
        if (oltSelect && ponSelect) {
            var ponOptions = window.NX_PON_OPTIONS || {};

            oltSelect.addEventListener("change", function () {
                var current = ponSelect.value;
                ponSelect.innerHTML = "";

                var allOption = document.createElement("option");
                allOption.value = "";
                allOption.textContent = "All PONs";
                ponSelect.appendChild(allOption);

                if (!oltSelect.value) {
                    ponSelect.disabled = true;
                    return;
                }

                ponSelect.disabled = false;
                (ponOptions[oltSelect.value] || []).forEach(function (value) {
                    var option = document.createElement("option");
                    option.value = String(value);
                    option.textContent = "PON " + value;
                    if (String(value) === current) {
                        option.selected = true;
                    }
                    ponSelect.appendChild(option);
                });
            });
        }

        function initMonitoringTable(selector, orderColumn) {
            var table = $(selector);
            if (!$.fn.DataTable || table.find("tbody tr.no-rows").length > 0) {
                return;
            }

            table.DataTable({
                pageLength: 10,
                lengthChange: false,
                order: [[orderColumn, "asc"]],
                columnDefs: [{ orderable: false, targets: [0, table.find("thead th").length - 1] }],
                language: {
                    info: "Showing _START_ to _END_ of _TOTAL_ rows",
                    infoEmpty: "Showing 0 to 0 of 0 rows",
                    infoFiltered: "(filtered from _MAX_ total rows)"
                },
                drawCallback: function () {
                    var api = this.api();
                    api.column(0, { order: "applied" }).nodes().each(function (cell, i) {
                        cell.innerHTML = api.page.info().start + i + 1;
                    });
                }
            });
        }

        initMonitoringTable("#authorizedTable", 2);
        initMonitoringTable("#unauthorizedTable", 1);

        $("#pollAllBtn").on("click", function () {
            var btn = $(this);
            btn.prop("disabled", true);
            $.ajax({
                url: window.BASE_URL + "/ajax/networks/olt_poll_all.php",
                method: "POST",
                data: { csrf_token: window.NX_CSRF },
                dataType: "json"
            })
                .done(function (res) {
                    monitoringToast(res && res.success ? "success" : "error", (res && res.message) || "Poll finished.");
                    setTimeout(function () { location.reload(); }, 900);
                })
                .fail(function () {
                    monitoringToast("error", "Poll all request failed.");
                    btn.prop("disabled", false);
                });
        });
    });
</script>
</body>
</html>
