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
require_once __DIR__ . '/../../helpers/ping_monitor.php';

auth_require_permission('cron_jobs.manage');
csrf_require();

$input = trim_inputs($_POST);

$id = (int) ($input['id'] ?? 0);

if ($id <= 0) {
    json_response(false, 'Invalid ping target.');
}

$target = ping_target_get($id);

if ($target === null) {
    json_response(false, 'Ping target not found.');
}

$start = microtime(true);
$result = ping_monitor_check($id);
$duration = (int) round((microtime(true) - $start) * 1000);

$output = $result['summary'];

if ($result['action_fired']) {
    $output .= "\nAction: " . ($result['action'] !== '' ? $result['action'] : '(none)');
    if ($result['action_output'] !== '') {
        $output .= "\n" . $result['action_output'];
    }
}

$ok = $result['status'] === 'online';

cron_job_log(
    [
        'success' => $ok,
        'output' => $output,
        'error' => $ok ? '' : 'Device is offline (' . $result['summary'] . ').',
        'duration_ms' => $duration,
    ],
    'ping:' . $id,
    $target['name']
);

audit_log(
    'ping_monitor',
    $ok ? 'online' : 'offline',
    'Ping check for "' . $target['name'] . '" is ' . $result['status'] . ' — ' . $result['summary'],
    null,
    ['target_id' => $id, 'status' => $result['status'], 'changed' => $result['changed'], 'action_fired' => $result['action_fired']]
);

if (!$ok) {
    json_response(false, 'Device is offline — ' . $result['summary'], [
        'status' => $result['status'],
        'changed' => $result['changed'],
        'action_fired' => $result['action_fired'],
        'action_output' => $result['action_output'],
        'output' => $output,
    ]);
}

json_response(true, 'Device is online — ' . $result['summary'], [
    'status' => $result['status'],
    'changed' => $result['changed'],
    'action_fired' => $result['action_fired'],
    'action_output' => $result['action_output'],
    'output' => $output,
]);
