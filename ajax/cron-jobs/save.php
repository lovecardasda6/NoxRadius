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

$id = (int) ($input['id'] ?? 0);
$jobName = trim((string) ($input['job_name'] ?? ''));
$command = trim((string) ($input['command'] ?? ''));
$schedule = trim((string) ($input['schedule'] ?? ''));
$description = trim((string) ($input['description'] ?? ''));
$isActive = isset($input['is_active']) && $input['is_active'] !== '' ? 1 : 0;

if ($jobName === '') {
    json_response(false, 'The job name field is required.');
}

if (mb_strlen($jobName) > 100) {
    json_response(false, 'The job name must be at most 100 characters.');
}

if ($command === '') {
    json_response(false, 'The command field is required.');
}

if (mb_strlen($schedule) > 150) {
    json_response(false, 'The schedule must be at most 150 characters.');
}

if (mb_strlen($description) > 255) {
    json_response(false, 'The description must be at most 255 characters.');
}

$existing = $id > 0 ? cron_job_custom_get($id) : null;

if ($id > 0 && $existing === null) {
    json_response(false, 'Cron job not found.');
}

$data = [
    'job_name' => $jobName,
    'command' => $command,
    'schedule' => $schedule,
    'description' => $description,
    'is_active' => $isActive,
];

if ($existing !== null) {
    cron_job_custom_save($data, $id);
    audit_log(
        'cron_jobs',
        'update',
        'Updated cron job "' . $jobName . '"',
        audit_encode($existing),
        audit_encode($data)
    );
    json_response(true, 'Cron job updated!', ['id' => $id]);
}

$newId = cron_job_custom_save($data);

audit_log(
    'cron_jobs',
    'add',
    'Added cron job "' . $jobName . '"',
    null,
    audit_encode($data)
);

json_response(true, 'Cron job created!', ['id' => $newId]);
