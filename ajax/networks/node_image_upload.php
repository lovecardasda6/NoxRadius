<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/auth.php';
require_once __DIR__ . '/../../helpers/csrf.php';
require_once __DIR__ . '/../../helpers/validation.php';

auth_require_permission('networks.manage');
csrf_require();

$nodeId = (int) ($_POST['id'] ?? 0);
if ($nodeId <= 0) {
    json_response(false, 'Invalid node.');
}

$node = db_fetch_one('SELECT id FROM nodes WHERE id = :id AND deleted_at IS NULL', ['id' => $nodeId]);
if ($node === null) {
    json_response(false, 'Node not found.');
}

$existingCount = (int) db_fetch_one(
    'SELECT COUNT(*) AS cnt FROM node_images WHERE node_id = :node_id AND deleted_at IS NULL',
    ['node_id' => $nodeId]
)['cnt'];

$images = $_FILES['node_images'] ?? null;
if ($images === null || !is_array($images['name'])) {
    json_response(false, 'No images provided.');
}

$userId = auth_user_id();
$saved = 0;
$toSave = min(5 - $existingCount, count($images['name']));
if ($toSave <= 0) {
    json_response(false, 'Maximum 5 images reached.');
}

for ($i = 0; $i < $toSave; $i++) {
    if ($images['error'][$i] !== UPLOAD_ERR_OK) continue;

    $tmpName = $images['tmp_name'][$i];
    $fileSize = $images['size'][$i];
    if ($fileSize > 5 * 1024 * 1024) continue;

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $finfo->file($tmpName);
    if (!in_array($mimeType, ['image/jpeg', 'image/png', 'image/gif', 'image/webp'], true)) continue;

    $raw = file_get_contents($tmpName);
    if ($raw === false) continue;

    $b64 = 'data:' . $mimeType . ';base64,' . base64_encode($raw);
    $baseName = $images['name'][$i];

    db_insert('node_images', [
        'node_id' => $nodeId,
        'image_data' => $b64,
        'file_name' => $baseName,
        'mime_type' => $mimeType,
        'created_by' => $userId,
    ]);
    $saved++;
}

if ($saved === 0) {
    json_response(false, 'No valid images to upload.');
}

json_response(true, $saved . ' image(s) uploaded.');
