<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/technician.php';
require_once __DIR__ . '/../../helpers/csrf.php';
require_once __DIR__ . '/../../helpers/company.php';

tech_require();

$myNodeId = (int) tech_user_id();

$myNodes = db_fetch_all(
    'SELECT n.id, n.name, n.type, n.ports, n.latitude, n.longitude, n.coverage_m, n.line_color, n.zone_id, n.is_active, n.is_approved, n.note,
            n.in_reading, n.out_reading, n.port_reading,
            p.id AS parent_id, p.name AS parent_name,
            z.zone_code AS zone_name
     FROM nodes n
     LEFT JOIN nodes p ON p.id = n.parent_id
     LEFT JOIN zones z ON z.id = n.zone_id AND z.deleted_at IS NULL
     WHERE n.deleted_at IS NULL
       AND n.created_by = :uid
       AND n.is_approved = 0
     ORDER BY n.name',
    ['uid' => $myNodeId]
);

$zones = db_fetch_all('SELECT id, zone_code FROM zones WHERE deleted_at IS NULL ORDER BY zone_code');
$parentNodeOptions = db_fetch_all(
    'SELECT id, name, type FROM nodes WHERE deleted_at IS NULL ORDER BY name'
);

$pageTitle = 'Nodes';
$activePage = 'nodes';
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Nodes - <?= htmlspecialchars(company_name()) ?> Team</title>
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
        #nodeMapModal .modal-dialog { width: 80vw; max-width: 80vw; height: 80vh; max-height: 80vh; margin: auto; }
        #nodeMapModal .modal-content { display: flex; flex-direction: column; height: 100%; }
        #nodeMapModal .modal-body { flex: 1 1 auto; padding: 0; overflow: hidden; }
        #nodeMap { height: 100%; width: 100%; z-index: 1; }
        .nx-map-pin { background: none; border: none; }
        @media (max-width: 991.98px) {
            #nodeMapModal .modal-dialog { width: 95vw; max-width: 95vw; height: 90vh; max-height: 90vh; margin: 0; }
        }
    </style>
</head>
<body>

<?php include __DIR__ . '/_sidebar.php'; ?>

<main class="main">
    <?php include __DIR__ . '/_topbar.php'; ?>

    <div class="page-content">
        <div class="d-flex align-items-center justify-content-between mb-3">
            <div>
                <span class="text-muted-c small">My Unconfirmed Nodes</span>
                <div class="text-muted-c small mt-1">Nodes you created that are pending admin approval.</div>
            </div>
            <div class="d-flex gap-2">
                <button class="btn btn-outline-primary" id="btnNodeMap" title="Show nodes on map">
                    <i class="bi bi-map me-1"></i> Show Maps
                </button>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#nodeModal" id="addNodeBtn">
                    <i class="bi bi-plus-lg"></i> Add NAP
                </button>
            </div>
        </div>

        <div class="card">
            <div class="card-header d-flex align-items-center justify-content-between">
                <span><i class="bi bi-clock-history me-1"></i> Pending Approval</span>
                <span class="badge bg-warning-subtle text-warning-emphasis"><?= count($myNodes) ?></span>
            </div>
            <div class="card-body p-4">
                <div class="table-responsive">
                    <table id="myNodesTable" class="table table-hover align-middle mb-0 w-100">
                        <thead>
                            <tr>
                                <th style="width: 50px;">#</th>
                                <th>Node</th>
                                <th>Type</th>
                                <th>Parent</th>
                                <th>Ports</th>
                                <th>GPS</th>
                                <th>Zone</th>
                                <th>Status</th>
                                <th style="width: 80px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $rowNum = 0; foreach ($myNodes as $node): $rowNum++; ?>
                                <tr data-id="<?= (int) $node['id'] ?>"
                                    data-name="<?= htmlspecialchars($node['name']) ?>"
                                    data-type="<?= htmlspecialchars($node['type']) ?>"
                                    data-parent-id="<?= $node['parent_id'] !== null ? (int) $node['parent_id'] : '' ?>"
                                    data-lat="<?= $node['latitude'] !== null ? htmlspecialchars((string) $node['latitude']) : '' ?>"
                                    data-lng="<?= $node['longitude'] !== null ? htmlspecialchars((string) $node['longitude']) : '' ?>"
                                    data-color="<?= htmlspecialchars($node['line_color']) ?>"
                                    data-ports="<?= $node['ports'] !== null ? (int) $node['ports'] : '' ?>"
                                    data-coverage="<?= $node['coverage_m'] !== null ? htmlspecialchars((string) $node['coverage_m']) : '' ?>"
                                    data-active="<?= (int) $node['is_active'] ?>">
                                    <td><?= $rowNum ?></td>
                                    <td class="fw-semibold"><?= htmlspecialchars($node['name']) ?></td>
                                    <td><span class="badge bg-warning-subtle text-warning-emphasis"><?= htmlspecialchars($node['type']) ?></span></td>
                                    <td><?= $node['parent_name'] !== null ? htmlspecialchars($node['parent_name']) : '<span class="text-muted-c">—</span>' ?></td>
                                    <td><?= $node['ports'] !== null ? (int) $node['ports'] : '<span class="text-muted-c">—</span>' ?></td>
                                    <td>
                                        <?php if ($node['latitude'] !== null && $node['longitude'] !== null): ?>
                                            <a href="https://www.google.com/maps?q=<?= rawurlencode((string) $node['latitude'] . ',' . (string) $node['longitude']) ?>" target="_blank" class="text-primary small">
                                                <?= htmlspecialchars(substr((string) $node['latitude'], 0, 7)) ?>, <?= htmlspecialchars(substr((string) $node['longitude'], 0, 7)) ?>
                                            </a>
                                        <?php else: ?>
                                            <span class="text-muted-c">—</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= ($node['zone_name'] ?? '') !== '' ? htmlspecialchars($node['zone_name']) : '<span class="text-muted-c">—</span>' ?></td>
                                    <td>
                                        <?php $active = (int) $node['is_active'] === 1; ?>
                                        <span class="badge bg-<?= $active ? 'success' : 'secondary' ?>"><?= $active ? 'Active' : 'Inactive' ?></span>
                                    </td>
                                    <td>
                                        <a href="<?= BASE_URL ?>/pages/networks/node-view.php?id=<?= (int) $node['id'] ?>" class="icon-btn" title="View">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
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
                <h5 class="modal-title" id="nodeModalTitle">Add NAP</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="nap_name" class="form-label">Node Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="nap_name" name="name" required placeholder="e.g. NAP-Brgy.SanMiguel">
                    </div>
                    <div class="col-md-6">
                        <label for="nap_type" class="form-label">Type <span class="text-danger">*</span></label>
                        <select class="form-select" id="nap_type" name="type" required>
                            <option value="NAP" selected>NAP</option>
                            <option value="OLT">OLT</option>
                            <option value="ONU">ONU</option>
                            <option value="Router">Router</option>
                            <option value="Switch">Switch</option>
                            <option value="Splitter">Splitter</option>
                            <option value="Access Point">Access Point</option>
                            <option value="Server">Server</option>
                            <option value="Tower">Tower</option>
                            <option value="Repeater">Repeater</option>
                            <option value="Gateway">Gateway</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label for="nap_parent_id" class="form-label">Parent Node</label>
                        <select class="form-select" id="nap_parent_id" name="parent_id">
                            <option value="">No Parent</option>
                            <?php foreach ($parentNodeOptions as $pn): ?>
                                <option value="<?= (int) $pn['id'] ?>"><?= htmlspecialchars($pn['name']) ?> (<?= htmlspecialchars($pn['type']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label for="nap_ports" class="form-label">Number of Ports</label>
                        <input type="number" class="form-control" id="nap_ports" name="ports" min="0" step="1">
                    </div>
                    <div class="col-md-6">
                        <label for="nap_in_reading" class="form-label">In Reading (dBm)</label>
                        <input type="number" class="form-control" id="nap_in_reading" name="in_reading" step="0.01" placeholder="e.g. -27.50">
                    </div>
                    <div class="col-md-6">
                        <label for="nap_out_reading" class="form-label">Out Reading (dBm)</label>
                        <input type="number" class="form-control" id="nap_out_reading" name="out_reading" step="0.01" placeholder="e.g. -21.00">
                    </div>
                    <div class="col-md-6">
                        <label for="nap_port_reading" class="form-label">Port Reading (dBm)</label>
                        <input type="number" class="form-control" id="nap_port_reading" name="port_reading" step="1" placeholder="e.g. -15">
                    </div>
                    <div class="col-md-6">
                        <label for="nap_latitude" class="form-label">Latitude</label>
                        <input type="text" class="form-control" id="nap_latitude" name="latitude" placeholder="e.g. 14.5995124">
                    </div>
                    <div class="col-md-6">
                        <label for="nap_longitude" class="form-label">Longitude</label>
                        <input type="text" class="form-control" id="nap_longitude" name="longitude" placeholder="e.g. 120.9842224">
                    </div>
                    <div class="col-12 d-flex justify-content-end">
                        <button type="button" class="btn btn-outline-secondary btn-sm" id="btnAutoLocate">
                            <i class="bi bi-geo-alt"></i> Auto populate coordinates
                        </button>
                    </div>
                    <div class="col-md-6">
                        <label for="nap_coverage_m" class="form-label">Coverage (meter)</label>
                        <input type="number" class="form-control" id="nap_coverage_m" name="coverage_m" min="0" step="0.01">
                    </div>
                    <div class="col-md-6">
                        <label for="nap_line_color" class="form-label">Connection Line Color <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="color" class="form-control form-control-color" id="nap_line_color" name="line_color" value="#2563eb" required>
                            <input type="text" class="form-control" id="nap_line_color_hex" value="#2563eb" maxlength="7">
                        </div>
                    </div>
                    <div class="col-md-6" id="zoneFieldWrap">
                        <label for="nap_zone_id" class="form-label">Zone</label>
                        <select class="form-select" id="nap_zone_id" name="zone_id">
                            <option value="">No Zone</option>
                            <?php foreach ($zones as $z): ?>
                                <option value="<?= (int) $z['id'] ?>"><?= htmlspecialchars($z['zone_code']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <div class="form-text">Zone where this NAP is located.</div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-check form-switch mt-4">
                            <input class="form-check-input" type="checkbox" id="nap_is_active" name="is_active" value="1" checked>
                            <label class="form-check-label" for="nap_is_active">Is Active</label>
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
                        <label for="nap_note" class="form-label">Note</label>
                        <textarea class="form-control" id="nap_note" name="note" rows="2"></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary" id="nodeSaveBtn">Submit NAP</button>
            </div>
        </form>
    </div>
</div>

<div id="nxToast"></div>

<div class="modal fade" id="nodeMapModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h6 class="modal-title" id="nodeMapModalLabel">My Nodes Map</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div id="nodeMap"></div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="lightboxModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content bg-transparent border-0">
            <div class="modal-header py-1 border-0">
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-center p-0">
                <img id="lightboxImg" src="" alt="Photo" style="max-width:100%;max-height:80vh;object-fit:contain;">
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="../../assets/js/dashboard.js"></script>
<script src="../../assets/js/crud.js"></script>
<script>
    window.NX_CSRF = <?= json_encode(csrf_token()) ?>;

    $(function () {
        function showToast(type, msg) {
            if (typeof Swal !== "undefined") {
                Swal.fire({ toast: true, position: "top-end", icon: type === "success" ? "success" : "error", title: msg, showConfirmButton: false, timer: 2500 });
            }
        }

        if ($.fn.DataTable) {
            $("#myNodesTable").DataTable({ order: [[1, "asc"]], pageLength: 25, lengthChange: false, language: { search: "", searchPlaceholder: "Search..." } });
        }

        function syncZoneField() {
            var isNap = ($("#nap_type").val() || "").toUpperCase() === "NAP";
            $("#zoneFieldWrap").toggleClass("d-none", !isNap);
            if (!isNap) { $("#nap_zone_id").val(""); }
        }
        $("#nap_type").on("change", syncZoneField);
        syncZoneField();

        $("#nap_line_color").on("input", function () { $("#nap_line_color_hex").val($(this).val()); });
        $("#nap_line_color_hex").on("input", function () {
            var val = $(this).val();
            if (/^#[0-9a-fA-F]{6}$/.test(val)) { $("#nap_line_color").val(val); }
        });

        $("#btnAutoLocate").on("click", function () {
            if (!navigator.geolocation) { showToast("error", "Geolocation not supported."); return; }
            navigator.geolocation.getCurrentPosition(
                function (pos) {
                    $("#nap_latitude").val(pos.coords.latitude.toFixed(7));
                    $("#nap_longitude").val(pos.coords.longitude.toFixed(7));
                    showToast("success", "Coordinates set.");
                },
                function () { showToast("error", "Unable to get your location."); },
                { enableHighAccuracy: true, timeout: 10000 }
            );
        });

        window.__nodeImages = [];
        function renderNodeImagePreviews() {
            var row = document.getElementById("nodeImagePreview");
            if (!row) return;
            row.innerHTML = "";
            window.__nodeImages.forEach(function (img, i) {
                var wrap = document.createElement("div");
                wrap.style.position = "relative";
                wrap.className = "d-inline-block";
                var el = document.createElement("img");
                el.src = img.data;
                el.width = 80; el.height = 80;
                el.className = "border rounded object-fit-cover";
                var rm = document.createElement("button");
                rm.type = "button";
                rm.className = "btn btn-sm btn-danger";
                rm.style.cssText = "position:absolute;top:-6px;right:-6px;border-radius:50%;line-height:1;";
                rm.innerHTML = '<i class="bi bi-x"></i>';
                rm.setAttribute("data-index", String(i));
                wrap.appendChild(el);
                wrap.appendChild(rm);
                row.appendChild(wrap);
            });
        }
        var nodeImgInput = document.getElementById("nodeImageInput");
        if (nodeImgInput) {
            nodeImgInput.addEventListener("change", function () {
                var files = Array.prototype.slice.call(nodeImgInput.files || []);
                var remaining = 5 - window.__nodeImages.length;
                if (files.length > remaining) { showToast("error", "Maximum 5 images allowed."); files = files.slice(0, remaining); }
                files.forEach(function (file) {
                    if (!/^image\//.test(file.type)) return;
                    var reader = new FileReader();
                    reader.onload = function () {
                        if (window.__nodeImages.length >= 5) return;
                        window.__nodeImages.push({ data: reader.result, name: file.name });
                        renderNodeImagePreviews();
                    };
                    reader.readAsDataURL(file);
                });
                nodeImgInput.value = "";
            });
        }
        $(document).off("click", "#nodeImagePreview .btn-danger").on("click", "#nodeImagePreview .btn-danger", function () {
            var idx = parseInt($(this).attr("data-index"), 10);
            window.__nodeImages.splice(idx, 1);
            renderNodeImagePreviews();
        });

        $("#addNodeBtn").on("click", function () {
            $("#nodeModalTitle").text("Add NAP");
            $("#nodeForm")[0].reset();
            $("#nodeId").val("");
            $("#nap_line_color").val("#2563eb");
            $("#nap_line_color_hex").val("#2563eb");
            $("#nap_zone_id").val("");
            $("#nap_is_active").prop("checked", true);
            window.__nodeImages = [];
            renderNodeImagePreviews();
            syncZoneField();
        });

        $("#nodeForm").on("submit", function (e) {
            e.preventDefault();
            var fd = new FormData(this);
            fd.append("csrf_token", window.NX_CSRF);
            if (window.__nodeImages && window.__nodeImages.length) {
                window.__nodeImages.forEach(function (img) { fd.append("node_images[]", img.data); });
            }
            $.ajax({
                url: "../../ajax/technician/node_save.php",
                method: "POST",
                data: fd,
                processData: false,
                contentType: false,
                dataType: "json"
            })
                .done(function (res) {
                    if (res && res.success) {
                        showToast("success", res.message || "NAP submitted!");
                        setTimeout(function () { location.reload(); }, 700);
                    } else {
                        showToast("error", (res && res.message) || "Failed to save.");
                    }
                })
                .fail(function () { showToast("error", "Failed to save node."); });
        });

        $(document).on("click", ".node-img-view", function () {
            $("#lightboxImg").attr("src", $(this).attr("src"));
            new bootstrap.Modal(document.getElementById("lightboxModal")).show();
        });

        var map = null;
        var markersGroup = null;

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

        var COLOR_UNCONFIRMED = "#9ca3af";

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
                var isActive = row.data("active") === 1;

                if (isNaN(lat) || isNaN(lng)) return;

                nodeMap[id] = { id: id, name: name, type: type, lat: lat, lng: lng, color: color, parent_id: parentId };

                var icon = L.divIcon({
                    className: "nx-map-pin",
                    html: '<i class="bi bi-geo-alt-fill" style="font-size:1.4rem;color:' + COLOR_UNCONFIRMED + ';filter:drop-shadow(0 1px 3px rgba(0,0,0,.5));"></i>',
                    iconSize: [22, 30],
                    iconAnchor: [11, 30],
                    popupAnchor: [0, -26]
                });

                var popup = '<div class="fw-bold mb-1"><span class="badge" style="background:' + COLOR_UNCONFIRMED + ';color:#fff;font-size:.65rem;">Unconfirmed</span> ' + esc(name) + '</div>';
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
                        color: COLOR_UNCONFIRMED,
                        fillColor: COLOR_UNCONFIRMED,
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

        $("#btnNodeMap").on("click", function () {
            ensureMap();
            markersGroup.clearLayers();
            var nodeMap = {};
            var bounds = [];
            buildMapRows("#myNodesTable tbody tr", nodeMap, bounds);
            drawLines(nodeMap, bounds);

            $("#nodeMapModalLabel").text("My Nodes Map");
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
        });
    });
</script>
</body>
</html>