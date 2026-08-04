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
    json_response(false, 'Invalid OLT device ID.');
}

try {
    $existing = db_fetch_one('SELECT * FROM olt_devices WHERE id = :id AND deleted_at IS NULL', ['id' => $id]);
    if ($existing === null) {
        json_response(false, 'OLT device not found.');
    }

    soft_delete('olt_devices', $id, $remarks);
    audit_log('olt_devices', 'delete', 'Deleted OLT device ' . $existing['model'] . ' (' . $existing['management_ip'] . ')', audit_encode($existing), null);

    json_response(true, 'OLT device deleted.');
} catch (Throwable $e) {
    json_response(false, 'Database error occurred.', [], 500);
}
