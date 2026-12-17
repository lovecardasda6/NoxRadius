<?php

declare(strict_types=1);

require_once __DIR__ . '/../../bootstrap.php';
require_once __DIR__ . '/../../helpers/tr069.php';

auth_require_permission('networks.manage');
csrf_require();

$input = trim_inputs($_POST);
$deviceId = (int) ($input['device_id'] ?? 0);
$taskType = (string) ($input['task_type'] ?? '');

if ($deviceId <= 0) {
    json_response(false, 'Invalid device.');
}

$device = db_fetch_one('SELECT * FROM acs_devices WHERE id = :id AND deleted_at IS NULL', ['id' => $deviceId]);
if ($device === null) {
    json_response(false, 'Device not found.');
}

if (!array_key_exists($taskType, acs_task_types())) {
    json_response(false, 'Invalid task type.');
}

$payload = [];

switch ($taskType) {
    case 'get_parameter_values':
        $lines = preg_split('/\r\n|\r|\n/', (string) ($input['parameter_names'] ?? '')) ?: [];
        $names = [];
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            if (mb_strlen($line) > 255) {
                json_response(false, 'Parameter name must be 255 characters or fewer.');
            }
            $names[] = $line;
        }
        $names = array_values(array_unique($names));
        if ($names === []) {
            json_response(false, 'Enter at least one parameter name or path.');
        }
        if (count($names) > 50) {
            json_response(false, 'At most 50 parameter names per request.');
        }
        $payload = ['names' => $names];
        break;

    case 'set_parameter_values':
        $lines = preg_split('/\r\n|\r|\n/', (string) ($input['parameter_values'] ?? '')) ?: [];
        $parameters = [];
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || !str_contains($line, '=')) {
                continue;
            }
            [$name, $value] = explode('=', $line, 2);
            $name = trim($name);
            if ($name === '') {
                continue;
            }
            if (mb_strlen($name) > 255) {
                json_response(false, 'Parameter name must be 255 characters or fewer.');
            }
            $parameters[$name] = ['value' => trim($value), 'type' => 'string'];
        }
        if ($parameters === []) {
            json_response(false, 'Enter at least one parameter as Name=Value.');
        }
        $payload = ['parameters' => $parameters, 'parameter_key' => 'nx' . date('YmdHis')];
        break;

    case 'reboot':
    case 'factory_reset':
        $payload = [];
        break;

    case 'download':
        $url = (string) ($input['url'] ?? '');
        if ($url === '' || filter_var($url, FILTER_VALIDATE_URL) === false) {
            json_response(false, 'Enter a valid download URL.');
        }
        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        if (!in_array($scheme, ['http', 'https'], true)) {
            json_response(false, 'Download URL must use http or https.');
        }
        $fileType = (string) ($input['file_type'] ?? '1');
        if (!in_array($fileType, ['1', '2', '3'], true)) {
            json_response(false, 'Invalid file type.');
        }
        $payload = [
            'url' => $url,
            'file_type' => $fileType,
            'username' => (string) ($input['username'] ?? ''),
            'password' => (string) ($input['password'] ?? ''),
            'target_file_name' => (string) ($input['target_file_name'] ?? ''),
        ];
        break;
}

try {
    $taskId = acs_queue_task($deviceId, $taskType, $payload, auth_user_id());

    $task = db_fetch_one('SELECT * FROM acs_tasks WHERE id = :id', ['id' => $taskId]);
    audit_log(
        'acs',
        'add',
        'Queued TR-069 task ' . $taskType . ' for device ' . acs_device_label($device),
        null,
        audit_encode($task ?? ['id' => $taskId, 'task_type' => $taskType])
    );

    json_response(true, 'Task queued. It runs on the device\'s next CWMP session.', ['id' => $taskId]);
} catch (Throwable $e) {
    json_response(false, 'Database error occurred.', [], 500);
}
