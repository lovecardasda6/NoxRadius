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

// 1. migration file exists
check(
    'migration file exists',
    is_file('C:/laragon/www/NoxRadius/database/migrations/20260807151214_add_olt_device_fields.sql')
);

// 2. migration recorded as applied
check(
    'migration recorded as applied',
    db_fetch_one('SELECT id FROM migrations WHERE filename = :f', ['f' => '20260807151214_add_olt_device_fields.sql']) !== null
);

// 3. new columns exist
$cols = array_column(
    DatabaseFactory::get_db_connection()->query('SHOW COLUMNS FROM olt_devices')->fetchAll(PDO::FETCH_ASSOC),
    'Field'
);
check('device_type column exists', in_array('device_type', $cols, true));
check('device_code column exists', in_array('device_code', $cols, true));
check('management_protocol column exists', in_array('management_protocol', $cols, true));
check('is_active column exists', in_array('is_active', $cols, true));

// 4. existing VSOL row backfilled
$olt = db_fetch_one(
    "SELECT * FROM olt_devices WHERE management_ip = :ip AND deleted_at IS NULL",
    ['ip' => '10.99.0.254']
);
if ($olt !== null) {
    check('vsol row device_type is VSOL', strtoupper($olt['device_type']) === 'VSOL');
    check('vsol row management_protocol is telnet', $olt['management_protocol'] === 'telnet');
    check('vsol row is_active is 1', (int) $olt['is_active'] === 1);
} else {
    check('vsol row exists for backfill check', false);
}

// 5. olt_driver switches on device_type/protocol (VSOL supported, others rejected)
$vsolF = ['device_type' => 'VSOL', 'management_ip' => '10.99.0.254', 'snmp_community' => null, 'management_protocol' => 'snmp'];
check('olt_driver returns SNMP driver for VSOL', olt_driver($vsolF) instanceof VsolV1600GSFDriver);

$vsolTelnet = ['device_type' => 'VSOL', 'management_ip' => '10.99.0.254', 'management_protocol' => 'telnet'];
check('olt_driver returns telnet driver for VSOL', olt_driver($vsolTelnet) instanceof VsolV1600GSTelnetDriver);

$zteOlt = ['device_type' => 'ZTE', 'management_ip' => '10.99.0.1'];
try {
    olt_driver($zteOlt);
    check('olt_driver rejects ZTE for now', false);
} catch (Throwable $e) {
    check('olt_driver rejects ZTE for now', str_contains($e->getMessage(), 'ZTE'));
}

// 6. save endpoint validates the new required fields
$save = file_get_contents('C:/laragon/www/NoxRadius/ajax/networks/olt_save.php');
check('save validates device_type', str_contains($save, 'device_type'));
check('save validates device_code', str_contains($save, 'Device code is required'));
check('save validates management_protocol', str_contains($save, 'management_protocol'));
check('save validates management_port', str_contains($save, 'A valid management port'));
check('save validates username', str_contains($save, 'Username is required'));
check('save validates password', str_contains($save, 'Password is required'));
check('save persists is_active', str_contains($save, 'is_active'));

// 7. management page exposes the new form controls
$page = file_get_contents('C:/laragon/www/NoxRadius/pages/networks/olt-management.php');
foreach (['ZTE', 'Huawei', 'VSOL', 'HIOSO'] as $t) {
    check("page has device type option $t", str_contains($page, $t));
}
foreach (['telnet', 'ssh', 'snmp', 'api'] as $p) {
    check("page has management protocol option $p", str_contains($page, $p));
}
check('page has device_code field', str_contains($page, 'device_code'));
check('page has is_active toggle', str_contains($page, 'id="is_active"'));

// 8. poller filters active devices
$poller = file_get_contents('C:/laragon/www/NoxRadius/scripts/olt_poller.php');
check('poller filters is_active', str_contains($poller, 'is_active = 1'));

echo "Result: {$pass} passed, {$fail} failed\n";
exit($fail > 0 ? 1 : 0);
