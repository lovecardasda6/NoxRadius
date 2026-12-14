<?php
declare(strict_types=1);

require_once __DIR__ . '/../../bootstrap.php';

require_once __DIR__ . '/../../helpers/subscribers.php';
require_once __DIR__ . '/../../helpers/freeradius.php';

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
$previousPppoeUsername = '';

switch ($field) {
    case 'expiration':
        $label = 'expiration date';
        $before['expiration_date'] = $subscriber['expiration_date'];
        $before['status'] = $subscriber['status'];
        $value = $input['expiration_date'] ?? '';
        if ($value !== '') {
            $value = str_replace('T', ' ', $value);
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
                $value .= ' 00:00:00';
            }
            $date = DateTime::createFromFormat('Y-m-d H:i:s', $value);
            if ($date === false) {
                $date = DateTime::createFromFormat('Y-m-d H:i', $value);
            }
            if ($date === false || $date->format('Y-m-d H:i:s') === '') {
                json_response(false, 'Invalid expiration date.');
            }
            if ($subscriber['node_id'] === null) {
                json_response(false, 'Set the Network Access Point (NAP) in the Network / Radius tab first.');
            }
            $value = $date->format('Y-m-d H:i:s');
        }
        $after['expiration_date'] = $value === '' ? null : $value;
        $after['status'] = $value === '' ? 'pending' : 'active';
        break;

    case 'network':
        $label = 'network details';
        $before['node_id'] = $subscriber['node_id'];

        $authType = trim((string) ($input['auth_type'] ?? 'pppoe'));
        if (!in_array($authType, ['pppoe', 'ipoe'], true)) {
            json_response(false, 'Invalid authentication type.');
        }

        $before['auth_type'] = $subscriber['auth_type'];
        $before['mac_address'] = $subscriber['mac_address'];
        $after['auth_type'] = $authType;

        $before['auth_field'] = $subscriber['auth_field'] ?? 'radius';
        $before['device_nas_id'] = $subscriber['device_nas_id'] ?? null;
        $before['ppp_profile_id'] = $subscriber['ppp_profile_id'] ?? null;

        if ($authType === 'ipoe') {
            $after['auth_field'] = 'radius';
            $after['device_nas_id'] = null;
            $after['ppp_profile_id'] = null;
        } else {
            $authField = trim((string) ($input['auth_field'] ?? 'radius'));
            if ($authField === '') {
                $authField = 'radius';
            }
            if (!in_array($authField, ['radius', 'device'], true)) {
                json_response(false, 'Invalid authentication field.');
            }
            $after['auth_field'] = $authField;

            $deviceNasId = ($input['device_nas_id'] ?? '') === '' ? null : (int) $input['device_nas_id'];
            $profileId = ($input['ppp_profile_id'] ?? '') === '' ? null : (int) $input['ppp_profile_id'];
            if ($authField === 'device') {
                if ($deviceNasId === null) {
                    json_response(false, 'Select a NAS device for In-Device Secret authentication.');
                }
                $nas = db_fetch_one('SELECT id FROM nas WHERE id = :id AND deleted_at IS NULL', ['id' => $deviceNasId]);
                if ($nas === null) {
                    json_response(false, 'Invalid NAS device.');
                }
                if ($profileId !== null) {
                    $profile = db_fetch_one(
                        'SELECT id FROM nas_ppp_profiles WHERE id = :id AND nas_id = :nas_id AND deleted_at IS NULL',
                        ['id' => $profileId, 'nas_id' => $deviceNasId]
                    );
                    if ($profile === null) {
                        json_response(false, 'Selected PPP profile does not belong to the selected NAS.');
                    }
                }
            }
            $after['device_nas_id'] = $deviceNasId;
            $after['ppp_profile_id'] = $authField === 'device' ? $profileId : null;
        }

        $mac = trim((string) ($input['mac_address'] ?? ''));
        if ($authType === 'ipoe') {
            if ($mac === '') {
                json_response(false, 'Device MAC address is required for IPoE authentication.');
            }
            if (!validate_mac($mac)) {
                json_response(false, 'Invalid MAC address. Use the format AA:BB:CC:DD:EE:FF.');
            }
            $after['mac_address'] = normalize_mac($mac);
        } else {
            if ($mac !== '' && !validate_mac($mac)) {
                json_response(false, 'Invalid MAC address. Use the format AA:BB:CC:DD:EE:FF.');
            }
            $after['mac_address'] = $mac === '' ? null : normalize_mac($mac);
        }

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
        $previousPppoeUsername = (string) ($subscriber['pppoe_username'] ?? '');
        $password = trim((string) ($input['radius_password'] ?? ''));
        $after['radius_password'] = $password === '' ? $subscriber['radius_password'] : $password;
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

        $portNumber = trim((string) ($input['port_number'] ?? ''));
        $after['port_number'] = $portNumber === '' ? null : $portNumber;

        $planId = ($input['plan_id'] ?? '') === '' ? null : (int) $input['plan_id'];
        if ($planId !== null && db_fetch_one('SELECT id FROM internet_plans WHERE id = :id AND deleted_at IS NULL', ['id' => $planId]) === null) {
            json_response(false, 'Invalid internet plan.');
        }
        $before['plan_id'] = $subscriber['plan_id'];
        $after['plan_id'] = $planId;

        $ontSerial = trim($input['ont_serial'] ?? '');

        $existingOnu = db_fetch_one('SELECT id FROM subscriber_onu WHERE subscriber_id = :id', ['id' => $id]);
        if ($existingOnu === null) {
            if ($ontSerial !== '') {
                db_insert('subscriber_onu', [
                    'subscriber_id' => $id,
                    'ont_serial' => $ontSerial,
                    'created_by' => auth_user_id(),
                ]);
            }
        } else {
            db_update('subscriber_onu', [
                'ont_serial' => $ontSerial === '' ? null : $ontSerial,
                'updated_by' => auth_user_id(),
            ], 'id = :id', ['id' => (int) $existingOnu['id']]);
        }

        $attrAttributes = $input['attr_attribute'] ?? [];
        $attrOps = $input['attr_op'] ?? [];
        $attrValues = $input['attr_value'] ?? [];
        $attrAttributes = is_array($attrAttributes) ? $attrAttributes : [];
        $attrOps = is_array($attrOps) ? $attrOps : [];
        $attrValues = is_array($attrValues) ? $attrValues : [];

        if (count($attrAttributes) > 50) {
            json_response(false, 'Too many subscriber radius reply attributes (maximum 50).');
        }

        $replyRows = [];
        for ($i = 0, $count = count($attrAttributes); $i < $count; $i++) {
            $attribute = trim((string) ($attrAttributes[$i] ?? ''));
            $op = trim((string) ($attrOps[$i] ?? ''));
            $value = trim((string) ($attrValues[$i] ?? ''));

            if ($attribute === '' && $value === '') {
                continue;
            }
            if ($attribute === '' || $value === '') {
                json_response(false, 'Each subscriber radius reply attribute must have both an Attribute and a Value.');
            }
            if (preg_match('/^[A-Za-z0-9_.-]+$/', $attribute) !== 1) {
                json_response(false, 'Invalid attribute name: ' . $attribute);
            }
            if (!in_array($op, ['=', ':=', '==', '+='], true)) {
                json_response(false, 'Invalid operator: ' . $op);
            }
            if (mb_strlen($value) > 255) {
                json_response(false, 'Attribute value must not exceed 255 characters: ' . $attribute);
            }

            $replyRows[] = ['attribute_name' => $attribute, 'op' => $op, 'value' => $value];
        }

        $removedNames = [];
        $removedRaw = trim((string) ($input['removed_attrs'] ?? ''));
        if ($removedRaw !== '') {
            foreach (explode(',', $removedRaw) as $name) {
                $name = trim($name);
                if ($name === '' || count($removedNames) >= 50) {
                    continue;
                }
                if (preg_match('/^[A-Za-z0-9_.-]+$/', $name) !== 1) {
                    json_response(false, 'Invalid attribute name: ' . $name);
                }
                $removedNames[] = $name;
            }
        }

        db_delete('subscriber_reply', 'subscriber_id = :id AND deleted_at IS NULL', ['id' => $id]);
        foreach ($replyRows as $row) {
            db_insert('subscriber_reply', array_merge(['subscriber_id' => $id], audit_add_columns($row)));
        }
        foreach ($removedNames as $name) {
            db_insert('subscriber_reply', audit_add_columns([
                'subscriber_id' => $id,
                'attribute_name' => $name,
                'op' => '=',
                'value' => '',
                'is_removed' => 1,
            ]));
        }

        $checkAttributes = $input['check_attribute'] ?? [];
        $checkOps = $input['check_op'] ?? [];
        $checkValues = $input['check_value'] ?? [];
        $checkAttributes = is_array($checkAttributes) ? $checkAttributes : [];
        $checkOps = is_array($checkOps) ? $checkOps : [];
        $checkValues = is_array($checkValues) ? $checkValues : [];

        if (count($checkAttributes) > 50) {
            json_response(false, 'Too many subscriber RADIUS check attributes (maximum 50).');
        }

        $checkRows = [];
        for ($i = 0, $count = count($checkAttributes); $i < $count; $i++) {
            $attribute = trim((string) ($checkAttributes[$i] ?? ''));
            $op = trim((string) ($checkOps[$i] ?? ''));
            $value = trim((string) ($checkValues[$i] ?? ''));

            if ($attribute === '' && $value === '') {
                continue;
            }
            if ($attribute === '' || $value === '') {
                json_response(false, 'Each subscriber RADIUS check attribute must have both an Attribute and a Value.');
            }
            if (preg_match('/^[A-Za-z0-9_.-]+$/', $attribute) !== 1) {
                json_response(false, 'Invalid attribute name: ' . $attribute);
            }
            if (!in_array($op, ['=', ':=', '==', '+='], true)) {
                json_response(false, 'Invalid operator: ' . $op);
            }
            if (mb_strlen($value) > 255) {
                json_response(false, 'Attribute value must not exceed 255 characters: ' . $attribute);
            }

            $checkRows[] = ['attribute_name' => $attribute, 'op' => $op, 'value' => $value];
        }

        db_delete('subscriber_check', 'subscriber_id = :id AND deleted_at IS NULL', ['id' => $id]);
        foreach ($checkRows as $row) {
            db_insert('subscriber_check', array_merge(['subscriber_id' => $id], audit_add_columns($row)));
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

    case 'billing_start_date':
        $label = 'billing start date';
        $value = trim($input['billing_start_date'] ?? '');
        if ($value !== '') {
            $date = DateTime::createFromFormat('Y-m-d', $value);
            if ($date === false || $date->format('Y-m-d') !== $value) {
                json_response(false, 'Invalid billing start date.');
            }
        }
        $before['billing_start_date'] = $subscriber['billing_start_date'];
        $after['billing_start_date'] = $value === '' ? null : $value;
        break;

    case 'billing_day_of_month':
        $label = 'billing day of month';
        $rawDay = trim($input['billing_day_of_month'] ?? '');
        $billingDay = null;
        if ($rawDay !== '') {
            if (!preg_match('/^\d{1,2}$/', $rawDay) || (int) $rawDay < 1 || (int) $rawDay > 31) {
                json_response(false, 'Billing day must be between 1 and 31.');
            }
            $billingDay = (int) $rawDay;
        }
        $before['billing_day_of_month'] = $subscriber['billing_day_of_month'];
        $after['billing_day_of_month'] = $billingDay;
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

// Renewing via an expiration edit lifts the suspended status and removes the
// FreeRADIUS Auth-Type := Reject block pushed by the Expired Account Suspender
// cron.
if ($field === 'expiration'
    && ($subscriber['status'] ?? '') === 'suspended'
    && ($after['status'] ?? '') !== 'suspended'
) {
    freeradius_reject_clear(freeradius_username($subscriber));
}

audit_log('subscribers', 'update', "Updated {$label} for {$fullName}.", audit_encode($before), audit_encode($after));
json_response(true, "{$label} updated.", ['previous_pppoe_username' => $previousPppoeUsername]);
