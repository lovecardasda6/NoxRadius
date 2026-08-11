<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/auth.php';
require_once __DIR__ . '/../../helpers/csrf.php';
require_once __DIR__ . '/../../helpers/validation.php';
require_once __DIR__ . '/../../helpers/audit.php';

auth_require_permission('networks.manage');
csrf_require();

$input = trim_inputs($_POST);
$id = (int) ($input['id'] ?? 0);
$nasId = (int) ($input['nas_id'] ?? 0);

if ($nasId <= 0) {
    json_response(false, 'Invalid NAS.');
}

$nas = db_fetch_one('SELECT id, nasname FROM nas WHERE id = :id AND deleted_at IS NULL', ['id' => $nasId]);
if ($nas === null) {
    json_response(false, 'NAS not found.');
}

$name = trim((string) ($input['name'] ?? ''));
if ($name === '') {
    json_response(false, 'Profile name is required.');
}
if (mb_strlen($name) > 64) {
    json_response(false, 'Profile name must not exceed 64 characters.');
}

$data = ['nas_id' => $nasId, 'name' => $name];

try {
    if ($id > 0) {
        $existing = db_fetch_one('SELECT * FROM nas_ppp_profiles WHERE id = :id AND deleted_at IS NULL', ['id' => $id]);
        if ($existing === null) {
            json_response(false, 'Profile not found.');
        }
        if ((int) $existing['nas_id'] !== $nasId) {
            json_response(false, 'Profile does not belong to this NAS.');
        }
        db_update('nas_ppp_profiles', audit_update_columns($data), 'id = :id', ['id' => $id]);
        $new = db_fetch_one('SELECT * FROM nas_ppp_profiles WHERE id = :id', ['id' => $id]);
        audit_log('nas_profile', 'update', 'Updated PPP profile ' . $new['name'] . ' on NAS ' . $nas['nasname'], audit_encode($existing), audit_encode($new));
        json_response(true, 'PPP profile updated.', ['id' => $id]);
    }

    $newId = db_insert('nas_ppp_profiles', audit_add_columns($data));
    $new = db_fetch_one('SELECT * FROM nas_ppp_profiles WHERE id = :id', ['id' => $newId]);
    audit_log('nas_profile', 'add', 'Added PPP profile ' . $new['name'] . ' on NAS ' . $nas['nasname'], null, audit_encode($new));
    json_response(true, 'PPP profile added.', ['id' => $newId]);
} catch (Throwable $e) {
    json_response(false, 'Database error occurred.', [], 500);
}
