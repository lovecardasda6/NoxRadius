<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/csrf.php';
require_once __DIR__ . '/../../helpers/validation.php';
require_once __DIR__ . '/../../helpers/technician.php';

tech_require();
tech_require_permission('tickets.process');

$docId = (int) ($_GET['id'] ?? 0);
if ($docId <= 0) {
    json_response(false, 'Invalid document ID.');
}

$doc = db_fetch_one(
    'SELECT id, image_data, mime_type
     FROM subscriber_documents
     WHERE id = :id AND deleted_at IS NULL',
    ['id' => $docId]
);

if ($doc === null || empty($doc['image_data'])) {
    json_response(false, 'Document not found or has no image.');
}

json_response(true, '', ['image_data' => $doc['image_data'], 'mime_type' => $doc['mime_type']]);
