<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/db_helper.php';
require_once __DIR__ . '/../../helpers/auth.php';
require_once __DIR__ . '/../../helpers/csrf.php';
require_once __DIR__ . '/../../helpers/email_gateway.php';
require_once __DIR__ . '/../../helpers/company.php';

auth_require_permission('email_gateway.view');

$canManage = auth_can('email_gateway.manage');

$config = email_gateway_config();
$config = $config ?? [
    'gateway_name'    => 'SMTP Gateway',
    'smtp_host'       => '',
    'smtp_port'       => 587,
    'smtp_encryption' => 'tls',
    'smtp_username'   => '',
    'smtp_password'   => '',
    'from_email'      => '',
    'from_name'       => '',
    'is_active'       => 1,
];

$logs = db_fetch_all(
    'SELECT l.*, u.full_name AS sent_by_name
     FROM email_logs l
     LEFT JOIN users u ON u.id = l.sent_by
     WHERE l.deleted_at IS NULL
     ORDER BY l.created_at DESC, l.id DESC
     LIMIT 500'
);

$pageTitle = 'Email Gateway';
$activePage = 'email-gateway';
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Email Gateway - <?= htmlspecialchars(company_name()) ?></title>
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
            <span class="text-muted-c small">Send emails through a configurable SMTP gateway</span>
            <?php if ($canManage): ?>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#sendTestModal" id="sendTestBtn">
                    <i class="bi bi-send"></i> Send Test Email
                </button>
            <?php endif; ?>
        </div>

        <div class="row g-3">
            <div class="col-lg-12">
                <div class="card h-100">
                    <div class="card-header"><i class="bi bi-gear"></i> SMTP Configuration</div>
                    <div class="card-body">
                        <form id="emailConfigForm" novalidate>
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" id="emailConfigId" value="<?= (int) ($config['id'] ?? 0) ?>">
                            <div class="row g-3">
                                <div class="col-md-4">
                                    <label for="gateway_name" class="form-label">Gateway Name</label>
                                    <input type="text" class="form-control" id="gateway_name" name="gateway_name" value="<?= htmlspecialchars($config['gateway_name']) ?>">
                                </div>
                                <div class="col-md-4">
                                    <label for="from_email" class="form-label">From Email <span class="text-danger">*</span></label>
                                    <input type="email" class="form-control" id="from_email" name="from_email" placeholder="noreply@example.com" value="<?= htmlspecialchars($config['from_email']) ?>" required>
                                </div>
                                <div class="col-md-4">
                                    <label for="from_name" class="form-label">From Name</label>
                                    <input type="text" class="form-control" id="from_name" name="from_name" placeholder="NoxRadius" value="<?= htmlspecialchars($config['from_name']) ?>">
                                </div>
                                <div class="col-md-4">
                                    <label for="smtp_host" class="form-label">SMTP Host <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="smtp_host" name="smtp_host" placeholder="smtp.gmail.com" value="<?= htmlspecialchars($config['smtp_host']) ?>" required>
                                </div>
                                <div class="col-md-2">
                                    <label for="smtp_port" class="form-label">Port</label>
                                    <input type="number" class="form-control" id="smtp_port" name="smtp_port" value="<?= (int) $config['smtp_port'] ?>" min="1" max="65535">
                                </div>
                                <div class="col-md-3">
                                    <label for="smtp_encryption" class="form-label">Encryption</label>
                                    <select class="form-select" id="smtp_encryption" name="smtp_encryption">
                                        <option value="tls" <?= ($config['smtp_encryption'] ?? '') === 'tls' ? 'selected' : '' ?>>TLS (STARTTLS)</option>
                                        <option value="ssl" <?= ($config['smtp_encryption'] ?? '') === 'ssl' ? 'selected' : '' ?>>SSL</option>
                                        <option value="none" <?= ($config['smtp_encryption'] ?? '') === 'none' ? 'selected' : '' ?>>None</option>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label for="is_active" class="form-label d-block">Status</label>
                                    <div class="form-check form-switch mt-2">
                                        <input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1" <?= (int) $config['is_active'] === 1 ? 'checked' : '' ?>>
                                        <label class="form-check-label" for="is_active">Gateway enabled</label>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <label for="smtp_username" class="form-label">SMTP Username</label>
                                    <input type="text" class="form-control" id="smtp_username" name="smtp_username" placeholder="your-email@gmail.com" value="<?= htmlspecialchars($config['smtp_username']) ?>">
                                </div>
                                <div class="col-md-6">
                                    <label for="smtp_password" class="form-label">SMTP Password</label>
                                    <div class="input-group">
                                        <input type="password" class="form-control" id="smtp_password" name="smtp_password" value="<?= htmlspecialchars($config['smtp_password']) ?>" autocomplete="off">
                                        <button class="btn btn-outline-secondary" type="button" id="toggleSmtpPassword" tabindex="-1">
                                            <i class="bi bi-eye"></i>
                                        </button>
                                    </div>
                                </div>
                                <?php if ($canManage): ?>
                                    <div class="col-12 text-end">
                                        <button type="submit" class="btn btn-primary" id="emailConfigSaveBtn">
                                            <i class="bi bi-check-lg"></i> Save Configuration
                                        </button>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <div class="card mt-3">
            <div class="card-header d-flex align-items-center justify-content-between">
                <span><i class="bi bi-envelope"></i> Email Log</span>
            </div>
            <div class="card-body p-4">
                <div class="table-responsive">
                    <table id="emailLogTable" class="table table-hover align-middle mb-0 w-100">
                        <thead>
                            <tr>
                                <th style="width: 50px;">#</th>
                                <th>Recipient</th>
                                <th>Subject</th>
                                <th>Status</th>
                                <th>Sent By</th>
                                <th>When</th>
                                <th style="width: 80px;">Details</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($logs as $log): ?>
                                <tr>
                                    <td></td>
                                    <td class="fw-semibold"><?= htmlspecialchars($log['recipient_email']) ?></td>
                                    <td>
                                        <span class="d-inline-block text-truncate" style="max-width: 300px; vertical-align: bottom;"><?= htmlspecialchars($log['subject']) ?></span>
                                    </td>
                                    <td>
                                        <?php $ok = $log['status'] === 'sent'; ?>
                                        <span class="badge bg-<?= $ok ? 'success' : 'danger' ?>"><?= htmlspecialchars($log['status']) ?></span>
                                    </td>
                                    <td><?= htmlspecialchars($log['sent_by_name'] ?: ('User #' . $log['sent_by'])) ?></td>
                                    <td><?= htmlspecialchars(date('Y-m-d H:i:s', strtotime($log['created_at']))) ?></td>
                                    <td>
                                        <button class="icon-btn btn-view-log"
                                                data-recipient="<?= htmlspecialchars($log['recipient_email']) ?>"
                                                data-subject="<?= htmlspecialchars($log['subject']) ?>"
                                                data-status="<?= htmlspecialchars($log['status']) ?>"
                                                data-response="<?= htmlspecialchars($log['response'] ?? '') ?>"
                                                data-error="<?= htmlspecialchars($log['error_message'] ?? '') ?>"
                                                title="View details">
                                            <i class="bi bi-eye"></i>
                                        </button>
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

<div class="modal fade" id="emailLogDetailsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Email Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <h6 class="text-muted-c mb-2">Recipient</h6>
                        <p class="mb-3" id="logDetailRecipient"></p>
                        <h6 class="text-muted-c mb-2">Subject</h6>
                        <p class="mb-3" id="logDetailSubject"></p>
                        <h6 class="text-muted-c mb-2">Status</h6>
                        <p class="mb-3" id="logDetailStatus"></p>
                    </div>
                    <div class="col-md-6">
                        <h6 class="text-success mb-2">Response</h6>
                        <pre class="record-pre" id="logDetailResponse"></pre>
                        <h6 class="text-danger mb-2 mt-3">Error</h6>
                        <pre class="record-pre" id="logDetailError"></pre>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if ($canManage): ?>
<div class="modal fade" id="sendTestModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Send Test Email</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="sendTestForm" novalidate>
                <?= csrf_field() ?>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="test_email" class="form-label">Recipient Email <span class="text-danger">*</span></label>
                        <input type="email" class="form-control" id="test_email" name="email" placeholder="test@example.com" required>
                        <div class="form-text">A test email will be sent using your current SMTP configuration.</div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="sendTestSubmitBtn">
                        <i class="bi bi-send"></i> Send Test Email
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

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
    initCrud('emailGateway');
</script>
</body>
</html>