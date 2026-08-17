<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/csrf.php';
require_once __DIR__ . '/../../helpers/validation.php';
require_once __DIR__ . '/../../helpers/technician.php';

tech_require();
csrf_require();

$tickets = db_fetch_all(
    'SELECT t.id, t.subject, t.type, t.status, t.priority, t.category,
            t.scheduled_at, t.created_at, t.ticket_status,
            CONCAT(s.first_name, " ", s.last_name) AS subscriber_name,
            s.latitude, s.longitude
     FROM tickets t
     LEFT JOIN subscribers s ON s.id = t.subscriber_id AND s.deleted_at IS NULL
     WHERE t.deleted_at IS NULL AND t.status IN ("open", "in_progress")
     ORDER BY t.created_at DESC'
);

json_response(true, 'Tickets downloaded.', [
    'tickets' => $tickets,
    'downloaded_at' => date('Y-m-d H:i:s'),
]);
