<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/auth.php';
require_once __DIR__ . '/../../helpers/csrf.php';

auth_require_permission('networks.view');

$nodeId = (int) ($_GET['node_id'] ?? 0);
if ($nodeId <= 0) {
    http_response_code(200);
    header('Content-Type: application/json');
    echo '[]';
    exit;
}

$images = db_fetch_all(
    'SELECT id, image_data, file_name, mime_type FROM node_images WHERE node_id = :node_id AND deleted_at IS NULL ORDER BY id ASC',
    ['node_id' => $nodeId]
);

http_response_code(200);
header('Content-Type: application/json');
echo json_encode($images);
exit;
