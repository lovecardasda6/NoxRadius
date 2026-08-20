<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/auth.php';
require_once __DIR__ . '/../../helpers/csrf.php';
require_once __DIR__ . '/../../helpers/company.php';

auth_require_permission('networks.view');

$naps = db_fetch_all(
    'SELECT n.id, n.name, n.type, n.latitude, n.longitude, n.coverage_m, n.line_color, n.is_active, n.note,
            p.name AS parent_name, p.latitude AS parent_latitude, p.longitude AS parent_longitude
     FROM nodes n
     LEFT JOIN nodes p ON p.id = n.parent_id
     WHERE n.latitude IS NOT NULL AND n.longitude IS NOT NULL
       AND n.deleted_at IS NULL
     ORDER BY n.name'
);

$total = count($naps);
$activeCount = 0;
foreach ($naps as $nap) {
    if ((int) $nap['is_active'] === 1) {
        $activeCount++;
    }
}

$pageTitle = 'Live Map';
$activePage = 'live-map';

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
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Live Map - <?= htmlspecialchars(company_name()) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" rel="stylesheet">
    <link href="../../assets/css/dashboard.css" rel="stylesheet">
    <style>
        #liveMap {
            height: calc(100vh - 220px);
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
        .nap-marker.inactive {
            opacity: 0.55;
        }
    </style>
</head>
<body>

<?php include __DIR__ . '/../../templates/partials/sidebar.php'; ?>

<main class="main">
    <?php include __DIR__ . '/../../templates/partials/topbar.php'; ?>

    <div class="page-content">
        <div class="row g-3 mb-3">
            <div class="col-6 col-md-3">
                <div class="stat-tile">
                    <div class="stat-icon" style="background-color: #2563eb;"><i class="bi bi-geo-alt-fill"></i></div>
                    <div class="stat-body">
                        <div class="stat-value"><?= $total ?></div>
                        <div class="stat-label">NAP Locations</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="stat-tile">
                    <div class="stat-icon" style="background-color: #16a34a;"><i class="bi bi-check-circle-fill"></i></div>
                    <div class="stat-body">
                        <div class="stat-value"><?= $activeCount ?></div>
                        <div class="stat-label">Active</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="stat-tile">
                    <div class="stat-icon" style="background-color: #6b7280;"><i class="bi bi-x-circle-fill"></i></div>
                    <div class="stat-body">
                        <div class="stat-value"><?= $total - $activeCount ?></div>
                        <div class="stat-label">Inactive</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="stat-tile">
                    <div class="stat-icon" style="background-color: #d97706;"><i class="bi bi-diagram-3-fill"></i></div>
                    <div class="stat-body">
                        <div class="stat-value"><?= $total ?></div>
                        <div class="stat-label">Nodes Mapped</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header d-flex align-items-center justify-content-between">
                <span>NAP Locations</span>
                <span class="text-muted-c small"><?= $total ?> point(s) with coordinates</span>
            </div>
            <div class="card-body p-4">
                <div id="liveMap"></div>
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
    window.NX_NAPS = <?= json_encode($naps, JSON_UNESCAPED_UNICODE) ?>;
    window.NX_LIVE_MAP_EMPTY = <?= json_encode($total === 0) ?>;
    window.NX_FOCUS = <?= json_encode(['lat' => $focusLat, 'lng' => $focusLng, 'name' => $focusName]) ?>;
</script>
<script src="../../assets/js/live-map.js"></script>
</body>
</html>