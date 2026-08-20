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

$employee = db_fetch_one(
    'SELECT id, CONCAT(first_name, " ", last_name) AS name, position
     FROM employees
     WHERE user_id = :uid AND deleted_at IS NULL
     LIMIT 1',
    ['uid' => $userId]
);

$workload = ['stats' => ['open' => 0, 'today' => 0, 'overdue' => 0], 'tickets' => [], 'points' => []];
if ($employee !== null) {
    $workload = technician_workload((int) $employee['id']);
}

$pageTitle = 'Technician Dashboard';
$activePage = 'technician-dashboard';
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Technician Dashboard - <?= htmlspecialchars(company_name()) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" rel="stylesheet">
    <link href="../../assets/css/dashboard.css" rel="stylesheet">
    <style>
        #techMap {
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
            <span class="text-muted-c small">Your assigned tickets and upcoming schedule</span>
        </div>

        <?php if ($employee === null): ?>
            <div class="card">
                <div class="card-body text-center py-5">
                    <i class="bi bi-person-badge fs-1 text-muted-c"></i>
                    <p class="text-muted-c mt-3 mb-0">You do not have an employee account yet. Contact your administrator.</p>
                </div>
            </div>
        <?php else: ?>
            <div class="card mb-3">
                <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2">
                    <span><i class="bi bi-person-badge me-1"></i> <?= htmlspecialchars($employee['name']) ?></span>
                    <?php if (($employee['position'] ?? '') !== ''): ?>
                        <span class="small text-muted-c">
                            <i class="bi bi-briefcase me-1"></i><?= htmlspecialchars($employee['position']) ?>
                        </span>
                    <?php endif; ?>
                </div>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-6 col-md-4">
                    <div class="stat-tile">
                        <div class="stat-icon" style="background-color: #2563eb;">
                            <i class="bi bi-inboxes"></i>
                        </div>
                        <div class="stat-body">
                            <div class="stat-value"><?= (int) $workload['stats']['open'] ?></div>
                            <div class="stat-label">Open Tickets</div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-4">
                    <div class="stat-tile">
                        <div class="stat-icon" style="background-color: #0891b2;">
                            <i class="bi bi-calendar-check"></i>
                        </div>
                        <div class="stat-body">
                            <div class="stat-value"><?= (int) $workload['stats']['today'] ?></div>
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
                            <div class="stat-value"><?= (int) $workload['stats']['overdue'] ?></div>
                            <div class="stat-label">Overdue Tickets</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row g-3">
                <div class="col-12 col-lg-5">
                    <div class="card h-100">
                        <div class="card-header d-flex align-items-center justify-content-between">
                            <span><i class="bi bi-map me-1"></i> My Ticket Map</span>
                            <span class="text-muted-c small"><?= count($workload['points']) ?> ticket<?= count($workload['points']) !== 1 ? 's' : '' ?></span>
                        </div>
                        <div class="card-body p-2">
                            <div id="techMap"></div>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-lg-7">
                    <div class="card h-100">
                        <div class="card-header">
                            <span><i class="bi bi-list-check me-1"></i> My Assigned Tickets</span>
                        </div>
                        <div class="card-body p-4">
                            <div class="table-responsive">
                                <table id="techTicketsTable" class="table table-hover align-middle mb-0 w-100">
                                    <thead>
                                        <tr>
                                            <th style="width: 50px;">#</th>
                                            <th>Subject</th>
                                            <th>Subscriber</th>
                                            <th>Type</th>
                                            <th>Priority</th>
                                            <th>Status</th>
                                            <th>Scheduled</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($workload['tickets'] as $ticket): ?>
                                            <tr>
                                                <td></td>
                                                <td class="fw-semibold">
                                                    <a href="<?= BASE_URL ?>/pages/tickets/view.php?id=<?= (int) $ticket['id'] ?>"><?= htmlspecialchars($ticket['subject']) ?></a>
                                                </td>
                                                <td class="text-muted-c"><?= htmlspecialchars((string) ($ticket['subscriber_name'] ?? '')) ?></td>
                                                <td><?= htmlspecialchars((string) ($ticket['type'] ?? 'repair')) ?></td>
                                                <td>
                                                    <?php $priColor = ['low' => 'secondary', 'medium' => 'info', 'high' => 'warning', 'urgent' => 'danger']; ?>
                                                    <span class="badge bg-<?= $priColor[$ticket['priority']] ?? 'secondary' ?>"><?= htmlspecialchars($ticket['priority']) ?></span>
                                                </td>
                                                <td>
                                                    <?php $statusColor = ['open' => 'primary', 'in_progress' => 'warning', 'pending' => 'info', 'resolved' => 'success', 'closed' => 'secondary']; ?>
                                                    <span class="badge bg-<?= $statusColor[$ticket['status']] ?? 'secondary' ?>"><?= htmlspecialchars($ticket['status']) ?></span>
                                                </td>
                                                <td class="text-muted-c">
                                                    <?= $ticket['scheduled_at'] !== null ? htmlspecialchars($ticket['scheduled_at']) : '&mdash;' ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                        <?php if (count($workload['tickets']) === 0): ?>
                                            <tr>
                                                <td colspan="7" class="text-center text-muted-c py-4">No assigned tickets.</td>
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
    window.NX_TECH_MAP = <?= json_encode(['points' => $workload['points']], JSON_UNESCAPED_UNICODE) ?>;
</script>
<script src="../../assets/js/technician-dashboard.js"></script>
<script>
    $(function () {
        if ($("#techTicketsTable").length) {
            CRUD.initTable("#techTicketsTable", {
                pageLength: 10,
                lengthChange: false,
                order: [[6, "desc"]]
            });
        }
    });
</script>
</body>
</html>