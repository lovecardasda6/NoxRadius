<?php

declare(strict_types=1);

require_once __DIR__ . '/../../bootstrap.php';

auth_require_permission('networks.view');

$canManage = auth_can('networks.manage');
$addNodeTypes = ['NAP', 'Distribution', 'Electric Post', 'Repair Location', 'Subscriber Location', 'OLT', 'ONU', 'Router', 'Switch', 'Splitter', 'Access Point', 'Tower', 'Repeater', 'Gateway', 'Server', 'Other'];
$zones = db_fetch_all('SELECT id, zone_code FROM zones WHERE deleted_at IS NULL ORDER BY zone_code');

$naps = db_fetch_all(
    'SELECT n.id, n.name, n.type, n.ports, n.latitude, n.longitude, n.coverage_m, n.line_color, n.zone_id, n.is_active, n.note,
            n.in_reading, n.out_reading, n.port_reading,
            p.id AS parent_id, p.name AS parent_name, p.latitude AS parent_latitude, p.longitude AS parent_longitude,
            z.zone_code AS zone_name
     FROM nodes n
     LEFT JOIN nodes p ON p.id = n.parent_id
     LEFT JOIN zones z ON z.id = n.zone_id AND z.deleted_at IS NULL
     WHERE n.latitude IS NOT NULL AND n.longitude IS NOT NULL
       AND n.deleted_at IS NULL
     ORDER BY n.name'
);

$total = count($naps);

$pageTitle = 'Live Map';
$activePage = 'live-map';

$focusLat = isset($_GET['focus_lat']) ? (float) $_GET['focus_lat'] : null;
$focusLng = isset($_GET['focus_lng']) ? (float) $_GET['focus_lng'] : null;
$focusName = isset($_GET['focus_name']) ? trim((string) $_GET['focus_name']) : '';
$focusType = isset($_GET['focus_type']) ? trim((string) $_GET['focus_type']) : '';
$focusId = isset($_GET['focus_id']) ? (int) $_GET['focus_id'] : 0;
$hasFocus = $focusLat !== null && $focusLng !== null && is_finite($focusLat) && is_finite($focusLng)
    && $focusLat >= -90 && $focusLat <= 90 && $focusLng >= -180 && $focusLng <= 180;
if (!$hasFocus) {
    $focusLat = null;
    $focusLng = null;
    $focusName = '';
    $focusType = '';
    $focusId = 0;
}
if ($focusId < 0) {
    $focusId = 0;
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
            height: calc(100vh - 120px);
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
        .leaflet-popup-content .nap-name a {
            color: inherit;
            text-decoration: none;
        }
        .leaflet-popup-content .nap-name a:hover {
            text-decoration: underline;
        }
        .node-label-tooltip {
            pointer-events: auto;
        }
        .node-label-link {
            color: inherit;
            text-decoration: none;
            pointer-events: auto;
        }
        .node-label-link:hover {
            text-decoration: underline;
        }
        .nap-marker {
            border: 2px solid #fff;
            border-radius: 50%;
            box-shadow: 0 1px 5px rgba(0, 0, 0, 0.45);
        }
        .nap-marker.inactive {
            opacity: 0.55;
        }
        #liveMap.adding-node {
            cursor: crosshair !important;
        }
        .node-label-tooltip {
            background: #ffffff;
            border: 1px solid #4b5563;
            border-radius: 6px;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.35);
            color: #111827;
            font-family: 'Inter', sans-serif;
            font-size: 12px;
            font-weight: 700;
            line-height: 1.3;
            padding: 3px 7px 4px;
            text-align: center;
            white-space: nowrap;
        }
        .node-label-tooltip::before {
            border-top-color: #ffffff;
        }
        .node-label-tooltip .node-label-type {
            display: inline-block;
            margin-top: 2px;
            padding: 0 6px;
            border-radius: 999px;
            background: #e5e7eb;
            color: #374151;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 0.03em;
            text-transform: uppercase;
        }
        .node-label-tooltip.is-focused {
            background: #fff7ed;
            border-color: #d97706;
            opacity: 1 !important;
        }
        .node-label-tooltip.is-focused .node-label-type {
            background: #ffedd5;
            color: #9a3412;
        }
        .node-label-tooltip.is-inactive {
            opacity: 0.75 !important;
        }
        .main {
            height: 100vh;
        }
        .page-content {
            display: flex;
            flex-direction: column;
            min-height: 0;
            overflow: hidden;
        }
        #liveMap {
            flex: 1 1 auto;
            height: auto;
            min-height: 0;
        }
        .nx-type-marker-icon {
            background: transparent;
            border: none;
        }
        .nx-type-marker {
            --nx-type-color: #2563eb;
            position: relative;
            width: 30px;
            height: 30px;
            border-radius: 50%;
            border: 2px solid #ffffff;
            background-color: var(--nx-type-color);
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.45);
            color: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
            line-height: 1;
        }
        .nx-type-marker::after {
            content: "";
            position: absolute;
            left: 50%;
            bottom: -8px;
            transform: translateX(-50%);
            border: 5px solid transparent;
            border-top-color: var(--nx-type-color);
        }
        .nx-type-marker.is-focused {
            border-color: #d97706;
            transform: scale(1.18);
        }
        .nx-type-marker-icon.is-inactive .nx-type-marker {
            opacity: 0.55;
            filter: grayscale(0.45);
        }
    </style>
</head>
<body>

<?php include __DIR__ . '/../../templates/partials/sidebar.php'; ?>

<main class="main">
    <?php include __DIR__ . '/../../templates/partials/topbar.php'; ?>

    <div class="page-content">
        <div class="d-flex align-items-center justify-content-between mb-2">
            <span class="fw-semibold">NAP Locations</span>
            <span id="mapPointCountHint" class="text-muted-c small"><?= $total ?> point(s) with coordinates · labels show node + type</span>
        </div>
        <?php if ($canManage): ?>
            <div id="mapAddTypeBar" class="d-flex flex-wrap align-items-center gap-1 mb-2" role="group" aria-label="Add node by type"></div>
        <?php endif; ?>
        <div id="mapTypeFilterBar" class="d-flex flex-wrap align-items-center gap-1 mb-2" role="group" aria-label="Filter by type"></div>
        <div class="d-flex align-items-center gap-2 mb-2">
            <label for="mapZoneFilter" class="fw-semibold"><i class="bi bi-geo-alt me-1"></i>Zone:</label>
            <select id="mapZoneFilter" class="form-select form-select-sm w-auto" title="Filter by zone" aria-label="Filter by zone">
                <option value="">All Zones</option>
            </select>
        </div>
        <?php if ($canManage): ?>
            <div id="addNodeTypeBar" class="alert alert-info d-flex flex-wrap align-items-center gap-2 py-2 mb-2 d-none" role="alert">
                <span class="fw-semibold"><i class="bi bi-geo-alt me-1"></i>Click on the map to place the <span id="addNodeTypeHintType">NAP</span> pin, then fill in the details.</span>
                <span class="text-muted-c">(Esc to cancel)</span>
                <button type="button" class="btn btn-sm btn-outline-secondary ms-auto" id="btnCancelAddNode">Cancel</button>
            </div>
        <?php endif; ?>
        <div id="liveMap"></div>
    </div>
</main>

<div id="nxToast"></div>

<?php if ($canManage): ?>
<div class="modal fade" id="addNodeModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form class="modal-content" id="mapNodeForm" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="id" id="mapNodeId" value="">
            <input type="hidden" name="in_reading" id="mapNodeInReading" value="">
            <input type="hidden" name="out_reading" id="mapNodeOutReading" value="">
            <input type="hidden" name="port_reading" id="mapNodePortReading" value="">
            <div class="modal-header">
                <h5 class="modal-title" id="mapNodeModalTitle">Add Node on Map</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div id="mapNodeError" class="alert alert-danger d-none" role="alert"></div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="mapNodeName" class="form-label">Node Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="mapNodeName" name="name" required>
                    </div>
                    <div class="col-md-6">
                        <label for="mapNodeType" class="form-label">Type <span class="text-danger">*</span></label>
                        <select class="form-select" id="mapNodeType" name="type" required>
                            <?php foreach ($addNodeTypes as $addType): ?>
                                <option value="<?= htmlspecialchars($addType) ?>"><?= htmlspecialchars($addType) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label for="mapNodeLat" class="form-label">Latitude <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="mapNodeLat" name="latitude" inputmode="decimal" placeholder="e.g. 14.5995124" required>
                    </div>
                    <div class="col-md-6">
                        <label for="mapNodeLng" class="form-label">Longitude <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="mapNodeLng" name="longitude" inputmode="decimal" placeholder="e.g. 120.9842224" required>
                    </div>
                    <div class="col-md-6">
                        <label for="mapNodeParent" class="form-label">Parent Node</label>
                        <select class="form-select" id="mapNodeParent" name="parent_id">
                            <option value="">No parent</option>
                            <?php foreach ($naps as $parentNap): ?>
                                <option value="<?= (int) $parentNap['id'] ?>"><?= htmlspecialchars($parentNap['name']) ?> (<?= htmlspecialchars($parentNap['type']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label for="mapNodeZone" class="form-label">Zone</label>
                        <select class="form-select" id="mapNodeZone" name="zone_id">
                            <option value="">No Zone</option>
                            <?php foreach ($zones as $z): ?>
                                <option value="<?= (int) $z['id'] ?>"><?= htmlspecialchars($z['zone_code']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label for="mapNodePorts" class="form-label">Number of Ports</label>
                        <input type="number" class="form-control" id="mapNodePorts" name="ports" min="0" step="1">
                    </div>
                    <div class="col-md-6">
                        <label for="mapNodeCoverage" class="form-label">Coverage (meter)</label>
                        <input type="number" class="form-control" id="mapNodeCoverage" name="coverage_m" min="0" step="0.01">
                    </div>
                    <div class="col-md-6">
                        <label for="mapNodeColor" class="form-label">Connection line color <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="color" class="form-control form-control-color" id="mapNodeColor" name="line_color" value="#2563eb" required>
                            <input type="text" class="form-control" id="mapNodeColorHex" value="#2563eb" maxlength="7">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-check form-switch mt-4">
                            <input class="form-check-input" type="checkbox" id="mapNodeActive" name="is_active" value="1" checked>
                            <label class="form-check-label" for="mapNodeActive">Is Active</label>
                        </div>
                    </div>
                    <div class="col-12">
                        <label for="mapNodeNote" class="form-label">Note</label>
                        <textarea class="form-control" id="mapNodeNote" name="note" rows="2"></textarea>
                    </div>
                </div>
                <?php if (auth_user_role() !== 'admin'): ?>
                    <div class="form-text mt-2">Nodes you create will appear under Unconfirmed until an admin approves them.</div>
                <?php endif; ?>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary" id="mapNodeSaveBtn">Save Node</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="../../assets/js/dashboard.js"></script>
<script>
    window.NX_NAPS = <?= json_encode($naps, JSON_UNESCAPED_UNICODE) ?>;
    window.NX_LIVE_MAP_EMPTY = <?= json_encode($total === 0) ?>;
    window.NX_FOCUS = <?= json_encode(['lat' => $focusLat, 'lng' => $focusLng, 'name' => $focusName, 'type' => $focusType, 'id' => $focusId]) ?>;
    window.NX_CAN_ADD_NODE = <?= json_encode($canManage) ?>;
    window.NX_ADD_NODE_TYPES = <?= json_encode($addNodeTypes) ?>;
</script>
<script src="../../assets/js/live-map.js?v=<?= (int) filemtime(__DIR__ . '/../../assets/js/live-map.js') ?>"></script>
</body>
</html>