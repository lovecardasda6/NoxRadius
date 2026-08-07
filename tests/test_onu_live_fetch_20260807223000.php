<?php

declare(strict_types=1);

session_start();

require_once 'C:/laragon/www/NoxRadius/config/config.php';
require_once 'C:/laragon/www/NoxRadius/config/database.php';
require_once 'C:/laragon/www/NoxRadius/helpers/db_helper.php';
require_once 'C:/laragon/www/NoxRadius/helpers/olt.php';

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

// 1. endpoint exists and is wired correctly
$endpoint = file_get_contents('C:/laragon/www/NoxRadius/ajax/networks/onu_live_fetch.php');
check('endpoint file exists', is_file('C:/laragon/www/NoxRadius/ajax/networks/onu_live_fetch.php'));
check('endpoint requires networks.view', str_contains($endpoint, "auth_require_permission('networks.view')"));
check('endpoint enforces CSRF', str_contains($endpoint, 'csrf_require()'));
check('endpoint validates olt/pon/onu', str_contains($endpoint, 'Invalid OLT / PON / ONU reference'));
check('endpoint guards unsupported protocol', str_contains($endpoint, 'method_exists') && str_contains($endpoint, 'fetchOnuInfo'));
check('endpoint returns parsed + raw fields', str_contains($endpoint, "'time_stamp' =>") && str_contains($endpoint, "'time_stamp_raw' =>"));

// 2. driver exposes fetchOnuInfo + parser
$driver = new VsolV1600GSTelnetDriver(['id' => 4, 'management_ip' => '10.99.0.254', 'management_port' => 23, 'pon_port_count' => 1, 'board_index' => 0]);
check('driver has fetchOnuInfo', method_exists($driver, 'fetchOnuInfo'));
$ref = new ReflectionClass($driver);
$parseRef = $ref->getMethod('parseDetail');
$parseRef->setAccessible(true);

// 3. key-value format
$kvSample = "OnuId: gpon-onu_1/1/3:3\r\n" .
    "LastRegistTime: 2026:08:07 20:08:24\r\n" .
    "LastDeregistTime: N/A\r\n" .
    "LastDeregistReason: N/A\r\n" .
    "AliveTime: N/A\r\n";
$kv = $parseRef->invoke($driver, $kvSample);
check('kv parsed as kind kv', $kv['kind'] === 'kv');
check('kv captures OnuId', isset($kv['fields']['OnuId']) && $kv['fields']['OnuId'] === 'gpon-onu_1/1/3:3');
check('kv captures regist time', $kv['fields']['LastRegistTime'] === '2026:08:07 20:08:24');
check('kv maps N/A to empty', $kv['fields']['LastDeregistReason'] === '' && $kv['fields']['AliveTime'] === '');

// 4. ANSI table format (same ESC[nC column separator as the poller sees)
$tableSample = "OnuIndex    ONU_Rx    OLT_Rx    Temperature    Voltage\r\n" .
    "---------------------------------------------------------\r\n" .
    "3\r\x1b[12C1.07\r\x1b[22C-36.00\r\x1b[32C45.5\r\x1b[40C3.3\r\n";
$table = $parseRef->invoke($driver, $tableSample);
check('table parsed as kind table', $table['kind'] === 'table');
check('table maps onuindex', isset($table['fields']['onuindex']) && $table['fields']['onuindex'] === '3');
check('table maps header to row', isset($table['fields']['onu_rx']) && $table['fields']['onu_rx'] === '1.07');
check('table maps olt_rx', $table['fields']['olt_rx'] === '-36.00');
check('table keeps raw rows', count($table['rows']) === 1);

// 5. unknown command / garbage
$unknown = "show onu time-stamp 99\r\n% Unknown command\r\n";
$u = $parseRef->invoke($driver, $unknown);
check('unknown command yields kind raw', $u['kind'] === 'raw' && count($u['fields']) === 0);

// 6. empty input
$e = $parseRef->invoke($driver, '');
check('empty input yields kind raw', $e['kind'] === 'raw' && count($e['fields']) === 0);

// 7. onu-info page has live card + auto-fetch
$info = file_get_contents('C:/laragon/www/NoxRadius/pages/networks/onu-info.php');
check('page has Live OLT Info card', str_contains($info, 'id="liveOltInfoCard"'));
check('page auto-fetches on load', str_contains($info, 'loadLiveOltInfo()'));
check('page posts to onu_live_fetch.php', str_contains($info, 'onu_live_fetch.php'));
check('page renders raw output blocks', str_contains($info, 'raw-output') && str_contains($info, 'raw-toggle'));

echo "Result: {$pass} passed, {$fail} failed\n";
exit($fail > 0 ? 1 : 0);
