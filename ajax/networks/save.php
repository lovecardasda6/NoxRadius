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

// Admin-created nodes are approved by default; field leader / staff-created
// nodes land in the Unconfirmed tab until an admin approves them.
$isAdmin = auth_user_role() === 'admin';

$input = trim_inputs($_POST);
$id = (int) ($input['id'] ?? 0);

if (($input['name'] ?? '') === '' || ($input['type'] ?? '') === '') {
    json_response(false, 'Node name and Type are required.');
}

$lineColor = $input['line_color'] ?? '';
if ($lineColor === '' || !preg_match('/^#[0-9a-fA-F]{6}$/', $lineColor)) {
    json_response(false, 'Connection line color is required.');
}

$parentId = ($input['parent_id'] ?? '') === '' ? null : (int) $input['parent_id'];
$ports = ($input['ports'] ?? '') === '' ? null : (int) $input['ports'];
$inReading = ($input['in_reading'] ?? '') === '' ? null : (float) $input['in_reading'];
$outReading = ($input['out_reading'] ?? '') === '' ? null : (float) $input['out_reading'];
$portReading = ($input['port_reading'] ?? '') === '' ? null : (int) $input['port_reading'];
$coverageM = ($input['coverage_m'] ?? '') === '' ? null : (float) $input['coverage_m'];
$latitude = ($input['latitude'] ?? '') === '' ? null : (float) $input['latitude'];
$longitude = ($input['longitude'] ?? '') === '' ? null : (float) $input['longitude'];
$zoneId = ($input['zone_id'] ?? '') === '' ? null : (int) $input['zone_id'];

if ($latitude === null && $longitude !== null) {
    json_response(false, 'Latitude is required when longitude is set.');
}
if ($longitude === null && $latitude !== null) {
    json_response(false, 'Longitude is required when latitude is set.');
}

if ($parentId !== null && $parentId === $id) {
    json_response(false, 'A node cannot be its own parent.');
}

if ($parentId !== null && db_fetch_one('SELECT id FROM nodes WHERE id = :id AND deleted_at IS NULL', ['id' => $parentId]) === null) {
    json_response(false, 'Selected parent node does not exist.');
}

$data = [
    'parent_id' => $parentId,
    'name' => $input['name'],
    'type' => $input['type'],
    'ports' => $ports,
    'in_reading' => $inReading,
    'out_reading' => $outReading,
    'port_reading' => $portReading,
    'latitude' => $latitude,
    'longitude' => $longitude,
    'coverage_m' => $coverageM,
    'line_color' => strtolower($lineColor),
    'zone_id' => $zoneId,
    'is_active' => isset($input['is_active']) ? 1 : 0,
    'note' => $input['note'] ?? '',
];

try {
    if ($id > 0) {
        $existing = db_fetch_one('SELECT * FROM nodes WHERE id = :id AND deleted_at IS NULL', ['id' => $id]);

        if ($existing === null) {
            json_response(false, 'Node not found.');
        }

        db_update('nodes', audit_update_columns($data), 'id = :id', ['id' => $id]);

        $deletedImageIds = $_POST['deleted_image_ids'] ?? [];
        if (!is_array($deletedImageIds)) $deletedImageIds = [];
        foreach ($deletedImageIds as $delImgId) {
            $delImgId = (int) $delImgId;
            if ($delImgId > 0) {
                db_update('node_images', [
                    'deleted_at' => date('Y-m-d H:i:s'),
                    'deleted_by' => auth_user_id(),
                    'deleted_remarks' => 'Removed during node edit',
                ], 'id = :id AND node_id = :node_id', ['id' => $delImgId, 'node_id' => $id]);
            }
        }

        $nodeImages = $_POST['node_images'] ?? [];
        if (!is_array($nodeImages)) $nodeImages = [];
        $nodeImages = array_slice($nodeImages, 0, 5);
        $userId = auth_user_id();
        foreach ($nodeImages as $imgData) {
            $imgData = trim((string) $imgData);
            if ($imgData === '') continue;
            $mimeType = 'image/jpeg';
            if (preg_match('/^data:([^;]+);/', $imgData, $m)) {
                $mimeType = $m[1];
            }
            db_insert('node_images', [
                'node_id' => $id,
                'image_data' => $imgData,
                'file_name' => 'node_' . $id . '_' . microtime(true),
                'mime_type' => $mimeType,
                'created_by' => $userId,
            ]);
        }

        $new = db_fetch_one('SELECT * FROM nodes WHERE id = :id', ['id' => $id]);
        audit_log('nodes', 'update', 'Updated node ' . $new['name'], audit_encode($existing), audit_encode($new));

        json_response(true, 'Node updated successfully.', ['id' => $id]);
    }

    $data['is_approved'] = $isAdmin ? 1 : 0;
    $newId = db_insert('nodes', audit_add_columns($data));
    $new = db_fetch_one('SELECT * FROM nodes WHERE id = :id', ['id' => $newId]);
    audit_log('nodes', 'add', 'Added node ' . $new['name'], null, audit_encode($new));

    $nodeImages = $_POST['node_images'] ?? [];
    if (!is_array($nodeImages)) $nodeImages = [];
    $nodeImages = array_slice($nodeImages, 0, 5);
    $userId = auth_user_id();
    foreach ($nodeImages as $imgData) {
        $imgData = trim((string) $imgData);
        if ($imgData === '') continue;
        $mimeType = 'image/jpeg';
        if (preg_match('/^data:([^;]+);/', $imgData, $m)) {
            $mimeType = $m[1];
        }
        db_insert('node_images', [
            'node_id' => $newId,
            'image_data' => $imgData,
            'file_name' => 'node_' . $newId . '_' . microtime(true),
            'mime_type' => $mimeType,
            'created_by' => $userId,
        ]);
    }

    json_response(true, 'Node added successfully.', ['id' => $newId]);
} catch (Throwable $e) {
    json_response(false, 'Database error occurred.', [], 500);
}
