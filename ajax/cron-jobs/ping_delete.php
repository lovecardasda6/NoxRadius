<?php

declare(strict_types=1);

require_once __DIR__ . '/../../bootstrap.php';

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
