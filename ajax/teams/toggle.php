<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/auth.php';
require_once __DIR__ . '/../../helpers/csrf.php';
require_once __DIR__ . '/../../helpers/validation.php';
require_once __DIR__ . '/../../helpers/audit.php';

auth_require_permission('teams.manage');
csrf_require();

$id = (int) ($_POST['id'] ?? 0);

if ($id <= 0) {
    json_response(false, 'Invalid team ID.');
}

try {
    $existing = db_fetch_one('SELECT * FROM teams WHERE id = :id AND deleted_at IS NULL', ['id' => $id]);

    if ($existing === null) {
        json_response(false, 'Team not found.');
    }

    $newState = (int) $existing['is_active'] === 1 ? 0 : 1;
    $label = $newState === 1 ? 'enabled' : 'disabled';

    db_update('teams', audit_update_columns(['is_active' => $newState]), 'id = :id', ['id' => $id]);
    audit_log('teams', 'update', 'Team ' . $existing['name'] . ' ' . $label, audit_encode(['is_active' => $newState]), null);

    json_response(true, 'Team ' . $label . ' successfully.', ['is_active' => $newState]);
} catch (Throwable $e) {
    json_response(false, 'Database error occurred.', [], 500);
}
