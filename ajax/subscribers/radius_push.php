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
if ($id <= 0) {
    json_response(false, 'Invalid subscriber.');
}

$subscriber = db_fetch_one('SELECT * FROM subscribers WHERE id = :id AND deleted_at IS NULL', ['id' => $id]);
if ($subscriber === null) {
    json_response(false, 'Subscriber not found.');
}

if (($subscriber['auth_type'] ?? 'pppoe') === 'ipoe' && trim((string) ($subscriber['mac_address'] ?? '')) === '') {
    json_response(false, 'No device MAC address set. Enter it in the Network / Radius tab before pushing IPoE configuration.');
}

$fullName = subscriber_full_name($subscriber);

try {
    $result = freeradius_sync_subscriber($subscriber);
} catch (Throwable $e) {
    json_response(false, 'Pushing RADIUS configuration failed.', ['error' => $e->getMessage()], 500);
}

audit_log('subscribers', 'update', 'Pushed RADIUS configuration for ' . $fullName . ' (' . $result['username'] . ') to radcheck/radreply.', null, ['username' => $result['username'], 'auth_type' => $result['auth_type'], 'radcheck' => $result['checks'], 'radreply' => $result['replies']]);

json_response(true, 'RADIUS configuration pushed to radcheck/radreply.', [
    'username' => $result['username'],
    'radcheck' => $result['checks'],
    'radreply' => $result['replies'],
]);
