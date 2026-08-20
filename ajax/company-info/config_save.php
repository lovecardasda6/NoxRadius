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
require_once __DIR__ . '/../../helpers/company.php';

auth_require_permission('email_gateway.manage');
csrf_require();

$input = trim_inputs($_POST);

if (($input['company_name'] ?? '') === '') {
    json_response(false, 'Company name is required.');
}

$data = [
    'company_name'    => $input['company_name'],
    'tagline'         => $input['tagline'] ?? '',
    'company_address' => $input['company_address'] ?? '',
    'company_phone'   => $input['company_phone'] ?? '',
    'company_email'   => $input['company_email'] ?? '',
];

if (!empty($_FILES['company_logo']['tmp_name']) && $_FILES['company_logo']['error'] === UPLOAD_ERR_OK) {
    $file = $_FILES['company_logo'];
    $maxSize = 2 * 1024 * 1024;
    if ($file['size'] > $maxSize) {
        json_response(false, 'Logo must be 2MB or smaller.');
    }

    $allowed = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $finfo->file($file['tmp_name']);
    if (!in_array($mimeType, $allowed, true)) {
        json_response(false, 'Logo must be a JPEG, PNG, GIF, or WebP image.');
    }

    $raw = file_get_contents($file['tmp_name']);
    $data['company_logo'] = 'data:' . $mimeType . ';base64,' . base64_encode($raw);
} elseif (($input['company_logo_data'] ?? '') !== '') {
    $logoData = $input['company_logo_data'];
    if (preg_match('/^data:image\/\w+;base64,/', $logoData)) {
        $data['company_logo'] = $logoData;
    }
}

try {
    $before = company_config();
    $id = company_config_save($data);
    $after = company_config();

    $auditBefore = $before !== null ? array_diff_key($before, array_flip(['company_logo'])) : null;
    $auditAfter = $after !== null ? array_diff_key($after, array_flip(['company_logo'])) : null;

    audit_log(
        'company_info',
        'update',
        'Updated company information (' . ($data['company_name'] ?? '') . ')',
        $auditBefore !== null ? audit_encode($auditBefore) : null,
        audit_encode($auditAfter)
    );

    json_response(true, 'Company information saved.', ['id' => $id]);
} catch (Throwable $e) {
    json_response(false, 'Database error occurred.', [], 500);
}
