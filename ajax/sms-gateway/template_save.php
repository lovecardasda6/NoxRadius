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
$id = (int) ($input['id'] ?? 0);

if (($input['template_name'] ?? '') === '') {
    json_response(false, 'Template name is required.');
}

if (($input['body'] ?? '') === '') {
    json_response(false, 'Message body is required.');
}

if (mb_strlen($input['body']) > 160) {
    json_response(false, 'Message body must not exceed 160 characters.');
}

$data = [
    'template_name' => $input['template_name'],
    'body' => $input['body'],
    'is_active' => isset($input['is_active']) && $input['is_active'] === '1' ? 1 : 0,
];

try {
    if ($id > 0) {
        $existing = sms_template_get($id);

        if ($existing === null) {
            json_response(false, 'Template not found.');
        }

        sms_template_save($data, $id);

        $new = sms_template_get($id);
        audit_log('sms_gateway', 'update', 'Updated SMS template ' . $new['template_name'], audit_encode($existing), audit_encode($new));

        json_response(true, 'Template updated successfully.', ['id' => $id]);
    }

    $newId = sms_template_save($data);
    $new = sms_template_get($newId);
    audit_log('sms_gateway', 'add', 'Added SMS template ' . $new['template_name'], null, audit_encode($new));

    json_response(true, 'Template added successfully.', ['id' => $newId]);
} catch (Throwable $e) {
    json_response(false, 'Database error occurred.', [], 500);
}
