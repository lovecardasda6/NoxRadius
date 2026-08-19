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

$id = (int) ($_POST['id'] ?? 0);

if ($id <= 0) {
    json_response(false, 'Invalid node ID.');
}

try {
    $existing = db_fetch_one('SELECT * FROM nodes WHERE id = :id AND deleted_at IS NULL', ['id' => $id]);

    if ($existing === null) {
        json_response(false, 'Node not found.');
    }

    db_update('nodes', ['is_approved' => 1], 'id = :id', ['id' => $id]);

    $new = db_fetch_one('SELECT * FROM nodes WHERE id = :id', ['id' => $id]);
    audit_log('nodes', 'approve', 'Approved node ' . $new['name'], audit_encode($existing), audit_encode($new));

    json_response(true, 'Node approved.');
} catch (Throwable $e) {
    json_response(false, 'Database error occurred.', [], 500);
}
