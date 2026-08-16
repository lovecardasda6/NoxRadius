<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/auth.php';
require_once __DIR__ . '/../../helpers/csrf.php';
require_once __DIR__ . '/../../helpers/validation.php';

// Branch ticket map (Locate Team) is an admin-only locate capability: it
// exposes live GPS positions, so access is restricted to the admin role only.
auth_require_role('admin');
csrf_require();

$input = trim_inputs($_POST);
$branchId = (int) ($input['branch_id'] ?? 0);
$requestedTechId = (int) ($input['technician_id'] ?? 0);

$branchWhere = '';
$params = [];
if ($branchId > 0) {
    $branchWhere = ' AND t.branch_id = :branch';
    $params['branch'] = $branchId;
}

// Technicians belonging to the selected branch.
$empWhere = $branchId > 0 ? ' AND e.branch_id = :branch' : '';
$empParams = $branchId > 0 ? ['branch' => $branchId] : [];
$employees = db_fetch_all(
    'SELECT e.id, CONCAT(e.first_name, " ", e.last_name) AS name
     FROM employees e
     WHERE e.deleted_at IS NULL' . $empWhere . '
     ORDER BY e.first_name, e.last_name',
    $empParams
);

// Per-technician counts: tickets created today and overdue (past scheduled time,
// not yet resolved/closed).
$countRows = db_fetch_all(
    'SELECT t.assigned_to AS emp_id,
            SUM(CASE WHEN DATE(t.created_at) = CURDATE() THEN 1 ELSE 0 END) AS today,
            SUM(CASE WHEN t.scheduled_at IS NOT NULL AND t.scheduled_at < NOW()
                          AND t.status NOT IN ("resolved", "closed") THEN 1 ELSE 0 END) AS overdue
     FROM tickets t
     WHERE t.deleted_at IS NULL AND t.assigned_to IS NOT NULL' . $branchWhere . '
     GROUP BY t.assigned_to',
    $params
);

$countMap = [];
foreach ($countRows as $row) {
    $countMap[(int) $row['emp_id']] = [
        'today' => (int) $row['today'],
        'overdue' => (int) $row['overdue'],
    ];
}

$technicians = [];
foreach ($employees as $e) {
    $technicians[] = [
        'id' => (int) $e['id'],
        'name' => (string) $e['name'],
        'today' => $countMap[(int) $e['id']]['today'] ?? 0,
        'overdue' => $countMap[(int) $e['id']]['overdue'] ?? 0,
    ];
}

// Every ticket issued in the selected branch (not just today's / overdue), each
// with coordinates taken from the subscriber and falling back to the node. The
// map colors them by status: gray while still open, green once resolved/closed,
// blue when the operator clicks the assigned personnel in the side panel.
$ticketRows = db_fetch_all(
    'SELECT t.id, t.subject, t.status, t.priority, t.type, t.assigned_to, t.created_at, t.scheduled_at,
            CONCAT(s.first_name, " ", s.last_name) AS subscriber_name,
            s.latitude AS sub_lat, s.longitude AS sub_lng,
            n.latitude AS node_lat, n.longitude AS node_lng
     FROM tickets t
     LEFT JOIN subscribers s ON s.id = t.subscriber_id AND s.deleted_at IS NULL
     LEFT JOIN nodes n ON n.id = s.node_id AND n.deleted_at IS NULL
     WHERE t.deleted_at IS NULL' . $branchWhere . '
     ORDER BY t.created_at DESC',
    $params
);

$tickets = [];
foreach ($ticketRows as $t) {
    $lat = null;
    $lng = null;
    if (($t['sub_lat'] ?? '') !== '' && ($t['sub_lng'] ?? '') !== '') {
        $lat = (float) $t['sub_lat'];
        $lng = (float) $t['sub_lng'];
    } elseif (($t['node_lat'] ?? '') !== '' && ($t['node_lng'] ?? '') !== '') {
        $lat = (float) $t['node_lat'];
        $lng = (float) $t['node_lng'];
    }
    if ($lat === null || $lng === null) {
        continue;
    }
    $tickets[] = [
        'id' => (int) $t['id'],
        'subject' => (string) $t['subject'],
        'status' => (string) $t['status'],
        'priority' => (string) $t['priority'],
        'type' => (string) ($t['type'] ?? 'repair'),
        'assigned_to' => $t['assigned_to'] !== null ? (int) $t['assigned_to'] : null,
        'subscriber_name' => (string) ($t['subscriber_name'] ?? ''),
        'created_at' => (string) $t['created_at'],
        'scheduled_at' => $t['scheduled_at'] !== null ? (string) $t['scheduled_at'] : null,
        'latitude' => $lat,
        'longitude' => $lng,
    ];
}

json_response(true, 'OK', [
    'branch_id' => $branchId,
    'technicians' => $technicians,
    'tickets' => $tickets,
]);
