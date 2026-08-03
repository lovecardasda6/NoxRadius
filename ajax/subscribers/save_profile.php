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

auth_require_permission('subscribers.manage');
csrf_require();

$input = trim_inputs($_POST);
$id = (int) ($input['id'] ?? 0);

if ($id <= 0) {
    json_response(false, 'Invalid subscriber.');
}

$existing = db_fetch_one('SELECT * FROM subscribers WHERE id = :id AND deleted_at IS NULL', ['id' => $id]);

if ($existing === null) {
    json_response(false, 'Subscriber not found.');
}

$firstName = $input['first_name'] ?? '';
$lastName = $input['last_name'] ?? '';

if ($firstName === '' || $lastName === '') {
    json_response(false, 'First name and Last name are required.');
}
if (($input['barangay'] ?? '') === '' || ($input['city'] ?? '') === '' || ($input['province'] ?? '') === '') {
    json_response(false, 'Barangay, City/Municipality, and Province are required.');
}
if (($input['client_type'] ?? '') === '') {
    json_response(false, 'Client type is required.');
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

$data = [
    'first_name' => $firstName,
    'middle_name' => $input['middle_name'] ?? '',
    'last_name' => $lastName,
    'suffix' => $input['suffix'] ?? '',
    'gender' => ($input['gender'] ?? '') === '' ? null : $input['gender'],
    'client_type' => $input['client_type'],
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
    'notes' => $input['notes'] ?? '',
    'additional_notes' => $input['additional_notes'] ?? '',
];

try {
    db_update('subscribers', audit_update_columns($data), 'id = :id', ['id' => $id]);

    $new = db_fetch_one('SELECT * FROM subscribers WHERE id = :id', ['id' => $id]);
    audit_log('subscribers', 'update', 'Updated personal information for ' . subscriber_full_name($new), audit_encode($existing), audit_encode($new));

    json_response(true, 'Personal information saved.', ['id' => $id]);
} catch (Throwable $e) {
    json_response(false, 'Database error occurred.', [], 500);
}
