<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/auth.php';
require_once __DIR__ . '/../../helpers/csrf.php';
require_once __DIR__ . '/../../helpers/validation.php';
require_once __DIR__ . '/../../helpers/technician.php';
require_once __DIR__ . '/../../helpers/teams.php';
require_once __DIR__ . '/../../helpers/audit.php';

tech_require();
csrf_require();

$input = trim_inputs($_POST);
$userId = tech_user_id();
$workDate = date('Y-m-d');

$leaderId = (int) ($input['leader_id'] ?? 0);
$memberIds = $input['member_ids'] ?? [];
$memberIds = is_array($memberIds) ? array_values(array_unique(array_map('intval', $memberIds))) : [];
$gps = trim((string) ($input['gps_coordinate'] ?? ''));

// Optional GPS fix captured when the composition was recorded ("lat,lng").
$gpsCoordinate = null;
if ($gps !== '') {
    $parts = array_map('trim', explode(',', $gps, 2));
    if (count($parts) === 2 && is_numeric($parts[0]) && is_numeric($parts[1])) {
        $gpsCoordinate = (float) $parts[0] . ',' . (float) $parts[1];
    } else {
        json_response(false, 'Invalid GPS coordinates.');
    }
}

// Every supplied employee must be a real active employee.
$allIds = array_values(array_unique(array_filter(array_merge([$leaderId], $memberIds), fn($v) => $v > 0)));
if ($allIds !== []) {
    $in = implode(',', $allIds);
    $found = db_fetch_all(
        'SELECT id FROM employees WHERE id IN (' . $in . ') AND deleted_at IS NULL AND status = "active"'
    );
    $foundIds = array_map('intval', array_column($found, 'id'));
    $missing = array_values(array_diff($allIds, $foundIds));
    if ($missing !== []) {
        json_response(false, 'One or more selected employees are invalid or inactive.');
    }
}

// The leader must not also be listed as a member, and a single leader at most.
$memberIds = array_values(array_diff($memberIds, [$leaderId]));
$memberIds = array_slice($memberIds, 0, 50);

$now = date('Y-m-d H:i:s');

try {
    $prev = technicians_for_date($userId, $workDate);

    // Soft-delete today's rows for this field leader, then re-insert.
    db_update(
        'technicians',
        [
            'updated_by' => $userId,
            'deleted_at' => $now,
            'deleted_by' => $userId,
            'deleted_remarks' => 'Replaced by daily composition reassignment',
        ],
        'by_user_id = :uid AND work_date = :date AND deleted_at IS NULL',
        ['uid' => $userId, 'date' => $workDate]
    );

    $assignments = [];
    if ($leaderId > 0) {
        $assignments[] = [$leaderId, 'leader'];
    }
    foreach ($memberIds as $empId) {
        $assignments[] = [$empId, 'member'];
    }

    foreach ($assignments as [$empId, $teamRole]) {
        $rowId = db_insert('technicians', [
            'employee_id' => $empId,
            'gps_coordinate' => $gpsCoordinate,
            'team_role' => $teamRole,
            'by_user_id' => $userId,
            'work_date' => $workDate,
            'created_by' => $userId,
        ]);
        if ($rowId > 0 && $gpsCoordinate !== null) {
            [$lat, $lng] = array_map('floatval', explode(',', $gpsCoordinate));
            db_insert('technician_locations', [
                'technician_id' => $rowId,
                'employee_id' => $empId,
                'team_role' => $teamRole,
                'latitude' => $lat,
                'longitude' => $lng,
                'by_user_id' => $userId,
            ]);
        }
    }

    $new = technicians_for_date($userId, $workDate);
    audit_log('technicians', 'update', 'Updated today\'s composition for ' . $workDate, $prev, $new);

    json_response(true, 'Today\'s composition updated.', ['composition' => $new]);
} catch (Throwable $e) {
    json_response(false, 'Database error occurred.', [], 500);
}
