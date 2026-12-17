<?php

declare(strict_types=1);

/**
 * TR-069 ACS regression test.
 *
 * Static checks validate the files/guards; functional checks exercise the
 * CWMP helpers against the real database inside a transaction that is rolled
 * back at the end (no data is left behind).
 *
 * Run:
 *   C:\laragon\bin\php\php-8.1.10-Win32-vs16-x64\php-back.exe tests\test_tr069_acs_20261217_113254.php
 */

error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);

session_start();

$root = 'C:/laragon/www/NoxRadius';
require_once $root . '/config/config.php';
require_once $root . '/config/database.php';
require_once $root . '/helpers/auth.php';
require_once $root . '/helpers/csrf.php';
require_once $root . '/helpers/validation.php';
require_once $root . '/helpers/audit.php';
require_once $root . '/helpers/tr069.php';

$_SESSION['user_id'] = 1;
$_SESSION['user'] = ['id' => 1, 'username' => 'admin', 'full_name' => 'Administrator', 'role' => 'admin'];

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

function sample_envelope(string $inner, string $ns = 'urn:dslforum-org:cwmp-1-0'): string
{
    return '<?xml version="1.0" encoding="UTF-8"?>'
        . '<soap-env:Envelope xmlns:soap-env="http://schemas.xmlsoap.org/soap/envelope/" '
        . 'xmlns:cwmp="' . $ns . '" xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance" '
        . 'xmlns:xsd="http://www.w3.org/2001/XMLSchema">'
        . '<soap-env:Body>' . $inner . '</soap-env:Body></soap-env:Envelope>';
}

// ---------------------------------------------------------------------------
// Static checks
// ---------------------------------------------------------------------------

$migrationFile = $root . '/database/migrations/20261217113254_create_acs_tr069_tables.sql';
$migration = file_exists($migrationFile) ? (string) file_get_contents($migrationFile) : '';
check('migration exists', $migration !== '');
foreach (['acs_devices', 'acs_parameters', 'acs_tasks', 'acs_events'] as $table) {
    check('migration creates ' . $table, str_contains($migration, 'CREATE TABLE IF NOT EXISTS ' . $table));
}

$endpoint = file_exists($root . '/cwmp.php') ? (string) file_get_contents($root . '/cwmp.php') : '';
check('cwmp endpoint exists', $endpoint !== '');
check('cwmp endpoint skips session', str_contains($endpoint, "define('NX_SKIP_SESSION'"));
check('cwmp endpoint loads tr069 helper', str_contains($endpoint, 'helpers/tr069.php'));
check('cwmp endpoint calls acs handler', str_contains($endpoint, 'acs_handle_http_request()'));

$helper = (string) file_get_contents($root . '/helpers/tr069.php');
check('helper has digest auth', str_contains($helper, 'function acs_digest_authorized'));
check('helper has SOAP parser', str_contains($helper, 'function acs_parse_soap'));
check('helper has inform handler', str_contains($helper, 'function acs_handle_inform'));
check('helper has task builder', str_contains($helper, 'function acs_build_rpc'));
check('helper has connection request', str_contains($helper, 'function acs_send_connection_request'));

$listPage = (string) file_get_contents($root . '/pages/networks/acs-devices.php');
$devicePage = (string) file_get_contents($root . '/pages/networks/acs-device.php');
check('device list guarded by networks.view', str_contains($listPage, "auth_require_permission('networks.view')"));
check('device list shows cwmp url', str_contains($listPage, 'acs_cwmp_url()'));
check('device list has row number column', str_contains($listPage, '<th style="width: 50px;">#</th>'));
check('device detail guarded by networks.view', str_contains($devicePage, "auth_require_permission('networks.view')"));
check('device detail has csrf field', str_contains($devicePage, 'csrf_field()'));
check('device detail queues tasks', str_contains($devicePage, 'acs_task_save.php'));
check('device detail has connection request action', str_contains($devicePage, 'acs_connection_request.php'));

$taskSave = (string) file_get_contents($root . '/ajax/networks/acs_task_save.php');
$taskCancel = (string) file_get_contents($root . '/ajax/networks/acs_task_cancel.php');
$connReq = (string) file_get_contents($root . '/ajax/networks/acs_connection_request.php');
$deviceDelete = (string) file_get_contents($root . '/ajax/networks/acs_device_delete.php');
foreach (['task save' => $taskSave, 'task cancel' => $taskCancel, 'connection request' => $connReq, 'device delete' => $deviceDelete] as $label => $code) {
    check($label . ' guarded by networks.manage', str_contains($code, "auth_require_permission('networks.manage')"));
    check($label . ' requires csrf', str_contains($code, 'csrf_require()'));
    check($label . ' uses json_response', str_contains($code, 'json_response('));
}
check('device delete audits delete', str_contains($deviceDelete, "audit_log(") && str_contains($deviceDelete, "'delete'"));
check('device delete is soft delete', str_contains($deviceDelete, 'soft_delete('));

$sidebar = (string) file_get_contents($root . '/templates/partials/sidebar.php');
check('sidebar links ACS page', str_contains($sidebar, 'acs-devices.php'));

// ---------------------------------------------------------------------------
// Functional checks (transactional)
// ---------------------------------------------------------------------------

$pdo = DatabaseFactory::get_db_connection();
$pdo->beginTransaction();
register_shutdown_function(function () use ($pdo): void {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
});

// Digest authentication -----------------------------------------------------
$credentials = acs_credentials();
$realm = acs_realm();
$nonce = acs_make_nonce();
$uri = '/cwmp.php';
$nc = '00000001';
$cnonce = 'test-cnonce';
$qop = 'auth';

$buildAuth = static function (string $password) use ($credentials, $realm, $nonce, $uri, $nc, $cnonce, $qop): string {
    $ha1 = md5($credentials['username'] . ':' . $realm . ':' . $password);
    $ha2 = md5('POST:' . $uri);
    $response = md5($ha1 . ':' . $nonce . ':' . $nc . ':' . $cnonce . ':' . $qop . ':' . $ha2);

    return 'Digest username="' . $credentials['username'] . '", realm="' . $realm . '", nonce="' . $nonce
        . '", uri="' . $uri . '", qop=' . $qop . ', nc=' . $nc . ', cnonce="' . $cnonce . '", response="' . $response . '"';
};

$_SERVER['REQUEST_METHOD'] = 'POST';
$_SERVER['REQUEST_URI'] = $uri;
$_SERVER['HTTP_AUTHORIZATION'] = $buildAuth($credentials['password']);
check('digest auth accepts valid credentials', acs_digest_authorized() === true);

$_SERVER['HTTP_AUTHORIZATION'] = $buildAuth('wrong-password');
check('digest auth rejects wrong password', acs_digest_authorized() === false);

// Apache exposes the digest parameters through PHP_AUTH_DIGEST without the "Digest " prefix.
$_SERVER['PHP_AUTH_DIGEST'] = substr($buildAuth($credentials['password']), 7);
unset($_SERVER['HTTP_AUTHORIZATION']);
check('digest auth accepts unprefixed PHP_AUTH_DIGEST', acs_digest_authorized() === true);
unset($_SERVER['PHP_AUTH_DIGEST']);

check('digest auth rejects missing header', acs_digest_authorized() === false);
check('nonce validation rejects garbage', acs_validate_nonce('not-a-nonce') === false);
check('nonce validation accepts issued nonce', acs_validate_nonce($nonce) === true);

// Inform --------------------------------------------------------------------
$serial = 'TESTACS-' . getmypid();
$informXml = sample_envelope(
    '<cwmp:Inform>'
    . '<DeviceId><Manufacturer>TestVendor</Manufacturer><OUI>AA0001</OUI><ProductClass>Test-CPE</ProductClass><SerialNumber>' . $serial . '</SerialNumber></DeviceId>'
    . '<Event><EventCode>0</EventCode></Event><Event><EventCode>1</EventCode></Event>'
    . '<MaxEnvelopes>1</MaxEnvelopes><CurrentTime>2026-12-17T00:00:00</CurrentTime><RetryCount>0</RetryCount>'
    . '<ParameterList>'
    . '<ParameterValueStruct><Name>InternetGatewayDevice.ManagementServer.ConnectionRequestURL</Name><Value xsi:type="xsd:string">http://192.0.2.10:7547/connreq</Value></ParameterValueStruct>'
    . '<ParameterValueStruct><Name>InternetGatewayDevice.DeviceInfo.SoftwareVersion</Name><Value xsi:type="xsd:string">1.0.0</Value></ParameterValueStruct>'
    . '</ParameterList>'
    . '</cwmp:Inform>'
);

$informResult = acs_dispatch_message($informXml, null, '192.0.2.10');
$deviceId = (int) ($informResult['device_id'] ?? 0);
check('inform registers a device', $deviceId > 0);
check('inform responds with InformResponse', $informResult['status'] === 200 && str_contains($informResult['body'], 'InformResponse'));
check('inform response sets MaxEnvelopes', str_contains($informResult['body'], '<MaxEnvelopes>1</MaxEnvelopes>'));

$device = db_fetch_one('SELECT * FROM acs_devices WHERE id = :id', ['id' => $deviceId]);
check('device stored with serial', is_array($device) && $device['serial_number'] === $serial);
check('device learned connection request url', is_array($device) && $device['connection_request_url'] === 'http://192.0.2.10:7547/connreq');
check('device learned software version', is_array($device) && $device['software_version'] === '1.0.0');
check('inform events logged', db_count('SELECT COUNT(*) AS count FROM acs_events WHERE device_id = :id', ['id' => $deviceId]) >= 2);

$paramCount = db_count('SELECT COUNT(*) AS count FROM acs_parameters WHERE device_id = :id', ['id' => $deviceId]);
acs_store_parameters($deviceId, ['InternetGatewayDevice.DeviceInfo.SoftwareVersion' => ['value' => '1.0.1', 'type' => 'string']]);
$paramCountAfter = db_count('SELECT COUNT(*) AS count FROM acs_parameters WHERE device_id = :id', ['id' => $deviceId]);
$updatedParam = db_fetch_one('SELECT value FROM acs_parameters WHERE device_id = :id AND name = :name', ['id' => $deviceId, 'name' => 'InternetGatewayDevice.DeviceInfo.SoftwareVersion']);
check('parameter upsert does not duplicate', $paramCountAfter === $paramCount);
check('parameter upsert updates value', is_array($updatedParam) && $updatedParam['value'] === '1.0.1');

// Task queue: GetParameterValues -------------------------------------------
$taskId = acs_queue_task($deviceId, 'get_parameter_values', ['names' => ['InternetGatewayDevice.DeviceInfo.']], 1);
$emptyResult = acs_dispatch_message('', $deviceId, '192.0.2.10');
check('empty post sends queued task', $emptyResult['status'] === 200 && str_contains($emptyResult['body'], 'GetParameterValues'));
check('task xml contains parameter path', str_contains($emptyResult['body'], 'InternetGatewayDevice.DeviceInfo.'));
$queued = db_fetch_one('SELECT * FROM acs_tasks WHERE id = :id', ['id' => $taskId]);
check('task marked processing', is_array($queued) && $queued['status'] === 'processing');

$gprXml = sample_envelope(
    '<cwmp:GetParameterValuesResponse><ParameterList>'
    . '<ParameterValueStruct><Name>InternetGatewayDevice.DeviceInfo.FirmwareVersion</Name><Value xsi:type="xsd:string">9.9.9</Value></ParameterValueStruct>'
    . '</ParameterList></cwmp:GetParameterValuesResponse>'
);
$gprResult = acs_dispatch_message($gprXml, $deviceId, '192.0.2.10');
check('get response closes task', db_fetch_one('SELECT status FROM acs_tasks WHERE id = :id', ['id' => $taskId])['status'] === 'done');
check('get response stores parameters', db_fetch_one('SELECT value FROM acs_parameters WHERE device_id = :id AND name = :name', ['id' => $deviceId, 'name' => 'InternetGatewayDevice.DeviceInfo.FirmwareVersion'])['value'] === '9.9.9');
check('no more tasks returns 204', $gprResult['status'] === 204 && $gprResult['body'] === '');

// Task queue: Reboot --------------------------------------------------------
$rebootId = acs_queue_task($deviceId, 'reboot', [], 1);
$rebootResult = acs_dispatch_message('', $deviceId, '192.0.2.10');
check('reboot task builds Reboot rpc', $rebootResult['status'] === 200 && str_contains($rebootResult['body'], '<cwmp:Reboot'));
$rebootXml = sample_envelope('<cwmp:RebootResponse/>');
acs_dispatch_message($rebootXml, $deviceId, '192.0.2.10');
check('reboot response closes task', db_fetch_one('SELECT status FROM acs_tasks WHERE id = :id', ['id' => $rebootId])['status'] === 'done');

// Task queue: Fault ---------------------------------------------------------
$faultTaskId = acs_queue_task($deviceId, 'reboot', [], 1);
acs_dispatch_message('', $deviceId, '192.0.2.10');
$faultXml = sample_envelope('<cwmp:Fault><FaultCode>9001</FaultCode><FaultString>Request denied</FaultString></cwmp:Fault>');
acs_dispatch_message($faultXml, $deviceId, '192.0.2.10');
$faultTask = db_fetch_one('SELECT * FROM acs_tasks WHERE id = :id', ['id' => $faultTaskId]);
check('fault marks task failed', is_array($faultTask) && $faultTask['status'] === 'failed');
check('fault stores error', is_array($faultTask) && str_contains((string) $faultTask['last_error'], '9001'));

// Task queue: SetParameterValues + XML escaping -----------------------------
$setTaskId = acs_queue_task($deviceId, 'set_parameter_values', ['parameters' => ['InternetGatewayDevice.DeviceInfo.ProvisioningCode' => ['value' => 'A&B<1>', 'type' => 'string']]], 1);
$setResult = acs_dispatch_message('', $deviceId, '192.0.2.10');
check('set task builds SetParameterValues rpc', $setResult['status'] === 200 && str_contains($setResult['body'], 'SetParameterValues'));
check('set task escapes xml values', str_contains($setResult['body'], 'A&amp;B&lt;1&gt;'));
$setResponse = sample_envelope('<cwmp:SetParameterValuesResponse><Status>1</Status></cwmp:SetParameterValuesResponse>');
acs_dispatch_message($setResponse, $deviceId, '192.0.2.10');
check('set response status 1 fails task', db_fetch_one('SELECT status FROM acs_tasks WHERE id = :id', ['id' => $setTaskId])['status'] === 'failed');

// Task queue: Download ------------------------------------------------------
$downloadId = acs_queue_task($deviceId, 'download', ['url' => 'https://example.com/fw.bin', 'file_type' => '1'], 1);
$downloadResult = acs_dispatch_message('', $deviceId, '192.0.2.10');
check('download task builds Download rpc', $downloadResult['status'] === 200 && str_contains($downloadResult['body'], '<cwmp:Download'));
check('download rpc has file type', str_contains($downloadResult['body'], 'FileType="1"'));
check('download rpc has url', str_contains($downloadResult['body'], 'URL="https://example.com/fw.bin"'));

// Connection request without a URL is rejected, not attempted --------------
db_update('acs_devices', ['connection_request_url' => null], 'id = :id', ['id' => $deviceId]);
$connReq = acs_send_connection_request($deviceId);
check('connection request without url fails', $connReq['success'] === false);

// GetRPCMethods -------------------------------------------------------------
$rpcResult = acs_dispatch_message(sample_envelope('<cwmp:GetRPCMethods/>'), $deviceId, '192.0.2.10');
check('get rpc methods responds', $rpcResult['status'] === 200 && str_contains($rpcResult['body'], 'GetRPCMethodsResponse'));

$pdo->rollBack();

echo "\nResult: $pass passed, $fail failed\n";
exit($fail === 0 ? 0 : 1);
