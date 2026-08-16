<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/auth.php';
require_once __DIR__ . '/../../helpers/csrf.php';
require_once __DIR__ . '/../../helpers/validation.php';
require_once __DIR__ . '/../../helpers/audit.php';
require_once __DIR__ . '/../../helpers/technician.php';

auth_require_permission('teams.manage');
csrf_require();

$input = trim_inputs($_POST);
$id = (int) ($input['id'] ?? 0);

if (($input['name'] ?? '') === '') {
    json_response(false, 'Name is required.');
}

$branchId = (int) ($input['branch_id'] ?? 0);
if ($branchId <= 0) {
    json_response(false, 'Branch is required.');
}
if (db_fetch_one('SELECT id FROM branches WHERE id = :id AND deleted_at IS NULL', ['id' => $branchId]) === null) {
    json_response(false, 'Selected branch does not exist.');
}

// GPS coordinate bounds.
$latitude = trim((string) ($input['latitude'] ?? ''));
$longitude = trim((string) ($input['longitude'] ?? ''));
if ($latitude !== '') {
    $lat = (float) $latitude;
    if ($lat < -90 || $lat > 90) {
        json_response(false, 'Latitude must be between -90 and 90.');
    }
    $latitude = number_format($lat, 7, '.', '');
} else {
    $latitude = null;
}
if ($longitude !== '') {
    $lng = (float) $longitude;
    if ($lng < -180 || $lng > 180) {
        json_response(false, 'Longitude must be between -180 and 180.');
    }
    $longitude = number_format($lng, 7, '.', '');
} else {
    $longitude = null;
}

// Username is unique among non-deleted teams. A blank username is allowed for
// teams that do not log in to the Team Portal.
$username = (string) ($input['username'] ?? '');
if ($username !== '') {
    $dup = db_fetch_one(
        'SELECT id FROM teams WHERE username = :u AND deleted_at IS NULL AND id <> :id LIMIT 1',
        ['u' => $username, 'id' => $id]
    );
    if ($dup !== null) {
        json_response(false, 'That username is already used by another team.');
    }
}

// New password is hashed when provided; on edit a blank password keeps the
// existing hash unchanged.
$passwordHash = null;
$password = (string) ($input['password'] ?? '');
if ($password !== '') {
    $passwordHash = tech_pin_hash($password);
}

$data = [
    'name' => $input['name'],
    'branch_id' => $branchId,
    'description' => (string) ($input['description'] ?? ''),
    'username' => $username !== '' ? $username : null,
    'longitude' => $longitude,
    'latitude' => $latitude,
    'is_active' => (int) ($input['status'] ?? 1) === 1 ? 1 : 0,
];

try {
    if ($id > 0) {
        $existing = db_fetch_one('SELECT * FROM teams WHERE id = :id AND deleted_at IS NULL', ['id' => $id]);

        if ($existing === null) {
            json_response(false, 'Team not found.');
        }

        if ($passwordHash !== null) {
            $data['password_hash'] = $passwordHash;
        }

        db_update('teams', audit_update_columns($data), 'id = :id', ['id' => $id]);

        $new = db_fetch_one('SELECT * FROM teams WHERE id = :id', ['id' => $id]);
        audit_log('teams', 'update', 'Updated team ' . $new['name'], audit_encode($existing), audit_encode($new));

        json_response(true, 'Team updated successfully.', ['id' => $id]);
    }

    if ($passwordHash === null) {
        json_response(false, 'A password is required when creating a team.');
    }
    $data['password_hash'] = $passwordHash;

    $newId = db_insert('teams', audit_add_columns($data));
    $new = db_fetch_one('SELECT * FROM teams WHERE id = :id', ['id' => $newId]);
    audit_log('teams', 'add', 'Added team ' . $new['name'], null, audit_encode($new));

    json_response(true, 'Team added successfully.', ['id' => $newId]);
} catch (Throwable $e) {
    json_response(false, 'Database error occurred.', [], 500);
}
