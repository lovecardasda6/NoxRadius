<?php

declare(strict_types=1);

require_once __DIR__ . '/../../bootstrap.php';

auth_require_permission('networks.manage');
csrf_require();

$id = (int) ($_POST['id'] ?? 0);

if ($id <= 0) {
    json_response(false, 'Invalid zone ID.');
}

try {
    $existing = db_fetch_one('SELECT * FROM zones WHERE id = :id AND deleted_at IS NULL', ['id' => $id]);
    if ($existing === null) {
        json_response(false, 'Zone not found.');
    }

    soft_delete('zones', $id);
    audit_log('zones', 'delete', 'Deleted zone ' . $existing['zone_code'], audit_encode($existing), null);

    json_response(true, 'Zone deleted.');
} catch (Throwable $e) {
    json_response(false, 'Database error occurred.', [], 500);
}
