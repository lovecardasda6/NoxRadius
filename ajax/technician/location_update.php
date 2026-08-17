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

$input = trim_inputs($_POST);

$employeeId = (int) ($input['employee_id'] ?? 0);
$teamRole = trim((string) ($input['team_role'] ?? ''));
$latitude = (float) ($input['latitude'] ?? 0);
$longitude = (float) ($input['longitude'] ?? 0);
$userId = tech_user_id();
$teamId = tech_is_team() ? tech_team_id() : null;

if ($latitude < -90 || $latitude > 90) {
    json_response(false, 'Invalid latitude.');
}
if ($longitude < -180 || $longitude > 180) {
    json_response(false, 'Invalid longitude.');
}
if (!in_array($teamRole, ['leader', 'member', ''], true)) {
    json_response(false, 'Invalid team role.');
}

// Team sessions (Team Portal signed in as a team) broadcast the team device's
// position straight onto the team's own longitude/latitude columns, so we never
// touch `team`/`technician_locations` (which hold a users.user_id FK).
if ($teamId !== null) {
    $exists = db_fetch_one('SELECT id FROM teams WHERE id = :id AND deleted_at IS NULL', ['id' => $teamId]);
    if ($exists === null) {
        json_response(false, 'Team does not exist.', [], 404);
    }
    db_update(
        'teams',
        ['longitude' => $longitude, 'latitude' => $latitude],
        'id = :id',
        ['id' => $teamId]
    );

    // Also write into the `team` GPS telemetry table for every member that has
    // a linked user_id, so the Locate Team map (which reads `team`) can show
    // pins even when the team portal broadcast originates from a team session.
    $teamMembers = db_fetch_all(
        'SELECT e.user_id
         FROM team_members tm
         INNER JOIN employees e ON e.id = tm.employee_id AND e.deleted_at IS NULL
         WHERE tm.team_id = :tid AND tm.deleted_at IS NULL AND e.user_id IS NOT NULL',
        ['tid' => $teamId]
    );
    foreach ($teamMembers as $tm) {
        db_insert('team', [
            'user_id' => (int) $tm['user_id'],
            'latitude' => $latitude,
            'longitude' => $longitude,
        ]);
    }

    json_response(true, 'Location updated.', ['recorded_at' => date('Y-m-d H:i:s')]);
}

// branch_id is auto-filled from the user's information: the posted employee
// record first, falling back to the employee linked to the logged-in user.
$branchId = null;
if ($employeeId > 0) {
    $emp = db_fetch_one('SELECT id, branch_id FROM employees WHERE id = :id AND deleted_at IS NULL', ['id' => $employeeId]);
    if ($emp === null) {
        json_response(false, 'Employee does not exist.');
    }
    $branchId = $emp['branch_id'] !== null ? (int) $emp['branch_id'] : null;
}
if ($branchId === null) {
    $emp = db_fetch_one('SELECT branch_id FROM employees WHERE user_id = :uid AND deleted_at IS NULL ORDER BY id DESC LIMIT 1', ['uid' => $userId]);
    if ($emp !== null) {
        $branchId = $emp['branch_id'] !== null ? (int) $emp['branch_id'] : null;
    }
}

try {
    db_insert('technician_locations', [
        'technician_id' => null,
        'employee_id' => $employeeId > 0 ? $employeeId : null,
        'team_role' => $teamRole !== '' ? $teamRole : null,
        'latitude' => $latitude,
        'longitude' => $longitude,
        'by_user_id' => $userId,
    ]);

    // Dual-write the same fix into the `team` location table so the ticket-new
    // "Locate Team" map (which reads from `team`) always sees the team's latest
    // positions. branch_id is auto-filled from the user's branch so the map can
    // filter to the selected branch only.
    db_insert('team', [
        'user_id' => $userId,
        'branch_id' => $branchId,
        'latitude' => $latitude,
        'longitude' => $longitude,
    ]);

    // Also update the `teams` table so the admin panel and monitoring pages
    // show the team's latest GPS coordinates in real time.
    $myTeam = db_fetch_one(
        'SELECT tm.team_id FROM team_members tm
         INNER JOIN employees e ON e.id = tm.employee_id AND e.deleted_at IS NULL
         WHERE e.user_id = :uid AND tm.deleted_at IS NULL
         ORDER BY tm.team_id LIMIT 1',
        ['uid' => $userId]
    );
    if ($myTeam !== null) {
        db_update(
            'teams',
            ['longitude' => $longitude, 'latitude' => $latitude],
            'id = :id',
            ['id' => (int) $myTeam['team_id']]
        );
    }

    json_response(true, 'Location updated.', ['recorded_at' => date('Y-m-d H:i:s')]);
} catch (Throwable $e) {
    json_response(false, 'Database error occurred.', [], 500);
}
