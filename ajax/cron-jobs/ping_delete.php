<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/auth.php';
require_once __DIR__ . '/../../helpers/csrf.php';
require_once __DIR__ . '/../../helpers/validation.php';
require_once __DIR__ . '/../../helpers/audit.php';
require_once __DIR__ . '/../../helpers/ping_monitor.php';

auth_require_permission('cron_jobs.manage');
csrf_require();

$input = trim_inputs($_POST);

$id = (int) ($input['id'] ?? 0);
$remarks = trim((string) ($input['remarks'] ?? ''));

if ($id <= 0) {
    json_response(false, 'Invalid ping target.');
}

$existing = ping_target_get($id);

if ($existing === null) {
    json_response(false, 'Ping target not found.');
}

ping_target_delete($id, $remarks !== '' ? $remarks : null);

audit_log(
    'ping_monitor',
    'delete',
    'Deleted ping target "' . $existing['name'] . '"',
    audit_encode($existing),
    null
);

json_response(true, 'Ping target deleted!');
