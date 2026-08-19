<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/csrf.php';
require_once __DIR__ . '/../../helpers/validation.php';
require_once __DIR__ . '/../../helpers/technician.php';
require_once __DIR__ . '/../../helpers/subscribers.php';

tech_require();
tech_require_permission('tickets.process');

$term = trim((string) ($_GET['term'] ?? ''));
$excludeTicketId = (int) ($_GET['ticket_id'] ?? 0);
$limit = max(1, min(100, (int) ($_GET['limit'] ?? 20)));

$escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term);
$hasTerm = $term !== '';

$rows = db_fetch_all(
    'SELECT s.id,
            CONCAT(s.first_name, " ", s.last_name) AS name,
            s.status
     FROM subscribers s
     WHERE s.deleted_at IS NULL
       AND NOT EXISTS (SELECT 1 FROM subscriber_onu so WHERE so.subscriber_id = s.id)
       AND NOT EXISTS (
           SELECT 1 FROM tickets t
           WHERE t.subscriber_id = s.id
             AND t.deleted_at IS NULL
             AND t.type = "install"
             AND t.ticket_status NOT IN ("complete", "cancelled")
             AND t.id <> :exclude_ticket
       )
       AND (
           :has_term = 0
           OR s.first_name LIKE :t ESCAPE "\\\\"
           OR s.last_name LIKE :t ESCAPE "\\\\"
           OR s.middle_name LIKE :t ESCAPE "\\\\"
           OR CONCAT(s.first_name, " ", s.last_name) LIKE :t ESCAPE "\\\\"
           OR CONCAT("ACCT-", 100000 + s.id) LIKE :acc
           OR (s.id = :exact)
       )
     ORDER BY s.last_name, s.first_name
     LIMIT ' . $limit,
    [
        'has_term' => $hasTerm ? 1 : 0,
        't' => '%' . $escaped . '%',
        'acc' => '%' . $escaped . '%',
        'exact' => (int) $term,
        'exclude_ticket' => $excludeTicketId,
    ]
);

foreach ($rows as $i => $row) {
    $rows[$i]['account_id'] = subscriber_account_id((int) $row['id']);
    $subId = (int) $row['id'];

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
    $rows[$i]['node_id'] = $netRow ? (int) ($netRow['node_id'] ?? 0) : 0;
    $rows[$i]['nap_name'] = $netRow ? ($netRow['nap_name'] ?? '') : '';
    $rows[$i]['port_number'] = $netRow ? ($netRow['port_number'] ?? '') : '';
    $rows[$i]['ont_serial'] = $netRow ? ($netRow['ont_serial'] ?? '') : '';

    $docs = db_fetch_all(
        'SELECT id, document_type, file_name, mime_type
         FROM subscriber_documents
         WHERE subscriber_id = :sid AND deleted_at IS NULL
         ORDER BY created_at DESC
         LIMIT 10',
        ['sid' => $subId]
    );
    $rows[$i]['documents'] = $docs;
}

json_response(true, '', ['subscribers' => $rows]);
