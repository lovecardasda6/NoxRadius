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
$id = (int)($input['id'] ?? 0);
if ($id <= 0) {
    json_response(false, 'Invalid subscriber.');
}

$subscriber = db_fetch_one('SELECT * FROM subscribers WHERE id = :id AND deleted_at IS NULL', ['id' => $id]);
if ($subscriber === null) {
    json_response(false, 'Subscriber not found.');
}

$fullName = subscriber_full_name($subscriber);
$field = $input['field'] ?? '';
$before = [];
$after = [];
$label = '';

switch ($field) {
    case 'expiration':
        $label = 'expiration date';
        $before['expiration_date'] = $subscriber['expiration_date'];
        $before['status'] = $subscriber['status'];
        $value = $input['expiration_date'] ?? '';
        if ($value !== '') {
            $date = DateTime::createFromFormat('Y-m-d', $value);
            if ($date === false || $date->format('Y-m-d') !== $value) {
                json_response(false, 'Invalid expiration date.');
            }
            if ($subscriber['node_id'] === null || trim((string) $subscriber['port_number']) === '') {
                json_response(false, 'Set the Network Access Point (NAP) and Port Number in the Network / Radius tab first.');
            }
        }
        $after['expiration_date'] = $value === '' ? null : $value;
        $after['status'] = $value === '' ? 'pending' : 'active';
        break;

    case 'network':
        $label = 'network details';
        $before['node_id'] = $subscriber['node_id'];
        $before['port_number'] = $subscriber['port_number'];

        $username = trim((string) ($input['pppoe_username'] ?? ''));
        if ($username === '') {
            $username = subscriber_generate_username($subscriber['first_name'], $subscriber['last_name'], $subscriber['middle_name']);
        }
        if (!preg_match('/^[a-zA-Z0-9_.\-]{3,64}$/', $username)) {
            json_response(false, 'Invalid PPPoE username. Use letters, numbers, dots, dashes, or underscores (3-64 characters).');
        }
        $dup = db_fetch_one('SELECT id FROM subscribers WHERE pppoe_username = :u AND id <> :id', ['u' => $username, 'id' => $id]);
        if ($dup !== null) {
            json_response(false, 'PPPoE username is already taken.');
        }

        $simultaneousRaw = trim((string) ($input['simultaneous_use'] ?? ''));
        $simultaneousUse = $simultaneousRaw === '' ? 1 : (int) $simultaneousRaw;
        if ($simultaneousUse < 0) {
            json_response(false, 'Simultaneous use must be 0 or more.');
        }

        $before['pppoe_username'] = $subscriber['pppoe_username'];
        $before['radius_password'] = $subscriber['radius_password'];
        $before['simultaneous_use'] = $subscriber['simultaneous_use'];
        $after['pppoe_username'] = $username;
        $after['radius_password'] = trim((string) ($input['radius_password'] ?? ''));
        $after['simultaneous_use'] = $simultaneousUse;

        $nodeId = ($input['node_id'] ?? '') === '' ? null : (int) $input['node_id'];
        if ($nodeId !== null) {
            $node = db_fetch_one(
                'SELECT id FROM nodes WHERE id = :id AND deleted_at IS NULL AND type IN ("NAP", "Access Point")',
                ['id' => $nodeId]
            );
            if ($node === null) {
                json_response(false, 'Invalid Network Access Point (NAP).');
            }
        }
        $after['node_id'] = $nodeId;
        $after['port_number'] = trim($input['port_number'] ?? '');

        $planId = ($input['plan_id'] ?? '') === '' ? null : (int) $input['plan_id'];
        if ($planId !== null && db_fetch_one('SELECT id FROM internet_plans WHERE id = :id AND deleted_at IS NULL', ['id' => $planId]) === null) {
            json_response(false, 'Invalid internet plan.');
        }
        $before['plan_id'] = $subscriber['plan_id'];
        $after['plan_id'] = $planId;

        $oltId = ($input['olt_id'] ?? '') === '' ? null : (int) $input['olt_id'];
        $ponPort = ($input['pon_port'] ?? '') === '' ? null : (int) $input['pon_port'];
        $onuIndex = ($input['onu_index'] ?? '') === '' ? null : (int) $input['onu_index'];
        $ontSerial = trim($input['ont_serial'] ?? '');

        if ($oltId !== null && db_fetch_one('SELECT id FROM olt_devices WHERE id = :id AND deleted_at IS NULL', ['id' => $oltId]) === null) {
            json_response(false, 'Invalid OLT device.');
        }
        if (($oltId === null) !== ($ponPort === null && $onuIndex === null)) {
            json_response(false, 'OLT, PON port and ONU index must be provided together.');
        }

        $existingOnu = db_fetch_one('SELECT id FROM subscriber_onu WHERE subscriber_id = :id', ['id' => $id]);
        if ($oltId === null) {
            if ($existingOnu !== null) {
                db_delete('subscriber_onu', 'id = :id', ['id' => (int) $existingOnu['id']]);
            }
        } elseif ($existingOnu === null) {
            db_insert('subscriber_onu', [
                'subscriber_id' => $id,
                'olt_id' => $oltId,
                'pon_port' => $ponPort,
                'onu_index' => $onuIndex,
                'ont_serial' => $ontSerial === '' ? null : $ontSerial,
                'created_by' => auth_user_id(),
            ]);
        } else {
            db_update('subscriber_onu', [
                'olt_id' => $oltId,
                'pon_port' => $ponPort,
                'onu_index' => $onuIndex,
                'ont_serial' => $ontSerial === '' ? null : $ontSerial,
                'updated_by' => auth_user_id(),
            ], 'id = :id', ['id' => (int) $existingOnu['id']]);
        }
        break;

    case 'plan':
        $label = 'internet plan';
        $planId = (int)($input['plan_id'] ?? 0);
        $plan = db_fetch_one('SELECT id, name FROM internet_plans WHERE id = :id AND deleted_at IS NULL', ['id' => $planId]);
        if ($plan === null) {
            json_response(false, 'Invalid internet plan.');
        }
        $before['plan_id'] = $subscriber['plan_id'];
        $after['plan_id'] = $planId;
        break;

    case 'zone':
        $label = 'zone';
        $zoneId = ($input['zone_id'] ?? '') === '' ? null : (int) $input['zone_id'];
        if ($zoneId !== null && db_fetch_one('SELECT id FROM zones WHERE id = :id AND deleted_at IS NULL', ['id' => $zoneId]) === null) {
            json_response(false, 'Invalid zone.');
        }
        $before['zone_id'] = $subscriber['zone_id'];
        $after['zone_id'] = $zoneId;
        break;

    case 'client_type':
        $label = 'client type';
        $value = $input['client_type'] ?? '';
        if (!in_array($value, subscriber_client_types(), true)) {
            json_response(false, 'Invalid client type.');
        }
        $before['client_type'] = $subscriber['client_type'];
        $after['client_type'] = $value;
        break;

    case 'location':
        $label = 'location';
        $lat = trim($input['latitude'] ?? '');
        $lng = trim($input['longitude'] ?? '');
        if (($lat === '') !== ($lng === '')) {
            json_response(false, 'Latitude and longitude must be provided together.');
        }
        if ($lat !== '') {
            if (!is_numeric($lat) || (float)$lat < -90 || (float)$lat > 90) {
                json_response(false, 'Invalid latitude.');
            }
            if (!is_numeric($lng) || (float)$lng < -180 || (float)$lng > 180) {
                json_response(false, 'Invalid longitude.');
            }
            $lat = (string)(float)$lat;
            $lng = (string)(float)$lng;
        }
        $before['latitude'] = $subscriber['latitude'];
        $before['longitude'] = $subscriber['longitude'];
        $after['latitude'] = $lat === '' ? null : $lat;
        $after['longitude'] = $lng === '' ? null : $lng;
        break;

    default:
        json_response(false, 'Invalid field.');
}

db_update('subscribers', audit_update_columns($after), 'id = :id', ['id' => $id]);
audit_log('subscribers', 'update', "Updated {$label} for {$fullName}.", audit_encode($before), audit_encode($after));
json_response(true, "{$label} updated.");
