<?php

declare(strict_types=1);

require_once __DIR__ . '/../../bootstrap.php';

require_once __DIR__ . '/../../helpers/subscribers.php';

auth_require_permission('subscribers.manage');
csrf_require();

$input = trim_inputs($_POST);

$oltId = (int) ($input['olt_id'] ?? 0);
$ponPort = (int) ($input['pon_port'] ?? 0);
$onuIndex = (int) ($input['onu_index'] ?? 0);
$subscriberId = (int) ($input['subscriber_id'] ?? 0);
$ontSerial = trim((string) ($input['ont_serial'] ?? ''));
$macAddress = trim((string) ($input['mac_address'] ?? ''));
$nodeId = (int) ($input['node_id'] ?? 0);
$portNumber = trim((string) ($input['port_number'] ?? ''));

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

    if ($nodeId <= 0) {
        json_response(false, 'Select the NAP box this ONU is inserted into.');
    }

    if ($portNumber === '') {
        json_response(false, 'Enter the NAP port number.');
    }

    if (mb_strlen($portNumber) > 50) {
        json_response(false, 'NAP port number must be 50 characters or fewer.');
    }

    $nap = db_fetch_one(
        'SELECT id, name, type, ports FROM nodes
         WHERE id = :id AND deleted_at IS NULL AND type IN ("NAP", "Access Point")',
        ['id' => $nodeId]
    );
    if ($nap === null) {
        json_response(false, 'Invalid Network Access Point (NAP).');
    }

    if ($ontSerial === '') {
        $onu = db_fetch_one('SELECT id, ont_serial, mac_address FROM onu_link_status WHERE olt_id = :olt AND pon_port = :pon AND onu_index = :onu', [
            'olt' => $oltId,
            'pon' => $ponPort,
            'onu' => $onuIndex,
        ]);
        if ($onu !== null) {
            $ontSerial = trim((string) ($onu['ont_serial'] ?? ''));
            if ($macAddress === '') {
                $macAddress = trim((string) ($onu['mac_address'] ?? ''));
            }
        }
    }

    if ($macAddress === '') {
        $onuRow = db_fetch_one('SELECT mac_address FROM onu_link_status WHERE olt_id = :olt AND pon_port = :pon AND onu_index = :onu', [
            'olt' => $oltId,
            'pon' => $ponPort,
            'onu' => $onuIndex,
        ]);
        if ($onuRow !== null) {
            $macAddress = trim((string) ($onuRow['mac_address'] ?? ''));
        }
    }

    if ($ontSerial === '') {
        json_response(false, 'No ONT serial available. Supply the ONT serial to map this ONU to a subscriber.');
    }

    $already = db_fetch_one('SELECT id FROM subscriber_onu WHERE olt_id = :olt AND pon_port = :pon AND onu_index = :onu', [
        'olt' => $oltId,
        'pon' => $ponPort,
        'onu' => $onuIndex,
    ]);
    if ($already !== null) {
        json_response(false, 'This ONU is already tagged to a subscriber.');
    }

    $alreadySerial = db_fetch_one('SELECT id FROM subscriber_onu WHERE ont_serial = :serial', ['serial' => $ontSerial]);
    if ($alreadySerial !== null) {
        json_response(false, 'This ONT serial is already tagged to a subscriber.');
    }

    $existingSub = db_fetch_one('SELECT id FROM subscriber_onu WHERE subscriber_id = :id', ['id' => $subscriberId]);
    if ($existingSub !== null) {
        json_response(false, 'This subscriber is already tagged to another ONU.');
    }

    db_insert('subscriber_onu', [
        'subscriber_id' => $subscriberId,
        'olt_id' => $oltId,
        'pon_port' => $ponPort,
        'onu_index' => $onuIndex,
        'ont_serial' => $ontSerial,
        'created_by' => auth_user_id(),
    ]);

    if ($macAddress !== '') {
        $macAddress = strtoupper($macAddress);
    }

    $subUpdate = [
        'node_id' => $nodeId,
        'port_number' => $portNumber,
    ];
    if ($macAddress !== '') {
        $subUpdate['mac_address'] = $macAddress;
    }

    db_update('subscribers', audit_update_columns($subUpdate), 'id = :id', ['id' => $subscriberId]);

    $name = subscriber_full_name($subscriber);
    audit_log(
        'subscribers',
        'add',
        'Tagged ONU ' . $olt['model'] . ' PON ' . $ponPort . ' / ONU ' . $onuIndex . ' to subscriber ' . $name . ' at NAP ' . $nap['name'] . ' port ' . $portNumber,
        null,
        [
            'subscriber_id' => $subscriberId,
            'olt_id' => $oltId,
            'pon_port' => $ponPort,
            'onu_index' => $onuIndex,
            'ont_serial' => $ontSerial,
            'mac_address' => $macAddress,
            'node_id' => $nodeId,
            'nap_name' => $nap['name'],
            'port_number' => $portNumber,
        ]
    );

    json_response(true, $name . ' tagged to this ONU at NAP ' . $nap['name'] . ' port ' . $portNumber . '.', ['subscriber_id' => $subscriberId]);
} catch (Throwable $e) {
    json_response(false, 'Database error occurred.', [], 500);
}
