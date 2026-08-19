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

$imgId = (int) ($_POST['id'] ?? 0);
$nodeId = (int) ($_POST['node_id'] ?? 0);

if ($imgId <= 0 || $nodeId <= 0) {
    json_response(false, 'Invalid request.');
}

$img = db_fetch_one(
    'SELECT id, node_id FROM node_images WHERE id = :id AND node_id = :node_id AND deleted_at IS NULL',
    ['id' => $imgId, 'node_id' => $nodeId]
);

if ($img === null) {
    json_response(false, 'Image not found.');
}

db_update('node_images', [
    'deleted_at' => date('Y-m-d H:i:s'),
    'deleted_by' => auth_user_id(),
    'deleted_remarks' => 'Removed from node view',
], 'id = :id AND node_id = :node_id', ['id' => $imgId, 'node_id' => $nodeId]);

json_response(true, 'Photo removed.');
