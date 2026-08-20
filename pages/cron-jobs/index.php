<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/auth.php';
require_once __DIR__ . '/../../helpers/csrf.php';
require_once __DIR__ . '/../../helpers/cron_jobs.php';
require_once __DIR__ . '/../../helpers/ping_monitor.php';
require_once __DIR__ . '/../../helpers/onu_alert.php';
require_once __DIR__ . '/../../helpers/company.php';

auth_require_permission('cron_jobs.view');

$canManage = auth_can('cron_jobs.manage');

$jobs = cron_jobs_list();
$customJobs = cron_job_custom_list();
$pingTargets = ping_targets_list();
$runs = cron_job_runs_list(100);

$oltAlertConfig = onu_alert_config();
$oltAlertDefaults = $oltAlertConfig ?? onu_alert_config_defaults();
$oltAlertStates = onu_alert_states();
$oltAlertActiveStates = $oltAlertConfig !== null ? onu_alert_trigger_states($oltAlertConfig) : ['offline_los'];
$oltAlerts = onu_alert_list(100);
foreach ($oltAlerts as $i => $alert) {
    $oltAlerts[$i]['subscriber_name'] = trim(
        (string) ($alert['first_name'] ?? '') . ' ' . (string) ($alert['last_name'] ?? '') . ((string) ($alert['suffix'] ?? '') !== '' ? ' ' . $alert['suffix'] : '')
    );
}
$oltAlertOpen = onu_alert_open_count();

$pageTitle = 'CRON Job';
$activePage = 'cron-jobs';
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CRON Job - <?= htmlspecialchars(company_name()) ?></title>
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
            <span class="text-muted-c small">Manage the application's scheduled cron scripts and your own cron jobs</span>
            <?php if ($canManage): ?>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#cronJobModal" id="addCronJobBtn">
                    <i class="bi bi-plus-lg"></i> Add Cron Job
                </button>
            <?php endif; ?>
        </div>

        <div class="card">
            <div class="card-header">
                <span><i class="bi bi-clock-history"></i> Scheduled Scripts</span>
            </div>
            <div class="card-body p-4">
                <div class="table-responsive">
                    <table id="cronJobsTable" class="table table-hover align-middle mb-0 w-100">
                        <thead>
                            <tr>
                                <th style="width: 50px;">#</th>
                                <th>Script</th>
                                <th>Command / Description</th>
                                <th>Schedule</th>
                                <th>Last Run</th>
                                <th>Next Run</th>
                                <th>Status</th>
                                <?php if ($canManage): ?><th style="width: 190px;">Actions</th><?php endif; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($jobs as $key => $job): ?>
                                <?php $last = cron_job_last_run($key); ?>
                                <tr>
                                    <td></td>
                                    <td>
                                        <span class="fw-semibold"><?= htmlspecialchars($job['title']) ?></span>
                                        <span class="badge bg-info text-dark ms-1">Built-in</span>
                                        <div class="small text-muted-c">cron/<?= htmlspecialchars($key) ?>.php</div>
                                    </td>
                                    <td><?= htmlspecialchars($job['description']) ?></td>
                                    <td><span class="badge bg-light text-dark border"><?= htmlspecialchars($job['schedule']) ?></span></td>
                                    <td><?= $last !== null ? htmlspecialchars(cron_format_db_time((string) $last['created_at'])) : 'Never' ?></td>
                                    <td>
                                        <?php if ($last === null): ?>
                                            <span class="badge bg-info text-dark">Next pass</span>
                                        <?php else: ?>
                                            <?= htmlspecialchars(cron_format_epoch(cron_schedule_next_run($job['schedule'], cron_db_timestamp_to_epoch((string) $last['created_at'])))) ?>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($last === null): ?>
                                            <span class="badge bg-secondary">Never</span>
                                        <?php elseif ($last['status'] === 'success'): ?>
                                            <span class="badge bg-success">Success</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger">Failed</span>
                                        <?php endif; ?>
                                    </td>
                                    <?php if ($canManage): ?>
                                        <td>
                                            <button class="btn btn-primary btn-sm btn-run-cron" data-key="<?= htmlspecialchars($key) ?>" data-name="<?= htmlspecialchars($job['title']) ?>" title="Run now">
                                                <i class="bi bi-play-fill"></i> Run Now
                                            </button>
                                        </td>
                                    <?php endif; ?>
                                </tr>
                            <?php endforeach; ?>
                            <?php foreach ($customJobs as $custom): ?>
                                <?php $customKey = cron_job_custom_log_key((int) $custom['id']); ?>
                                <?php $last = cron_job_last_run($customKey); ?>
                                <tr>
                                    <td></td>
                                    <td>
                                        <span class="fw-semibold"><?= htmlspecialchars($custom['job_name']) ?></span>
                                        <span class="badge bg-secondary ms-1">Custom</span>
                                        <?php if ((int) $custom['is_active'] === 1): ?>
                                            <span class="badge bg-success">Active</span>
                                        <?php else: ?>
                                            <span class="badge bg-warning text-dark">Inactive</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <code class="d-block small"><?= htmlspecialchars($custom['command']) ?></code>
                                        <?php if ($custom['description'] !== ''): ?>
                                            <div class="text-muted-c small"><?= htmlspecialchars($custom['description']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= $custom['schedule'] !== '' ? htmlspecialchars($custom['schedule']) : '—' ?></td>
                                    <td><?= $last !== null ? htmlspecialchars(cron_format_db_time((string) $last['created_at'])) : 'Never' ?></td>
                                    <td><span class="text-muted-c">—</span></td>
                                    <td>
                                        <?php if ($last === null): ?>
                                            <span class="badge bg-secondary">Never</span>
                                        <?php elseif ($last['status'] === 'success'): ?>
                                            <span class="badge bg-success">Success</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger">Failed</span>
                                        <?php endif; ?>
                                    </td>
                                    <?php if ($canManage): ?>
                                        <td>
                                            <div class="d-flex gap-1">
                                                <button class="btn btn-primary btn-sm btn-run-cron" data-id="<?= (int) $custom['id'] ?>" data-name="<?= htmlspecialchars($custom['job_name']) ?>" title="Run now">
                                                    <i class="bi bi-play-fill"></i> Run Now
                                                </button>
                                                <button class="icon-btn btn-edit-cron" data-id="<?= (int) $custom['id'] ?>" data-name="<?= htmlspecialchars($custom['job_name'], ENT_QUOTES) ?>" data-command="<?= htmlspecialchars($custom['command'], ENT_QUOTES) ?>" data-schedule="<?= htmlspecialchars($custom['schedule'], ENT_QUOTES) ?>" data-description="<?= htmlspecialchars($custom['description'], ENT_QUOTES) ?>" data-active="<?= (int) $custom['is_active'] ?>" title="Edit">
                                                    <i class="bi bi-pencil"></i>
                                                </button>
                                                <button class="icon-btn text-danger btn-delete-cron" data-id="<?= (int) $custom['id'] ?>" data-name="<?= htmlspecialchars($custom['job_name']) ?>" title="Delete">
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
                <span><i class="bi bi-broadcast"></i> Ping Monitor</span>
                <?php if ($canManage): ?>
                    <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#pingTargetModal" id="addPingTargetBtn">
                        <i class="bi bi-plus-lg"></i> Add Device
                    </button>
                <?php endif; ?>
            </div>
            <div class="card-body p-4">
                <div class="table-responsive">
                    <table id="pingTargetsTable" class="table table-hover align-middle mb-0 w-100">
                        <thead>
                            <tr>
                                <th style="width: 50px;">#</th>
                                <th>Device</th>
                                <th>Target</th>
                                <th>Packets</th>
                                <th>Interval</th>
                                <th>Last Status</th>
                                <th>Last Checked</th>
                                <?php if ($canManage): ?><th style="width: 190px;">Actions</th><?php endif; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($pingTargets as $pt): ?>
                                <tr>
                                    <td></td>
                                    <td>
                                        <span class="fw-semibold"><?= htmlspecialchars($pt['name']) ?></span>
                                        <?php if ((int) $pt['is_active'] === 1): ?>
                                            <span class="badge bg-success">Active</span>
                                        <?php else: ?>
                                            <span class="badge bg-warning text-dark">Inactive</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><code><?= htmlspecialchars($pt['target']) ?></code></td>
                                    <td><?= (int) $pt['packet_count'] ?></td>
                                    <td><?= (int) $pt['interval_seconds'] ?>s</td>
                                    <td>
                                        <?php $pingStatus = (string) $pt['last_status']; ?>
                                        <?php if ($pingStatus === 'online'): ?>
                                            <span class="badge bg-success">Online</span>
                                        <?php elseif ($pingStatus === 'offline'): ?>
                                            <span class="badge bg-danger">Offline</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">Unknown</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= $pt['last_checked_at'] !== null ? htmlspecialchars(date('Y-m-d H:i:s', strtotime($pt['last_checked_at']))) : 'Never' ?></td>
                                    <?php if ($canManage): ?>
                                        <td>
                                            <div class="d-flex gap-1">
                                                <button class="btn btn-primary btn-sm btn-ping-check" data-id="<?= (int) $pt['id'] ?>" data-name="<?= htmlspecialchars($pt['name']) ?>" title="Check now">
                                                    <i class="bi bi-broadcast"></i> Check Now
                                                </button>
                                                <button class="icon-btn btn-edit-ping" data-id="<?= (int) $pt['id'] ?>" data-name="<?= htmlspecialchars($pt['name'], ENT_QUOTES) ?>" data-target="<?= htmlspecialchars($pt['target'], ENT_QUOTES) ?>" data-packets="<?= (int) $pt['packet_count'] ?>" data-interval="<?= (int) $pt['interval_seconds'] ?>" data-timeout="<?= htmlspecialchars($pt['timeout_action'] ?? '', ENT_QUOTES) ?>" data-success="<?= htmlspecialchars($pt['success_action'] ?? '', ENT_QUOTES) ?>" data-active="<?= (int) $pt['is_active'] ?>" title="Edit">
                                                    <i class="bi bi-pencil"></i>
                                                </button>
                                                <button class="icon-btn text-danger btn-delete-ping" data-id="<?= (int) $pt['id'] ?>" data-name="<?= htmlspecialchars($pt['name']) ?>" title="Delete">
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
            <div class="card-header">
                <span><i class="bi bi-arrow-repeat"></i> OLT Auto-Poll</span>
            </div>
            <div class="card-body p-4">
                <?php if ($canManage): ?>
                    <form id="oltPollConfigForm" class="row g-3" novalidate>
                        <?= csrf_field() ?>
                        <div class="col-md-6">
                            <label for="olt_poll_interval" class="form-label">Poll Interval (minutes)</label>
                            <input type="number" class="form-control" id="olt_poll_interval" name="poll_interval_minutes" min="1" max="60" value="<?= (int) ($oltAlertDefaults['poll_interval_minutes'] ?? 3) ?>" required>
                            <div class="form-text">How often all active OLTs are polled. Must be between 1 and 60 minutes.</div>
                        </div>
                        <div class="col-md-6 d-flex align-items-end">
                            <button type="submit" class="btn btn-primary" id="oltPollConfigSaveBtn"><i class="bi bi-check-lg me-1"></i>Save Interval</button>
                        </div>
                    </form>
                <?php else: ?>
                    <div class="text-muted-c">Poll interval: <strong><?= (int) ($oltAlertDefaults['poll_interval_minutes'] ?? 3) ?></strong> minute(s)</div>
                <?php endif; ?>
            </div>
        </div>

        <div class="card mt-3">
                <span class="badge bg-<?= $oltAlertOpen > 0 ? 'danger' : 'success' ?>"><?= $oltAlertOpen ?> open alert<?= $oltAlertOpen !== 1 ? 's' : '' ?></span>
            </div>
            <div class="card-body p-4">
                <?php if ($canManage): ?>
                    <form id="onuAlertConfigForm" class="row g-3 mb-4" novalidate>
                        <?= csrf_field() ?>
                        <div class="col-12">
                            <span class="fw-semibold"><i class="bi bi-gear me-1"></i>Alert Configuration</span>
                            <span class="text-muted-c small ms-2">Fires when a polled ONU is offline due to LOS (Onu Los deregist reason / offline_los state).</span>
                        </div>
                        <div class="col-md-8">
                            <label for="webhook_url" class="form-label">Webhook URL</label>
                            <input type="url" class="form-control" id="webhook_url" name="webhook_url" maxlength="500" value="<?= htmlspecialchars((string) $oltAlertDefaults['webhook_url'], ENT_QUOTES) ?>" placeholder="https://api.telegram.org/bot&lt;token&gt;/sendMessage">
                            <div class="form-text">Posts a JSON alert payload. Works with Telegram / any messaging API or your own alert script.</div>
                        </div>
                        <div class="col-md-4">
                            <label for="webhook_secret" class="form-label">Webhook Secret (Bearer token)</label>
                            <input type="password" class="form-control" id="webhook_secret" name="webhook_secret" maxlength="255" value="<?= htmlspecialchars((string) $oltAlertDefaults['webhook_secret'], ENT_QUOTES) ?>" autocomplete="off">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label d-block">Webhook</label>
                            <div class="form-check form-switch mt-2">
                                <input class="form-check-input" type="checkbox" id="webhook_enabled" name="webhook_enabled" value="1" <?= (int) $oltAlertDefaults['webhook_enabled'] === 1 ? 'checked' : '' ?>>
                                <label class="form-check-label" for="webhook_enabled">Send webhook alert</label>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label d-block">SMS</label>
                            <div class="form-check form-switch mt-2">
                                <input class="form-check-input" type="checkbox" id="sms_enabled" name="sms_enabled" value="1" <?= (int) $oltAlertDefaults['sms_enabled'] === 1 ? 'checked' : '' ?>>
                                <label class="form-check-label" for="sms_enabled">Send SMS alert</label>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <label for="poll_interval_minutes" class="form-label">Poll Interval (minutes)</label>
                            <input type="number" class="form-control" id="poll_interval_minutes" name="poll_interval_minutes" min="1" max="60" value="<?= (int) $oltAlertDefaults['poll_interval_minutes'] ?>" required>
                        </div>
                        <div class="col-12">
                            <label for="alert_recipients" class="form-label">SMS Alert Recipients <span class="text-muted-c small">(admin phone numbers, one per line)</span></label>
                            <textarea class="form-control font-monospace" id="alert_recipients" name="alert_recipients" rows="2" placeholder="+639123456789"><?= htmlspecialchars((string) ($oltAlertDefaults['alert_recipients'] ?? '')) ?></textarea>
                        </div>
                        <div class="col-md-8">
                            <label class="form-label d-block">Alert Trigger States</label>
                            <?php foreach ($oltAlertStates as $st): ?>
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="checkbox" name="trigger_states[]" id="trigger_<?= htmlspecialchars($st) ?>" value="<?= htmlspecialchars($st) ?>" <?= in_array($st, $oltAlertActiveStates, true) ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="trigger_<?= htmlspecialchars($st) ?>"><?= htmlspecialchars(olt_state_label($st)) ?></label>
                                </div>
                            <?php endforeach; ?>
                            <div class="form-text">ONU states that raise an alert. Offline · LOS is the "Onu Los" fiber-cut condition.</div>
                        </div>
                        <div class="col-md-4">
                            <label for="message_prefix" class="form-label">Message Prefix</label>
                            <input type="text" class="form-control" id="message_prefix" name="message_prefix" maxlength="100" value="<?= htmlspecialchars((string) $oltAlertDefaults['message_prefix'], ENT_QUOTES) ?>" placeholder="e.g. [ISP-ALERT]">
                        </div>
                        <div class="col-12 d-flex justify-content-end">
                            <button type="submit" class="btn btn-primary" id="onuAlertConfigSaveBtn"><i class="bi bi-check-lg me-1"></i>Save Configuration</button>
                        </div>
                    </form>
                <?php endif; ?>
                <div class="table-responsive">
                    <table id="onuAlertsTable" class="table table-hover align-middle mb-0 w-100">
                        <thead>
                            <tr>
                                <th style="width: 50px;">#</th>
                                <th>Status</th>
                                <th>OLT</th>
                                <th>PON / ONU</th>
                                <th>Serial</th>
                                <th>Subscriber</th>
                                <th>State</th>
                                <th>Deregist Reason</th>
                                <th>Detected</th>
                                <th>Resolved</th>
                                <?php if ($canManage): ?><th style="width: 150px;">Actions</th><?php endif; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($oltAlerts as $alert): ?>
                                <tr data-id="<?= (int) $alert['id'] ?>" data-status="<?= htmlspecialchars((string) $alert['status']) ?>">
                                    <td></td>
                                    <td>
                                        <?php if ((string) $alert['status'] === 'open'): ?>
                                            <span class="badge bg-danger">Open</span>
                                        <?php else: ?>
                                            <span class="badge bg-success">Resolved</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?= htmlspecialchars((string) ($alert['olt_code'] !== '' ? $alert['olt_code'] : $alert['olt_model'])) ?>
                                        <div class="text-muted-c small"><?= htmlspecialchars((string) $alert['olt_ip']) ?></div>
                                    </td>
                                    <td><?= (int) $alert['pon_port'] ?> / <?= (int) $alert['onu_index'] ?></td>
                                    <td><?= $alert['ont_serial'] !== null && $alert['ont_serial'] !== '' ? '<code>' . htmlspecialchars($alert['ont_serial']) . '</code>' : '<span class="text-muted-c">—</span>' ?></td>
                                    <td>
                                        <?php if ($alert['subscriber_id'] !== null): ?>
                                            <a href="<?= BASE_URL ?>/pages/subscribers/view.php?id=<?= (int) $alert['subscriber_id'] ?>"><?= htmlspecialchars((string) ($alert['subscriber_name'] !== '' ? $alert['subscriber_name'] : 'Subscriber #' . $alert['subscriber_id'])) ?></a>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">Unregistered</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge" style="background-color: <?= olt_state_color((string) $alert['state']) ?>;"><?= htmlspecialchars(olt_state_label((string) $alert['state'])) ?></span>
                                    </td>
                                    <td><?= $alert['deregist_reason'] !== null && $alert['deregist_reason'] !== '' ? htmlspecialchars($alert['deregist_reason']) : '<span class="text-muted-c">—</span>' ?></td>
                                    <td><?= htmlspecialchars(date('Y-m-d H:i:s', strtotime((string) $alert['sent_at']))) ?></td>
                                    <td><?= $alert['resolved_at'] !== null ? htmlspecialchars(date('Y-m-d H:i:s', strtotime((string) $alert['resolved_at']))) : '<span class="text-muted-c">—</span>' ?></td>
                                    <?php if ($canManage): ?>
                                        <td>
                                            <div class="d-flex gap-1">
                                                <button class="icon-btn btn-alert-detail" data-message="<?= htmlspecialchars((string) $alert['message'], ENT_QUOTES) ?>" title="View message">
                                                    <i class="bi bi-eye"></i>
                                                </button>
                                                <?php if ((string) $alert['status'] === 'open'): ?>
                                                    <button class="btn btn-success btn-sm btn-alert-resolve" data-id="<?= (int) $alert['id'] ?>" title="Mark resolved">
                                                        <i class="bi bi-check-lg"></i> Resolve
                                                    </button>
                                                <?php endif; ?>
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
            <div class="card-header">
                <span><i class="bi bi-server"></i> Server Scheduler Setup</span>
            </div>
            <div class="card-body">
                <p class="text-muted-c small mb-3">
                    The built-in scripts below are dispatched automatically by the master scheduler
                    (<code>cron/scheduler.php</code>). Register it with your server scheduler to run once a
                    minute; it runs every due job on its schedule and records each pass in the Run Log below.
                    These scripts are CLI-only and must be invoked with PHP.
                </p>
                <div class="row g-3">
                    <div class="col-12">
                        <div class="border rounded p-3 bg-primary-subtle">
                            <div class="fw-semibold mb-2"><i class="bi bi-cpu"></i> Master scheduler (recommended — runs every built-in job on schedule)</div>
                            <pre class="bg-light border rounded p-2 mb-1" style="white-space: pre-wrap;"><?= htmlspecialchars('php ' . rtrim(str_replace('\\', '/', dirname(__DIR__)), '/') . '/cron/scheduler.php') ?></pre>
                            <div class="text-muted-c small mb-1">Register once a minute. Windows Task Scheduler:</div>
                            <pre class="bg-light border rounded p-2 mb-1" style="white-space: pre-wrap;"><?= htmlspecialchars('schtasks /Create /TN "NoxRadius Cron Scheduler" /TR "\"' . cron_php_binary() . '\" \"' . rtrim(str_replace('/', '\\', dirname(__DIR__)), '\\') . '\cron\scheduler.php\"" /SC MINUTE /MO 1 /F') ?></pre>
                            <div class="text-muted-c small mb-1">Linux cron:</div>
                            <pre class="bg-light border rounded p-2 mb-1" style="white-space: pre-wrap;">* * * * * php <?= htmlspecialchars(rtrim(str_replace('\\', '/', dirname(__DIR__)), '/')) ?>/cron/scheduler.php</pre>
                            <div class="text-muted-c small">Custom jobs are not auto-dispatched; use their <strong>Run Now</strong> button or run the command yourself.</div>
                        </div>
                    </div>
                    <div class="col-lg-6">
                        <div class="border rounded p-3 h-100">
                            <div class="fw-semibold mb-2"><i class="bi bi-file-earmark-code"></i> Ping Monitor</div>
                            <pre class="bg-light border rounded p-2 mb-1" style="white-space: pre-wrap;"><?= htmlspecialchars('php ' . rtrim(str_replace('\\', '/', dirname(__DIR__)), '/') . '/cron/ping_monitor.php') ?></pre>
                            <div class="text-muted-c small">Continuous daemon, not part of the scheduler. Register to start on boot (Task Scheduler at startup, or <code>@reboot</code> in cron). Supports <code>--once</code> for a single pass.</div>
                        </div>
                    </div>
                    <?php foreach ($jobs as $key => $job): ?>
                        <div class="col-lg-6">
                            <div class="border rounded p-3 h-100">
                                <div class="fw-semibold mb-2"><i class="bi bi-file-earmark-code"></i> <?= htmlspecialchars($job['title']) ?></div>
                                <div class="text-muted-c small mb-1">Schedule: <span class="badge bg-light text-dark border"><?= htmlspecialchars($job['schedule']) ?></span></div>
                                <pre class="bg-light border rounded p-2 mb-1" style="white-space: pre-wrap;">php cron/<?= htmlspecialchars($key) ?>.php --once</pre>
                                <div class="text-muted-c small">Dispatched automatically by the master scheduler on schedule; <code>--once</code> performs a single pass.</div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <div class="card mt-3">
            <div class="card-header">
                <span><i class="bi bi-list-check"></i> Run Log</span>
            </div>
            <div class="card-body p-4">
                <div class="table-responsive">
                    <table id="cronRunsTable" class="table table-hover align-middle mb-0 w-100">
                        <thead>
                            <tr>
                                <th style="width: 50px;">#</th>
                                <th>Script</th>
                                <th>When</th>
                                <th>Duration</th>
                                <th>Status</th>
                                <th>Ran By</th>
                                <th style="width: 100px;">Details</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($runs as $run): ?>
                                <tr>
                                    <td></td>
                                    <td class="fw-semibold"><?= htmlspecialchars($run['script_name']) ?></td>
                                    <td><?= htmlspecialchars(cron_format_db_time((string) $run['created_at'])) ?></td>
                                    <td><?= $run['duration_ms'] !== null ? $run['duration_ms'] . ' ms' : '—' ?></td>
                                    <td>
                                        <span class="badge bg-<?= $run['status'] === 'success' ? 'success' : 'danger' ?>"><?= htmlspecialchars($run['status']) ?></span>
                                    </td>
                                    <td><?= htmlspecialchars($run['ran_by_name'] ?: 'System') ?></td>
                                    <td>
                                        <button class="icon-btn btn-run-view" data-script="<?= htmlspecialchars($run['script_name']) ?>" data-status="<?= htmlspecialchars($run['status']) ?>" data-output="<?= htmlspecialchars($run['output'] ?? '') ?>" data-error="<?= htmlspecialchars($run['error_message'] ?? '') ?>" data-duration="<?= $run['duration_ms'] !== null ? (int) $run['duration_ms'] : '' ?>" title="View details">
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

<div class="modal fade" id="cronJobModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form class="modal-content" id="cronJobForm" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="id" id="cronJobId" value="">
            <div class="modal-header">
                <h5 class="modal-title" id="cronJobModalTitle">Add Cron Job</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-12">
                        <label for="job_name" class="form-label">Job Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="job_name" name="job_name" maxlength="100" placeholder="e.g. Backup Database" required>
                    </div>
                    <div class="col-12">
                        <label for="command" class="form-label">Command <span class="text-danger">*</span></label>
                        <textarea class="form-control" id="command" name="command" rows="3" placeholder="e.g. php cron/backup.php or mysqldump --all-databases > backup.sql" required></textarea>
                        <div class="form-text">Full CLI command executed when this job runs. Runs through the server shell.</div>
                    </div>
                    <div class="col-12">
                        <label for="schedule" class="form-label">Schedule</label>
                        <input type="text" class="form-control" id="schedule" name="schedule" maxlength="150" placeholder="e.g. Every 30 minutes, Daily at 02:00">
                        <div class="form-text">Human-readable note about when the job should run.</div>
                    </div>
                    <div class="col-12">
                        <label for="description" class="form-label">Description</label>
                        <input type="text" class="form-control" id="description" name="description" maxlength="255" placeholder="What does this job do?">
                    </div>
                    <div class="col-12">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1" checked>
                            <label class="form-check-label" for="is_active">Job active</label>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary" id="cronJobSaveBtn">Save Cron Job</button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="pingTargetModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form class="modal-content" id="pingTargetForm" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="id" id="pingTargetId" value="">
            <div class="modal-header">
                <h5 class="modal-title" id="pingTargetModalTitle">Add Device</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="ping_name" class="form-label">Device Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="ping_name" name="name" maxlength="100" placeholder="e.g. Core Router" required>
                    </div>
                    <div class="col-md-6">
                        <label for="ping_target" class="form-label">Ping Target <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="ping_target" name="target" maxlength="255" placeholder="IP address or hostname, e.g. 192.168.1.1" required>
                    </div>
                    <div class="col-md-4">
                        <label for="packet_count" class="form-label">Packet Count</label>
                        <input type="number" class="form-control" id="packet_count" name="packet_count" min="1" max="100" value="10" required>
                        <div class="form-text">ICMP echo packets per check.</div>
                    </div>
                    <div class="col-md-4">
                        <label for="interval_seconds" class="form-label">Interval (seconds)</label>
                        <input type="number" class="form-control" id="interval_seconds" name="interval_seconds" min="5" max="86400" value="20" required>
                        <div class="form-text">How often this device is pinged.</div>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label d-block">Status</label>
                        <div class="form-check form-switch mt-2">
                            <input class="form-check-input" type="checkbox" id="ping_is_active" name="is_active" value="1" checked>
                            <label class="form-check-label" for="ping_is_active">Device monitored</label>
                        </div>
                    </div>
                    <div class="col-12">
                        <label for="timeout_action" class="form-label">On Timeout — Command</label>
                        <textarea class="form-control" id="timeout_action" name="timeout_action" rows="2" placeholder="e.g. php cron/send_email.php admin@isp.ph &quot;Router down&quot; or curl -s https://api.example.com/alert"></textarea>
                        <div class="form-text">Executed when the device goes offline (any packet times out). Fires only on the offline transition.</div>
                    </div>
                    <div class="col-12">
                        <label for="success_action" class="form-label">On Success — Command</label>
                        <textarea class="form-control" id="success_action" name="success_action" rows="2" placeholder="e.g. php cron/send_email.php admin@isp.ph &quot;Router back online&quot;"></textarea>
                        <div class="form-text">Executed when a previously offline device comes back online. Baseline online checks are silent.</div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary" id="pingTargetSaveBtn">Save Device</button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="cronRunModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Cron Run Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <h6 class="text-muted-c mb-2">Script</h6>
                        <p class="mb-3" id="cronRunScript"></p>
                        <h6 class="text-muted-c mb-2">Status</h6>
                        <p class="mb-3" id="cronRunStatus"></p>
                        <h6 class="text-muted-c mb-2">Duration</h6>
                        <p class="mb-3" id="cronRunDuration"></p>
                    </div>
                    <div class="col-md-6">
                        <h6 class="text-success mb-2">Output</h6>
                        <pre class="record-pre" id="cronRunOutput"></pre>
                        <h6 class="text-danger mb-2 mt-3">Error</h6>
                        <pre class="record-pre" id="cronRunError"></pre>
                    </div>
                </div>
            </div>
        </div>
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
    initCrud('cronJobs');
    initCrud('onuAlert');

    $("#oltPollConfigForm").off("submit").on("submit", function (e) {
        e.preventDefault();
        var btn = $("#oltPollConfigSaveBtn");
        if (btn.length) btn.prop("disabled", true);
        $.ajax({
            url: "../../ajax/cron-jobs/olt_poll_config_save.php",
            method: "POST",
            data: $(this).serialize(),
            dataType: "json"
        })
        .done(function (res) {
            if (res && res.success) {
                CRUD.toast("success", res.message || "Configuration saved!");
                setTimeout(function () { location.reload(); }, 700);
            } else {
                CRUD.toast("error", (res && res.message) || "Failed to save configuration.");
                if (btn.length) btn.prop("disabled", false);
            }
        })
        .fail(function () {
            CRUD.toast("error", "Failed to save configuration.");
            if (btn.length) btn.prop("disabled", false);
        });
    });
</script>
</body>
</html>