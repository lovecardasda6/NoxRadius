<?php

declare(strict_types=1);

require_once __DIR__ . '/../../bootstrap.php';
require_once __DIR__ . '/../../helpers/tr069.php';

auth_require_permission('networks.manage');
csrf_require();

$input = trim_inputs($_POST);
$taskId = (int) ($input['id'] ?? 0);

if ($taskId <= 0) {
    json_response(false, 'Invalid task.');
}

$task = db_fetch_one('SELECT * FROM acs_tasks WHERE id = :id', ['id' => $taskId]);
if ($task === null) {
    json_response(false, 'Task not found.');
}

if ((string) $task['status'] !== 'pending') {
    json_response(false, 'Only pending tasks can be cancelled.');
}

try {
    db_update('acs_tasks', ['status' => 'cancelled'], 'id = :id', ['id' => $taskId]);

    $updated = db_fetch_one('SELECT * FROM acs_tasks WHERE id = :id', ['id' => $taskId]);
    audit_log(
        'acs',
        'update',
        'Cancelled TR-069 task ' . $task['task_type'] . ' #' . $taskId,
        audit_encode($task),
        audit_encode($updated ?? $task)
    );

    json_response(true, 'Task cancelled.');
} catch (Throwable $e) {
    json_response(false, 'Database error occurred.', [], 500);
}
