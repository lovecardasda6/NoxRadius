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
$remarks = trim((string) ($_POST['remarks'] ?? ''));

if ($id <= 0) {
    json_response(false, 'Invalid profile ID.');
}

try {
    $existing = db_fetch_one('SELECT * FROM nas_ppp_profiles WHERE id = :id AND deleted_at IS NULL', ['id' => $id]);

    if ($existing === null) {
        json_response(false, 'PPP profile not found.');
    }

    soft_delete('nas_ppp_profiles', $id, $remarks);
    audit_log('nas_profile', 'delete', 'Deleted PPP profile ' . $existing['name'] . ' on NAS #' . $existing['nas_id'], audit_encode($existing), null);

    json_response(true, 'PPP profile deleted.');
} catch (Throwable $e) {
    json_response(false, 'Database error occurred.', [], 500);
}
