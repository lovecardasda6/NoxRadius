<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/auth.php';
require_once __DIR__ . '/../../helpers/csrf.php';
require_once __DIR__ . '/../../helpers/validation.php';
require_once __DIR__ . '/../../helpers/audit.php';
require_once __DIR__ . '/../../helpers/cron_jobs.php';

auth_require_permission('cron_jobs.manage');
csrf_require();

$input = trim_inputs($_POST);

$key = trim((string) ($input['script_key'] ?? ''));
$customId = (int) ($input['id'] ?? 0);

if ($key !== '' && cron_job_get($key) !== null) {
    $result = cron_job_run($key, ['--once']);
    $logKey = $key;
    $name = cron_job_get($key)['title'];
    $source = $key;
} elseif ($customId > 0 && cron_job_custom_get($customId) !== null) {
    $custom = cron_job_custom_get($customId);
    $result = cron_job_run_custom($customId);
    $logKey = cron_job_custom_log_key($customId);
    $name = $custom['job_name'];
    $source = 'custom:' . $customId;
} else {
    json_response(false, 'Invalid cron job.');
}

cron_job_log($result, $logKey, $name);

audit_log(
    'cron_jobs',
    $result['success'] ? 'run' : 'run_failed',
    'Ran cron job "' . $name . '"' . ($result['success'] ? '' : ' — ' . $result['error']),
    null,
    ['script_key' => $source, 'status' => $result['success'] ? 'success' : 'failed', 'duration_ms' => $result['duration_ms']]
);

if (!$result['success']) {
    json_response(false, 'Cron job failed: ' . $result['error']);
}

json_response(true, 'Cron job ran successfully in ' . $result['duration_ms'] . ' ms.');
