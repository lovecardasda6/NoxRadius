<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/auth.php';
require_once __DIR__ . '/../../helpers/csrf.php';
require_once __DIR__ . '/../../helpers/validation.php';
require_once __DIR__ . '/../../helpers/audit.php';
require_once __DIR__ . '/../../helpers/sms_gateway.php';

auth_require_permission('sms_gateway.manage');
csrf_require();

$input = trim_inputs($_POST);

if (($input['gateway_url'] ?? '') === '') {
    json_response(false, 'Gateway URL is required.');
}

$data = [
    'gateway_name' => $input['gateway_name'] ?? 'Traccar SMS Gateway',
    'gateway_url' => $input['gateway_url'],
    'auth_token' => $input['auth_token'] ?? '',
    'username' => $input['username'] ?? '',
    'password' => $input['password'] ?? '',
    'sms_template' => $input['sms_template'] ?? '',
    'is_active' => isset($input['is_active']) && $input['is_active'] === '1' ? 1 : 0,
];

try {
    $before = sms_gateway_config();
    $id = sms_gateway_config_save($data);
    $after = sms_gateway_config();

    audit_log(
        'sms_gateway',
        'update',
        'Updated SMS gateway configuration (' . ($after['gateway_name'] ?? '') . ')',
        $before !== null ? audit_encode($before) : null,
        audit_encode($after)
    );

    json_response(true, 'SMS gateway configuration saved.', ['id' => $id]);
} catch (Throwable $e) {
    json_response(false, 'Database error occurred.', [], 500);
}
