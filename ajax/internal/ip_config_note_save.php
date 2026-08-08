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
$ipConfigId = (int) ($input['ip_configuration_id'] ?? 0);
$cidr = trim((string) ($input['cidr'] ?? ''));
$ipRangeFrom = trim((string) ($input['ip_range_from'] ?? ''));
$ipRangeTo = trim((string) ($input['ip_range_to'] ?? ''));
$notes = trim((string) ($input['notes'] ?? ''));

$parent = $ipConfigId > 0 ? ip_config_get($ipConfigId) : null;

if ($parent === null) {
    json_response(false, 'IP configuration not found.');
}

if ($cidr === '') {
    json_response(false, 'The CIDR field is required.');
}

if (mb_strlen($cidr) > 64) {
    json_response(false, 'The CIDR must be at most 64 characters.');
}

if (mb_strlen($ipRangeFrom) > 45) {
    json_response(false, 'The IP range from must be at most 45 characters.');
}

if (mb_strlen($ipRangeTo) > 45) {
    json_response(false, 'The IP range to must be at most 45 characters.');
}

if (mb_strlen($notes) > 2000) {
    json_response(false, 'The notes must be at most 2000 characters.');
}

$existing = $id > 0 ? ip_config_note_get($id) : null;

if ($id > 0 && ($existing === null || (int) $existing['ip_configuration_id'] !== $ipConfigId)) {
    json_response(false, 'Note not found.');
}

$data = [
    'ip_configuration_id' => $ipConfigId,
    'cidr' => $cidr,
    'ip_range_from' => $ipRangeFrom !== '' ? $ipRangeFrom : null,
    'ip_range_to' => $ipRangeTo !== '' ? $ipRangeTo : null,
    'notes' => $notes !== '' ? $notes : null,
];

if ($existing !== null) {
    ip_config_note_save($data, $id);
    audit_log(
        'internal',
        'update',
        'Updated IP configuration note "' . $cidr . '"',
        audit_encode($existing),
        audit_encode($data)
    );
    json_response(true, 'Note updated!', ['id' => $id]);
}

$newId = ip_config_note_save($data);

audit_log(
    'internal',
    'add',
    'Added IP configuration note "' . $cidr . '"',
    null,
    audit_encode($data)
);

json_response(true, 'Note added!', ['id' => $newId]);
