<?php

declare(strict_types=1);

session_start();

require_once 'C:/laragon/www/NoxRadius/config/config.php';
require_once 'C:/laragon/www/NoxRadius/config/database.php';
require_once 'C:/laragon/www/NoxRadius/helpers/auth.php';
require_once 'C:/laragon/www/NoxRadius/helpers/csrf.php';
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

$driver = new VsolV1600GSTelnetDriver(['id' => 1, 'management_ip' => '10.99.0.254', 'management_port' => 23, 'pon_port_count' => 1]);
$ref = new ReflectionClass($driver);

// --- parseOnuState: `show onu state` from inside `interface gpon 0/1` ---
$stateSample = "OnuIndex    Admin State    OMCC State    Phase State    Serial Number\r\n" .
    "---------------------------------------------------------------\r\n" .
    "1:1\r\x1b[12Cenable\r\x1b[27Cdisable\r\x1b[41Coffline\r\x1b[56CGZTZ42b2d240\r\n" .
    "1:2\r\x1b[12Cenable\r\x1b[27Cdisable\r\x1b[41Coffline\r\x1b[56CHWTC8d135ea8\r\n" .
    "1:3\r\x1b[12Cenable\r\x1b[27Cdisable\r\x1b[41Cworking\r\x1b[56CFHTT99d176d0\r\n" .
    "\r\ntotal: 3 working: 1\r\n";

$stateRef = $ref->getMethod('parseOnuState');
$stateRef->setAccessible(true);
$stateRows = $stateRef->invoke($driver, $stateSample, 1);

check('state parses all 3 rows', count($stateRows) === 3);
check('state row 1 index + serial', $stateRows[0]['onu_index'] === 1 && $stateRows[0]['ont_serial'] === 'GZTZ42b2d240');
check('state row 2 serial', $stateRows[1]['ont_serial'] === 'HWTC8d135ea8');
check('state row 3 serial', $stateRows[2]['ont_serial'] === 'FHTT99d176d0');
check('state offline -> offline_unknown', $stateRows[0]['state'] === 'offline_unknown' && $stateRows[0]['raw_state'] === 'offline');
check('state working -> online', $stateRows[2]['state'] === 'online' && $stateRows[2]['raw_state'] === 'working');
check('state pon_port set', $stateRows[0]['pon_port'] === 1);
check('state rows start null time fields', $stateRows[0]['last_deregist_at'] === null && $stateRows[0]['last_deregist_reason'] === null);

// --- parseOnuTime: `show onu time` merged deregister info ---
$timeSample = "onu id     last regist time        last deregist time      last deregist reason      alive time\r\n" .
    "1/1\r\x1b[11CN/A\r\x1b[35CN/A\r\x1b[60CN/A\r\x1b[85CN/A\r\n" .
    "1/2\r\x1b[11CN/A\r\x1b[35CN/A\r\x1b[60CN/A\r\x1b[85CN/A\r\n" .
    "1/3\r\x1b[11C2026:08:07 20:08:24\r\x1b[35C2026:08:07 20:17:56\r\x1b[60COnu Los\r\x1b[85C00:09:32\r\n";

$timeRef = $ref->getMethod('parseOnuTime');
$timeRef->setAccessible(true);
$timeRows = $timeRef->invoke($driver, $timeSample);

check('time parses only onu rows', count($timeRows) === 3);
check('time row 3 deregist time normalized', $timeRows[3]['last_deregist_at'] === '2026-08-07 20:17:56');
check('time row 3 regist time normalized', $timeRows[3]['last_regist_at'] === '2026-08-07 20:08:24');
check('time row 3 reason captured', $timeRows[3]['last_deregist_reason'] === 'Onu Los');
check('time row 3 alive captured', $timeRows[3]['alive_time'] === '00:09:32');
check('time row 1 N/A -> null', $timeRows[1]['last_regist_at'] === null && $timeRows[1]['last_deregist_reason'] === null);

// --- normalizeOnuTime edge cases ---
$normRef = $ref->getMethod('normalizeOnuTime');
$normRef->setAccessible(true);
check('normalizeOnuTime empty -> null', $normRef->invoke($driver, '') === null);
check('normalizeOnuTime N/A -> null', $normRef->invoke($driver, 'N/A') === null);
check('normalizeOnuTime converts colons', $normRef->invoke($driver, '2026:08:07 20:17:56') === '2026-08-07 20:17:56');

// --- parseOnuRxPower: `show onu rx-power` merged optical levels ---
$rxSample = "Onu         ONU_Rx    OLT_Rx\r\n" .
    "------------------------------------\r\n" .
    "1\r\x1b[12CN/A\r\x1b[22CN/A\r\n" .
    "2\r\x1b[12CN/A\r\x1b[22CN/A\r\n" .
    "3\r\x1b[12C1.07\r\x1b[22C-36.00\r\n";

$rxRef = $ref->getMethod('parseOnuRxPower');
$rxRef->setAccessible(true);
$rxRows = $rxRef->invoke($driver, $rxSample);

check('rx parses only onu rows', count($rxRows) === 3);
check('rx row 3 captures both levels', $rxRows[3]['onu_rx'] === '1.07' && $rxRows[3]['olt_rx'] === '-36.00');
check('rx row 1 N/A -> null', $rxRows[1]['onu_rx'] === null && $rxRows[1]['olt_rx'] === null);

// stripTelnet removes IAC negotiation bytes
$stripRef = $ref->getMethod('stripTelnet');
$stripRef->setAccessible(true);
$dirty = "abc\xff\xfd\x01def";
$clean = $stripRef->invoke($driver, $dirty);
check('stripTelnet removes IAC sequences', $clean === 'abcdef');

echo "Result: {$pass} passed, {$fail} failed\n";
exit($fail > 0 ? 1 : 0);
