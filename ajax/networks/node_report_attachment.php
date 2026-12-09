<?php

declare(strict_types=1);

require_once __DIR__ . '/../../bootstrap.php';

auth_require_permission('networks.view');

$id = (int) ($_GET['id'] ?? 0);

$row = db_fetch_one(
    'SELECT a.file_name, a.mime_type, a.file_data
     FROM node_report_attachments a
     INNER JOIN node_reports r ON r.id = a.report_id AND r.deleted_at IS NULL
     WHERE a.id = :id AND a.deleted_at IS NULL',
    ['id' => $id]
);

if ($row === null) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Attachment not found.';
    exit;
}

$dataUrl = (string) $row['file_data'];
$payload = $dataUrl;
if (preg_match('/^data:[^;,]+;base64,(.*)$/s', $dataUrl, $matches)) {
    $payload = $matches[1];
}
$binary = base64_decode($payload, true);
if ($binary === false) {
    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Attachment data is invalid.';
    exit;
}

$mimeType = trim((string) $row['mime_type']);
if ($mimeType === '') {
    $mimeType = 'application/octet-stream';
}
$fileName = basename(str_replace('\\', '/', (string) $row['file_name']));
if ($fileName === '') {
    $fileName = 'attachment';
}
$fileName = str_replace(['"', "\r", "\n"], '', $fileName);

$isInline = str_starts_with($mimeType, 'image/') || $mimeType === 'application/pdf';

header('Content-Type: ' . $mimeType);
header('Content-Length: ' . strlen($binary));
header('Content-Disposition: ' . ($isInline ? 'inline' : 'attachment') . '; filename="' . $fileName . '"');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, max-age=3600');

echo $binary;
exit;
