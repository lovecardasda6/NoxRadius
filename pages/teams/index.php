<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/auth.php';
require_once __DIR__ . '/../../helpers/csrf.php';
require_once __DIR__ . '/../../helpers/teams.php';
require_once __DIR__ . '/../../helpers/company.php';

auth_require_permission('teams.view');

$canManage = auth_can('teams.manage');

$teams = db_fetch_all(
    'SELECT t.id, t.name, t.description, t.branch_id, t.username, t.is_active,
            t.longitude, t.latitude,
            b.name AS branch_name,
            (SELECT COUNT(*) FROM team_members tm
             WHERE tm.team_id = t.id AND tm.deleted_at IS NULL) AS member_count
     FROM teams t
     LEFT JOIN branches b ON b.id = t.branch_id AND b.deleted_at IS NULL
     WHERE t.deleted_at IS NULL
     ORDER BY t.name'
);
$branches = db_fetch_all('SELECT id, name FROM branches WHERE deleted_at IS NULL ORDER BY name');

$pageTitle = 'Team';
$activePage = 'team-list';
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Team - <?= htmlspecialchars(company_name()) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link href="../../assets/css/dashboard.css" rel="stylesheet">
    <link href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" rel="stylesheet">
    <style>
        #teamMapModal .modal-dialog {
            width: 75vw;
            max-width: 75vw;
            height: 75vh;
            max-height: 75vh;
            margin: auto;
        }
        #teamMapModal .modal-content {
            display: flex;
            flex-direction: column;
            height: 100%;
        }
        #teamMapModal .modal-body {
            flex: 1 1 auto;
            padding: 0;
            overflow: hidden;
        }
        #teamMapModal .modal-body .row {
            height: 100%;
        }
        #teamMap {
            height: 100%;
            width: 100%;
            z-index: 1;
        }
        .tech-item {
            padding: 0.6rem 0.75rem;
            border-bottom: 1px solid var(--nx-border);
            cursor: pointer;
        }
        .tech-item:hover {
            background-color: rgba(37, 99, 235, 0.06);
        }
        .tech-item.active {
            background-color: rgba(37, 99, 235, 0.14);
            border-left: 3px solid #2563eb;
        }
        .tech-item .tech-name {
            font-weight: 600;
            font-size: 0.85rem;
        }
        .member-row {
            border-radius: 0.375rem;
            cursor: pointer;
        }
        .member-row:hover {
            background-color: rgba(37, 99, 235, 0.06);
        }
        .nx-map-pin {
            background: none;
            border: none;
        }
        @media (max-width: 991.98px) {
            #teamMapModal .modal-dialog {
                width: 90vw;
                max-width: 90vw;
                height: 90vh;
                max-height: 90vh;
                margin: 0;
            }
        }
    </style>
</head>
<body>

<?php include __DIR__ . '/../../templates/partials/sidebar.php'; ?>

<main class="main">
    <?php include __DIR__ . '/../../templates/partials/topbar.php'; ?>

    <div class="page-content">
        <div class="d-flex align-items-center justify-content-between mb-3">
            <span class="text-muted-c small">Field technician teams</span>
            <div class="d-flex gap-2">
                <button type="button" class="btn btn-outline-primary" id="locateTeamBtn" title="View team locations on a map">
                    <i class="bi bi-geo-alt-fill me-1"></i>Locate Team
                </button>
                <?php if ($canManage): ?>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#teamModal" id="addTeamBtn">
                        <i class="bi bi-plus-lg"></i> Add Team
                    </button>
                <?php endif; ?>
            </div>
        </div>

        <div class="card">
            <div class="card-header d-flex align-items-center justify-content-between">
                <span>Teams</span>
            </div>
            <div class="card-body p-4">
                <div class="table-responsive">
                    <table id="teamsTable" class="table table-hover align-middle mb-0 w-100">
                        <thead>
                            <tr>
                                <th style="width: 50px;">#</th>
                                <th>Name</th>
                                <th>Branch</th>
                                <th>Username</th>
                                <th>Members</th>
                                <th>GPS</th>
                                <th>Status</th>
                                <?php if ($canManage): ?><th style="width: 120px;">Actions</th><?php endif; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($teams as $team): ?>
                                <tr>
                                    <td></td>
                                    <td class="fw-semibold">
                                        <?= htmlspecialchars($team['name']) ?>
                                        <?php if ($team['description'] !== ''): ?>
                                            <div class="text-muted-c small"><?= htmlspecialchars($team['description']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= $team['branch_name'] !== null ? htmlspecialchars($team['branch_name']) : '<span class="text-muted-c">—</span>' ?></td>
                                    <td><?= $team['username'] !== null && $team['username'] !== '' ? htmlspecialchars($team['username']) : '<span class="text-muted-c">—</span>' ?></td>
                                    <td><?= (int) $team['member_count'] ?></td>
                                    <td class="text-muted-c small text-nowrap">
                                        <?php if ($team['latitude'] !== null && $team['longitude'] !== null): ?>
                                            <?= number_format((float) $team['latitude'], 6) ?>, <?= number_format((float) $team['longitude'], 6) ?>
                                        <?php else: ?>
                                            —
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php $active = (int) $team['is_active'] === 1; ?>
                                        <span class="badge bg-<?= $active ? 'success' : 'secondary' ?>"><?= $active ? 'Active' : 'Inactive' ?></span>
                                    </td>
                                    <?php if ($canManage): ?>
                                        <td>
                                            <div class="d-flex gap-1">
                                                <button class="icon-btn btn-edit"
                                                        data-id="<?= (int) $team['id'] ?>"
                                                        data-name="<?= htmlspecialchars($team['name']) ?>"
                                                        data-description="<?= htmlspecialchars($team['description']) ?>"
                                                        data-branch-id="<?= (int) ($team['branch_id'] ?? 0) ?>"
                                                        data-username="<?= htmlspecialchars((string) $team['username']) ?>"
                                                        data-latitude="<?= htmlspecialchars((string) $team['latitude']) ?>"
                                                        data-longitude="<?= htmlspecialchars((string) $team['longitude']) ?>"
                                                        data-status="<?= (int) $team['is_active'] ?>"
                                                        title="Edit">
                                                    <i class="bi bi-pencil"></i>
                                                </button>
                                                <button class="icon-btn btn-toggle"
                                                        data-id="<?= (int) $team['id'] ?>"
                                                        data-name="<?= htmlspecialchars($team['name']) ?>"
                                                        data-active="<?= (int) $team['is_active'] ?>"
                                                        data-bs-toggle="tooltip"
                                                        title="<?= $active ? 'Disable' : 'Enable' ?>">
                                                    <i class="bi <?= $active ? 'bi-toggle-on text-success' : 'bi-toggle-off' ?>"></i>
                                                </button>
                                            </div>
                                        </td>
                                    <?php endif; ?>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</main>

<div class="modal fade" id="teamModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form class="modal-content" id="teamForm" method="post" action="../../ajax/teams/save.php" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="id" id="teamId" value="">
            <div class="modal-header">
                <h5 class="modal-title" id="teamModalTitle">Add Team</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-7">
                        <label for="name" class="form-label">Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="name" name="name" required>
                    </div>
                    <div class="col-md-5">
                        <label for="branch_id" class="form-label">Branch <span class="text-danger">*</span></label>
                        <select class="form-select" id="branch_id" name="branch_id" required>
                            <option value="">— Select Branch —</option>
                            <?php foreach ($branches as $branch): ?>
                                <option value="<?= (int) $branch['id'] ?>"><?= htmlspecialchars($branch['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12">
                        <label for="description" class="form-label">Description</label>
                        <input type="text" class="form-control" id="description" name="description" maxlength="255">
                    </div>
                    <div class="col-md-6">
                        <label for="username" class="form-label">Username</label>
                        <input type="text" class="form-control" id="username" name="username" maxlength="100" autocomplete="off">
                        <div class="form-text">Used to sign in to the Team Portal.</div>
                    </div>
                    <div class="col-md-6">
                        <label for="password" class="form-label">Password</label>
                        <input type="password" class="form-control" id="password" name="password" maxlength="72" autocomplete="new-password">
                        <div class="form-text" id="passwordHelp">Leave blank on edit to keep the current password.</div>
                    </div>
                    <div class="col-md-6">
                        <label for="status" class="form-label">Status</label>
                        <select class="form-select" id="status" name="status">
                            <option value="1">Active</option>
                            <option value="0">Inactive</option>
                        </select>
                    </div>
                    <div class="col-md-6 gps-field" style="display:none;">
                        <label for="latitude" class="form-label">Latitude</label>
                        <input type="number" step="any" class="form-control" id="latitude" name="latitude" min="-90" max="90">
                    </div>
                    <div class="col-md-6 gps-field" style="display:none;">
                        <label for="longitude" class="form-label">Longitude</label>
                        <input type="number" step="any" class="form-control" id="longitude" name="longitude" min="-180" max="180">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary" id="teamSaveBtn">Save Team</button>
            </div>
        </form>
    </div>
</div>

<div id="nxToast"></div>

<div class="modal fade" id="teamMapModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <span class="modal-title"><i class="bi bi-geo-alt me-1"></i>Locate Team</span>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row g-0">
                    <div class="col-10 position-relative">
                        <div id="teamMap"></div>
                    </div>
                    <div class="col-2 d-flex flex-column border-start">
                        <div class="tech-panel-title px-3 py-2 fw-semibold border-bottom">
                            <i class="bi bi-people me-1"></i> Teams
                        </div>
                        <div class="flex-grow-1 overflow-auto" id="teamListWrap">
                            <div id="teamList"></div>
                        </div>
                        <div class="p-2 border-top small text-muted-c">Rose pins are team locations; gray pins are repair tickets (green when assigned to the selected team).</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="../../assets/js/team-location-map.js"></script>
<script src="../../assets/js/dashboard.js"></script>
<script src="../../assets/js/crud.js"></script>
<script>
    window.NX_CSRF = <?= json_encode(csrf_token()) ?>;
    window.BASE_URL = <?= json_encode(BASE_URL) ?>;
    initCrud('teams');

    $(function () {
        $("#locateTeamBtn").on("click", function () {
            if (window.NXTeamMap && typeof window.NXTeamMap.open === "function") {
                window.NXTeamMap.open({});
            }
        });
    });
</script>
</body>
</html>