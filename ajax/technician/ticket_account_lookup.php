<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/csrf.php';
require_once __DIR__ . '/../../helpers/validation.php';
require_once __DIR__ . '/../../helpers/technician.php';
require_once __DIR__ . '/../../helpers/subscribers.php';

$raw = trim((string) ($_GET['account_id'] ?? ''));
$raw = preg_replace('/^ACCT-/i', '', $raw);
$raw = preg_replace('/^0+/', '', $raw);
$accountIdNum = (int) $raw;

if ($accountIdNum <= 0) {
    json_response(false, 'Invalid Account ID.');
}

$subscriberId = ($accountIdNum > 100000) ? ($accountIdNum - 100000) : $accountIdNum;

$subscriber = db_fetch_one(
    'SELECT s.id,
            CONCAT(s.first_name, " ", s.last_name) AS name,
            s.status, s.node_id, s.port_number
     FROM subscribers s
     WHERE s.id = :id AND s.deleted_at IS NULL',
    ['id' => $subscriberId]
);

if (!$subscriber) {
    json_response(false, 'Subscriber not found for ACCT-' . str_pad((string) $accountIdNum, 5, '0', STR_PAD_LEFT) . '.');
}

$subId = (int) $subscriber['id'];

$netRow = db_fetch_one(
    'SELECT s.node_id, s.port_number,
            n.name AS nap_name,
            so.ont_serial
     FROM subscribers s
     LEFT JOIN nodes n ON n.id = s.node_id AND n.deleted_at IS NULL
     LEFT JOIN subscriber_onu so ON so.subscriber_id = s.id
     WHERE s.id = :id AND s.deleted_at IS NULL',
    ['id' => $subId]
);

$docs = db_fetch_all(
    'SELECT id, document_type, file_name, mime_type
     FROM subscriber_documents
     WHERE subscriber_id = :sid AND deleted_at IS NULL
     ORDER BY created_at DESC
     LIMIT 10',
    ['sid' => $subId]
);

json_response(true, '', [
    'subscriber' => [
        'id' => $subId,
        'name' => (string) $subscriber['name'],
        'account_id' => subscriber_account_id($subId),
        'status' => (string) $subscriber['status'],
        'node_id' => $netRow ? (int) ($netRow['node_id'] ?? 0) : 0,
        'nap_name' => $netRow ? ($netRow['nap_name'] ?? '') : '',
        'port_number' => $netRow ? ($netRow['port_number'] ?? '') : '',
        'ont_serial' => $netRow ? ($netRow['ont_serial'] ?? '') : '',
        'documents' => $docs,
    ],
]);
