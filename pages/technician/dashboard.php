<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/technician.php';
require_once __DIR__ . '/../../helpers/teams.php';
require_once __DIR__ . '/../../helpers/csrf.php';
require_once __DIR__ . '/../../helpers/company.php';

tech_require();

$isTeam = tech_is_team();
$me = tech_user();

if ($isTeam) {
    // Team login: the signed-in account is a team (teams table). Show the
    // team's fixed composition (team_members) and the tickets assigned to the
    // team, and broadcast the team's GPS onto its own longitude/latitude.
    $teamId = (int) tech_team_id();
    $team = db_fetch_one(
        'SELECT t.id, t.name, t.description, t.branch_id, t.longitude, t.latitude,
                b.name AS branch_name
         FROM teams t
         LEFT JOIN branches b ON b.id = t.branch_id AND b.deleted_at IS NULL
         WHERE t.id = :id AND t.deleted_at IS NULL',
        ['id' => $teamId]
    );
    if ($team === null) {
        tech_logout();
        header('Location: ' . BASE_URL . '/pages/technician/login.php');
        exit;
    }
    $todayComposition = team_composition();
    $candidates = technician_candidates();
    $assignedTodayIds = array_map(fn($r) => (int) $r['employee_id'], $todayComposition);

    $gpsEmployeeId = 0;
    $gpsEmployeeRole = '';
    foreach ($todayComposition as $row) {
        if ($row['team_role'] === 'team_leader') {
            $gpsEmployeeId = (int) $row['employee_id'];
            $gpsEmployeeRole = 'leader';
            break;
        }
    }
    if ($gpsEmployeeId === 0 && isset($todayComposition[0])) {
        $gpsEmployeeId = (int) $todayComposition[0]['employee_id'];
        $gpsEmployeeRole = 'member';
    }

    $stats = [];
    $stats['open'] = (int) (db_fetch_one('SELECT COUNT(*) AS c FROM tickets WHERE deleted_at IS NULL AND status IN ("open", "in_progress")')['c'] ?? 0);
    $stats['urgent'] = (int) (db_fetch_one('SELECT COUNT(*) AS c FROM tickets WHERE deleted_at IS NULL AND priority = "urgent" AND status IN ("open", "in_progress")')['c'] ?? 0);
    $stats['install'] = (int) (db_fetch_one('SELECT COUNT(*) AS c FROM tickets WHERE deleted_at IS NULL AND type = "install" AND status IN ("open", "in_progress")')['c'] ?? 0);
    $stats['mine'] = (int) (db_fetch_one('SELECT COUNT(*) AS c FROM tickets WHERE deleted_at IS NULL AND team_id = :tid AND status IN ("open", "in_progress")', ['tid' => $teamId])['c'] ?? 0);

    $recent = db_fetch_all(
        'SELECT t.id, t.subject, t.type, t.status, t.priority, t.category, t.scheduled_at, t.created_at,
                CONCAT(s.first_name, " ", s.last_name) AS subscriber_name
         FROM tickets t
         LEFT JOIN subscribers s ON s.id = t.subscriber_id AND s.deleted_at IS NULL
         WHERE t.deleted_at IS NULL AND t.team_id = :tid
         ORDER BY t.created_at DESC
         LIMIT 8',
        ['tid' => $teamId]
    );
} else {
    // Map the signed-in user to their employee record so we can show tickets
    // assigned specifically to this user.
    $myEmployee = db_fetch_one(
        'SELECT e.id FROM employees e WHERE e.user_id = :uid AND e.deleted_at IS NULL LIMIT 1',
        ['uid' => (int) $me['id']]
    );
    $myEmployeeId = (int) ($myEmployee['id'] ?? 0);

    // Today's team composition recorded by THIS logged-in user. Each team has
    // its own device + login, so by_user_id scopes the roster per team.
    $todayComposition = technician_today_for_user((int) $me['id']);
    $candidates = technician_candidates();
    $assignedTodayIds = array_map(fn($r) => (int) $r['employee_id'], $todayComposition);

    // Device GPS broadcasts are attributed to the current user when present,
    // otherwise to the first assigned member.
    $gpsEmployeeId = 0;
    $gpsEmployeeRole = '';
    foreach ($todayComposition as $row) {
        if ($row['team_role'] === 'leader') {
            $gpsEmployeeId = (int) $row['employee_id'];
            $gpsEmployeeRole = 'leader';
            break;
        }
    }
    if ($gpsEmployeeId === 0 && isset($todayComposition[0])) {
        $gpsEmployeeId = (int) $todayComposition[0]['employee_id'];
        $gpsEmployeeRole = 'member';
    }

    $stats = [];
    $stats['open'] = (int) (db_fetch_one('SELECT COUNT(*) AS c FROM tickets WHERE deleted_at IS NULL AND status IN ("open", "in_progress")')['c'] ?? 0);
    $stats['urgent'] = (int) (db_fetch_one('SELECT COUNT(*) AS c FROM tickets WHERE deleted_at IS NULL AND priority = "urgent" AND status IN ("open", "in_progress")')['c'] ?? 0);
    $stats['install'] = (int) (db_fetch_one('SELECT COUNT(*) AS c FROM tickets WHERE deleted_at IS NULL AND type = "install" AND status IN ("open", "in_progress")')['c'] ?? 0);
    $stats['mine'] = (int) (db_fetch_one('SELECT COUNT(*) AS c FROM tickets WHERE deleted_at IS NULL AND assigned_to = :eid AND status IN ("open", "in_progress")', ['eid' => $myEmployeeId])['c'] ?? 0);

    $recent = db_fetch_all(
        'SELECT t.id, t.subject, t.type, t.status, t.priority, t.category, t.scheduled_at, t.created_at,
                CONCAT(s.first_name, " ", s.last_name) AS subscriber_name
         FROM tickets t
         LEFT JOIN subscribers s ON s.id = t.subscriber_id AND s.deleted_at IS NULL
         WHERE t.deleted_at IS NULL
         ORDER BY t.created_at DESC
         LIMIT 8'
    );
}

$statCards = [
    ['label' => 'Open Tickets', 'value' => (string) $stats['open'], 'icon' => 'bi bi-life-preserver', 'color' => '#2563eb'],
    ['label' => 'Urgent', 'value' => (string) $stats['urgent'], 'icon' => 'bi bi-exclamation-triangle-fill', 'color' => '#dc2626'],
    ['label' => 'Installations', 'value' => (string) $stats['install'], 'icon' => 'bi bi-plus-square', 'color' => '#16a34a'],
    ['label' => 'My Assignments', 'value' => (string) $stats['mine'], 'icon' => 'bi bi-person-check', 'color' => '#7c3aed'],
];

$pageTitle = $isTeam ? 'Team Dashboard' : 'Field Leader Dashboard';
$activePage = 'tech-dashboard';
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Dashboard - <?= htmlspecialchars(company_name()) ?> Team</title>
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
        #offlineTicketMapModal .modal-dialog { width: 75vw; max-width: 75vw; height: 75vh; max-height: 75vh; margin: auto; }
        #offlineTicketMapModal .modal-content { display: flex; flex-direction: column; height: 100%; }
        #offlineTicketMapModal .modal-body { flex: 1 1 auto; padding: 0; overflow: hidden; }
        #offlineTicketMap { height: 100%; width: 100%; z-index: 1; }
        .nx-map-pin { background: none; border: none; }
        @media (max-width: 991.98px) {
            #offlineTicketMapModal .modal-dialog { width: 95vw; max-width: 95vw; height: 90vh; max-height: 90vh; margin: 0; }
        }
    </style>
</head>
<body>

<?php include __DIR__ . '/_sidebar.php'; ?>

<main class="main">
    <?php include __DIR__ . '/_topbar.php'; ?>

    <div class="page-content">
        <div class="row g-3 mb-3">
            <?php foreach ($statCards as $card): ?>
                <div class="col-6 col-md-4 col-xl-3">
                    <div class="stat-tile">
                        <div class="stat-icon" style="background-color: <?= htmlspecialchars($card['color']) ?>;">
                            <i class="<?= htmlspecialchars($card['icon']) ?>"></i>
                        </div>
                        <div class="stat-body">
                            <div class="stat-value"><?= htmlspecialchars($card['value']) ?></div>
                            <div class="stat-label"><?= htmlspecialchars($card['label']) ?></div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <?php if ($isTeam): ?>
            <div class="card mb-3">
                <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2">
                    <span><i class="bi bi-people-fill me-1"></i> Team Composition <span class="text-muted-c small">(<?= htmlspecialchars($team['name']) ?><?= $team['branch_name'] !== null ? ' · ' . htmlspecialchars($team['branch_name']) : '' ?>)</span></span>
                    <div class="d-flex gap-2 flex-wrap">
                        <button type="button" class="btn btn-sm btn-primary" id="selectLeaderBtn">
                            <i class="bi bi-star-fill me-1"></i> Select Team Leader
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-primary" id="selectMemberBtn">
                            <i class="bi bi-person-plus me-1"></i> Select Team Member
                        </button>
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="todayCompositionTable" class="table table-hover align-middle mb-0 w-100">
                            <thead>
                                <tr>
                                    <th style="width: 60px;">#</th>
                                    <th>Employee Name</th>
                                    <th>Team Role</th>
                                    <th class="text-end" style="width: 130px;">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($todayComposition !== []): ?>
                                    <?php foreach ($todayComposition as $row): ?>
                                        <tr>
                                            <td></td>
                                            <td class="fw-semibold"><?= htmlspecialchars($row['name']) ?></td>
                                            <td>
                                                <span class="badge <?= $row['team_role'] === 'team_leader' ? 'bg-primary' : 'bg-secondary' ?>">
                                                    <i class="bi <?= $row['team_role'] === 'team_leader' ? 'bi-star-fill' : 'bi-person-fill' ?> me-1"></i>
                                                    <?= $row['team_role'] === 'team_leader' ? 'Leader' : 'Member' ?>
                                                </span>
                                            </td>
                                            <td class="text-end">
                                                <button class="btn btn-sm btn-outline-danger btn-remove-tech"
                                                        data-id="<?= (int) $row['employee_id'] ?>"
                                                        data-name="<?= htmlspecialchars($row['name']) ?>"
                                                        title="Remove from composition">
                                                    <i class="bi bi-x-lg"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="form-text mt-2">Update the on-duty team composition. Select a member or leader to change it.</div>
                </div>
            </div>
        <?php else: ?>
            <div class="card mb-3">
                <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2">
                    <span><i class="bi bi-calendar-check me-1"></i> Today's Composition <span class="text-muted-c small">(<?= htmlspecialchars(date('F j, Y')) ?>)</span></span>
                    <div class="d-flex gap-2 flex-wrap">
                        <button type="button" class="btn btn-sm btn-primary" id="selectLeaderBtn">
                            <i class="bi bi-star-fill me-1"></i> Select Team Leader
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-primary" id="selectMemberBtn">
                            <i class="bi bi-person-plus me-1"></i> Select Team Member
                        </button>
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="todayCompositionTable" class="table table-hover align-middle mb-0 w-100">
                            <thead>
                                <tr>
                                    <th style="width: 60px;">#</th>
                                    <th>Employee Name</th>
                                    <th>Team Role</th>
                                    <th class="text-end" style="width: 130px;">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($todayComposition !== []): ?>
                                    <?php foreach ($todayComposition as $row): ?>
                                        <tr>
                                            <td></td>
                                            <td class="fw-semibold"><?= htmlspecialchars($row['name']) ?></td>
                                            <td>
                                                <span class="badge <?= $row['team_role'] === 'leader' ? 'bg-primary' : 'bg-secondary' ?>">
                                                    <i class="bi <?= $row['team_role'] === 'leader' ? 'bi-star-fill' : 'bi-person-fill' ?> me-1"></i>
                                                    <?= $row['team_role'] === 'leader' ? 'Leader' : 'Member' ?>
                                                </span>
                                            </td>
                                            <td class="text-end">
                                                <button class="btn btn-sm btn-outline-danger btn-remove-tech"
                                                        data-id="<?= (int) $row['employee_id'] ?>"
                                                        data-name="<?= htmlspecialchars($row['name']) ?>"
                                                        title="Remove from today">
                                                    <i class="bi bi-x-lg"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="form-text mt-2">The on-duty team for today, as set from this device. Re-select a member or leader to change it.</div>
                </div>
            </div>
        <?php endif; ?>

        <div class="card mb-3">
            <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2">
                <span><i class="bi bi-geo-alt-fill me-1"></i> Team Location Broadcast</span>
                <span class="text-muted-c small">Refreshes every 5 minutes</span>
            </div>
            <div class="card-body">
                <div class="d-flex flex-wrap gap-4 align-items-center">
                    <div>
                        <div class="text-muted-c small">Current location</div>
                        <div class="fw-semibold" id="gpsCoordsText">Waiting for GPS...</div>
                    </div>
                    <div>
                        <div class="text-muted-c small">Last broadcast</div>
                        <div class="fw-semibold" id="gpsLastText">Never</div>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-primary" id="gpsSendNowBtn">
                        <i class="bi bi-send me-1"></i> Broadcast now
                    </button>
                </div>
                <div class="form-text mt-2">The device captures its initial position when you save the composition and re-broadcasts its location every 5 minutes while the page is open.</div>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2">
                <span><i class="bi bi-cloud-download me-1"></i> Offline Ticket Locations</span>
                <div class="d-flex gap-2 flex-wrap">
                    <button class="btn btn-sm btn-primary" id="btnDownloadTickets" title="Download ticket locations for offline use">
                        <i class="bi bi-arrow-down-circle me-1"></i> Download Tickets
                    </button>
                    <button class="btn btn-sm btn-outline-secondary" id="btnRefreshTickets" title="Refresh ticket data from server">
                        <i class="bi bi-arrow-repeat me-1"></i> Refresh
                    </button>
                    <button class="btn btn-sm btn-outline-primary" id="btnViewOfflineMap" title="View downloaded ticket locations on map">
                        <i class="bi bi-map me-1"></i> Ticket Location Map
                    </button>
                </div>
            </div>
            <div class="card-body">
                <div id="offlineStatus" class="mb-2"></div>
                <div class="form-text">Download ticket locations before heading to areas with no internet. Saved ticket data is stored on this device and available offline.</div>
            </div>
        </div>

        <div class="card">
            <div class="card-header d-flex align-items-center justify-content-between">
                <span><i class="bi bi-clock-history me-1"></i> Recent Tickets</span>
                <a href="tickets.php" class="btn btn-sm btn-outline-primary">View All</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Subject</th>
                                <th>Type</th>
                                <th>Status</th>
                                <th>Priority</th>
                                <th>Created</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent as $t): ?>
                                <tr>
                                    <td class="fw-semibold"><?= htmlspecialchars($t['subject']) ?></td>
                                    <td>
                                        <span class="badge bg-<?= $t['type'] === 'install' ? 'info' : 'secondary' ?>"><?= htmlspecialchars($t['type']) ?></span>
                                    </td>
                                    <td>
                                        <?php $sb = match ($t['status']) { 'open' => 'primary', 'in_progress' => 'warning', 'resolved' => 'success', 'closed' => 'secondary', default => 'secondary' }; ?>
                                        <span class="badge bg-<?= $sb ?>"><?= htmlspecialchars(str_replace('_', ' ', $t['status'])) ?></span>
                                    </td>
                                    <td>
                                        <?php $pb = match ($t['priority']) { 'low' => 'secondary', 'medium' => 'info', 'high' => 'warning', 'urgent' => 'danger', default => 'secondary' }; ?>
                                        <span class="badge bg-<?= $pb ?>"><?= htmlspecialchars($t['priority']) ?></span>
                                    </td>
                                    <td><?= htmlspecialchars(date('d/m/Y H:i', strtotime((string) $t['created_at']))) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (empty($recent)): ?>
                                <tr><td colspan="5" class="text-center text-muted-c py-4">No tickets yet.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</main>

<div class="modal fade" id="techPickerModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <span class="modal-title"><i class="bi bi-people-fill me-1"></i> <span id="techPickerTitle">Select Team Member</span></span>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <input type="text" class="form-control mb-3" id="techPickerSearch" placeholder="Search by name or position..." autocomplete="off">
                <div class="table-responsive" style="max-height: 340px; overflow-y: auto;">
                    <table class="table table-sm table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th style="width: 50px;">#</th>
                                <th>Employee</th>
                                <th>Position</th>
                                <th>Branch</th>
                                <th class="text-center" style="width: 100px;">Select</th>
                            </tr>
                        </thead>
                        <tbody id="techPickerBody"></tbody>
                    </table>
                </div>
                <div class="form-text mt-2" id="techPickerHint"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
            </div>
        </div>
    </div>
</div>

<div id="nxToast"></div>

<div class="modal fade" id="offlineTicketMapModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h6 class="modal-title">Offline Ticket Locations</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div id="offlineTicketMap"></div>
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
<script src="../../assets/js/technician.js"></script>
<script src="../../assets/js/offline-tickets.js"></script>
<script src="../../assets/js/pwa-register.js"></script>
<script>
    window.NX_CSRF = <?= json_encode(csrf_token()) ?>;
    window.NX_COMPOSITION_URL = "<?= htmlspecialchars(BASE_URL) ?>/ajax/technician/<?= $isTeam ? 'roster_save' : 'composition_save' ?>.php";
    window.NX_LOCATION_URL = "<?= htmlspecialchars(BASE_URL) ?>/ajax/technician/location_update.php";
    window.NX_GPS_INTERVAL_MS = 300000;
    window.NX_GPS_EMPLOYEE_ID = <?= (int) $gpsEmployeeId ?>;
    window.NX_GPS_EMPLOYEE_ROLE = <?= json_encode($gpsEmployeeRole) ?>;
    window.NX_GPS_TEAM_MODE = <?= $isTeam ? 'true' : 'false' ?>;
    window.NX_TEAM_ID = <?= $isTeam ? (int) tech_team_id() : 0 ?>;
    window.NX_TODAY_COMPOSITION = <?= json_encode(array_map(function ($r) {
        $empId = (int) ($r['employee_id'] ?? 0);
        return ['id' => $empId, 'employee_id' => $empId, 'name' => (string) ($r['name'] ?? ''), 'role' => ($r['team_role'] ?? 'member') === 'team_leader' ? 'leader' : 'member'];
    }, $todayComposition)) ?>;
    window.NX_TECH_CANDIDATES = <?= json_encode(array_map(function ($c) {
        return [
            'id' => (int) $c['id'],
            'name' => $c['name'],
            'position' => (string) ($c['position'] ?? ''),
            'branch_name' => (string) ($c['branch_name'] ?? 'Unassigned'),
        ];
    }, $candidates)) ?>;
</script>
</body>
</html>