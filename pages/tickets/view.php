<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/auth.php';
require_once __DIR__ . '/../../helpers/csrf.php';

auth_require_permission('tickets.view');

$id = (int) ($_GET['id'] ?? 0);

$ticket = db_fetch_one(
    'SELECT t.*, CONCAT(s.first_name, " ", s.last_name) AS subscriber_name,
            CONCAT(e.first_name, " ", e.last_name) AS assigned_name
     FROM tickets t
     LEFT JOIN subscribers s ON s.id = t.subscriber_id AND s.deleted_at IS NULL
     LEFT JOIN employees e ON e.id = t.assigned_to AND e.deleted_at IS NULL
     WHERE t.id = :id AND t.deleted_at IS NULL',
    ['id' => $id]
);

if ($ticket === null) {
    header('Location: index.php');
    exit;
}

$employees = db_fetch_all('SELECT id, CONCAT(first_name, " ", last_name) AS name FROM employees WHERE deleted_at IS NULL ORDER BY first_name');
$subscribers = db_fetch_all('SELECT id, CONCAT(first_name, " ", last_name) AS name FROM subscribers WHERE deleted_at IS NULL ORDER BY first_name');

// "Type" of view: technicians (no tickets.create) get the process-only view; admins get
// the full management view (delete + create shortcut alongside processing).
$canCreate = auth_can('tickets.create');   // admin -> full view
$canProcess = auth_can('tickets.process'); // technician + admin
$canManage = auth_can('tickets.manage');   // admin -> delete

$isAdminType = $canCreate;

$statusBadge = match ($ticket['status']) {
    'open' => 'primary',
    'in_progress' => 'warning',
    'resolved' => 'success',
    'closed' => 'secondary',
    default => 'secondary',
};
$priBadge = match ($ticket['priority']) {
    'low' => 'secondary',
    'medium' => 'info',
    'high' => 'warning',
    'urgent' => 'danger',
    default => 'secondary',
};

$h = function (mixed $value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};

$pageTitle = 'Ticket #' . $id;
$activePage = 'ticket-list';
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $h($ticket['subject']) ?> - NoxRadius</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="../../assets/css/dashboard.css" rel="stylesheet">
</head>
<body>

<?php include __DIR__ . '/../../templates/partials/sidebar.php'; ?>

<main class="main">
    <?php include __DIR__ . '/../../templates/partials/topbar.php'; ?>

    <div class="page-content">
        <div class="d-flex align-items-center justify-content-between mb-3">
            <a href="index.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left"></i> Back to Tickets</a>
            <span class="text-muted-c small">Ticket #<?= (int) $ticket['id'] ?></span>
        </div>

        <div class="alert alert-<?= $isAdminType ? 'primary' : 'secondary' ?> d-flex align-items-center gap-2 mb-3">
            <i class="bi <?= $isAdminType ? 'bi-shield-lock' : 'bi-wrench-adjustable' ?>"></i>
            <?php if ($isAdminType): ?>
                <strong>Admin view:</strong> full ticket management — you can create, process, and delete tickets.
            <?php else: ?>
                <strong>Technician view:</strong> you can only <em>process</em> this ticket. You cannot create or delete tickets.
            <?php endif; ?>
        </div>

        <div class="card mb-3">
            <div class="card-header d-flex align-items-center justify-content-between">
                <span><i class="bi bi-life-preserver me-1"></i> <?= $h($ticket['subject']) ?></span>
                <div class="d-flex gap-2">
                    <span class="badge bg-<?= $statusBadge ?>"><?= htmlspecialchars(str_replace('_', ' ', (string) $ticket['status'])) ?></span>
                    <span class="badge bg-<?= $priBadge ?>"><?= htmlspecialchars((string) $ticket['priority']) ?></span>
                    <?php if ($isAdminType && $canManage): ?>
                        <button class="btn btn-sm btn-outline-danger" id="deleteTicketBtn" data-id="<?= (int) $ticket['id'] ?>" data-subject="<?= $h($ticket['subject']) ?>">
                            <i class="bi bi-trash"></i> Delete
                        </button>
                    <?php endif; ?>
                </div>
            </div>
            <div class="card-body p-4">
                <dl class="row mb-0">
                    <dt class="col-sm-3">Subscriber</dt>
                    <dd class="col-sm-9">
                        <?php if ($ticket['subscriber_id'] !== null): ?>
                            <a href="<?= BASE_URL ?>/pages/subscribers/view.php?id=<?= (int) $ticket['subscriber_id'] ?>"><?= $h($ticket['subscriber_name']) ?></a>
                        <?php else: ?>
                            <span class="text-muted-c">—</span>
                        <?php endif; ?>
                    </dd>
                    <dt class="col-sm-3">Category</dt>
                    <dd class="col-sm-9"><?= $h($ticket['category']) ?></dd>
                    <dt class="col-sm-3">Type</dt>
                    <dd class="col-sm-9">
                        <span class="badge bg-<?= ($ticket['type'] ?? 'repair') === 'install' ? 'info' : 'secondary' ?>">
                            <?= htmlspecialchars((string) ($ticket['type'] ?? 'repair')) ?>
                        </span>
                    </dd>
                    <?php if (($ticket['type'] ?? 'repair') === 'install'): ?>
                        <dt class="col-sm-3">Contact Person</dt>
                        <dd class="col-sm-9"><?= $h((string) $ticket['contact_person']) === '' ? '<span class="text-muted-c">—</span>' : $h((string) $ticket['contact_person']) ?></dd>
                        <dt class="col-sm-3">Contact Number</dt>
                        <dd class="col-sm-9"><?= $h((string) $ticket['contact_number']) === '' ? '<span class="text-muted-c">—</span>' : $h((string) $ticket['contact_number']) ?></dd>
                        <dt class="col-sm-3">Address</dt>
                        <dd class="col-sm-9"><?= $h((string) $ticket['address']) === '' ? '<span class="text-muted-c">—</span>' : $h((string) $ticket['address']) ?></dd>
                        <dt class="col-sm-3">Agent Name</dt>
                        <dd class="col-sm-9"><?= $h((string) $ticket['agent_name']) === '' ? '<span class="text-muted-c">—</span>' : $h((string) $ticket['agent_name']) ?></dd>
                        <dt class="col-sm-3">Remarks</dt>
                        <dd class="col-sm-9"><p class="mb-0 text-pre-wrap"><?= $h((string) $ticket['remarks']) === '' ? '<span class="text-muted-c">—</span>' : nl2br($h((string) $ticket['remarks'])) ?></p></dd>
                    <?php else: ?>
                        <dt class="col-sm-3">Scheduled</dt>
                        <dd class="col-sm-9"><?= $ticket['scheduled_at'] !== null ? htmlspecialchars(date('d/m/Y H:i', strtotime((string) $ticket['scheduled_at']))) : '<span class="text-muted-c">—</span>' ?></dd>
                    <?php endif; ?>
                    <dt class="col-sm-3">Assigned To</dt>
                    <dd class="col-sm-9"><?= $ticket['assigned_to'] !== null ? $h($ticket['assigned_name']) : '<span class="text-muted-c">Unassigned</span>' ?></dd>
                    <dt class="col-sm-3">Created</dt>
                    <dd class="col-sm-9"><?= htmlspecialchars(date('d/m/Y H:i', strtotime((string) $ticket['created_at']))) ?></dd>
                    <dt class="col-sm-3">Resolved</dt>
                    <dd class="col-sm-9"><?= $ticket['resolved_at'] !== null ? htmlspecialchars(date('d/m/Y H:i', strtotime((string) $ticket['resolved_at']))) : '<span class="text-muted-c">—</span>' ?></dd>
                    <dt class="col-sm-3">Description</dt>
                    <dd class="col-sm-9"><p class="mb-0 text-pre-wrap"><?= nl2br($h((string) $ticket['description'])) ?></p></dd>
                </dl>
            </div>
        </div>

        <?php if ($canProcess): ?>
            <div class="card">
                <div class="card-header">
                    <span><i class="bi bi-tools me-1"></i> Process Ticket</span>
                </div>
                <div class="card-body p-4">
                    <form id="processForm" novalidate>
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" id="ticketId" value="<?= (int) $ticket['id'] ?>">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label for="status" class="form-label">Status</label>
                                <select class="form-select" id="status" name="status">
                                    <?php foreach (['open' => 'Open', 'in_progress' => 'In Progress', 'resolved' => 'Resolved', 'closed' => 'Closed'] as $val => $label): ?>
                                        <option value="<?= $val ?>" <?= $ticket['status'] === $val ? 'selected' : '' ?>><?= $label ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label for="priority" class="form-label">Priority</label>
                                <select class="form-select" id="priority" name="priority">
                                    <?php foreach (['low' => 'Low', 'medium' => 'Medium', 'high' => 'High', 'urgent' => 'Urgent'] as $val => $label): ?>
                                        <option value="<?= $val ?>" <?= $ticket['priority'] === $val ? 'selected' : '' ?>><?= $label ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label for="assigned_to" class="form-label">Assign To</label>
                                <select class="form-select" id="assigned_to" name="assigned_to">
                                    <option value="">— Unassigned —</option>
                                    <?php foreach ($employees as $emp): ?>
                                        <option value="<?= (int) $emp['id'] ?>" <?= (int) $ticket['assigned_to'] === (int) $emp['id'] ? 'selected' : '' ?>><?= $h($emp['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-12">
                                <label for="description" class="form-label">Work / Resolution Notes</label>
                                <textarea class="form-control" id="description" name="description" rows="3"><?= $h((string) $ticket['description']) ?></textarea>
                                <div class="form-text" id="descriptionCounter">0 / 1000</div>
                            </div>
                        </div>
                        <div class="d-flex gap-2 mt-3">
                            <button type="submit" class="btn btn-primary" id="processSaveBtn"><i class="bi bi-check2"></i> Process Ticket</button>
                            <?php if ($isAdminType && $canCreate): ?>
                                <a href="new.php" class="btn btn-outline-primary"><i class="bi bi-plus-lg"></i> New Ticket</a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
            </div>
        <?php endif; ?>
    </div>
</main>

<div id="nxToast"></div>

<script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="../../assets/js/dashboard.js"></script>
<script src="../../assets/js/crud.js"></script>
<script>
    window.NX_CSRF = <?= json_encode(csrf_token()) ?>;
    window.NX_TICKET = <?= json_encode(['id' => (int) $ticket['id'], 'isAdminType' => $isAdminType]) ?>;
    initCrud('ticket');
</script>
</body>
</html>