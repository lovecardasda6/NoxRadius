<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/db_helper.php';
require_once __DIR__ . '/../../helpers/auth.php';
require_once __DIR__ . '/../../helpers/csrf.php';
require_once __DIR__ . '/../../helpers/validation.php';
require_once __DIR__ . '/../../helpers/audit.php';

auth_require_permission('tickets.manage');
csrf_require();

$input = trim_inputs($_POST);

$id = (int) ($input['id'] ?? 0);
if ($id <= 0) {
    json_response(false, 'Invalid ticket ID.');
}

$existing = db_fetch_one('SELECT * FROM tickets WHERE id = :id AND deleted_at IS NULL', ['id' => $id]);
if ($existing === null) {
    json_response(false, 'Ticket not found.');
}

if (($existing['status'] ?? '') !== 'complete') {
    json_response(false, 'Only completed tickets can be closed.');
}

$rating = ($input['rating'] ?? '') === '' ? null : (int) $input['rating'];
if ($rating !== null && ($rating < 1 || $rating > 5)) {
    json_response(false, 'Rating must be between 1 and 5.');
}

$notes = trim((string) ($input['close_notes'] ?? ''));
$userId = auth_user_id();

$data = [
    'status'           => 'closed',
    'ticket_status'    => 'complete',
    'technician_rating' => $rating,
    'close_notes'      => $notes !== '' ? $notes : null,
    'closed_at'        => date('Y-m-d H:i:s'),
    'closed_by'        => $userId,
];

db_update('tickets', audit_update_columns($data), 'id = :id', ['id' => $id]);

$images = $_POST['qos_images'] ?? [];
if (!is_array($images)) {
    $images = [];
}
$images = array_slice($images, 0, 10);

foreach ($images as $imgData) {
    $imgData = trim((string) $imgData);
    if ($imgData === '') continue;

    $mimeType = 'image/jpeg';
    if (preg_match('/^data:([^;]+);/', $imgData, $m)) {
        $mimeType = $m[1];
    }

    db_insert('ticket_qos_images', [
        'ticket_id'  => $id,
        'image_data' => $imgData,
        'file_name'  => 'qos_' . $id . '_' . microtime(true),
        'mime_type'  => $mimeType,
        'created_by' => $userId,
    ]);
}

$new = db_fetch_one('SELECT * FROM tickets WHERE id = :id', ['id' => $id]);
audit_log('tickets', 'close', 'Closed ticket #' . $id, audit_encode($existing), audit_encode($new));

json_response(true, 'Ticket closed successfully.', ['id' => $id]);
