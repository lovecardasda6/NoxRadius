<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/db_helper.php';
require_once __DIR__ . '/../../helpers/auth.php';
require_once __DIR__ . '/../../helpers/csrf.php';
require_once __DIR__ . '/../../helpers/validation.php';
require_once __DIR__ . '/../../helpers/email_gateway.php';
require_once __DIR__ . '/../../helpers/company.php';

auth_require_permission('email_gateway.manage');
csrf_require();

$input = trim_inputs($_POST);

$email = trim($input['email'] ?? '');
if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    json_response(false, 'Please enter a valid email address.');
}

$config = email_gateway_config();
if (!$config || empty($config['smtp_host'])) {
    json_response(false, 'SMTP configuration is missing. Please save the configuration first.');
}

$userId = auth_user_id();

$result = email_gateway_send(
    $email,
    htmlspecialchars(company_name()) . ' Test Email',
    '<h3>Test Email</h3>'
    . '<p>This is a test email sent from your ' . htmlspecialchars(company_name()) . ' Email Gateway.</p>'
    . '<p>If you received this message, your SMTP configuration is working correctly.</p>'
    . '<p><strong>Gateway:</strong> ' . htmlspecialchars($config['gateway_name']) . '</p>'
    . '<p><strong>SMTP Host:</strong> ' . htmlspecialchars($config['smtp_host']) . ':' . $config['smtp_port'] . '</p>'
    . '<p><strong>Time:</strong> ' . date('Y-m-d H:i:s') . '</p>',
    $userId
);

if ($result['success']) {
    json_response(true, 'Test email sent successfully to ' . $email . '.');
} else {
    json_response(false, 'Failed to send test email: ' . ($result['error'] ?? 'Unknown error'));
}
