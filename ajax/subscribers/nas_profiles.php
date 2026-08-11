<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/auth.php';
require_once __DIR__ . '/../../helpers/csrf.php';
require_once __DIR__ . '/../../helpers/validation.php';

auth_require_permission('subscribers.view');
csrf_require();

$nasId = (int) ($_POST['nas_id'] ?? 0);
if ($nasId <= 0) {
    json_response(false, 'Invalid NAS.');
}

$nas = db_fetch_one('SELECT id, nasname FROM nas WHERE id = :id AND deleted_at IS NULL', ['id' => $nasId]);
if ($nas === null) {
    json_response(false, 'NAS not found.');
}

$profiles = db_fetch_all(
    'SELECT id, name FROM nas_ppp_profiles
     WHERE nas_id = :id AND deleted_at IS NULL
     ORDER BY name',
    ['id' => $nasId]
);

json_response(true, 'PPP profiles loaded.', ['profiles' => $profiles]);
