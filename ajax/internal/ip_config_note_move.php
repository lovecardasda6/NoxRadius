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
$direction = trim((string) ($input['direction'] ?? ''));

if ($direction !== 'up' && $direction !== 'down') {
    json_response(false, 'Invalid move direction.');
}

$note = $id > 0 ? ip_config_note_get($id) : null;

if ($note === null) {
    json_response(false, 'Note not found.');
}

if (!ip_config_note_move($id, $direction)) {
    json_response(false, 'Cannot move the note in that direction.');
}

audit_log(
    'internal',
    'update',
    'Moved IP configuration note "' . (string) $note['cidr'] . '" ' . $direction,
    audit_encode($note),
    null
);

json_response(true, 'Note re-ordered!');
