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
    json_response(false, 'Select a subscriber to authorize.');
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

    // The ONT serial is the stable identity: the live onu_link_status row may be gone
    // (list wiped / not yet re-polled), so fall back to the serial supplied by the caller.
    if ($ontSerial === '') {
        $onu = db_fetch_one('SELECT id, ont_serial FROM onu_link_status WHERE olt_id = :olt AND pon_port = :pon AND onu_index = :onu', [
            'olt' => $oltId,
            'pon' => $ponPort,
            'onu' => $onuIndex,
        ]);
        if ($onu !== null) {
            $ontSerial = trim((string) ($onu['ont_serial'] ?? ''));
        }
    }
    if ($ontSerial === '') {
        json_response(false, 'No ONT serial available. Supply the ONT serial to authorize this ONU to a subscriber.');
    }

    $zoneId = ($input['zone_id'] ?? '') === '' ? null : (int) $input['zone_id'];
    if ($zoneId !== null && db_fetch_one('SELECT id FROM zones WHERE id = :id AND deleted_at IS NULL', ['id' => $zoneId]) === null) {
        json_response(false, 'Invalid zone.');
    }

    $planId = ($input['plan_id'] ?? '') === '' ? null : (int) $input['plan_id'];
    if ($planId !== null && db_fetch_one('SELECT id FROM internet_plans WHERE id = :id AND deleted_at IS NULL', ['id' => $planId]) === null) {
        json_response(false, 'Invalid internet plan.');
    }

    $nodeId = ($input['node_id'] ?? '') === '' ? null : (int) $input['node_id'];
    if ($nodeId !== null && db_fetch_one('SELECT id FROM nodes WHERE id = :id AND deleted_at IS NULL AND type IN ("NAP", "Access Point")', ['id' => $nodeId]) === null) {
        json_response(false, 'Invalid Network Access Point (NAP).');
    }

    $vlan = ($input['vlan'] ?? '') === '' ? null : (int) $input['vlan'];
    if ($vlan !== null && ($vlan < 1 || $vlan > 4094)) {
        json_response(false, 'VLAN-ID must be between 1 and 4094.');
    }
    if ($vlan !== null && db_fetch_one('SELECT id FROM vlans WHERE vlan_id = :vlan AND deleted_at IS NULL', ['vlan' => $vlan]) === null) {
        json_response(false, 'Invalid VLAN.');
    }

    $already = db_fetch_one('SELECT id FROM subscriber_onu WHERE olt_id = :olt AND pon_port = :pon AND onu_index = :onu', [
        'olt' => $oltId,
        'pon' => $ponPort,
        'onu' => $onuIndex,
    ]);
    if ($already !== null) {
        json_response(false, 'This ONU is already authorized to a subscriber.');
    }

    $alreadySerial = db_fetch_one('SELECT id FROM subscriber_onu WHERE ont_serial = :serial', ['serial' => $ontSerial]);
    if ($alreadySerial !== null) {
        json_response(false, 'This ONT serial is already authorized to a subscriber.');
    }

    $existingSub = db_fetch_one('SELECT id FROM subscriber_onu WHERE subscriber_id = :id', ['id' => $subscriberId]);
    if ($existingSub !== null) {
        json_response(false, 'This subscriber is already tagged to another ONU.');
    }

    $serial = $ontSerial;
    $note = trim((string) ($input['note'] ?? ''));
    $portNumber = trim((string) ($input['port_number'] ?? ''));
    $userId = auth_user_id();

    db_insert('subscriber_onu', [
        'subscriber_id' => $subscriberId,
        'olt_id' => $oltId,
        'pon_port' => $ponPort,
        'onu_index' => $onuIndex,
        'ont_serial' => $serial,
        'vlan' => $vlan,
        'note' => $note === '' ? null : $note,
        'authorized_at' => date('Y-m-d H:i:s'),
        'authorized_by' => $userId,
        'created_by' => $userId,
    ]);

    $subUpdate = [];
    if ($zoneId !== null) {
        $subUpdate['zone_id'] = $zoneId;
    }
    if ($planId !== null) {
        $subUpdate['plan_id'] = $planId;
    }
    if ($nodeId !== null) {
        $subUpdate['node_id'] = $nodeId;
    }
    if ($portNumber !== '') {
        $subUpdate['port_number'] = $portNumber;
    }
    if (count($subUpdate) > 0) {
        db_update('subscribers', audit_update_columns($subUpdate), 'id = :id', ['id' => $subscriberId]);
    }

    $name = subscriber_full_name($subscriber);
    audit_log(
        'subscribers',
        'update',
        'Authorized ONU ' . $olt['model'] . ' PON ' . $ponPort . ' / ONU ' . $onuIndex . ' to subscriber ' . $name,
        null,
        [
            'subscriber_id' => $subscriberId,
            'olt_id' => $oltId,
            'pon_port' => $ponPort,
            'onu_index' => $onuIndex,
            'ont_serial' => $serial,
            'vlan' => $vlan,
            'zone_id' => $zoneId,
            'plan_id' => $planId,
            'node_id' => $nodeId,
            'port_number' => $portNumber,
        ]
    );

    json_response(true, $name . ' authorized on this ONU.', ['subscriber_id' => $subscriberId]);
} catch (Throwable $e) {
    json_response(false, 'Database error occurred.', [], 500);
}
