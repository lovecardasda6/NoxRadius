<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/auth.php';
require_once __DIR__ . '/../../helpers/csrf.php';
require_once __DIR__ . '/../../helpers/validation.php';
require_once __DIR__ . '/../../helpers/audit.php';
require_once __DIR__ . '/../../helpers/company.php';

if (!auth_check()) {
    json_response(false, 'Session expired. Please log in again.', [], 401);
}
if (!auth_can('payments.reconcile')) {
    json_response(false, 'You do not have permission to manage OR settings.', [], 403);
}
csrf_require();

$input = trim_inputs($_POST);

$orEnabled = (int) ($input['or_enabled'] ?? 0);
$orPrefix  = mb_substr(trim((string) ($input['or_prefix'] ?? 'OR')), 0, 20);
$orFrom    = (int) ($input['or_from'] ?? 1000);
$orTo      = (int) ($input['or_to'] ?? 9999);

if ($orPrefix === '') {
    $orPrefix = 'OR';
}
if ($orFrom < 1) {
    $orFrom = 1;
}
if ($orTo < $orFrom) {
    $orTo = $orFrom;
}

$config = company_config();
$current = $config !== null ? (int) ($config['or_current'] ?? $orFrom) : $orFrom;

if ($current < $orFrom) {
    $current = $orFrom;
}

company_config_save([
    'or_enabled' => $orEnabled ? 1 : 0,
    'or_prefix'  => $orPrefix,
    'or_from'    => $orFrom,
    'or_to'      => $orTo,
    'or_current' => $current,
]);

audit_log(
    'payments',
    'update',
    'Updated OR settings: enabled=' . ($orEnabled ? 'yes' : 'no')
        . ', prefix=' . $orPrefix
        . ', range=' . $orFrom . '-' . $orTo
        . ', current=' . $current,
    null,
    audit_encode([
        'or_enabled' => $orEnabled,
        'or_prefix'  => $orPrefix,
        'or_from'    => $orFrom,
        'or_to'      => $orTo,
        'or_current' => $current,
    ])
);

json_response(true, 'OR settings saved.', [
    'or_enabled' => $orEnabled,
    'or_prefix'  => $orPrefix,
    'or_from'    => $orFrom,
    'or_to'      => $orTo,
    'or_current' => $current,
]);
