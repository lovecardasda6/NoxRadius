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

$webhookUrl = trim((string) ($input['webhook_url'] ?? ''));
$webhookSecret = trim((string) ($input['webhook_secret'] ?? ''));
$webhookEnabled = isset($input['webhook_enabled']) && $input['webhook_enabled'] !== '' ? 1 : 0;
$smsEnabled = isset($input['sms_enabled']) && $input['sms_enabled'] !== '' ? 1 : 0;
$alertRecipients = trim((string) ($input['alert_recipients'] ?? ''));
$triggerStates = isset($input['trigger_states']) && is_array($input['trigger_states']) ? $input['trigger_states'] : [];
$pollInterval = (int) ($input['poll_interval_minutes'] ?? 5);
$messagePrefix = trim((string) ($input['message_prefix'] ?? ''));

if ($webhookUrl !== '' && filter_var($webhookUrl, FILTER_VALIDATE_URL) === false) {
    json_response(false, 'The webhook URL must be a valid URL.');
}

if (mb_strlen($webhookUrl) > 500) {
    json_response(false, 'The webhook URL must be at most 500 characters.');
}

if ($webhookEnabled === 1 && $webhookUrl === '') {
    json_response(false, 'A webhook URL is required when the webhook alert is enabled.');
}

if ($smsEnabled === 1) {
    $validRecipients = sms_parse_recipients($alertRecipients);
    if (count($validRecipients) === 0) {
        json_response(false, 'At least one valid admin phone number is required when SMS alerts are enabled.');
    }
}

if (mb_strlen($messagePrefix) > 100) {
    json_response(false, 'The message prefix must be at most 100 characters.');
}

if ($pollInterval < 1 || $pollInterval > 60) {
    json_response(false, 'The poll interval must be between 1 and 60 minutes.');
}

$states = array_values(array_intersect((array) $triggerStates, onu_alert_states()));
if (count($states) === 0) {
    json_response(false, 'Select at least one alert trigger state.');
}

$existing = onu_alert_config();

$data = [
    'webhook_url' => $webhookUrl,
    'webhook_secret' => $webhookSecret,
    'webhook_enabled' => $webhookEnabled,
    'sms_enabled' => $smsEnabled,
    'alert_recipients' => $alertRecipients !== '' ? $alertRecipients : null,
    'trigger_states' => implode(',', $states),
    'poll_interval_minutes' => $pollInterval,
    'message_prefix' => $messagePrefix,
];

if ($existing !== null) {
    onu_alert_config_save($data);
    audit_log(
        'olt_alerts',
        'update',
        'Updated OLT ONU alert configuration',
        audit_encode($existing),
        audit_encode($data)
    );
    json_response(true, 'OLT ONU alert configuration updated!', ['id' => (int) $existing['id']]);
}

$newId = onu_alert_config_save($data);

audit_log(
    'olt_alerts',
    'add',
    'Created OLT ONU alert configuration',
    null,
    audit_encode($data)
);

json_response(true, 'OLT ONU alert configuration saved!', ['id' => $newId]);
