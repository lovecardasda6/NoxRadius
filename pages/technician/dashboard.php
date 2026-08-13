<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/technician.php';
require_once __DIR__ . '/../../helpers/teams.php';
require_once __DIR__ . '/../../helpers/csrf.php';

tech_require();

// Map the signed-in user to their employee record so we can show tickets
// assigned specifically to this field leader.
$me = tech_user();
$myEmployee = db_fetch_one(
    'SELECT e.id FROM employees e WHERE e.user_id = :uid AND e.deleted_at IS NULL LIMIT 1',
    ['uid' => (int) $me['id']]
);
$myEmployeeId = (int) ($myEmployee['id'] ?? 0);

// Current team composition (persistent, not date-based). Leaders and members
// are both optional - on some days nobody may be on duty.
$roster = team_composition();
$rosterLeaders = team_roster_by_role(['field_leader']);
$rosterMembers = team_roster_by_role(['technician']);
$rosterLeaderId = 0;
$rosterMemberIds = [];
foreach ($roster as $row) {
    if ($row['team_role'] === 'team_leader') {
        $rosterLeaderId = (int) $row['employee_id'];
    } else {
        $rosterMemberIds[] = (int) $row['employee_id'];
    }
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

$statCards = [
    ['label' => 'Open Tickets', 'value' => (string) $stats['open'], 'icon' => 'bi bi-life-preserver', 'color' => '#2563eb'],
    ['label' => 'Urgent', 'value' => (string) $stats['urgent'], 'icon' => 'bi bi-exclamation-triangle-fill', 'color' => '#dc2626'],
    ['label' => 'Installations', 'value' => (string) $stats['install'], 'icon' => 'bi bi-plus-square', 'color' => '#16a34a'],
    ['label' => 'My Assignments', 'value' => (string) $stats['mine'], 'icon' => 'bi bi-person-check', 'color' => '#7c3aed'],
];

$pageTitle = 'Field Leader Dashboard';
$activePage = 'tech-dashboard';
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Dashboard - NoxRadius Field</title>
    <meta name="theme-color" content="#0f172a">
    <link rel="manifest" href="../../assets/pwa/manifest.json">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="../../assets/css/dashboard.css" rel="stylesheet">
    <link href="../../assets/css/technician.css" rel="stylesheet">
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

        <div class="card mb-3">
            <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2">
                <span><i class="bi bi-people-fill me-1"></i> Team Composition</span>
                <span class="text-muted-c small">Persistent &mdash; not tied to a date</span>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-12 col-md-4">
                        <div class="border rounded p-3 h-100" style="background-color: rgba(13,110,253,0.04);">
                            <label for="leader_id" class="form-label fw-semibold">
                                <i class="bi bi-star-fill text-primary me-1"></i>Team Leader <span class="text-muted-c">(optional)</span>
                            </label>
                            <select class="form-select" id="leader_id" name="leader_id">
                                <option value="">— No leader on duty —</option>
                                <?php foreach ($rosterLeaders as $emp): ?>
                                    <option value="<?= (int) $emp['id'] ?>" <?= (int) $emp['id'] === $rosterLeaderId ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($emp['name']) ?><?= ($emp['position'] ?? '') !== '' ? ' — ' . htmlspecialchars($emp['position']) : '' ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="form-text mt-2">Only employees with a field_leader account appear here.</div>
                        </div>
                    </div>
                    <div class="col-12 col-md-8">
                        <label class="form-label fw-semibold">
                            <i class="bi bi-person-fill text-secondary me-1"></i>Team Members <span class="text-muted-c">(optional)</span>
                        </label>
                        <div class="table-responsive border rounded" id="member_ids">
                            <table class="table table-sm table-hover align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th style="width: 50px;">#</th>
                                        <th>Name</th>
                                        <th>Position</th>
                                        <th class="text-center" style="width: 90px;">Member</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($rosterMembers !== []): ?>
                                        <?php $pos = 1; foreach ($rosterMembers as $emp): ?>
                                            <tr>
                                                <td class="text-muted-c"><?= $pos++ ?></td>
                                                <td class="fw-semibold"><?= htmlspecialchars($emp['name']) ?></td>
                                                <td><?= htmlspecialchars((string) ($emp['position'] ?? '')) ?></td>
                                                <td class="text-center">
                                                    <input class="form-check-input" type="checkbox" name="member_ids[]"
                                                           value="<?= (int) $emp['id'] ?>"
                                                           <?= in_array((int) $emp['id'], $rosterMemberIds, true) ? 'checked' : '' ?>>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="4" class="text-center text-muted-c py-3">No technician accounts yet.</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                        <div class="form-text mt-2">Only employees with a technician account appear here.</div>
                    </div>
                </div>

                <div class="mt-4 d-flex align-items-center gap-2 flex-wrap">
                    <button type="button" class="btn btn-primary" id="rosterSaveBtn">
                        <i class="bi bi-check-lg"></i> Save Composition
                    </button>
                    <span class="text-muted-c small">The current on-duty team. Leave both blank when nobody is assigned.</span>
                </div>

                <div class="mt-4" id="rosterSummary">
                    <?php if ($roster !== []): ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th style="width: 60px;">#</th>
                                        <th>Role</th>
                                        <th>Name</th>
                                        <th>Position</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php $pos = 1; foreach ($roster as $row): ?>
                                        <tr>
                                            <td class="text-muted-c"><?= $pos++ ?></td>
                                            <td>
                                                <span class="badge <?= $row['team_role'] === 'team_leader' ? 'bg-primary' : 'bg-secondary' ?>">
                                                    <i class="bi <?= $row['team_role'] === 'team_leader' ? 'bi-star-fill' : 'bi-person-fill' ?> me-1"></i>
                                                    <?= $row['team_role'] === 'team_leader' ? 'Leader' : 'Member' ?>
                                                </span>
                                            </td>
                                            <td>
                                                <div class="fw-semibold"><?= htmlspecialchars($row['name']) ?></div>
                                            </td>
                                            <td><?= htmlspecialchars((string) ($row['position'] ?? '')) ?></td>
                                            <td>
                                                <span class="badge <?= ($row['employee_status'] ?? 'active') === 'active' ? 'bg-success' : 'bg-secondary' ?>">
                                                    <?= htmlspecialchars(ucfirst($row['employee_status'] ?? 'active')) ?>
                                                </span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="text-muted-c small" id="rosterEmpty">No one is currently on duty.</div>
                    <?php endif; ?>
                </div>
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

<script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="../../assets/js/dashboard.js"></script>
<script src="../../assets/js/technician.js"></script>
<script src="../../assets/js/pwa-register.js"></script>
<script>
    window.NX_CSRF = <?= json_encode(csrf_token()) ?>;
    window.NX_ROSTER_URL = "<?= htmlspecialchars(BASE_URL) ?>/ajax/technician/roster_save.php";
    window.NX_ROSTER = <?= json_encode(array_map(function ($r) {
        return ['id' => (int) $r['id'], 'employee_id' => (int) $r['employee_id'], 'name' => $r['name'], 'role' => $r['team_role']];
    }, $roster)) ?>;
</script>
</body>
</html>