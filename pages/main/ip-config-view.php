<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/auth.php';
require_once __DIR__ . '/../../helpers/csrf.php';
require_once __DIR__ . '/../../helpers/ip_configuration.php';
require_once __DIR__ . '/../../helpers/company.php';

auth_require_permission('internal.view');

$canManage = auth_can('internal.manage');

$id = (int) ($_GET['id'] ?? 0);

$ipc = ip_config_get($id);

if ($ipc === null) {
    header('Location: internal.php?tab=ip-config');
    exit;
}

$notes = ip_config_note_list($id);

$pageTitle = 'IP Configuration - Internal';
$activePage = 'internal';

$h = function (mixed $value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $h($ipc['cidr']) ?> - <?= htmlspecialchars(company_name()) ?></title>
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
            <span class="text-muted-c small">Internal &rsaquo; IP Configuration</span>
            <a href="internal.php?tab=ip-config" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left"></i> Back to Internal
            </a>
        </div>

        <div class="card mb-4">
            <div class="card-header d-flex align-items-center justify-content-between">
                <span><i class="bi bi-hdd-network me-1"></i> IP Configuration</span>
                <?php if ($canManage): ?>
                    <div class="d-flex gap-1">
                        <a href="internal.php?tab=ip-config&edit=<?= (int) $ipc['id'] ?>" class="btn btn-sm btn-outline-primary" title="Edit this record">
                            <i class="bi bi-pencil"></i> Edit
                        </a>
                    </div>
                <?php endif; ?>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="text-muted-c small text-uppercase">CIDR Notation</div>
                        <div class="fw-semibold"><code><?= $h($ipc['cidr']) ?></code></div>
                    </div>
                    <div class="col-md-6">
                        <div class="text-muted-c small text-uppercase">IP Range</div>
                        <div class="fw-semibold">
                            <?php
                            $from = (string) ($ipc['ip_range_from'] ?? '');
                            $to = (string) ($ipc['ip_range_to'] ?? '');
                            if ($from !== '' && $to !== '') {
                                echo $h($from) . ' &ndash; ' . $h($to);
                            } elseif ($from !== '') {
                                echo $h($from) . ' &ndash; ';
                            } elseif ($to !== '') {
                                echo '&ndash; ' . $h($to);
                            } else {
                                echo '—';
                            }
                            ?>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="text-muted-c small text-uppercase">IP Range From</div>
                        <div class="fw-semibold"><?= $from !== '' ? $h($from) : '—' ?></div>
                    </div>
                    <div class="col-md-6">
                        <div class="text-muted-c small text-uppercase">IP Range To</div>
                        <div class="fw-semibold"><?= $to !== '' ? $h($to) : '—' ?></div>
                    </div>
                    <div class="col-12">
                        <div class="text-muted-c small text-uppercase">Notes</div>
                        <div class="fw-semibold"><?= ($ipc['notes'] ?? '') !== '' ? $h($ipc['notes']) : '—' ?></div>
                    </div>
                </div>

                <hr>

                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="text-muted-c small">Created: <strong><?= $ipc['created_at'] !== null ? $h(date('d/m/Y H:i', strtotime((string) $ipc['created_at']))) : '—' ?></strong></div>
                    </div>
                    <div class="col-md-6">
                        <div class="text-muted-c small">Updated: <strong><?= ($ipc['updated_at'] ?? null) !== null ? $h(date('d/m/Y H:i', strtotime((string) $ipc['updated_at']))) : '—' ?></strong></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header d-flex align-items-center justify-content-between">
                <span><i class="bi bi-card-list me-1"></i> Notes (<?= count($notes) ?>)</span>
                <?php if ($canManage): ?>
                    <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#ipConfigNoteModal" id="addIpConfigNoteBtn">
                        <i class="bi bi-plus-lg"></i> Add Note
                    </button>
                <?php endif; ?>
            </div>
            <div class="card-body p-4">
                <?php if (count($notes) === 0): ?>
                    <div class="text-muted-c small">No notes yet. Use the Add Note button to add the first one.</div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th style="width: 50px;">#</th>
                                    <th>CIDR Notation</th>
                                    <th>IP Range From</th>
                                    <th>IP Range To</th>
                                    <th>Notes</th>
                                    <?php if ($canManage): ?><th style="width: 140px;">Order</th><th style="width: 110px;">Actions</th><?php endif; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($notes as $i => $note): ?>
                                    <tr>
                                        <td><?= $i + 1 ?></td>
                                        <td class="fw-semibold"><code><?= $h($note['cidr']) ?></code></td>
                                        <td><?= $note['ip_range_from'] !== null && $note['ip_range_from'] !== '' ? $h($note['ip_range_from']) : '<span class="text-muted-c">—</span>' ?></td>
                                        <td><?= $note['ip_range_to'] !== null && $note['ip_range_to'] !== '' ? $h($note['ip_range_to']) : '<span class="text-muted-c">—</span>' ?></td>
                                        <td><?= $note['notes'] !== null && $note['notes'] !== '' ? $h($note['notes']) : '<span class="text-muted-c">—</span>' ?></td>
                                        <?php if ($canManage): ?>
                                            <td>
                                                <div class="d-flex gap-1">
                                                    <button class="icon-btn btn-note-move" data-id="<?= (int) $note['id'] ?>" data-direction="up" title="Move up"<?= $i === 0 ? ' disabled' : '' ?>>
                                                        <i class="bi bi-arrow-up"></i>
                                                    </button>
                                                    <button class="icon-btn btn-note-move" data-id="<?= (int) $note['id'] ?>" data-direction="down" title="Move down"<?= $i === count($notes) - 1 ? ' disabled' : '' ?>>
                                                        <i class="bi bi-arrow-down"></i>
                                                    </button>
                                                </div>
                                            </td>
                                            <td>
                                                <div class="d-flex gap-1">
                                                    <button class="icon-btn btn-note-edit" data-id="<?= (int) $note['id'] ?>" data-cidr="<?= $h($note['cidr']) ?>" data-from="<?= $h((string) ($note['ip_range_from'] ?? '')) ?>" data-to="<?= $h((string) ($note['ip_range_to'] ?? '')) ?>" data-notes="<?= $h((string) ($note['notes'] ?? '')) ?>" title="Edit">
                                                        <i class="bi bi-pencil"></i>
                                                    </button>
                                                    <button class="icon-btn text-danger btn-note-delete" data-id="<?= (int) $note['id'] ?>" data-cidr="<?= $h($note['cidr']) ?>" title="Delete">
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                </div>
                                            </td>
                                        <?php endif; ?>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>

<div class="modal fade" id="ipConfigNoteModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form class="modal-content" id="ipConfigNoteForm" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="id" id="ipConfigNoteId" value="">
            <input type="hidden" name="ip_configuration_id" id="ipConfigNoteParentId" value="<?= (int) $id ?>">
            <div class="modal-header">
                <h5 class="modal-title" id="ipConfigNoteModalTitle">Add Note</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-12">
                        <label for="ipConfigNoteCidr" class="form-label">CIDR Notation <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="ipConfigNoteCidr" name="cidr" maxlength="64" placeholder="e.g. 192.168.10.0/24" required>
                    </div>
                    <div class="col-6">
                        <label for="ipConfigNoteFrom" class="form-label">IP Range From</label>
                        <input type="text" class="form-control" id="ipConfigNoteFrom" name="ip_range_from" maxlength="45" placeholder="e.g. 192.168.10.10">
                    </div>
                    <div class="col-6">
                        <label for="ipConfigNoteTo" class="form-label">IP Range To</label>
                        <input type="text" class="form-control" id="ipConfigNoteTo" name="ip_range_to" maxlength="45" placeholder="e.g. 192.168.10.250">
                    </div>
                    <div class="col-12">
                        <label for="ipConfigNoteNotes" class="form-label">Notes</label>
                        <textarea class="form-control" id="ipConfigNoteNotes" name="notes" rows="3" maxlength="2000" placeholder="Details about this note..."></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary" id="ipConfigNoteSaveBtn">Save Note</button>
            </div>
        </form>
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
    initCrud('internalNotes');
</script>
</body>
</html>