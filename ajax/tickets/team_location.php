<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/auth.php';
require_once __DIR__ . '/../../helpers/csrf.php';
require_once __DIR__ . '/../../helpers/validation.php';

// Locate Team is an admin-only capability (only admins create tickets): it
// exposes the field team's live GPS positions and repair/subscriber pins.
auth_require_role('admin');
csrf_require();

$input = trim_inputs($_POST);
$branchId = (int) ($input['branch_id'] ?? 0);
$teamId = (int) ($input['team_id'] ?? 0);

// ------------------------------------------------------------------ teams
$teamWhere = 't.deleted_at IS NULL AND t.is_active = 1';
$teamParams = [];
if ($branchId > 0) {
    $teamWhere .= ' AND t.branch_id = :branch';
    $teamParams['branch'] = $branchId;
}
if ($teamId > 0) {
    $teamWhere .= ' AND t.id = :team';
    $teamParams['team'] = $teamId;
}

$teamRows = db_fetch_all(
    'SELECT t.id, t.name, t.branch_id, b.name AS branch_name
     FROM teams t
     LEFT JOIN branches b ON b.id = t.branch_id
     WHERE ' . $teamWhere . '
     ORDER BY t.name',
    $teamParams
);

// Ticket totals per team (all statuses + still-open count).
$countRows = db_fetch_all(
    'SELECT team_id,
            COUNT(*) AS total,
            SUM(CASE WHEN status NOT IN ("resolved", "closed") THEN 1 ELSE 0 END) AS open
     FROM tickets
     WHERE deleted_at IS NULL AND team_id IS NOT NULL
     GROUP BY team_id'
);
$countMap = [];
foreach ($countRows as $row) {
    $countMap[(int) $row['team_id']] = [
        'total' => (int) $row['total'],
        'open' => (int) ($row['open'] ?? 0),
    ];
}

// Composition per team, joined to the latest `team` broadcast per member so the
// map can drop a red pin at each member's current position.
$memberRows = db_fetch_all(
    'SELECT tm.team_id, tm.employee_id, tm.team_role,
            e.user_id,
            CONCAT(e.first_name, " ", e.last_name) AS name,
            tl.latitude, tl.longitude, tl.recorded_at
     FROM team_members tm
     LEFT JOIN employees e ON e.id = tm.employee_id AND e.deleted_at IS NULL
     LEFT JOIN team tl ON tl.user_id = e.user_id
        AND tl.id = (SELECT MAX(t2.id) FROM team t2 WHERE t2.user_id = e.user_id)
     WHERE tm.deleted_at IS NULL
     ORDER BY e.first_name, e.last_name'
);
$membersByTeam = [];
foreach ($memberRows as $m) {
    $hasFix = $m['latitude'] !== null && $m['longitude'] !== null;
    $membersByTeam[(int) $m['team_id']][] = [
        'employee_id' => (int) $m['employee_id'],
        'user_id' => $m['user_id'] !== null ? (int) $m['user_id'] : null,
        'name' => (string) ($m['name'] ?? ''),
        'position' => $m['team_role'] === 'team_leader' ? 'leader' : 'member',
        'latitude' => $hasFix ? (float) $m['latitude'] : null,
        'longitude' => $hasFix ? (float) $m['longitude'] : null,
        'recorded_at' => $m['recorded_at'] !== null ? (string) $m['recorded_at'] : null,
    ];
}

$teams = [];
foreach ($teamRows as $t) {
    $id = (int) $t['id'];
    $teams[] = [
        'id' => $id,
        'name' => (string) $t['name'],
        'branch_id' => $t['branch_id'] !== null ? (int) $t['branch_id'] : null,
        'branch_name' => (string) ($t['branch_name'] ?? ''),
        'ticket_count' => $countMap[$id]['total'] ?? 0,
        'open_count' => $countMap[$id]['open'] ?? 0,
        'members' => $membersByTeam[$id] ?? [],
    ];
}

// ----------------------------------------------------------------- repairs
// Repair tickets of the branch, each pinned at the subscriber's GPS coordinate.
$repairWhere = 't.deleted_at IS NULL AND t.type = "repair"';
$repairParams = [];
if ($branchId > 0) {
    $repairWhere .= ' AND t.branch_id = :branch';
    $repairParams['branch'] = $branchId;
}

$repairRows = db_fetch_all(
    'SELECT t.id, t.subject, t.status, t.priority, t.type, t.created_at, t.team_id,
            CONCAT(s.first_name, " ", s.last_name) AS subscriber_name,
            s.latitude AS sub_lat, s.longitude AS sub_lng
     FROM tickets t
     LEFT JOIN subscribers s ON s.id = t.subscriber_id AND s.deleted_at IS NULL
     WHERE ' . $repairWhere . '
     ORDER BY t.created_at DESC',
    $repairParams
);

$repairs = [];
foreach ($repairRows as $t) {
    if (($t['sub_lat'] ?? '') === '' || ($t['sub_lng'] ?? '') === '') {
        continue;
    }
    $repairs[] = [
        'id' => (int) $t['id'],
        'subject' => (string) $t['subject'],
        'status' => (string) $t['status'],
        'priority' => (string) $t['priority'],
        'type' => (string) $t['type'],
        'team_id' => $t['team_id'] !== null ? (int) $t['team_id'] : null,
        'subscriber_name' => (string) ($t['subscriber_name'] ?? ''),
        'created_at' => (string) $t['created_at'],
        'latitude' => (float) $t['sub_lat'],
        'longitude' => (float) $t['sub_lng'],
    ];
}

json_response(true, 'OK', [
    'branch_id' => $branchId,
    'team_id' => $teamId,
    'teams' => $teams,
    'repairs' => $repairs,
]);
