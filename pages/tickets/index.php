<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/auth.php';
require_once __DIR__ . '/../../helpers/csrf.php';
require_once __DIR__ . '/../../helpers/company.php';

auth_require_permission('tickets.view');

$canManage = auth_can('tickets.manage');
$canCreate = auth_can('tickets.create');
$canProcess = auth_can('tickets.process');

$tickets = db_fetch_all(
    'SELECT t.*, CONCAT(s.first_name, " ", s.last_name) AS subscriber_name,
            CONCAT(e.first_name, " ", e.last_name) AS assigned_name,
            tm.name AS team_name,
            (SELECT COUNT(*) FROM ticket_subscribers ts
             WHERE ts.ticket_id = t.id AND ts.deleted_at IS NULL) AS affected_count
     FROM tickets t
     LEFT JOIN subscribers s ON s.id = t.subscriber_id AND s.deleted_at IS NULL
     LEFT JOIN employees e ON e.id = t.assigned_to AND e.deleted_at IS NULL
     LEFT JOIN teams tm ON tm.id = t.team_id AND tm.deleted_at IS NULL
     WHERE t.deleted_at IS NULL
     ORDER BY t.created_at DESC'
);
$subscribers = db_fetch_all('SELECT id, CONCAT(first_name, " ", last_name) AS name FROM subscribers WHERE deleted_at IS NULL ORDER BY first_name');
$employees = db_fetch_all('SELECT id, CONCAT(first_name, " ", last_name) AS name FROM employees WHERE deleted_at IS NULL ORDER BY first_name');
$branches = db_fetch_all('SELECT id, name FROM branches WHERE deleted_at IS NULL ORDER BY name');
$teams = db_fetch_all('SELECT id, name, branch_id FROM teams WHERE deleted_at IS NULL AND is_active = 1 ORDER BY name');

$pageTitle = 'Ticket List';
$activePage = 'ticket-list';
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ticket List - <?= htmlspecialchars(company_name()) ?></title>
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
            <span class="text-muted-c small">All support tickets</span>
            <?php if ($canCreate): ?>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#ticketModal" id="addTicketBtn">
                    <i class="bi bi-plus-lg"></i> Add Ticket
                </button>
            <?php endif; ?>
        </div>

        <div class="card">
            <div class="card-header d-flex align-items-center justify-content-between">
                <span><i class="bi bi-life-preserver me-1"></i> Tickets</span>
            </div>
            <div class="card-body p-4">
                <div class="table-responsive">
                    <table id="ticketsTable" class="table table-hover align-middle mb-0 w-100">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Type</th>
                                <th>Subject</th>
                                <th>Subscriber</th>
                                <th>Status</th>
                                <th>Priority</th>
                                <th>Category</th>
                                <th>Assigned To</th>
                                <th>Created</th>
                                <th style="width: 110px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($tickets as $t): ?>
                                <tr>
                                    <td></td>
                                    <td>
                                        <span class="badge bg-<?= ($t['type'] ?? 'repair') === 'install' ? 'info' : 'secondary' ?>">
                                            <?= htmlspecialchars($t['type'] ?? 'repair') ?>
                                        </span>
                                    </td>
                                    <td class="fw-semibold"><?= htmlspecialchars($t['subject']) ?></td>
                                    <td>
                                        <?php if ((int) $t['affected_count'] > 1): ?>
                                            <span class="badge bg-primary"><i class="bi bi-people me-1"></i>Group Repair</span>
                                            <div class="text-muted-c small mt-1"><?= (int) $t['affected_count'] ?> affected subscribers</div>
                                        <?php elseif ($t['subscriber_id'] !== null): ?>
                                            <a href="<?= BASE_URL ?>/pages/subscribers/view.php?id=<?= (int) $t['subscriber_id'] ?>"><?= htmlspecialchars($t['subscriber_name']) ?></a>
                                        <?php else: ?>
                                            <span class="text-muted-c">—</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php
                                        $statusBadge = match ($t['status']) {
                                            'open' => 'primary',
                                            'in_progress' => 'warning',
                                            'resolved' => 'success',
                                            'complete' => 'success',
                                            'closed' => 'secondary',
                                            default => 'secondary',
                                        };
                                        ?>
                                        <span class="badge bg-<?= $statusBadge ?>"><?= htmlspecialchars(str_replace('_', ' ', $t['status'])) ?></span>
                                    </td>
                                    <td>
                                        <?php
                                        $priBadge = match ($t['priority']) {
                                            'low' => 'secondary',
                                            'medium' => 'info',
                                            'high' => 'warning',
                                            'urgent' => 'danger',
                                            default => 'secondary',
                                        };
                                        ?>
                                        <span class="badge bg-<?= $priBadge ?>"><?= htmlspecialchars($t['priority']) ?></span>
                                    </td>
                                    <td><?= htmlspecialchars($t['category']) ?></td>
                                    <td>
                                        <?php if ($t['team_name'] !== null): ?>
                                            <span class="badge bg-primary"><i class="bi bi-people me-1"></i><?= htmlspecialchars($t['team_name']) ?></span>
                                        <?php elseif ($t['assigned_to'] !== null): ?>
                                            <?= htmlspecialchars($t['assigned_name']) ?>
                                        <?php else: ?>
                                            <span class="text-muted-c">Unassigned</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= htmlspecialchars(date('d/m/Y H:i', strtotime((string) $t['created_at']))) ?></td>
                                        <td>
                                            <div class="d-flex gap-1">
                                                <a class="icon-btn btn-view" href="view.php?id=<?= (int) $t['id'] ?>" title="View / Process">
                                                    <i class="bi bi-eye"></i>
                                                </a>
                                                <?php if ($canManage): ?>
                                                <button class="icon-btn btn-edit" data-id="<?= (int) $t['id'] ?>" data-subscriber-id="<?= (int) ($t['subscriber_id'] ?? 0) ?>" data-subject="<?= htmlspecialchars($t['subject']) ?>" data-description="<?= htmlspecialchars((string) $t['description']) ?>" data-status="<?= htmlspecialchars($t['status']) ?>" data-priority="<?= htmlspecialchars($t['priority']) ?>" data-category="<?= htmlspecialchars($t['category']) ?>" data-branch-id="<?= (int) ($t['branch_id'] ?? 0) ?>" data-team-id="<?= (int) ($t['team_id'] ?? 0) ?>" data-assigned-to="<?= (int) ($t['assigned_to'] ?? 0) ?>" title="Edit">
                                                    <i class="bi bi-pencil"></i>
                                                </button>
                                                <button class="icon-btn text-danger btn-delete" data-id="<?= (int) $t['id'] ?>" data-subject="<?= htmlspecialchars($t['subject']) ?>" title="Delete">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                                <?php endif; ?>
                                            </div>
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

<div class="modal fade" id="ticketModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form class="modal-content" id="ticketForm" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="id" id="ticketId" value="">
            <div class="modal-header">
                <h5 class="modal-title" id="ticketModalTitle">Add Ticket</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-12">
                        <label for="subject" class="form-label">Subject <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="subject" name="subject" required>
                    </div>
                    <div class="col-12">
                        <label for="subscriber_id" class="form-label">Subscriber</label>
                        <select class="form-select" id="subscriber_id" name="subscriber_id">
                            <option value="">— None —</option>
                            <?php foreach ($subscribers as $sub): ?>
                                <option value="<?= (int) $sub['id'] ?>"><?= htmlspecialchars($sub['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12">
                        <label for="description" class="form-label">Description</label>
                        <textarea class="form-control" id="description" name="description" rows="3"></textarea>
                    </div>
                    <div class="col-md-4">
                        <label for="status" class="form-label">Status</label>
                        <select class="form-select" id="status" name="status">
                            <option value="open">Open</option>
                            <option value="in_progress">In Progress</option>
                            <option value="resolved">Resolved</option>
                            <option value="closed">Closed</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label for="priority" class="form-label">Priority</label>
                        <select class="form-select" id="priority" name="priority">
                            <option value="low">Low</option>
                            <option value="medium" selected>Medium</option>
                            <option value="high">High</option>
                            <option value="urgent">Urgent</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label for="category" class="form-label">Category</label>
                        <select class="form-select" id="category" name="category">
                            <option value="billing">Billing</option>
                            <option value="technical">Technical</option>
                            <option value="qos">Quality Of Service - QoS</option>
                            <option value="installation">Installation</option>
                            <option value="internal">Internal</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label for="branch_id" class="form-label">Branch</label>
                        <select class="form-select" id="branch_id" name="branch_id">
                            <option value="">— Select Branch —</option>
                            <?php foreach ($branches as $branch): ?>
                                <option value="<?= (int) $branch['id'] ?>"><?= htmlspecialchars($branch['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label for="team_id" class="form-label">Assign Team</label>
                        <select class="form-select" id="team_id" name="team_id">
                            <option value="">— Unassigned —</option>
                            <?php foreach ($teams as $team): ?>
                                <option value="<?= (int) $team['id'] ?>" data-branch="<?= (int) $team['branch_id'] ?>"><?= htmlspecialchars($team['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary" id="ticketSaveBtn">Save Ticket</button>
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
    initCrud('tickets');
</script>
</body>
</html>