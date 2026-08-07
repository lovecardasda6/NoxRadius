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
    is_file('C:/laragon/www/NoxRadius/database/migrations/20260807203347_add_onu_link_status_rx_power.sql')
);

// 2. migration recorded as applied
check(
    'migration recorded as applied',
    db_fetch_one('SELECT id FROM migrations WHERE filename = :f', ['f' => '20260807203347_add_onu_link_status_rx_power.sql']) !== null
);

// 3. new columns exist on onu_link_status
$cols = array_column(
    DatabaseFactory::get_db_connection()->query('SHOW COLUMNS FROM onu_link_status')->fetchAll(PDO::FETCH_ASSOC),
    'Field'
);
check('onu_rx column exists', in_array('onu_rx', $cols, true));
check('olt_rx column exists', in_array('olt_rx', $cols, true));

// 4. upsert persists the rx fields
$pdo = DatabaseFactory::get_db_connection();
$pdo->beginTransaction();
register_shutdown_function(function () use ($pdo) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
});

$testOlt = db_fetch_one('SELECT id FROM olt_devices WHERE deleted_at IS NULL ORDER BY id LIMIT 1');
check('seed olt exists', $testOlt !== null);
if ($testOlt === null) {
    echo "Result: {$pass} passed, {$fail} failed\n";
    exit(1);
}
$testOltId = (int) $testOlt['id'];

olt_upsert_link_status([
    'olt_id' => $testOltId,
    'pon_port' => 2,
    'onu_index' => 8,
    'ont_serial' => 'TESTRXPOWER',
    'state' => 'online',
    'raw_state' => 'working',
    'onu_rx' => '1.07',
    'olt_rx' => '-36.00',
], 'test');

$r = db_fetch_one('SELECT * FROM onu_link_status WHERE olt_id = :olt AND pon_port = 2 AND onu_index = 8', ['olt' => $testOltId]);
check('upsert persists onu_rx', $r !== null && $r['onu_rx'] === '1.07');
check('upsert persists olt_rx', $r !== null && $r['olt_rx'] === '-36.00');

// 5. monitoring page exposes the rx columns
$monitorPage = file_get_contents('C:/laragon/www/NoxRadius/pages/main/monitoring.php');
check('monitoring shows ONU Rx', strpos($monitorPage, '>ONU Rx</th>') !== false);
check('monitoring shows OLT Rx', strpos($monitorPage, '>OLT Rx</th>') !== false);
check('monitoring shows dBm suffix', strpos($monitorPage, 'dBm</code>') !== false);

echo "Result: {$pass} passed, {$fail} failed\n";
exit($fail > 0 ? 1 : 0);
