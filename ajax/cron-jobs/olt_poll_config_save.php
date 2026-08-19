<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/auth.php';
require_once __DIR__ . '/../../helpers/csrf.php';
require_once __DIR__ . '/../../helpers/validation.php';
require_once __DIR__ . '/../../helpers/audit.php';
require_once __DIR__ . '/../../helpers/onu_alert.php';

auth_require_permission('cron_jobs.manage');
csrf_require();

$input = trim_inputs($_POST);

$pollInterval = (int) ($input['poll_interval_minutes'] ?? 3);

if ($pollInterval < 1 || $pollInterval > 60) {
    json_response(false, 'The poll interval must be between 1 and 60 minutes.');
}

$existing = onu_alert_config();

$data = [
    'poll_interval_minutes' => $pollInterval,
];

if ($existing !== null) {
    onu_alert_config_save($data);
    audit_log(
        'olt_poll',
        'update',
        'Updated OLT Auto-Poll interval to ' . $pollInterval . ' minute(s)',
        audit_encode(['poll_interval_minutes' => $existing['poll_interval_minutes'] ?? 5]),
        audit_encode($data)
    );
} else {
    $data['webhook_url'] = '';
    $data['webhook_secret'] = '';
    $data['webhook_enabled'] = 0;
    $data['sms_enabled'] = 0;
    $data['alert_recipients'] = null;
    $data['trigger_states'] = 'offline_los';
    $data['message_prefix'] = '';
    onu_alert_config_save($data);
    audit_log(
        'olt_poll',
        'add',
        'Created OLT Auto-Poll config with interval ' . $pollInterval . ' minute(s)',
        null,
        audit_encode($data)
    );
}

json_response(true, 'OLT Auto-Poll interval updated to ' . $pollInterval . ' minute(s).');
