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
