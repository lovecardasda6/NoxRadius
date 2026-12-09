<?php

declare(strict_types=1);

require_once __DIR__ . '/../../bootstrap.php';

auth_require_permission('networks.view');

$canManage = auth_can('networks.manage');

$allNodes = db_fetch_all(
    'SELECT n.id, n.name, n.type, n.ports, n.latitude, n.longitude, n.coverage_m, n.line_color, n.zone_id, n.is_active, n.is_approved, n.note,
            n.in_reading, n.out_reading, n.port_reading,
            p.id AS parent_id, p.name AS parent_name,
            z.zone_code AS zone_name
     FROM nodes n
     LEFT JOIN nodes p ON p.id = n.parent_id
     LEFT JOIN zones z ON z.id = n.zone_id AND z.deleted_at IS NULL
     WHERE n.deleted_at IS NULL
     ORDER BY n.name'
);

$nodes = array_filter($allNodes, static fn (array $n): bool => (int) $n['is_approved'] === 1);
$unconfirmedNodes = array_filter($allNodes, static fn (array $n): bool => (int) $n['is_approved'] !== 1);

$nodeTypes = ['NAP', 'Distribution', 'Electric Post', 'Repair Location', 'Subscriber Location', 'OLT', 'ONU', 'Router', 'Switch', 'Splitter', 'Access Point', 'Server', 'Tower', 'Repeater', 'Gateway', 'Other'];

$zones = db_fetch_all('SELECT id, zone_code FROM zones WHERE deleted_at IS NULL ORDER BY zone_code');

$renderNodeRow = static function (array $node, bool $canManage, bool $showApprove): string {
    ob_start();
    ?>
    <tr data-id="<?= (int) $node['id'] ?>"
        data-name="<?= htmlspecialchars($node['name']) ?>"
        data-type="<?= htmlspecialchars($node['type']) ?>"
        data-parent-id="<?= $node['parent_id'] !== null ? (int) $node['parent_id'] : '' ?>"
        data-parent-name="<?= htmlspecialchars($node['parent_name'] ?? '') ?>"
        data-ports="<?= $node['ports'] !== null ? (int) $node['ports'] : '' ?>"
        data-in-reading="<?= $node['in_reading'] !== null ? htmlspecialchars((string) $node['in_reading']) : '' ?>"
        data-out-reading="<?= $node['out_reading'] !== null ? htmlspecialchars((string) $node['out_reading']) : '' ?>"
        data-port-reading="<?= $node['port_reading'] !== null ? (int) $node['port_reading'] : '' ?>"
        data-lat="<?= $node['latitude'] !== null ? htmlspecialchars((string) $node['latitude']) : '' ?>"
        data-lng="<?= $node['longitude'] !== null ? htmlspecialchars((string) $node['longitude']) : '' ?>"
        data-coverage="<?= $node['coverage_m'] !== null ? htmlspecialchars((string) $node['coverage_m']) : '' ?>"
        data-color="<?= htmlspecialchars($node['line_color']) ?>"
        data-zone-id="<?= $node['zone_id'] !== null ? (int) $node['zone_id'] : '' ?>"
        data-zone-name="<?= htmlspecialchars($node['zone_name'] ?? '') ?>"
        data-active="<?= (int) $node['is_active'] ?>"
        data-note="<?= htmlspecialchars($node['note'] ?? '') ?>">
        <td></td>
        <td class="fw-semibold"><?= htmlspecialchars($node['name']) ?></td>
        <td><?= htmlspecialchars($node['type']) ?></td>
        <td><?= $node['parent_name'] !== null ? htmlspecialchars($node['parent_name']) : '<span class="text-muted-c">—</span>' ?></td>
        <td><?= $node['ports'] !== null ? (int) $node['ports'] : '<span class="text-muted-c">—</span>' ?></td>
        <td>
            <?php if ($node['in_reading'] !== null || $node['out_reading'] !== null || $node['port_reading'] !== null): ?>
                <div class="small">
                    <?php if ($node['in_reading'] !== null): ?><div>In: <?= htmlspecialchars((string) $node['in_reading']) ?></div><?php endif; ?>
                    <?php if ($node['out_reading'] !== null): ?><div>Out: <?= htmlspecialchars((string) $node['out_reading']) ?></div><?php endif; ?>
                    <?php if ($node['port_reading'] !== null): ?><div>Port: <?= (int) $node['port_reading'] ?></div><?php endif; ?>
                </div>
            <?php else: ?>
                <span class="text-muted-c">—</span>
            <?php endif; ?>
        </td>
        <td><?= $node['coverage_m'] !== null ? (float) $node['coverage_m'] : '<span class="text-muted-c">—</span>' ?></td>
        <td>
            <?php if ($node['latitude'] !== null && $node['longitude'] !== null && (string) $node['latitude'] !== '' && (string) $node['longitude'] !== ''): ?>
                <?php $nodeMapUrl = 'live-map.php?focus_lat=' . rawurlencode((string) $node['latitude']) . '&focus_lng=' . rawurlencode((string) $node['longitude']) . '&focus_name=' . rawurlencode((string) $node['name']) . '&focus_type=' . rawurlencode((string) $node['type']) . '&focus_id=' . (int) $node['id']; ?>
                <a href="<?= htmlspecialchars($nodeMapUrl, ENT_QUOTES, 'UTF-8') ?>" class="node-coord-link" title="View on Live Map"><i class="bi bi-geo-alt me-1"></i><?= htmlspecialchars((string) $node['latitude'] . ', ' . (string) $node['longitude']) ?></a>
            <?php else: ?>
                <span class="text-muted-c">—</span>
            <?php endif; ?>
        </td>
        <td><span class="color-swatch" style="background-color: <?= htmlspecialchars($node['line_color']) ?>;"></span></td>
        <td><?= ($node['zone_name'] ?? '') !== '' ? htmlspecialchars($node['zone_name']) : '<span class="text-muted-c">—</span>' ?></td>
        <td>
            <?php $active = (int) $node['is_active'] === 1; ?>
            <span class="badge bg-<?= $active ? 'success' : 'secondary' ?>"><?= $active ? 'Active' : 'Inactive' ?></span>
        </td>
        <?php if ($canManage): ?>
            <td>
                <div class="d-flex gap-1">
                    <a href="node-view.php?id=<?= (int) $node['id'] ?>" class="icon-btn" title="View">
                        <i class="bi bi-eye"></i>
                    </a>
                    <?php if ($showApprove): ?>
                        <button class="icon-btn text-success btn-approve-node" data-id="<?= (int) $node['id'] ?>" data-name="<?= htmlspecialchars($node['name']) ?>" title="Approve">
                            <i class="bi bi-check-circle"></i>
                        </button>
                    <?php endif; ?>
                    <button class="icon-btn btn-edit" data-id="<?= (int) $node['id'] ?>" title="Edit">
                        <i class="bi bi-pencil"></i>
                    </button>
                    <button class="icon-btn text-danger btn-delete" data-id="<?= (int) $node['id'] ?>" data-name="<?= htmlspecialchars($node['name']) ?>" title="Delete">
                        <i class="bi bi-trash"></i>
                    </button>
                </div>
            </td>
        <?php endif; ?>
    </tr>
    <?php
    return (string) ob_get_clean();
};

$pageTitle = 'Nodes';
$activePage = 'nodes';
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nodes - <?= htmlspecialchars(company_name()) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" rel="stylesheet">
    <link href="../../assets/css/dashboard.css" rel="stylesheet">
    <style>
        #nodeMapModal .modal-dialog { width: 80vw; max-width: 80vw; height: 80vh; max-height: 80vh; margin: auto; }
        #nodeMapModal .modal-content { display: flex; flex-direction: column; height: 100%; }
        #nodeMapModal .modal-body { flex: 1 1 auto; padding: 0; overflow: hidden; }
        #nodeMap { height: 100%; width: 100%; z-index: 1; }
        .nx-map-pin { background: none; border: none; }
        .node-coord-link { white-space: nowrap; }
        @media (max-width: 991.98px) {
            #nodeMapModal .modal-dialog { width: 95vw; max-width: 95vw; height: 90vh; max-height: 90vh; margin: 0; }
        }
    </style>
</head>
<body>

<?php include __DIR__ . '/../../templates/partials/sidebar.php'; ?>

<main class="main">
    <?php include __DIR__ . '/../../templates/partials/topbar.php'; ?>

    <div class="page-content">
            <div class="d-flex align-items-center justify-content-between mb-3">
            <div>
                <span class="text-muted-c small">Manage network nodes</span>
                <?php if ($canManage && auth_user_role() !== 'admin'): ?>
                    <div class="text-muted-c small mt-1">Nodes you create will appear under Unconfirmed until an admin approves them.</div>
                <?php endif; ?>
            </div>
            <div class="d-flex gap-2">
                <button class="btn btn-outline-primary" id="btnNodeMap" title="Show all nodes on map">
                    <i class="bi bi-map me-1"></i> Node Map
                </button>
                <?php if ($canManage): ?>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#nodeModal" id="addNodeBtn">
                        <i class="bi bi-plus-lg"></i> Add Node
                    </button>
                <?php endif; ?>
            </div>
        </div>

        <ul class="nav nav-pills mb-3" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" data-bs-toggle="pill" data-bs-target="#tabNodes" type="button" role="tab" aria-selected="true">
                    <i class="bi bi-diagram-2"></i> Nodes
                    <span class="badge bg-primary-subtle text-primary-emphasis ms-1"><?= count($nodes) ?></span>
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" data-bs-toggle="pill" data-bs-target="#tabUnconfirmed" type="button" role="tab" aria-selected="false">
                    <i class="bi bi-clock-history"></i> Unconfirmed
                    <span class="badge bg-warning-subtle text-warning-emphasis ms-1"><?= count($unconfirmedNodes) ?></span>
                </button>
            </li>
        </ul>

        <div class="tab-content">
            <div class="tab-pane fade show active" id="tabNodes" role="tabpanel">
                <div class="card">
                    <div class="card-header d-flex align-items-center justify-content-between">
                        <span>Nodes</span>
                    </div>
                    <div class="card-body p-4">
                        <div class="table-responsive">
                            <table id="nodesTable" class="table table-hover align-middle mb-0 w-100">
                                <thead>
                                    <tr>
                                        <th style="width: 50px;">#</th>
                                        <th>Node</th>
                                        <th>Type</th>
                                        <th>Parent Node</th>
                                        <th>Ports</th>
                                        <th>Readings</th>
                                        <th>Coverage (m)</th>
                                        <th>Latitude / Longitude</th>
                                        <th>Line Color</th>
                                        <th>Zone</th>
                                        <th>Status</th>
                                        <?php if ($canManage): ?><th style="width: 120px;">Actions</th><?php endif; ?>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($nodes as $node): ?>
                                        <?= $renderNodeRow($node, $canManage, false) ?>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <div class="tab-pane fade" id="tabUnconfirmed" role="tabpanel">
                <div class="card border-warning">
                    <div class="card-header d-flex align-items-center justify-content-between">
                        <span><i class="bi bi-clock-history"></i> Unconfirmed Nodes</span>
                        <div class="d-flex align-items-center gap-2">
                            <button class="btn btn-sm btn-outline-primary" id="btnUnconfirmedMap" title="Show unconfirmed nodes on map">
                                <i class="bi bi-map me-1"></i> Show Maps
                            </button>
                            <span class="text-muted-c small">Created by field leaders / staff. Approve to move to the Nodes list.</span>
                        </div>
                    </div>
                    <div class="card-body p-4">
                        <div class="table-responsive">
                            <table id="unconfirmedTable" class="table table-hover align-middle mb-0 w-100">
                                <thead>
                                    <tr>
                                        <th style="width: 50px;">#</th>
                                        <th>Node</th>
                                        <th>Type</th>
                                        <th>Parent Node</th>
                                        <th>Ports</th>
                                        <th>Readings</th>
                                        <th>Coverage (m)</th>
                                        <th>Latitude / Longitude</th>
                                        <th>Line Color</th>
                                        <th>Zone</th>
                                        <th>Status</th>
                                        <?php if ($canManage): ?><th style="width: 120px;">Actions</th><?php endif; ?>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($unconfirmedNodes as $node): ?>
                                        <?= $renderNodeRow($node, $canManage, true) ?>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<div class="modal fade" id="nodeModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form class="modal-content" id="nodeForm" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="id" id="nodeId" value="">
            <div class="modal-header">
                <h5 class="modal-title" id="nodeModalTitle">Add Node</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="name" class="form-label">Node <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="name" name="name" required>
                    </div>
                    <div class="col-md-6">
                        <label for="type" class="form-label">Type <span class="text-danger">*</span></label>
                        <select class="form-select" id="type" name="type" required>
                            <option value="">Select type</option>
                            <?php foreach ($nodeTypes as $t): ?>
                                <option value="<?= htmlspecialchars($t) ?>"><?= htmlspecialchars($t) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label for="parent_search" class="form-label">Parent Node</label>
                        <div class="autocomplete-wrap">
                            <input type="text" class="form-control" id="parent_search" name="parent_search" placeholder="Type to search a parent node..."
                                   list="parentDatalist" autocomplete="off" data-clearable="1">
                            <input type="hidden" id="parent_id" name="parent_id" value="">
                            <datalist id="parentDatalist"></datalist>
                        </div>
                        <div class="form-text" id="parentCurrent">No parent selected. <a href="javascript:void(0)" id="clearParent" class="d-none">Clear</a></div>
                    </div>
                    <div class="col-md-6">
                        <label for="ports" class="form-label">Number of Ports</label>
                        <input type="number" class="form-control" id="ports" name="ports" min="0" step="1">
                    </div>
                    <div class="col-md-6">
                        <label for="in_reading" class="form-label">In-Reading (dBm)</label>
                        <input type="number" class="form-control" id="in_reading" name="in_reading" step="0.01" placeholder="e.g. -27.50 (negative allowed)">
                    </div>
                    <div class="col-md-6">
                        <label for="out_reading" class="form-label">Out Reading (dBm)</label>
                        <input type="number" class="form-control" id="out_reading" name="out_reading" step="0.01" placeholder="e.g. -21.00 (negative allowed)">
                    </div>
                    <div class="col-md-6">
                        <label for="port_reading" class="form-label">Port Reading (dBm)</label>
                        <input type="number" class="form-control" id="port_reading" name="port_reading" step="1" placeholder="e.g. -15 (negative allowed)">
                    </div>
                    <div class="col-md-6">
                        <label for="latitude" class="form-label">Latitude</label>
                        <input type="text" class="form-control" id="latitude" name="latitude" placeholder="e.g. 14.5995124">
                    </div>
                    <div class="col-md-6">
                        <label for="longitude" class="form-label">Longitude</label>
                        <input type="text" class="form-control" id="longitude" name="longitude" placeholder="e.g. 120.9842224">
                    </div>
                    <div class="col-12 d-flex justify-content-end">
                        <button type="button" class="btn btn-outline-secondary btn-sm" id="btnAutoLocate">
                            <i class="bi bi-geo-alt"></i> Auto populate coordinates
                        </button>
                    </div>
                    <div class="col-md-6">
                        <label for="coverage_m" class="form-label">Coverage (meter)</label>
                        <input type="number" class="form-control" id="coverage_m" name="coverage_m" min="0" step="0.01">
                    </div>
                    <div class="col-md-6">
                        <label for="line_color" class="form-label">Connection line color <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="color" class="form-control form-control-color" id="line_color" name="line_color" value="#2563eb" required>
                            <input type="text" class="form-control" id="line_color_hex" value="#2563eb" maxlength="7">
                        </div>
                    </div>
                    <div class="col-md-6" id="zoneFieldWrap">
                        <label for="zone_id" class="form-label">Zone</label>
                        <select class="form-select" id="zone_id" name="zone_id">
                            <option value="">No Zone</option>
                            <?php foreach ($zones as $z): ?>
                                <option value="<?= (int) $z['id'] ?>"><?= htmlspecialchars($z['zone_code']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <div class="form-text">Zone where this node is located.</div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-check form-switch mt-4">
                            <input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1" checked>
                            <label class="form-check-label" for="is_active">Is Active</label>
                        </div>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Photos</label>
                        <div class="d-flex flex-wrap gap-2 mb-2" id="nodeImagePreview"></div>
                        <div>
                            <label for="nodeImageInput" class="btn btn-outline-secondary btn-sm mb-0">
                                <i class="bi bi-camera"></i> Add Images
                            </label>
                            <input type="file" id="nodeImageInput" class="d-none" accept="image/*" multiple>
                            <div class="form-text">Max 5 images. JPG, PNG, GIF.</div>
                        </div>
                    </div>
                    <div class="col-12">
                        <label for="note" class="form-label">Note</label>
                        <textarea class="form-control" id="note" name="note" rows="2"></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary" id="nodeSaveBtn">Save Node</button>
            </div>
        </form>
    </div>
</div>

<div id="nxToast"></div>

<div class="modal fade" id="nodeMapModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h6 class="modal-title" id="nodeMapModalLabel">Node Map</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div id="nodeMap"></div>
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
<script src="../../assets/js/crud.js?v=<?= (int) filemtime(__DIR__ . '/../../assets/js/crud.js') ?>"></script>
<script>
    window.NX_CSRF = <?= json_encode(csrf_token()) ?>;
    initCrud('nodes');

    function syncZoneField() {
        $("#zoneFieldWrap").removeClass("d-none");
    }
    $("#type").on("change", syncZoneField);
    syncZoneField();
</script>
<script>
    (function () {
        var map = null;
        var markersGroup = null;
        var COLOR_ACTIVE   = "#16a348";
        var COLOR_INACTIVE = "#dc2626";
        var COLOR_UNCONFIRMED = "#9ca3af";

        function ensureMap() {
            if (map || typeof L === "undefined") return;
            map = L.map("nodeMap", { zoomControl: true });
            L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
                maxZoom: 19,
                attribution: "&copy; OpenStreetMap contributors"
            }).addTo(map);
            markersGroup = L.featureGroup();
            markersGroup.addTo(map);
        }

        function esc(v) {
            if (v === null || v === undefined) return "";
            return String(v).replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;").replace(/'/g, "&#039;");
        }

        function getNodeColor(row, isUnconfirmed) {
            if (isUnconfirmed) return COLOR_UNCONFIRMED;
            return row.data("active") === 1 ? COLOR_ACTIVE : COLOR_INACTIVE;
        }

        function buildMapRows(selector, nodeMap, bounds) {
            $(selector).each(function () {
                var row = $(this);
                var id = row.data("id");
                var name = row.data("name");
                var type = row.data("type");
                var lat = parseFloat(row.data("lat"));
                var lng = parseFloat(row.data("lng"));
                var color = row.data("color") || "#2563eb";
                var parentId = row.data("parent-id");
                var ports = row.data("ports");
                var coverage = row.data("coverage");
                var isUnconfirmed = row.closest("table").attr("id") === "unconfirmedTable";
                var isActive = row.data("active") === 1;
                var pinColor = getNodeColor(row, isUnconfirmed);

                if (isNaN(lat) || isNaN(lng)) return;

                nodeMap[id] = { id: id, name: name, type: type, lat: lat, lng: lng, color: color, parent_id: parentId };

                var icon = L.divIcon({
                    className: "nx-map-pin",
                    html: '<i class="bi bi-geo-alt-fill" style="font-size:1.4rem;color:' + pinColor + ';filter:drop-shadow(0 1px 3px rgba(0,0,0,.5));"></i>',
                    iconSize: [22, 30],
                    iconAnchor: [11, 30],
                    popupAnchor: [0, -26]
                });

                var statusLabel = isUnconfirmed ? "Unconfirmed" : (row.data("active") === 1 ? "Active" : "Inactive");
                var statusBadge = '<span class="badge" style="background:' + pinColor + ';color:#fff;font-size:.65rem;">' + statusLabel + '</span> ';
                var popup = '<div class="fw-bold mb-1">' + statusBadge + esc(name) + '</div>';
                popup += '<div><strong>Type:</strong> ' + esc(type) + '</div>';
                if (ports) popup += '<div><strong>Ports:</strong> ' + esc(ports) + '</div>';
                if (coverage) popup += '<div><strong>Coverage:</strong> ' + esc(coverage) + 'm</div>';
                popup += '<div class="text-muted small">' + esc(lat) + ', ' + esc(lng) + '</div>';

                var m = L.marker([lat, lng], { icon: icon });
                m.bindPopup(popup, { minWidth: 180 });
                m.addTo(markersGroup);
                bounds.push([lat, lng]);

                if (coverage && isActive) {
                    L.circle([lat, lng], {
                        radius: parseFloat(coverage),
                        color: pinColor,
                        fillColor: pinColor,
                        fillOpacity: 0.06,
                        weight: 1.5,
                        dashArray: "6 4"
                    }).addTo(markersGroup);
                }
            });
        }

        function drawLines(nodeMap, bounds) {
            Object.values(nodeMap).forEach(function (node) {
                if (!node.parent_id || !nodeMap[node.parent_id]) return;
                var parent = nodeMap[node.parent_id];
                L.polyline([[node.lat, node.lng], [parent.lat, parent.lng]], {
                    color: node.color || "#6366f1",
                    weight: 3,
                    opacity: 0.8
                }).addTo(markersGroup);
                bounds.push([parent.lat, parent.lng]);
            });
        }

        function openMapModal(title, bounds) {
            $("#nodeMapModalLabel").text(title);
            var bsModal = bootstrap.Modal.getInstance($("#nodeMapModal")[0]) || new bootstrap.Modal($("#nodeMapModal")[0]);
            bsModal.show();
            setTimeout(function () {
                map.invalidateSize();
                if (bounds.length === 0) {
                    map.setView([14.6, 121.0], 11);
                } else if (bounds.length === 1) {
                    map.setView(bounds[0], 15);
                } else {
                    map.fitBounds(bounds, { padding: [60, 60], maxZoom: 16 });
                }
            }, 200);
        }

        $("#btnNodeMap").on("click", function () {
            ensureMap();
            markersGroup.clearLayers();
            var nodeMap = {};
            var bounds = [];
            buildMapRows("#nodesTable tbody tr, #unconfirmedTable tbody tr", nodeMap, bounds);
            drawLines(nodeMap, bounds);
            openMapModal("Node Map", bounds);
        });

        $("#btnUnconfirmedMap").on("click", function () {
            ensureMap();
            markersGroup.clearLayers();
            var nodeMap = {};
            var bounds = [];
            buildMapRows("#unconfirmedTable tbody tr", nodeMap, bounds);
            drawLines(nodeMap, bounds);
            openMapModal("Unconfirmed Nodes Map", bounds);
        });
    })();
</script>
</body>
</html>