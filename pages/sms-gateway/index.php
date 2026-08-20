<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/auth.php';
require_once __DIR__ . '/../../helpers/csrf.php';
require_once __DIR__ . '/../../helpers/sms_gateway.php';
require_once __DIR__ . '/../../helpers/company.php';

auth_require_permission('sms_gateway.view');

$canManage = auth_can('sms_gateway.manage');

$config = sms_gateway_config();
$config = $config ?? [
    'gateway_name' => 'Traccar SMS Gateway',
    'gateway_url' => '',
    'auth_token' => '',
    'username' => '',
    'password' => '',
    'sms_template' => '',
    'is_active' => 1,
];

$templates = sms_templates_list();

$logs = db_fetch_all(
    'SELECT l.*, u.full_name AS sent_by_name
     FROM sms_logs l
     LEFT JOIN users u ON u.id = l.sent_by
     WHERE l.deleted_at IS NULL
     ORDER BY l.created_at DESC, l.id DESC
     LIMIT 500'
);

$pageTitle = 'SMS Gateway';
$activePage = 'sms-gateway';
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SMS Gateway - <?= htmlspecialchars(company_name()) ?></title>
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
            <span class="text-muted-c small">Send SMS messages through the Traccar SMS Gateway</span>
            <?php if ($canManage): ?>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#sendSmsModal" id="sendSmsBtn">
                    <i class="bi bi-send"></i> Send SMS
                </button>
            <?php endif; ?>
        </div>

        <div class="row g-3">
            <div class="col-lg-6">
                <div class="card h-100">
                    <div class="card-header"><i class="bi bi-gear"></i> Gateway Configuration</div>
                    <div class="card-body">
                        <form id="smsConfigForm" novalidate>
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" id="smsConfigId" value="<?= (int) ($config['id'] ?? 0) ?>">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="gateway_name" class="form-label">Gateway Name</label>
                                    <input type="text" class="form-control" id="gateway_name" name="gateway_name" value="<?= htmlspecialchars($config['gateway_name']) ?>">
                                </div>
                                <div class="col-md-6">
                                    <label for="is_active" class="form-label d-block">Status</label>
                                    <div class="form-check form-switch mt-2">
                                        <input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1" <?= (int) $config['is_active'] === 1 ? 'checked' : '' ?>>
                                        <label class="form-check-label" for="is_active">Gateway enabled</label>
                                    </div>
                                </div>
                                <div class="col-12">
                                    <label for="gateway_url" class="form-label">Gateway URL <span class="text-danger">*</span></label>
                                    <input type="url" class="form-control" id="gateway_url" name="gateway_url" placeholder="http://192.168.1.100:8082/" value="<?= htmlspecialchars($config['gateway_url']) ?>" required>
                                    <div class="form-text">HTTP API endpoint exposed by the Traccar SMS Gateway app.</div>
                                </div>
                                <div class="col-md-6">
                                    <label for="auth_token" class="form-label">Authorization Token</label>
                                    <div class="input-group">
                                        <input type="password" class="form-control" id="auth_token" name="auth_token" value="<?= htmlspecialchars($config['auth_token']) ?>" autocomplete="off">
                                        <button class="btn btn-outline-secondary" type="button" id="toggleAuthToken" tabindex="-1">
                                            <i class="bi bi-eye"></i>
                                        </button>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <label for="username" class="form-label">Username (optional)</label>
                                    <input type="text" class="form-control" id="username" name="username" value="<?= htmlspecialchars($config['username']) ?>">
                                </div>
                                <div class="col-12">
                                    <label for="password" class="form-label">Password (optional)</label>
                                    <input type="password" class="form-control" id="password" name="password" value="<?= htmlspecialchars($config['password']) ?>" autocomplete="off">
                                </div>
                                <div class="col-12">
                                    <label for="sms_template" class="form-label">SMS Template (optional)</label>
                                    <textarea class="form-control" id="sms_template" name="sms_template" rows="3" placeholder='{"to": "{phone}", "message": "{message}"}'><?= htmlspecialchars($config['sms_template']) ?></textarea>
                                    <div class="form-text">JSON body sent to the gateway. Use <code>{phone}</code> and <code>{message}</code> placeholders.</div>
                                </div>
                                <div class="col-12 text-end">
                                    <button type="submit" class="btn btn-primary" id="smsConfigSaveBtn">
                                        <i class="bi bi-check-lg"></i> Save Configuration
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="card h-100">
                    <div class="card-header"><i class="bi bi-send"></i> Compose Message</div>
                    <div class="card-body">
                        <?php if ($canManage): ?>
                            <form id="smsSendForm" novalidate>
                                <?= csrf_field() ?>
                                <div class="row g-3">
                                    <div class="col-12">
                                        <label for="recipients" class="form-label">Recipients <span class="text-danger">*</span></label>
                                        <textarea class="form-control" id="recipients" name="recipients" rows="4" placeholder="09171234567&#10;+639171234568&#10;0917-123-4569" required></textarea>
                                        <div class="form-text d-flex justify-content-between">
                                            <span>Bulk supported: one number per line, or separated by commas / semicolons / spaces. Spaces and dashes are ignored.</span>
                                            <span id="recipientsCount">0 recipient(s)</span>
                                        </div>
                                    </div>
                                    <div class="col-12">
                                        <label for="templateSelect" class="form-label">Use Template</label>
                                        <select class="form-select" id="templateSelect">
                                            <option value="">— Select a template —</option>
                                            <?php foreach ($templates as $t): ?>
                                                <option value="<?= (int) $t['id'] ?>" data-body="<?= htmlspecialchars($t['body'], ENT_QUOTES) ?>"><?= htmlspecialchars($t['template_name']) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-12">
                                        <label for="message" class="form-label">Message <span class="text-danger">*</span></label>
                                        <textarea class="form-control" id="message" name="message" rows="4" maxlength="160" placeholder="Type your message..." required></textarea>
                                        <div class="form-text d-flex justify-content-between">
                                            <span>Up to 160 characters.</span>
                                            <span id="messageCount">0 / 160</span>
                                        </div>
                                    </div>
                                    <div class="col-12 text-end">
                                        <button type="submit" class="btn btn-primary" id="smsSendSubmitBtn">
                                            <i class="bi bi-send"></i> Send SMS
                                        </button>
                                    </div>
                                </div>
                            </form>
                        <?php else: ?>
                            <div class="text-muted-c small">You have read-only access. Only users with the manage permission can send SMS messages.</div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="card mt-3">
            <div class="card-header d-flex align-items-center justify-content-between">
                <span><i class="bi bi-file-earmark-text"></i> SMS Templates</span>
                <?php if ($canManage): ?>
                    <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#smsTemplateModal" id="addTemplateBtn">
                        <i class="bi bi-plus-lg"></i> Add Template
                    </button>
                <?php endif; ?>
            </div>
            <div class="card-body p-4">
                <div class="table-responsive">
                    <table id="smsTemplateTable" class="table table-hover align-middle mb-0 w-100">
                        <thead>
                            <tr>
                                <th style="width: 50px;">#</th>
                                <th>Name</th>
                                <th>Message Body</th>
                                <th>Status</th>
                                <?php if ($canManage): ?><th style="width: 150px;">Actions</th><?php endif; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($templates as $t): ?>
                                <tr>
                                    <td></td>
                                    <td class="fw-semibold"><?= htmlspecialchars($t['template_name']) ?></td>
                                    <td>
                                        <span class="d-inline-block text-truncate" style="max-width: 320px; vertical-align: bottom;"><?= htmlspecialchars($t['body']) ?></span>
                                    </td>
                                    <td>
                                        <?php $tActive = (int) $t['is_active'] === 1; ?>
                                        <span class="badge bg-<?= $tActive ? 'success' : 'secondary' ?>"><?= $tActive ? 'Active' : 'Inactive' ?></span>
                                    </td>
                                    <?php if ($canManage): ?>
                                        <td>
                                            <div class="d-flex gap-1">
                                                <button class="icon-btn btn-use-template" data-body="<?= htmlspecialchars($t['body'], ENT_QUOTES) ?>" title="Use template">
                                                    <i class="bi bi-send"></i>
                                                </button>
                                                <button class="icon-btn btn-edit" data-id="<?= (int) $t['id'] ?>" data-name="<?= htmlspecialchars($t['template_name'], ENT_QUOTES) ?>" data-body="<?= htmlspecialchars($t['body'], ENT_QUOTES) ?>" data-active="<?= $tActive ? 1 : 0 ?>" title="Edit">
                                                    <i class="bi bi-pencil"></i>
                                                </button>
                                                <button class="icon-btn text-danger btn-delete" data-id="<?= (int) $t['id'] ?>" data-name="<?= htmlspecialchars($t['template_name']) ?>" title="Delete">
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
            </div>
        </div>

        <div class="card mt-3">
            <div class="card-header d-flex align-items-center justify-content-between">
                <span><i class="bi bi-chat-left-text"></i> Message Log</span>
            </div>
            <div class="card-body p-4">
                <div class="table-responsive">
                    <table id="smsLogTable" class="table table-hover align-middle mb-0 w-100">
                        <thead>
                            <tr>
                                <th style="width: 50px;">#</th>
                                <th>Recipient</th>
                                <th>Message</th>
                                <th>Status</th>
                                <th>Sent By</th>
                                <th>When</th>
                                <th style="width: 120px;">Details</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($logs as $log): ?>
                                <tr>
                                    <td></td>
                                    <td class="fw-semibold"><?= htmlspecialchars($log['recipient']) ?></td>
                                    <td>
                                        <span class="d-inline-block text-truncate" style="max-width: 300px; vertical-align: bottom;"><?= htmlspecialchars($log['message']) ?></span>
                                    </td>
                                    <td>
                                        <?php $ok = $log['status'] === 'sent'; ?>
                                        <span class="badge bg-<?= $ok ? 'success' : 'danger' ?>"><?= htmlspecialchars($log['status']) ?></span>
                                    </td>
                                    <td><?= htmlspecialchars($log['sent_by_name'] ?: ('User #' . $log['sent_by'])) ?></td>
                                    <td><?= htmlspecialchars(date('Y-m-d H:i:s', strtotime($log['created_at']))) ?></td>
                                    <td>
                                        <button class="icon-btn btn-view" data-recipient="<?= htmlspecialchars($log['recipient']) ?>" data-message="<?= htmlspecialchars($log['message']) ?>" data-status="<?= htmlspecialchars($log['status']) ?>" data-response="<?= htmlspecialchars($log['response'] ?? '') ?>" data-error="<?= htmlspecialchars($log['error_message'] ?? '') ?>" title="View details">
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

<div class="modal fade" id="smsDetailsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">SMS Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <h6 class="text-muted-c mb-2">Recipient</h6>
                        <p class="mb-3" id="smsDetailRecipient"></p>
                        <h6 class="text-muted-c mb-2">Status</h6>
                        <p class="mb-3" id="smsDetailStatus"></p>
                        <h6 class="text-muted-c mb-2">Message</h6>
                        <pre class="record-pre" id="smsDetailMessage"></pre>
                    </div>
                    <div class="col-md-6">
                        <h6 class="text-success mb-2">Gateway Response</h6>
                        <pre class="record-pre" id="smsDetailResponse"></pre>
                        <h6 class="text-danger mb-2 mt-3">Error</h6>
                        <pre class="record-pre" id="smsDetailError"></pre>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="smsTemplateModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form class="modal-content" id="smsTemplateForm" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="id" id="templateId" value="">
            <div class="modal-header">
                <h5 class="modal-title" id="smsTemplateModalTitle">Add Template</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-12">
                        <label for="template_name" class="form-label">Template Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="template_name" name="template_name" maxlength="100" placeholder="e.g. Payment Reminder" required>
                    </div>
                    <div class="col-12">
                        <label for="template_body" class="form-label">Message Body <span class="text-danger">*</span></label>
                        <textarea class="form-control" id="template_body" name="body" rows="4" maxlength="160" placeholder="Type the message body..." required></textarea>
                        <div class="form-text d-flex justify-content-between">
                            <span>Up to 160 characters.</span>
                            <span id="templateBodyCount">0 / 160</span>
                        </div>
                    </div>
                    <div class="col-12">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" id="template_active" name="is_active" value="1" checked>
                            <label class="form-check-label" for="template_active">Template active</label>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary" id="smsTemplateSaveBtn">Save Template</button>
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
    initCrud('smsGateway');
</script>
</body>
</html>