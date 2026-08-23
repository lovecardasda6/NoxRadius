<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/auth.php';
require_once __DIR__ . '/../../helpers/csrf.php';
require_once __DIR__ . '/../../helpers/validation.php';
require_once __DIR__ . '/../../helpers/audit.php';
require_once __DIR__ . '/../../helpers/subscribers.php';
require_once __DIR__ . '/../../helpers/freeradius.php';

auth_require_permission('subscribers.manage');
csrf_require();

$input = trim_inputs($_POST);
$id = (int) ($input['id'] ?? 0);

$firstName = $input['first_name'] ?? '';
$middleName = $input['middle_name'] ?? '';
$lastName = $input['last_name'] ?? '';
$clientType = $input['client_type'] ?? '';
$branchId = (int) ($input['branch_id'] ?? 0);
$planId = (int) ($input['plan_id'] ?? 0);

if ($firstName === '' || $lastName === '') {
    json_response(false, 'First name and Last name are required.');
}
if (($input['barangay'] ?? '') === '' || ($input['city'] ?? '') === '' || ($input['province'] ?? '') === '') {
    json_response(false, 'Barangay, City/Municipality, and Province are required.');
}
if ($clientType === '') {
    json_response(false, 'Client type is required.');
}
if ($branchId <= 0) {
    json_response(false, 'Please select a branch.');
}
if ($planId < 0) {
    json_response(false, 'Please select an internet plan.');
}

$email = $input['email'] ?? '';
if ($email !== '' && !validate_email($email)) {
    json_response(false, 'Invalid email address.');
}

$dob = subscriber_parse_dob((string) ($input['date_of_birth'] ?? ''));
if ($dob === false) {
    json_response(false, 'Invalid date of birth. Use dd/mm/yyyy.');
}

$latitude = ($input['latitude'] ?? '') === '' ? null : (float) $input['latitude'];
$longitude = ($input['longitude'] ?? '') === '' ? null : (float) $input['longitude'];
if (($latitude === null) !== ($longitude === null)) {
    json_response(false, 'Both latitude and longitude must be provided together.');
}

$simultaneousRaw = trim((string) ($input['simultaneous_use'] ?? ''));
$simultaneousUse = $simultaneousRaw === '' ? 1 : (int) $simultaneousRaw;
if ($simultaneousUse < 0) {
    json_response(false, 'Simultaneous use must be 0 or more.');
}

$username = trim((string) ($input['pppoe_username'] ?? ''));
if ($username === '') {
    $username = subscriber_generate_username($firstName, $lastName, $middleName);
}
if (!preg_match('/^[a-zA-Z0-9_.\-]{3,64}$/', $username)) {
    json_response(false, 'Invalid PPPoE username. Use letters, numbers, dots, dashes, or underscores (3-64 characters).');
}

$password = trim((string) ($input['radius_password'] ?? ''));
if ($password === '') {
    $password = subscriber_generate_pin(10);
}

if (db_fetch_one('SELECT id FROM branches WHERE id = :id AND deleted_at IS NULL', ['id' => $branchId]) === null) {
    json_response(false, 'Selected branch does not exist.');
}
if ($planId > 0 && db_fetch_one('SELECT id FROM internet_plans WHERE id = :id AND deleted_at IS NULL', ['id' => $planId]) === null) {
    json_response(false, 'Selected internet plan does not exist.');
}

$dup = db_fetch_one('SELECT id FROM subscribers WHERE pppoe_username = :u AND id <> :id', ['u' => $username, 'id' => $id]);
if ($dup !== null) {
    json_response(false, 'PPPoE username is already taken.');
}

$data = [
    'first_name' => $firstName,
    'middle_name' => $middleName,
    'last_name' => $lastName,
    'suffix' => $input['suffix'] ?? '',
    'gender' => ($input['gender'] ?? '') === '' ? null : $input['gender'],
    'country' => ($input['country'] ?? '') === '' ? 'Philippines' : $input['country'],
    'email' => $email,
    'phone' => $input['phone'] ?? '',
    'mobile_number' => $input['mobile_number'] ?? '',
    'secondary_mobile_number' => $input['secondary_mobile_number'] ?? '',
    'house_no' => $input['house_no'] ?? '',
    'street' => $input['street'] ?? '',
    'subdivision' => $input['subdivision'] ?? '',
    'barangay' => $input['barangay'] ?? '',
    'city' => $input['city'] ?? '',
    'province' => $input['province'] ?? '',
    'date_of_birth' => $dob,
    'place_of_birth' => $input['place_of_birth'] ?? '',
    'latitude' => $latitude,
    'longitude' => $longitude,
    'general_address' => $input['general_address'] ?? '',
    'client_type' => $clientType,
    'branch_id' => $branchId,
    'notes' => $input['notes'] ?? '',
    'additional_notes' => $input['additional_notes'] ?? '',
    'pppoe_username' => $username,
    'radius_password' => $password,
    'simultaneous_use' => $simultaneousUse,
];

try {
    if ($id > 0) {
        $existing = db_fetch_one('SELECT * FROM subscribers WHERE id = :id AND deleted_at IS NULL', ['id' => $id]);

        if ($existing === null) {
            json_response(false, 'Subscriber not found.');
        }

        $status = $input['status'] ?? 'pending';
        if (!in_array($status, subscriber_statuses(), true)) {
            $status = 'pending';
        }
        $data['status'] = $status;

        db_update('subscribers', audit_update_columns($data), 'id = :id', ['id' => $id]);

        $new = db_fetch_one('SELECT * FROM subscribers WHERE id = :id', ['id' => $id]);

        // Leaving the suspended state lifts the FreeRADIUS Auth-Type := Reject
        // block pushed by the Expired Account Suspender cron.
        if (($existing['status'] ?? '') === 'suspended' && $status !== 'suspended') {
            freeradius_reject_clear(freeradius_username($new));
        }

        audit_log('subscribers', 'update', 'Updated subscriber ' . subscriber_full_name($new), audit_encode($existing), audit_encode($new));

        json_response(true, 'Subscriber updated successfully.', ['id' => $id]);
    }

    $data['status'] = 'pending';
    $data['plan_id'] = $planId > 0 ? $planId : null;

    $newId = db_insert('subscribers', audit_add_columns($data));
    $new = db_fetch_one('SELECT * FROM subscribers WHERE id = :id', ['id' => $newId]);
    audit_log('subscribers', 'add', 'Added subscriber ' . subscriber_full_name($new), null, audit_encode($new));

    json_response(true, 'Subscriber added successfully.', ['id' => $newId]);
} catch (Throwable $e) {
    json_response(false, 'Database error occurred.', [], 500);
}
