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
}

json_response(true, '', ['subscribers' => $rows]);
