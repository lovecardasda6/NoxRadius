<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/csrf.php';
require_once __DIR__ . '/../../helpers/validation.php';
require_once __DIR__ . '/../../helpers/auth.php';
require_once __DIR__ . '/../../helpers/audit.php';
require_once __DIR__ . '/../../helpers/technician.php';
require_once __DIR__ . '/../../helpers/teams.php';

tech_require();
csrf_require();

$input = trim_inputs($_POST);
$userId = tech_user_id();

// Composition is persistent (not date-based): a current snapshot of who leads
// and who the members are. Both are optional - some days nobody is on duty.
$leaderId = (int) ($input['leader_id'] ?? 0);
$memberIds = $input['member_ids'] ?? [];
$memberIds = is_array($memberIds) ? array_values(array_unique(array_map('intval', $memberIds))) : [];

// Every supplied employee must be a real active employee.
$allIds = array_values(array_unique(array_filter(array_merge([$leaderId], $memberIds), fn($v) => $v > 0)));
if ($allIds !== []) {
    $in = implode(',', array_map(fn($v) => (int) $v, $allIds));
    $found = db_fetch_all(
        'SELECT id FROM employees WHERE id IN (' . $in . ') AND deleted_at IS NULL AND status = "active"'
    );
    $foundIds = array_map('intval', array_column($found, 'id'));
    $missing = array_values(array_diff($allIds, $foundIds));
    if ($missing !== []) {
        json_response(false, 'One or more selected employees are invalid or inactive.');
    }
}

// The leader must not also be listed as a member.
$memberIds = array_values(array_diff($memberIds, [$leaderId]));

$now = date('Y-m-d H:i:s');

try {
    $prev = team_composition();

    // Soft-delete every current composition row first.
    db_update(
        'team_compositions',
        [
            'updated_by' => $userId,
            'deleted_at' => $now,
            'deleted_by' => $userId,
            'deleted_remarks' => 'Replaced by roster reassignment',
        ],
        'deleted_at IS NULL'
    );

    // Restore-or-insert each assignment. The unique key is per employee_id,
    // so a row soft-deleted earlier must be restored rather than re-inserted.
    $assignments = [];
    if ($leaderId > 0) {
        $assignments[] = [$leaderId, 'team_leader'];
    }
    foreach ($memberIds as $empId) {
        $assignments[] = [$empId, 'team_member'];
    }

    foreach ($assignments as [$empId, $teamRole]) {
        $soft = db_fetch_one(
            'SELECT id FROM team_compositions
             WHERE employee_id = :emp AND deleted_at IS NOT NULL
             ORDER BY id DESC LIMIT 1',
            ['emp' => $empId]
        );
        if ($soft !== null) {
            db_update('team_compositions', [
                'updated_by' => $userId,
                'deleted_at' => null,
                'deleted_by' => null,
                'deleted_remarks' => null,
                'team_role' => $teamRole,
            ], 'id = :id', ['id' => (int) $soft['id']]);
        } else {
            db_insert('team_compositions', [
                'employee_id' => $empId,
                'team_role' => $teamRole,
                'created_by' => $userId,
            ]);
        }
    }

    $new = team_composition();
    audit_log('teams', 'update', 'Updated team composition', $prev, $new);

    json_response(true, 'Team composition updated.', ['composition' => $new, 'roster' => $new]);
} catch (Throwable $e) {
    json_response(false, 'Database error occurred.', [], 500);
}