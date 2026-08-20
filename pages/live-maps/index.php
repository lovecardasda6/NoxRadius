<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/auth.php';
require_once __DIR__ . '/../../helpers/subscribers.php';
require_once __DIR__ . '/../../helpers/olt.php';
require_once __DIR__ . '/../../helpers/company.php';

auth_require_permission('subscribers.view');

$points = db_fetch_all(
    'SELECT s.id, s.node_id, s.first_name, s.middle_name, s.last_name, s.suffix, s.status,
            s.latitude, s.longitude, s.pppoe_username,
            p.name AS plan_name, b.name AS branch_name,
            EXISTS(SELECT 1 FROM radacct r WHERE r.username = s.pppoe_username AND r.acctstoptime IS NULL) AS is_online,
            ol.state AS link_state
     FROM subscribers s
     LEFT JOIN internet_plans p ON p.id = s.plan_id
     LEFT JOIN branches b ON b.id = s.branch_id AND b.deleted_at IS NULL
     LEFT JOIN subscriber_onu so ON so.subscriber_id = s.id
     LEFT JOIN onu_link_status ol ON ol.olt_id = so.olt_id AND ol.pon_port = so.pon_port AND ol.onu_index = so.onu_index
     WHERE s.latitude IS NOT NULL AND s.longitude IS NOT NULL AND s.deleted_at IS NULL
     ORDER BY s.first_name, s.last_name'
);

$subColor = function (string $status, bool $online, ?string $linkState): string {
    if ($status === 'active') {
        if ($linkState === 'offline_po') {
            return '#6b7280';
        }
        if ($linkState === 'offline_los') {
            return '#dc2626';
        }
        return $online ? '#16a34a' : '#f97316';
    }
    if ($status === 'suspended') {
        return $online ? '#ec4899' : '#dc2626';
    }
    return '#6b7280';
};

$naps = db_fetch_all(
    'SELECT n.id, n.name, n.type, n.latitude, n.longitude, n.is_active, n.line_color, n.coverage_m,
            p.name AS parent_name, p.latitude AS parent_latitude, p.longitude AS parent_longitude
     FROM nodes n
     LEFT JOIN nodes p ON p.id = n.parent_id
     WHERE n.latitude IS NOT NULL AND n.longitude IS NOT NULL AND n.deleted_at IS NULL
     ORDER BY n.name'
);

$total = count($points);
$onlineCount = 0;
$offlinePoCount = 0;
$offlineLosCount = 0;
foreach ($points as $i => $point) {
    $online = ((int) $point['is_online']) === 1;
    $linkState = ($point['link_state'] ?? '') === '' ? null : (string) $point['link_state'];
    $points[$i]['online'] = $online;
    $points[$i]['color'] = $subColor((string) $point['status'], $online, $linkState);
    $points[$i]['name'] = subscriber_full_name($point);
    if ($online) {
        $onlineCount++;
    }
    if ($linkState !== null && $linkState !== 'online') {
        $points[$i]['offline_cause'] = olt_state_short($linkState);
        if ($linkState === 'offline_po') {
            $offlinePoCount++;
        } elseif ($linkState === 'offline_los') {
            $offlineLosCount++;
        }
    }
}

$focusLat = isset($_GET['focus_lat']) ? (float) $_GET['focus_lat'] : null;
$focusLng = isset($_GET['focus_lng']) ? (float) $_GET['focus_lng'] : null;
$focusName = isset($_GET['focus_name']) ? trim((string) $_GET['focus_name']) : '';
$hasFocus = $focusLat !== null && $focusLng !== null && is_finite($focusLat) && is_finite($focusLng)
    && $focusLat >= -90 && $focusLat <= 90 && $focusLng >= -180 && $focusLng <= 180;
if (!$hasFocus) {
    $focusLat = null;
    $focusLng = null;
    $focusName = '';
}

$pageTitle = 'Subscribers Live Maps';
$activePage = 'live-maps';
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Subscribers Live Maps - <?= htmlspecialchars(company_name()) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" rel="stylesheet">
    <link href="../../assets/css/dashboard.css" rel="stylesheet">
    <style>
        #subscribersMap {
            height: calc(100vh - 260px);
            min-height: 480px;
            width: 100%;
            z-index: 1;
        }
        .leaflet-popup-content {
            font-family: 'Inter', sans-serif;
            font-size: 0.85rem;
        }
        .leaflet-popup-content .nap-name {
            font-weight: 700;
            margin-bottom: 0.25rem;
        }
        .nap-marker {
            border: 2px solid #fff;
            border-radius: 50%;
            box-shadow: 0 1px 5px rgba(0, 0, 0, 0.45);
        }
        .nap-square {
            background-color: #2563eb;
            border: 2px solid #fff;
            border-radius: 2px;
            box-shadow: 0 1px 5px rgba(0, 0, 0, 0.45);
        }
        .map-legend {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem 1rem;
            align-items: center;
            font-size: 0.8rem;
        }
        .legend-chip {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
        }
        .legend-dot {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            border: 2px solid #fff;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.35);
            display: inline-block;
        }
        .nx-map-pin { background: none; border: none; }
    </style>
</head>
<body>

<?php include __DIR__ . '/../../templates/partials/sidebar.php'; ?>

<main class="main">
    <?php include __DIR__ . '/../../templates/partials/topbar.php'; ?>

    <div class="page-content">
        <div class="row g-3 mb-3">
            <div class="col-6 col-md-2">
                <div class="stat-tile">
                    <div class="stat-icon" style="background-color: #2563eb;"><i class="bi bi-person-badge-fill"></i></div>
                    <div class="stat-body">
                        <div class="stat-value"><?= $total ?></div>
                        <div class="stat-label">Pinned Subscribers</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-2">
                <div class="stat-tile">
                    <div class="stat-icon" style="background-color: #16a34a;"><i class="bi bi-check-circle-fill"></i></div>
                    <div class="stat-body">
                        <div class="stat-value"><?= $onlineCount ?></div>
                        <div class="stat-label">Online</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-2">
                <div class="stat-tile">
                    <div class="stat-icon" style="background-color: #6b7280;"><i class="bi bi-power"></i></div>
                    <div class="stat-body">
                        <div class="stat-value"><?= $offlinePoCount ?></div>
                        <div class="stat-label">Offline · Power</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-2">
                <div class="stat-tile" style="cursor:pointer;" data-filter="los" title="Click to show only LOS subscribers">
                    <div class="stat-icon" style="background-color: #dc2626;"><i class="bi bi-activity"></i></div>
                    <div class="stat-body">
                        <div class="stat-value"><?= $offlineLosCount ?></div>
                        <div class="stat-label">Offline · LOS</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-2">
                <div class="stat-tile">
                    <div class="stat-icon" style="background-color: #f97316;"><i class="bi bi-clock"></i></div>
                    <div class="stat-body">
                        <div class="stat-value"><?= $total - $onlineCount - $offlinePoCount - $offlineLosCount ?></div>
                        <div class="stat-label">Offline</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-2">
                <div class="stat-tile">
                    <div class="stat-icon" style="background-color: #6b7280;"><i class="bi bi-geo-alt-fill"></i></div>
                    <div class="stat-body">
                        <div class="stat-value"><?= count($naps) ?></div>
                        <div class="stat-label">NAP Locations</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2">
                <span>Subscriber Locations</span>
                <div class="map-legend">
                    <span class="legend-chip"><span class="legend-dot" style="background-color:#16a34a;"></span> Active / Online</span>
                    <span class="legend-chip"><span class="legend-dot" style="background-color:#6b7280;"></span> Offline · Power</span>
                    <span class="legend-chip"><span class="legend-dot" style="background-color:#dc2626;"></span> Offline · LOS</span>
                    <span class="legend-chip"><span class="legend-dot" style="background-color:#f97316;"></span> Active / Offline</span>
                    <span class="legend-chip"><span class="legend-dot" style="background-color:#ec4899;"></span> Suspended / Online</span>
                    <span class="legend-chip"><span class="legend-dot" style="background-color:#dc2626;"></span> Suspended / Offline</span>
                    <span class="legend-chip"><span class="legend-dot" style="background-color:#6b7280;"></span> Other</span>
                    <span class="legend-chip"><span class="legend-dot" style="background-color:#2563eb;border-radius:2px;"></span> NAP Location</span>
                </div>
            </div>
            <div class="card-body p-4">
                <div id="subscribersMap"></div>
            </div>
        </div>
    </div>
</main>

<div id="nxToast"></div>

<script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="../../assets/js/dashboard.js"></script>
<script>
    window.NX_SUB_MAP_POINTS = <?= json_encode($points, JSON_UNESCAPED_UNICODE) ?>;
    window.NX_SUB_MAP_NAPS = <?= json_encode($naps, JSON_UNESCAPED_UNICODE) ?>;
    window.NX_FOCUS = <?= json_encode(['lat' => $focusLat, 'lng' => $focusLng, 'name' => $focusName]) ?>;
    window.NX_SUB_PROFILE_BASE = <?= json_encode(BASE_URL . '/pages/subscribers/view.php?id=') ?>;
</script>
<script src="../../assets/js/subscribers-map.js"></script>
</body>
</html>