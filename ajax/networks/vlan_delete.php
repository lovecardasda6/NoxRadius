<?php

declare(strict_types=1);

require_once __DIR__ . '/../../bootstrap.php';

auth_require_permission('networks.manage');
csrf_require();

$id = (int) ($_POST['id'] ?? 0);

if ($id <= 0) {
    json_response(false, 'Invalid VLAN ID.');
}

try {
    $existing = db_fetch_one('SELECT * FROM vlans WHERE id = :id AND deleted_at IS NULL', ['id' => $id]);
    if ($existing === null) {
        json_response(false, 'VLAN not found.');
    }

    soft_delete('vlans', $id);
    audit_log('vlans', 'delete', 'Deleted VLAN ' . $existing['vlan_id'], audit_encode($existing), null);

    json_response(true, 'VLAN deleted.');
} catch (Throwable $e) {
    json_response(false, 'Database error occurred.', [], 500);
}
