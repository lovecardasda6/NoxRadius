<?php

declare(strict_types=1);

require_once __DIR__ . '/../../bootstrap.php';

require_once __DIR__ . '/../../helpers/ip_configuration.php';

auth_require_permission('internal.manage');
csrf_require();

$input = trim_inputs($_POST);

$id = (int) ($input['id'] ?? 0);
$remarks = trim((string) ($input['remarks'] ?? ''));

$existing = $id > 0 ? ip_config_note_get($id) : null;

if ($existing === null) {
    json_response(false, 'Note not found.');
}

ip_config_note_delete($id, $remarks !== '' ? $remarks : null);

audit_log(
    'internal',
    'delete',
    'Deleted IP configuration note "' . (string) $existing['cidr'] . '"',
    audit_encode($existing),
    null
);

json_response(true, 'Note deleted!');
