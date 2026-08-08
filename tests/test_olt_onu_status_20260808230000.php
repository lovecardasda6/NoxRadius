<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/auth.php';
require_once __DIR__ . '/../helpers/csrf.php';
require_once __DIR__ . '/../helpers/validation.php';
require_once __DIR__ . '/../helpers/audit.php';
require_once __DIR__ . '/../helpers/cron_jobs.php';
require_once __DIR__ . '/../helpers/olt.php';
require_once __DIR__ . '/../helpers/onu_alert.php';

$pass = 0;
$fail = 0;

function check(string $name, bool $ok): void
{
    global $pass, $fail;
    if ($ok) {
        $pass++;
        echo "PASS: $name\n";
    } else {
        $fail++;
        echo "FAIL: $name\n";
    }
}

$_SESSION['user_id'] = 1;
$_SESSION['user'] = ['id' => 1, 'username' => 'admin', 'full_name' => 'Administrator', 'role' => 'admin'];

$root = __DIR__ . '/..';

check('migration exists', is_file($root . '/database/migrations/20260808230000_create_onu_alerts_and_config.sql'));

check('onu_alerts table exists', db_fetch_one('SHOW TABLES LIKE :t', ['t' => 'onu_alerts']) !== null);
check('onu_alert_config table exists', db_fetch_one('SHOW TABLES LIKE :t', ['t' => 'onu_alert_config']) !== null);

$alertCols = array_column(db_query('SHOW COLUMNS FROM onu_alerts')->fetchAll(PDO::FETCH_ASSOC), 'Field');
foreach (['id', 'olt_id', 'pon_port', 'onu_index', 'ont_serial', 'subscriber_id', 'state', 'raw_state', 'deregist_reason', 'message', 'status', 'sent_at', 'resolved_at', 'resolve_reason', 'deleted_at'] as $col) {
    check("onu_alerts has $col", in_array($col, $alertCols, true));
}

$cfgCols = array_column(db_query('SHOW COLUMNS FROM onu_alert_config')->fetchAll(PDO::FETCH_ASSOC), 'Field');
foreach (['webhook_url', 'webhook_secret', 'webhook_enabled', 'sms_enabled', 'alert_recipients', 'trigger_states', 'poll_interval_minutes', 'message_prefix'] as $col) {
    check("onu_alert_config has $col", in_array($col, $cfgCols, true));
}

foreach (['onu_alert_config', 'onu_alert_config_save', 'onu_alert_trigger_states', 'onu_alert_offenders', 'onu_alert_open_for_onu', 'onu_alert_create', 'onu_alert_resolve', 'onu_alert_resolve_recovered', 'onu_alert_message', 'onu_alert_sms_message', 'onu_alert_webhook_payload', 'onu_alert_send_webhook', 'onu_alert_send_sms', 'onu_alert_tick', 'onu_alert_list', 'onu_alert_open_count'] as $fn) {
    check("helper has $fn", function_exists($fn));
}

$jobs = cron_jobs_list();
check('cron registry has olt_onu_status', isset($jobs['olt_onu_status']));
check('cron registry schedule is 5 minutes', ($jobs['olt_onu_status']['schedule'] ?? '') === 'Every 5 minutes');
check('cron script exists', is_file($root . '/cron/olt_onu_status.php'));

$cronScript = file_get_contents($root . '/cron/olt_onu_status.php');
check('cron script calls onu_alert_tick', strpos($cronScript, 'onu_alert_tick()') !== false);

db_query('START TRANSACTION');

db_query('UPDATE olt_devices SET is_active = 0 WHERE deleted_at IS NULL');
db_query('UPDATE sms_gateway_config SET is_active = 0 WHERE deleted_at IS NULL');

$oltId = db_insert('olt_devices', [
    'model' => 'VSOL V1600GS-F',
    'device_type' => 'VSOL',
    'device_code' => 'OLT-TEST',
    'management_ip' => '127.0.0.1',
    'management_port' => 1,
    'management_protocol' => 'telnet',
    'ssh_username' => 'test',
    'ssh_password' => 'test',
    'pon_port_count' => 1,
    'onu_max' => 64,
    'is_active' => 1,
    'poller_enabled' => 1,
    'number_of_boards' => 1,
]);
check('fake OLT inserted', $oltId > 0);

$subscriberId = db_insert('subscribers', [
    'first_name' => 'Test',
    'last_name' => 'Subscriber',
    'barangay' => 'Barangay',
    'city' => 'City',
    'province' => 'Province',
    'plan_id' => 1,
    'status' => 'active',
    'pppoe_username' => 'testsubalert',
    'radius_password' => 'secret',
]);
check('fake subscriber inserted', $subscriberId > 0);

db_insert('subscriber_onu', [
    'subscriber_id' => $subscriberId,
    'olt_id' => $oltId,
    'pon_port' => 1,
    'onu_index' => 3,
    'ont_serial' => 'VSOLTEST0003',
]);

db_insert('onu_link_status', [
    'olt_id' => $oltId,
    'pon_port' => 1,
    'onu_index' => 3,
    'ont_serial' => 'VSOLTEST0003',
    'state' => 'offline_los',
    'raw_state' => 'LOS',
    'last_deregist_reason' => 'Onu Los',
    'last_seen' => date('Y-m-d H:i:s'),
    'last_change' => date('Y-m-d H:i:s'),
    'source' => 'poller',
]);

$config = onu_alert_config();
check('alert config seeded', $config !== null);
check('default trigger is offline_los', $config !== null && $config['trigger_states'] === 'offline_los');

check('trigger states sanitize', onu_alert_trigger_states(['trigger_states' => 'offline_los, offline_po, bogus']) === ['offline_los', 'offline_po']);
check('trigger states fallback', onu_alert_trigger_states(['trigger_states' => 'bogus']) === ['offline_los']);

$offenders = onu_alert_offenders($config);
$found = false;
foreach ($offenders as $offender) {
    if ((int) $offender['olt_id'] === $oltId && (int) $offender['pon_port'] === 1 && (int) $offender['onu_index'] === 3) {
        $found = true;
    }
}
check('offenders detects offline LOS ONU', $found);

$offender = array_values(array_filter($offenders, function ($o) use ($oltId) {
    return (int) $o['olt_id'] === $oltId;
}))[0];

check('offender subscriber resolved', (int) $offender['subscriber_id'] === $subscriberId);
check('offender subscriber name', onu_alert_subscriber_name($offender) === 'Test Subscriber');

check('message builds', onu_alert_message($offender, $config, 'Test Subscriber') !== '');
check('sms message builds', onu_alert_sms_message($offender, 'Test Subscriber') !== '');
check('sms message within 160 chars', mb_strlen(onu_alert_sms_message($offender, 'Test Subscriber')) <= 160);

$payload = onu_alert_webhook_payload($offender, 'msg');
check('webhook payload has event', ($payload['event'] ?? '') === 'onu_offline');
check('webhook payload has message', isset($payload['message']) && $payload['message'] !== '');
check('webhook payload has olt/onu', isset($payload['olt']['id']) && isset($payload['onu']['pon_port']));

$webhook = onu_alert_send_webhook(onu_alert_config_defaults(), $payload);
check('webhook without URL fails gracefully', $webhook['success'] === false && $webhook['error'] !== '');

$sms = onu_alert_send_sms(onu_alert_config_defaults(), 'test message');
check('sms without gateway is silent', $sms['sent'] === 0 && $sms['failed'] === 0);

$alertId = onu_alert_create($offender, $config);
check('create raises open alert', $alertId > 0);
check('open alert recorded', onu_alert_open_for_onu($oltId, 1, 3) !== null);

$dup = onu_alert_create($offender, $config);
check('dedup prevents duplicate open alert', $dup === 0);

db_update('onu_link_status', ['state' => 'online'], 'olt_id = :olt AND pon_port = 1 AND onu_index = 3', ['olt' => $oltId]);

check('resolve recovered resolves alert', onu_alert_resolve_recovered() >= 1);
check('resolved alert no longer open', onu_alert_open_for_onu($oltId, 1, 3) === null);

$alertRow = db_fetch_one('SELECT * FROM onu_alerts WHERE id = :id', ['id' => $alertId]);
check('resolved alert status persisted', $alertRow !== null && $alertRow['status'] === 'resolved' && $alertRow['resolved_at'] !== null);

db_update('onu_link_status', ['state' => 'offline_los'], 'olt_id = :olt AND pon_port = 1 AND onu_index = 3', ['olt' => $oltId]);

$configData = [
    'webhook_url' => 'https://example.com/hook',
    'webhook_secret' => 'secret-token',
    'webhook_enabled' => 0,
    'sms_enabled' => 0,
    'alert_recipients' => '+639170000000',
    'trigger_states' => 'offline_los,offline_po',
    'poll_interval_minutes' => 5,
    'message_prefix' => '[TEST]',
];
check('config save returns id', onu_alert_config_save($configData) > 0);
$savedConfig = onu_alert_config();
check('config save persisted', $savedConfig !== null && $savedConfig['trigger_states'] === 'offline_los,offline_po');
check('config save persisted recipients', $savedConfig !== null && $savedConfig['alert_recipients'] === '+639170000000');

$tick = onu_alert_tick();
check('tick returns summary', isset($tick['polled'], $tick['onus_updated'], $tick['alerts_created'], $tick['alerts_resolved'], $tick['errors']));
check('tick polls at least one OLT', $tick['polled'] >= 1);
check('tick raises alert for offline LOS ONU', $tick['alerts_created'] >= 1);

check('alert list returns rows', count(onu_alert_list()) >= 1);
check('open alert count matches', onu_alert_open_count() >= 1);

$tickAlert = onu_alert_open_for_onu($oltId, 1, 3);
check('tick left an open alert to resolve', $tickAlert !== null);
check('resolve by id works', $tickAlert !== null && onu_alert_resolve((int) $tickAlert['id'], 'Test manual resolve') === 1);

db_query('ROLLBACK');

$page = file_get_contents($root . '/pages/cron-jobs/index.php');
check('page has alert config form', strpos($page, 'id="onuAlertConfigForm"') !== false);
check('page has alert log table', strpos($page, 'id="onuAlertsTable"') !== false);
check('page has resolve button', strpos($page, 'btn-alert-resolve') !== false);
check('page has trigger states', strpos($page, 'name="trigger_states[]"') !== false);
check('page has webhook url field', strpos($page, 'id="webhook_url"') !== false);
check('page inits onuAlert', strpos($page, "initCrud('onuAlert')") !== false);

$configSave = file_get_contents($root . '/ajax/cron-jobs/onu_alert_config_save.php');
check('config_save requires cron_jobs.manage', strpos($configSave, "auth_require_permission('cron_jobs.manage')") !== false);
check('config_save requires csrf', strpos($configSave, 'csrf_require()') !== false);
check('config_save validates webhook url', strpos($configSave, 'FILTER_VALIDATE_URL') !== false);
check('config_save validates recipients', strpos($configSave, 'sms_parse_recipients(') !== false);

$resolve = file_get_contents($root . '/ajax/cron-jobs/onu_alert_resolve.php');
check('resolve requires cron_jobs.manage', strpos($resolve, "auth_require_permission('cron_jobs.manage')") !== false);
check('resolve requires csrf', strpos($resolve, 'csrf_require()') !== false);
check('resolve calls onu_alert_resolve', strpos($resolve, 'onu_alert_resolve(') !== false);

$crudJs = file_get_contents($root . '/assets/js/crud.js');
check('crud.js has onuAlert init', strpos($crudJs, 'initOnuAlert') !== false);
check('crud.js posts to config_save', strpos($crudJs, 'onu_alert_config_save.php') !== false);
check('crud.js posts to resolve', strpos($crudJs, 'onu_alert_resolve.php') !== false);

echo "\nResult: $pass passed, $fail failed\n";
exit($fail > 0 ? 1 : 0);
