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

$userId = (int) auth_user_id();

// A team leader / member sees the teams they belong to. Staff and admin can
// supervise any team (oversight fallback) when they are not assigned to one.
$teams = team_list_for_user($userId);
if ($teams === [] && auth_can('teams.manage')) {
    $teams = team_list_all_active();
}

$requestedTeamId = (int) ($_GET['team_id'] ?? 0);
$activeTeam = null;
if ($teams !== []) {
    $activeTeam = $teams[0];
    foreach ($teams as $team) {
        if ((int) $team['id'] === $requestedTeamId) {
            $activeTeam = $team;
            break;
        }
    }
}

$members = [];
$mapPoints = [];
$stats = ['members' => 0, 'today' => 0, 'overdue' => 0];

if ($activeTeam !== null) {
    $members = team_members_with_counts((int) $activeTeam['id']);
    $mapPoints = team_tickets_with_coords((int) $activeTeam['id']);
    $stats = [
        'members' => count($members),
        'today' => array_sum(array_column($members, 'today')),
        'overdue' => array_sum(array_column($members, 'overdue')),
    ];
}

$pageTitle = 'Team Leader Dashboard';
$activePage = 'team-leader';
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Team Leader Dashboard - <?= htmlspecialchars(company_name()) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" rel="stylesheet">
    <link href="../../assets/css/dashboard.css" rel="stylesheet">
    <style>
        #teamMap {
            height: 460px;
            width: 100%;
            z-index: 1;
        }
        .leaflet-popup-content {
            font-family: 'Inter', sans-serif;
            font-size: 0.85rem;
        }
        .leaflet-popup-content .team-ticket-subject {
            font-weight: 700;
            margin-bottom: 0.25rem;
        }
    </style>
</head>
<body>

<?php include __DIR__ . '/../../templates/partials/sidebar.php'; ?>

<main class="main">
    <?php include __DIR__ . '/../../templates/partials/topbar.php'; ?>

    <div class="page-content">
        <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap gap-2">
            <span class="text-muted-c small">Team workload for today's and overdue tickets</span>
            <?php if (count($teams) > 1): ?>
                <select class="form-select form-select-sm w-auto" id="teamSelector">
                    <?php foreach ($teams as $team): ?>
                        <option value="<?= (int) $team['id'] ?>" <?= $activeTeam !== null && (int) $team['id'] === (int) $activeTeam['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($team['name']) ?><?= ($team['branch_name'] ?? '') !== '' ? ' — ' . htmlspecialchars($team['branch_name']) : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            <?php endif; ?>
        </div>

        <?php if ($activeTeam === null): ?>
            <div class="card">
                <div class="card-body text-center py-5">
                    <i class="bi bi-people-fill fs-1 text-muted-c"></i>
                    <p class="text-muted-c mt-3 mb-0">You are not assigned to a team yet. Contact your administrator.</p>
                </div>
            </div>
        <?php else: ?>
            <div class="card mb-3">
                <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2">
                    <span><i class="bi bi-people-fill me-1"></i> <?= htmlspecialchars($activeTeam['name']) ?></span>
                    <span class="small text-muted-c">
                        <?php if (($activeTeam['branch_name'] ?? '') !== ''): ?>
                            <i class="bi bi-building me-1"></i><?= htmlspecialchars($activeTeam['branch_name']) ?>
                        <?php endif; ?>
                        <?php if (($activeTeam['description'] ?? '') !== ''): ?>
                            &middot; <?= htmlspecialchars($activeTeam['description']) ?>
                        <?php endif; ?>
                    </span>
                </div>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-6 col-md-4">
                    <div class="stat-tile">
                        <div class="stat-icon" style="background-color: #2563eb;">
                            <i class="bi bi-people-fill"></i>
                        </div>
                        <div class="stat-body">
                            <div class="stat-value"><?= (int) $stats['members'] ?></div>
                            <div class="stat-label">Team Members</div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-4">
                    <div class="stat-tile">
                        <div class="stat-icon" style="background-color: #0891b2;">
                            <i class="bi bi-calendar-check"></i>
                        </div>
                        <div class="stat-body">
                            <div class="stat-value"><?= (int) $stats['today'] ?></div>
                            <div class="stat-label">Today's Tickets</div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-4">
                    <div class="stat-tile">
                        <div class="stat-icon" style="background-color: #dc2626;">
                            <i class="bi bi-clock-history"></i>
                        </div>
                        <div class="stat-body">
                            <div class="stat-value"><?= (int) $stats['overdue'] ?></div>
                            <div class="stat-label">Overdue Tickets</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row g-3">
                <div class="col-12 col-lg-5">
                    <div class="card h-100">
                        <div class="card-header d-flex align-items-center justify-content-between">
                            <span><i class="bi bi-map me-1"></i> Team Ticket Map</span>
                            <span class="text-muted-c small"><?= count($mapPoints) ?> ticket<?= count($mapPoints) !== 1 ? 's' : '' ?></span>
                        </div>
                        <div class="card-body p-2">
                            <div id="teamMap"></div>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-lg-7">
                    <div class="card h-100">
                        <div class="card-header">
                            <span><i class="bi bi-person-badge me-1"></i> Team Members</span>
                        </div>
                        <div class="card-body p-4">
                            <div class="table-responsive">
                                <table id="teamMembersTable" class="table table-hover align-middle mb-0 w-100">
                                    <thead>
                                        <tr>
                                            <th style="width: 50px;">#</th>
                                            <th>Member</th>
                                            <th>Role</th>
                                            <th>Today</th>
                                            <th>Overdue</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($members as $member): ?>
                                            <tr>
                                                <td></td>
                                                <td class="fw-semibold">
                                                    <?= htmlspecialchars($member['name']) ?>
                                                    <?php if (($member['position'] ?? '') !== ''): ?>
                                                        <div class="text-muted-c small"><?= htmlspecialchars($member['position']) ?></div>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?php if ($member['team_role'] === 'team_leader'): ?>
                                                        <span class="badge bg-primary"><i class="bi bi-star-fill me-1"></i>Leader</span>
                                                    <?php else: ?>
                                                        <span class="badge bg-secondary">Member</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <span class="badge <?= (int) $member['today'] > 0 ? 'bg-info' : 'text-bg-light border' ?>">
                                                        <?= (int) $member['today'] ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <span class="badge <?= (int) $member['overdue'] > 0 ? 'bg-danger' : 'text-bg-light border' ?>">
                                                        <?= (int) $member['overdue'] ?>
                                                    </span>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                        <?php if (count($members) === 0): ?>
                                            <tr>
                                                <td colspan="5" class="text-center text-muted-c py-4">No team members.</td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</main>

<div id="nxToast"></div>

<script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="../../assets/js/dashboard.js"></script>
<script src="../../assets/js/crud.js"></script>
<script>
    window.NX_CSRF = <?= json_encode(csrf_token()) ?>;
    window.BASE_URL = <?= json_encode(BASE_URL) ?>;
    window.NX_TEAM_MAP = <?= json_encode(['points' => $mapPoints, 'members' => $members], JSON_UNESCAPED_UNICODE) ?>;
</script>
<script src="../../assets/js/team-leader-dashboard.js"></script>
<script>
    $(function () {
        if ($("#teamMembersTable").length) {
            CRUD.initTable("#teamMembersTable", {
                pageLength: 10,
                lengthChange: false,
                order: [[1, "asc"]]
            });
        }

        $("#teamSelector").on("change", function () {
            var teamId = $(this).val();
            if (teamId) {
                window.location.href = window.BASE_URL + "/pages/teams/leader-dashboard.php?team_id=" + teamId;
            }
        });
    });
</script>
</body>
</html>