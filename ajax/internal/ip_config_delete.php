<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/auth.php';
require_once __DIR__ . '/../../helpers/csrf.php';
require_once __DIR__ . '/../../helpers/validation.php';
require_once __DIR__ . '/../../helpers/audit.php';
require_once __DIR__ . '/../../helpers/ip_configuration.php';

auth_require_permission('internal.manage');
csrf_require();

$input = trim_inputs($_POST);

$id = (int) ($input['id'] ?? 0);
$remarks = trim((string) ($input['remarks'] ?? ''));

if ($id <= 0) {
    json_response(false, 'Invalid IP configuration.');
}

$existing = ip_config_get($id);

if ($existing === null) {
    json_response(false, 'IP configuration not found.');
}

ip_config_delete($id, $remarks !== '' ? $remarks : null);

audit_log(
    'internal',
    'delete',
    'Deleted IP configuration "' . $existing['cidr'] . '"',
    audit_encode($existing),
    null
);

json_response(true, 'IP configuration deleted!');
