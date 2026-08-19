<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/db_helper.php';
require_once __DIR__ . '/../../helpers/auth.php';
require_once __DIR__ . '/../../helpers/csrf.php';
require_once __DIR__ . '/../../helpers/validation.php';
require_once __DIR__ . '/../../helpers/audit.php';
require_once __DIR__ . '/../../helpers/email_gateway.php';

auth_require_permission('email_gateway.manage');
csrf_require();

$input = trim_inputs($_POST);

if (($input['smtp_host'] ?? '') === '') {
    json_response(false, 'SMTP host is required.');
}

if (($input['from_email'] ?? '') === '') {
    json_response(false, 'From email address is required.');
}

if (!filter_var($input['from_email'], FILTER_VALIDATE_EMAIL)) {
    json_response(false, 'From email address is not valid.');
}

$data = [
    'gateway_name'    => $input['gateway_name'] ?? 'SMTP Gateway',
    'smtp_host'       => $input['smtp_host'],
    'smtp_port'       => (int) ($input['smtp_port'] ?? 587),
    'smtp_encryption' => $input['smtp_encryption'] ?? 'tls',
    'smtp_username'   => $input['smtp_username'] ?? '',
    'smtp_password'   => $input['smtp_password'] ?? '',
    'from_email'      => $input['from_email'],
    'from_name'       => $input['from_name'] ?? '',
    'is_active'       => isset($input['is_active']) && $input['is_active'] === '1' ? 1 : 0,
];

try {
    $before = email_gateway_config();
    $id = email_gateway_config_save($data);
    $after = email_gateway_config();

    audit_log(
        'email_gateway',
        'update',
        'Updated email gateway configuration (' . ($after['gateway_name'] ?? '') . ')',
        $before !== null ? audit_encode($before) : null,
        audit_encode($after)
    );

    json_response(true, 'Email gateway configuration saved.', ['id' => $id]);
} catch (Throwable $e) {
    json_response(false, 'Database error occurred.', [], 500);
}
