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

$id = (int) ($_POST['id'] ?? 0);
$remarks = trim((string) ($_POST['remarks'] ?? ''));

if ($id <= 0) {
    json_response(false, 'Invalid template ID.');
}

try {
    $existing = sms_template_get($id);

    if ($existing === null) {
        json_response(false, 'Template not found.');
    }

    sms_template_delete($id, $remarks);
    audit_log('sms_gateway', 'delete', 'Deleted SMS template ' . $existing['template_name'], audit_encode($existing), null);

    json_response(true, 'Template deleted successfully.');
} catch (Throwable $e) {
    json_response(false, 'Database error occurred.', [], 500);
}
