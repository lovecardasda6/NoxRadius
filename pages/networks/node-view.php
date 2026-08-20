<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/auth.php';
require_once __DIR__ . '/../../helpers/csrf.php';
require_once __DIR__ . '/../../helpers/validation.php';
require_once __DIR__ . '/../../helpers/audit.php';
require_once __DIR__ . '/../../helpers/company.php';

auth_require_permission('networks.view');

$canManage = auth_can('networks.manage');

$id = (int) ($_GET['id'] ?? 0);

$node = db_fetch_one(
    'SELECT n.*, p.name AS parent_name, z.zone_code AS zone_name
     FROM nodes n
     LEFT JOIN nodes p ON p.id = n.parent_id
     LEFT JOIN zones z ON z.id = n.zone_id AND z.deleted_at IS NULL
     WHERE n.id = :id AND n.deleted_at IS NULL',
    ['id' => $id]
);

if ($node === null) {
    header('Location: nodes.php');
    exit;
}

$images = db_fetch_all(
    'SELECT id, image_data, file_name, mime_type
     FROM node_images
     WHERE node_id = :node_id AND deleted_at IS NULL
     ORDER BY id ASC',
    ['node_id' => $node['id']]
);

$nodeTypes = ['NAP', 'OLT', 'ONU', 'Router', 'Switch', 'Splitter', 'Access Point', 'Server', 'Tower', 'Repeater', 'Gateway', 'Other'];
$zones = db_fetch_all('SELECT id, zone_code FROM zones WHERE deleted_at IS NULL ORDER BY zone_code');
$parentNodeOptions = db_fetch_all(
    'SELECT id, name, type FROM nodes WHERE id != :id AND deleted_at IS NULL ORDER BY name',
    ['id' => $node['id']]
);

$pageTitle = 'Node - ' . $node['name'];
$activePage = 'nodes';

$h = function (mixed $value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};

$fmt = function (mixed $value): string {
    return $value !== null && $value !== '' ? htmlspecialchars((string) $value) : '—';
};

$active = (int) $node['is_active'] === 1;
$statusBadge = $active ? '<span class="badge bg-success">Active</span>' : '<span class="badge bg-secondary">Inactive</span>';
$approvedBadge = (int) $node['is_approved'] === 1
    ? '<span class="badge bg-success">Approved</span>'
    : '<span class="badge bg-warning text-dark">Unconfirmed</span>';

$gps = '';
if ($node['latitude'] !== null && $node['longitude'] !== null) {
    $gps = rtrim(rtrim((string) $node['latitude'], '0'), '.') . ', ' . rtrim(rtrim((string) $node['longitude'], '0'), '.');
}

$mapLink = '';
if ($node['latitude'] !== null && $node['longitude'] !== null) {
    $mapLink = 'https://www.google.com/maps?q=' . rawurlencode((string) $node['latitude'] . ',' . (string) $node['longitude']);
}
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $h($node['name']) ?> - <?= htmlspecialchars(company_name()) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="../../assets/css/dashboard.css" rel="stylesheet">
    <style>
        .node-img-thumb { width: 120px; height: 120px; object-fit: cover; border-radius: .5rem; cursor: pointer; border: 2px solid transparent; transition: border-color .2s; }
        .node-img-thumb:hover { border-color: var(--bs-primary); }
        .node-img-wrap { position: relative; display: inline-block; }
        .node-img-wrap .btn-remove-img { position: absolute; top: -6px; right: -6px; border-radius: 50%; line-height: 1; }
        #lightboxModal .modal-body img { max-width: 100%; max-height: 80vh; object-fit: contain; }
    </style>
</head>
<body>

<?php include __DIR__ . '/../../templates/partials/sidebar.php'; ?>

<main class="main">
    <?php include __DIR__ . '/../../templates/partials/topbar.php'; ?>

    <div class="page-content">
        <div class="d-flex align-items-center justify-content-between mb-3">
            <span class="text-muted-c small">Networks &rsaquo; Nodes &rsaquo; <strong><?= $h($node['name']) ?></strong></span>
            <div class="d-flex gap-2">
                <?php if ($canManage): ?>
                    <button type="submit" class="btn btn-primary" id="nodeEditSaveBtn" form="nodeEditForm">
                        <i class="bi bi-check-lg"></i> Save Changes
                    </button>
                <?php endif; ?>
                <a href="nodes.php" class="btn btn-outline-secondary">
                    <i class="bi bi-arrow-left"></i> Back to Nodes
                </a>
            </div>
        </div>

        <div class="card mb-4">
            <div class="card-header d-flex align-items-center justify-content-between">
                <span><i class="bi bi-diagram-2 me-1"></i> Node Details</span>
                <div class="d-flex gap-2">
                    <?= $approvedBadge ?>
                    <?= $statusBadge ?>
                </div>
            </div>
            <div class="card-body">
                <?php if ($canManage): ?>
                <form id="nodeEditForm" novalidate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int) $node['id'] ?>">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="edit_name" class="form-label">Node Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="edit_name" name="name" value="<?= $h($node['name']) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label for="edit_type" class="form-label">Type <span class="text-danger">*</span></label>
                            <select class="form-select" id="edit_type" name="type" required>
                                <option value="">Select type</option>
                                <?php foreach ($nodeTypes as $t): ?>
                                    <option value="<?= htmlspecialchars($t) ?>"<?= $node['type'] === $t ? ' selected' : '' ?>><?= htmlspecialchars($t) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="edit_parent_id" class="form-label">Parent Node</label>
                            <select class="form-select" id="edit_parent_id" name="parent_id">
                                <option value="">No Parent</option>
                                <?php foreach ($parentNodeOptions as $pn): ?>
                                    <option value="<?= (int) $pn['id'] ?>"<?= (int) ($node['parent_id'] ?? 0) === (int) $pn['id'] ? ' selected' : '' ?>><?= htmlspecialchars($pn['name']) ?> (<?= htmlspecialchars($pn['type']) ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="edit_ports" class="form-label">Number of Ports</label>
                            <input type="number" class="form-control" id="edit_ports" name="ports" min="0" step="1" value="<?= $node['ports'] !== null ? (int) $node['ports'] : '' ?>">
                        </div>
                        <div class="col-md-6">
                            <label for="edit_in_reading" class="form-label">In Reading (dBm)</label>
                            <input type="number" class="form-control" id="edit_in_reading" name="in_reading" step="0.01" value="<?= $node['in_reading'] !== null ? htmlspecialchars((string) $node['in_reading']) : '' ?>">
                        </div>
                        <div class="col-md-6">
                            <label for="edit_out_reading" class="form-label">Out Reading (dBm)</label>
                            <input type="number" class="form-control" id="edit_out_reading" name="out_reading" step="0.01" value="<?= $node['out_reading'] !== null ? htmlspecialchars((string) $node['out_reading']) : '' ?>">
                        </div>
                        <div class="col-md-6">
                            <label for="edit_port_reading" class="form-label">Port Reading (dBm)</label>
                            <input type="number" class="form-control" id="edit_port_reading" name="port_reading" step="1" value="<?= $node['port_reading'] !== null ? (int) $node['port_reading'] : '' ?>">
                        </div>
                        <div class="col-md-6">
                            <label for="edit_coverage_m" class="form-label">Coverage (m)</label>
                            <input type="number" class="form-control" id="edit_coverage_m" name="coverage_m" min="0" step="0.01" value="<?= $node['coverage_m'] !== null ? htmlspecialchars((string) $node['coverage_m']) : '' ?>">
                        </div>
                        <div class="col-md-6">
                            <label for="edit_latitude" class="form-label">Latitude</label>
                            <input type="text" class="form-control" id="edit_latitude" name="latitude" value="<?= $node['latitude'] !== null ? htmlspecialchars((string) $node['latitude']) : '' ?>">
                        </div>
                        <div class="col-md-6">
                            <label for="edit_longitude" class="form-label">Longitude</label>
                            <input type="text" class="form-control" id="edit_longitude" name="longitude" value="<?= $node['longitude'] !== null ? htmlspecialchars((string) $node['longitude']) : '' ?>">
                        </div>
                        <div class="col-md-6">
                            <label for="edit_line_color" class="form-label">Line Color <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="color" class="form-control form-control-color" id="edit_line_color" name="line_color" value="<?= $h($node['line_color']) ?>" required>
                                <input type="text" class="form-control" id="edit_line_color_hex" value="<?= $h($node['line_color']) ?>" maxlength="7">
                            </div>
                        </div>
                        <div class="col-md-6" id="editZoneWrap">
                            <label for="edit_zone_id" class="form-label">Zone</label>
                            <select class="form-select" id="edit_zone_id" name="zone_id">
                                <option value="">No Zone</option>
                                <?php foreach ($zones as $z): ?>
                                    <option value="<?= (int) $z['id'] ?>"<?= (int) ($node['zone_id'] ?? 0) === (int) $z['id'] ? ' selected' : '' ?>><?= htmlspecialchars($z['zone_code']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <div class="form-check form-switch mt-4">
                                <input class="form-check-input" type="checkbox" id="edit_is_active" name="is_active" value="1"<?= $active ? ' checked' : '' ?>>
                                <label class="form-check-label" for="edit_is_active">Is Active</label>
                            </div>
                        </div>
                        <div class="col-12">
                            <label for="edit_note" class="form-label">Note</label>
                            <textarea class="form-control" id="edit_note" name="note" rows="2"><?= $h($node['note'] ?? '') ?></textarea>
                        </div>
                    </div>
                </form>
                <?php else: ?>
                <div class="row g-3">
                    <div class="col-md-6 mb-3">
                        <div class="text-muted-c small text-uppercase">Node Name</div>
                        <div class="fw-medium"><code class="fw-semibold"><?= $h($node['name']) ?></code></div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <div class="text-muted-c small text-uppercase">Type</div>
                        <div class="fw-medium"><?= $fmt($node['type']) ?></div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <div class="text-muted-c small text-uppercase">Parent Node</div>
                        <div class="fw-medium"><?= $fmt($node['parent_name']) ?></div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <div class="text-muted-c small text-uppercase">Number of Ports</div>
                        <div class="fw-medium"><?= $node['ports'] !== null ? (string) (int) $node['ports'] : '—' ?></div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <div class="text-muted-c small text-uppercase">In Reading (dBm)</div>
                        <div class="fw-medium"><?= $fmt($node['in_reading']) ?></div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <div class="text-muted-c small text-uppercase">Out Reading (dBm)</div>
                        <div class="fw-medium"><?= $fmt($node['out_reading']) ?></div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <div class="text-muted-c small text-uppercase">Port Reading (dBm)</div>
                        <div class="fw-medium"><?= $fmt($node['port_reading']) ?></div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <div class="text-muted-c small text-uppercase">Coverage (m)</div>
                        <div class="fw-medium"><?= $fmt($node['coverage_m']) ?></div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <div class="text-muted-c small text-uppercase">Zone</div>
                        <div class="fw-medium"><?= $fmt($node['zone_name']) ?></div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <div class="text-muted-c small text-uppercase">Connection Line Color</div>
                        <div class="fw-medium"><span class="color-swatch" style="background-color:<?= $h($node['line_color']) ?>;"></span> <code><?= $h($node['line_color']) ?></code></div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <div class="text-muted-c small text-uppercase">GPS Coordinates</div>
                        <div class="fw-medium">
                            <?php if ($gps !== ''): ?>
                                <?= $h($gps) ?>
                                <?php if ($mapLink): ?>
                                    <a href="<?= $mapLink ?>" target="_blank" class="ms-2 small" title="Open in Google Maps"><i class="bi bi-map"></i></a>
                                <?php endif; ?>
                            <?php else: ?>
                                —
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="col-12 mb-3">
                        <div class="text-muted-c small text-uppercase">Note</div>
                        <div class="fw-medium"><?= $fmt($node['note']) ?></div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="card mb-4">
            <div class="card-header d-flex align-items-center justify-content-between">
                <span><i class="bi bi-images me-1"></i> Photos (<?= count($images) ?>)</span>
                <?php if ($canManage): ?>
                    <div>
                        <label for="nodeViewImgInput" class="btn btn-sm btn-outline-primary mb-0">
                            <i class="bi bi-camera"></i> Add Images
                        </label>
                        <input type="file" id="nodeViewImgInput" class="d-none" accept="image/*" multiple>
                    </div>
                <?php endif; ?>
            </div>
            <div class="card-body">
                <div class="d-flex flex-wrap gap-3" id="nodeViewImageGrid">
                    <?php foreach ($images as $img): ?>
                        <div class="node-img-wrap" data-img-id="<?= (int) $img['id'] ?>">
                            <img src="<?= $h($img['image_data']) ?>" alt="<?= $h($img['file_name']) ?>" class="node-img-thumb node-img-view" loading="lazy">
                            <?php if ($canManage): ?>
                                <button type="button" class="btn btn-sm btn-danger btn-remove-img" data-img-id="<?= (int) $img['id'] ?>" title="Remove">
                                    <i class="bi bi-x"></i>
                                </button>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                    <?php if (empty($images)): ?>
                        <div class="text-muted-c" id="nodeViewNoImages">No photos uploaded yet.</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="text-muted-c small">Created: <strong><?= $node['created_at'] !== null ? $h(date('d/m/Y H:i', strtotime((string) $node['created_at']))) : '—' ?></strong></div>
                    </div>
                    <div class="col-md-6">
                        <div class="text-muted-c small">Updated: <strong><?= ($node['updated_at'] ?? null) !== null ? $h(date('d/m/Y H:i', strtotime((string) $node['updated_at']))) : '—' ?></strong></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<div class="modal fade" id="lightboxModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content bg-transparent border-0">
            <div class="modal-header py-1 border-0">
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-center p-0">
                <img id="lightboxImg" src="" alt="Photo">
            </div>
        </div>
    </div>
</div>

<div id="nxToast"></div>

<script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="../../assets/js/dashboard.js"></script>
<script src="../../assets/js/crud.js"></script>
<script>
    window.NX_CSRF = <?= json_encode(csrf_token()) ?>;
    var NX_NODE_ID = <?= (int) $node['id'] ?>;

    $(function () {
        function showToast(type, msg) {
            if (typeof CRUD !== "undefined" && CRUD.toast) {
                CRUD.toast(type, msg);
                return;
            }
            var el = document.getElementById("nxToast");
            if (el && typeof Swal !== "undefined") {
                Swal.fire({ toast: true, position: "top-end", icon: type === "success" ? "success" : "error", title: msg, showConfirmButton: false, timer: 2500 });
            }
        }

        function syncEditZoneField() {
            var isNap = ($("#edit_type").val() || "").toUpperCase() === "NAP";
            $("#editZoneWrap").toggleClass("d-none", !isNap);
            if (!isNap) { $("#edit_zone_id").val(""); }
        }
        $("#edit_type").on("change", syncEditZoneField);
        syncEditZoneField();

        $("#edit_line_color").on("input", function () {
            $("#edit_line_color_hex").val($(this).val());
        });
        $("#edit_line_color_hex").on("input", function () {
            var val = $(this).val();
            if (/^#[0-9a-fA-F]{6}$/.test(val)) {
                $("#edit_line_color").val(val);
            }
        });

        $("#nodeEditForm").on("submit", function (e) {
            e.preventDefault();
            var fd = new FormData(this);
            fd.append("csrf_token", window.NX_CSRF);
            var btn = $("#nodeEditSaveBtn").prop("disabled", true);
            $.ajax({
                url: "../../ajax/networks/save.php",
                method: "POST",
                data: fd,
                processData: false,
                contentType: false,
                dataType: "json"
            })
                .done(function (res) {
                    if (res && res.success) {
                        showToast("success", "Node updated!");
                        setTimeout(function () { location.reload(); }, 700);
                    } else {
                        showToast("error", (res && res.message) || "Failed to save.");
                        btn.prop("disabled", false);
                    }
                })
                .fail(function () {
                    showToast("error", "Failed to save node.");
                    btn.prop("disabled", false);
                });
        });

        $(document).on("click", ".node-img-view", function () {
            var src = $(this).attr("src");
            $("#lightboxImg").attr("src", src);
            var modal = new bootstrap.Modal(document.getElementById("lightboxModal"));
            modal.show();
        });

        var viewImgInput = document.getElementById("nodeViewImgInput");
        if (viewImgInput) {
            viewImgInput.addEventListener("change", function () {
                var files = Array.prototype.slice.call(viewImgInput.files || []);
                if (files.length === 0) return;
                var remaining = 5 - $(".node-img-wrap").length;
                if (files.length > remaining) {
                    showToast("error", "Maximum 5 images allowed. Only " + remaining + " can be added.");
                    files = files.slice(0, remaining);
                }
                var fd = new FormData();
                fd.append("csrf_token", window.NX_CSRF);
                fd.append("id", NX_NODE_ID);
                files.forEach(function (file) {
                    if (!/^image\//.test(file.type)) return;
                    fd.append("node_images[]", file);
                });
                if (!fd.has("node_images[]")) return;
                $.ajax({
                    url: "../../ajax/networks/node_image_upload.php",
                    method: "POST",
                    data: fd,
                    processData: false,
                    contentType: false,
                    dataType: "json"
                })
                    .done(function (res) {
                        if (res && res.success) {
                            showToast("success", "Images uploaded!");
                            setTimeout(function () { location.reload(); }, 700);
                        } else {
                            showToast("error", (res && res.message) || "Failed to upload.");
                        }
                    })
                    .fail(function () {
                        showToast("error", "Failed to upload images.");
                    });
                viewImgInput.value = "";
            });
        }

        $(document).on("click", ".btn-remove-img", function (e) {
            e.stopPropagation();
            var btn = $(this);
            var imgId = btn.data("img-id");
            if (typeof Swal !== "undefined") {
                Swal.fire({
                    title: "Remove photo?",
                    icon: "warning",
                    showCancelButton: true,
                    confirmButtonColor: "#dc3545",
                    confirmButtonText: "Yes, remove"
                }).then(function (result) {
                    if (!result.isConfirmed) return;
                    removeNodeImage(imgId, btn);
                });
            } else {
                if (confirm("Remove this photo?")) {
                    removeNodeImage(imgId, btn);
                }
            }
        });

        function removeNodeImage(imgId, btnEl) {
            $.ajax({
                url: "../../ajax/networks/node_image_delete.php",
                method: "POST",
                data: { csrf_token: window.NX_CSRF, id: imgId, node_id: NX_NODE_ID },
                dataType: "json"
            })
                .done(function (res) {
                    if (res && res.success) {
                        btnEl.closest(".node-img-wrap").fadeOut(200, function () { $(this).remove(); });
                        showToast("success", "Photo removed.");
                    } else {
                        showToast("error", (res && res.message) || "Failed to remove.");
                    }
                })
                .fail(function () {
                    showToast("error", "Failed to remove photo.");
                });
        }
    });
</script>
</body>
</html>