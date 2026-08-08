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
$remarks = trim((string) ($input['remarks'] ?? ''));

if ($id <= 0) {
    json_response(false, 'Invalid cron job.');
}

$existing = cron_job_custom_get($id);

if ($existing === null) {
    json_response(false, 'Cron job not found.');
}

cron_job_custom_delete($id, $remarks !== '' ? $remarks : null);

audit_log(
    'cron_jobs',
    'delete',
    'Deleted cron job "' . $existing['job_name'] . '"',
    audit_encode($existing),
    null
);

json_response(true, 'Cron job deleted!');
