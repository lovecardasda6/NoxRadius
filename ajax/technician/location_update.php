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

if ($latitude < -90 || $latitude > 90) {
    json_response(false, 'Invalid latitude.');
}
if ($longitude < -180 || $longitude > 180) {
    json_response(false, 'Invalid longitude.');
}
if (!in_array($teamRole, ['leader', 'member', ''], true)) {
    json_response(false, 'Invalid team role.');
}

if ($employeeId > 0) {
    $emp = db_fetch_one('SELECT id FROM employees WHERE id = :id AND deleted_at IS NULL', ['id' => $employeeId]);
    if ($emp === null) {
        json_response(false, 'Employee does not exist.');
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

    json_response(true, 'Location updated.', ['recorded_at' => date('Y-m-d H:i:s')]);
} catch (Throwable $e) {
    json_response(false, 'Database error occurred.', [], 500);
}
