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

$oltId = (int) ($input['olt_id'] ?? 0);
$ponPort = (int) ($input['pon_port'] ?? 0);
$onuIndex = (int) ($input['onu_index'] ?? 0);
$subscriberId = (int) ($input['subscriber_id'] ?? 0);
$ontSerial = trim((string) ($input['ont_serial'] ?? ''));

if ($oltId <= 0 || $ponPort <= 0 || $onuIndex <= 0) {
    json_response(false, 'Invalid OLT / PON / ONU reference.');
}

if ($subscriberId <= 0) {
    json_response(false, 'Select a subscriber to tag.');
}

try {
    $subscriber = db_fetch_one('SELECT * FROM subscribers WHERE id = :id AND deleted_at IS NULL', ['id' => $subscriberId]);
    if ($subscriber === null) {
        json_response(false, 'Subscriber not found.');
    }

    $olt = db_fetch_one('SELECT id, model, management_ip FROM olt_devices WHERE id = :id AND deleted_at IS NULL', ['id' => $oltId]);
    if ($olt === null) {
        json_response(false, 'OLT device not found.');
    }

    $onu = db_fetch_one('SELECT id, ont_serial FROM onu_link_status WHERE olt_id = :olt AND pon_port = :pon AND onu_index = :onu', [
        'olt' => $oltId,
        'pon' => $ponPort,
        'onu' => $onuIndex,
    ]);
    if ($onu === null) {
        json_response(false, 'Connected ONU not found for this OLT / PON / ONU.');
    }

    $already = db_fetch_one('SELECT id FROM subscriber_onu WHERE olt_id = :olt AND pon_port = :pon AND onu_index = :onu', [
        'olt' => $oltId,
        'pon' => $ponPort,
        'onu' => $onuIndex,
    ]);
    if ($already !== null) {
        json_response(false, 'This ONU is already tagged to a subscriber.');
    }

    $existingSub = db_fetch_one('SELECT id FROM subscriber_onu WHERE subscriber_id = :id', ['id' => $subscriberId]);
    if ($existingSub !== null) {
        json_response(false, 'This subscriber is already tagged to another ONU.');
    }

    $serial = $ontSerial !== '' ? $ontSerial : ($onu['ont_serial'] ?? null);

    db_insert('subscriber_onu', [
        'subscriber_id' => $subscriberId,
        'olt_id' => $oltId,
        'pon_port' => $ponPort,
        'onu_index' => $onuIndex,
        'ont_serial' => $serial,
        'created_by' => auth_user_id(),
    ]);

    $name = subscriber_full_name($subscriber);
    audit_log(
        'subscribers',
        'tag_onu',
        'Tagged ONU ' . $olt['model'] . ' PON ' . $ponPort . ' / ONU ' . $onuIndex . ' to subscriber ' . $name,
        null,
        [
            'subscriber_id' => $subscriberId,
            'olt_id' => $oltId,
            'pon_port' => $ponPort,
            'onu_index' => $onuIndex,
            'ont_serial' => $serial,
        ]
    );

    json_response(true, $name . ' tagged to this ONU.', ['subscriber_id' => $subscriberId]);
} catch (Throwable $e) {
    json_response(false, 'Database error occurred.', [], 500);
}