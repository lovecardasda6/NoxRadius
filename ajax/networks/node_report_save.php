<?php

declare(strict_types=1);

require_once __DIR__ . '/../../bootstrap.php';

auth_require_permission('networks.manage');
csrf_require();

$input = trim_inputs($_POST);
$nodeId = (int) ($input['node_id'] ?? 0);
$subject = trim((string) ($input['subject'] ?? ''));
$issue = trim((string) ($input['issue'] ?? ''));
$repairDone = trim((string) ($input['repair_done'] ?? ''));
$body = trim((string) ($input['body'] ?? ''));

if ($subject === '') {
    json_response(false, 'Report subject is required.');
}
if (strlen($subject) > 255) {
    json_response(false, 'Report subject must be at most 255 characters.');
}
if ($issue === '' && $repairDone === '' && $body === '') {
    json_response(false, 'Please describe the issue, the repair done, or add report details.');
}

$node = db_fetch_one('SELECT id, name FROM nodes WHERE id = :id AND deleted_at IS NULL', ['id' => $nodeId]);
if ($node === null) {
    json_response(false, 'Node not found.');
}

$allowedMimes = [
    'image/jpeg', 'image/png', 'image/gif', 'image/webp',
    'application/pdf', 'text/plain', 'text/csv',
    'application/msword',
    'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    'application/vnd.ms-excel',
    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    'application/zip', 'application/x-zip-compressed',
];
$maxFiles = 10;
$maxFileBytes = 10 * 1024 * 1024;
$maxTotalBytes = 25 * 1024 * 1024;

$rawAttachments = $_POST['attachments'] ?? [];
if (!is_array($rawAttachments)) {
    $rawAttachments = [];
}
if (count($rawAttachments) > $maxFiles) {
    json_response(false, 'Maximum ' . $maxFiles . ' attachments allowed per report.');
}

$attachments = [];
$totalBytes = 0;
foreach ($rawAttachments as $rawAttachment) {
    $decoded = is_string($rawAttachment) ? json_decode($rawAttachment, true) : null;
    if (!is_array($decoded)) {
        json_response(false, 'Invalid attachment data.');
    }

    $mimeType = strtolower(trim((string) ($decoded['mime'] ?? '')));
    $dataUrl = (string) ($decoded['data'] ?? '');
    if (!in_array($mimeType, $allowedMimes, true)) {
        json_response(false, 'Unsupported attachment type: ' . $mimeType);
    }
    if (!preg_match('/^data:[^;,]+;base64,(.*)$/s', $dataUrl, $matches)) {
        json_response(false, 'Invalid attachment data.');
    }

    $binary = base64_decode($matches[1], true);
    if ($binary === false || $binary === '') {
        json_response(false, 'Invalid attachment data.');
    }
    $size = strlen($binary);
    if ($size > $maxFileBytes) {
        json_response(false, 'Attachment is too large (maximum 10 MB per file).');
    }
    $totalBytes += $size;
    if ($totalBytes > $maxTotalBytes) {
        json_response(false, 'Attachments total more than 25 MB.');
    }

    $fileName = trim((string) ($decoded['name'] ?? ''));
    $fileName = basename(str_replace('\\', '/', $fileName));
    if ($fileName === '') {
        $fileName = 'attachment';
    }
    if (strlen($fileName) > 255) {
        $fileName = substr($fileName, -255);
    }

    $attachments[] = [
        'file_name' => $fileName,
        'mime_type' => $mimeType,
        'file_size' => $size,
        'file_data' => $dataUrl,
    ];
}

try {
    db_query('START TRANSACTION');

    $reportId = db_insert('node_reports', audit_add_columns([
        'node_id' => $nodeId,
        'subject' => $subject,
        'issue' => $issue !== '' ? $issue : null,
        'repair_done' => $repairDone !== '' ? $repairDone : null,
        'body' => $body !== '' ? $body : null,
    ]));

    $attachmentNames = [];
    foreach ($attachments as $attachment) {
        db_insert('node_report_attachments', audit_add_columns([
            'report_id' => $reportId,
            'file_name' => $attachment['file_name'],
            'mime_type' => $attachment['mime_type'],
            'file_size' => $attachment['file_size'],
            'file_data' => $attachment['file_data'],
        ]));
        $attachmentNames[] = $attachment['file_name'];
    }

    db_query('COMMIT');
} catch (Throwable $e) {
    try {
        db_query('ROLLBACK');
    } catch (Throwable $ignored) {
    }
    json_response(false, 'Database error occurred.', [], 500);
}

audit_log('node_reports', 'add', 'Added report "' . $subject . '" to node ' . $node['name'], null, audit_encode([
    'id' => $reportId,
    'node_id' => $nodeId,
    'subject' => $subject,
    'issue' => $issue,
    'repair_done' => $repairDone,
    'body' => $body,
    'attachments' => $attachmentNames,
]));

json_response(true, 'Report added successfully.', ['id' => $reportId]);
