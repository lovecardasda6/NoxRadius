<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/auth.php';
require_once __DIR__ . '/../../helpers/csrf.php';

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

$nodeTypes = ['NAP', 'OLT', 'ONU', 'Router', 'Switch', 'Splitter', 'Access Point', 'Server', 'Tower', 'Repeater', 'Gateway', 'Other'];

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
        <td><?= $node['latitude'] !== null && $node['longitude'] !== null ? htmlspecialchars((string) $node['latitude'] . ', ' . (string) $node['longitude']) : '<span class="text-muted-c">—</span>' ?></td>
        <td><span class="color-swatch" style="background-color: <?= htmlspecialchars($node['line_color']) ?>;"></span></td>
        <td><?= ($node['zone_name'] ?? '') !== '' ? htmlspecialchars($node['zone_name']) : '<span class="text-muted-c">—</span>' ?></td>
        <td>
            <?php $active = (int) $node['is_active'] === 1; ?>
            <span class="badge bg-<?= $active ? 'success' : 'secondary' ?>"><?= $active ? 'Active' : 'Inactive' ?></span>
        </td>
        <?php if ($canManage): ?>
            <td>
                <div class="d-flex gap-1">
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
    <title>Nodes - NoxRadius</title>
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
            <div>
                <span class="text-muted-c small">Manage network nodes</span>
                <?php if ($canManage && auth_user_role() !== 'admin'): ?>
                    <div class="text-muted-c small mt-1">Nodes you create will appear under Unconfirmed until an admin approves them.</div>
                <?php endif; ?>
            </div>
            <?php if ($canManage): ?>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#nodeModal" id="addNodeBtn">
                    <i class="bi bi-plus-lg"></i> Add Node
                </button>
            <?php endif; ?>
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
                        <span class="text-muted-c small">Created by field leaders / staff. Approve to move to the Nodes list.</span>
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
                    <div class="col-md-6 d-none" id="zoneFieldWrap">
                        <label for="zone_id" class="form-label">Zone</label>
                        <select class="form-select" id="zone_id" name="zone_id">
                            <option value="">No Zone</option>
                            <?php foreach ($zones as $z): ?>
                                <option value="<?= (int) $z['id'] ?>"><?= htmlspecialchars($z['zone_code']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <div class="form-text">Zone where this NAP is located.</div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-check form-switch mt-4">
                            <input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1" checked>
                            <label class="form-check-label" for="is_active">Is Active</label>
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

<script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="../../assets/js/dashboard.js"></script>
<script src="../../assets/js/crud.js"></script>
<script>
    window.NX_CSRF = <?= json_encode(csrf_token()) ?>;
    initCrud('nodes');

    function syncZoneField() {
        var isNap = ($("#type").val() || "").toUpperCase() === "NAP";
        $("#zoneFieldWrap").toggleClass("d-none", !isNap);
        if (!isNap) {
            $("#zone_id").val("");
        }
    }
    $("#type").on("change", syncZoneField);
    syncZoneField();
</script>
</body>
</html>
