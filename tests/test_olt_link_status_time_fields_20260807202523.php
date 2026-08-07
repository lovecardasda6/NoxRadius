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
    is_file('C:/laragon/www/NoxRadius/database/migrations/20260807202523_add_onu_link_status_time_fields.sql')
);

// 2. migration recorded as applied
check(
    'migration recorded as applied',
    db_fetch_one('SELECT id FROM migrations WHERE filename = :f', ['f' => '20260807202523_add_onu_link_status_time_fields.sql']) !== null
);

// 3. new columns exist on onu_link_status
$cols = array_column(
    DatabaseFactory::get_db_connection()->query('SHOW COLUMNS FROM onu_link_status')->fetchAll(PDO::FETCH_ASSOC),
    'Field'
);
check('last_regist_at column exists', in_array('last_regist_at', $cols, true));
check('last_deregist_at column exists', in_array('last_deregist_at', $cols, true));
check('last_deregist_reason column exists', in_array('last_deregist_reason', $cols, true));
check('alive_time column exists', in_array('alive_time', $cols, true));
check('onu_rx column exists', in_array('onu_rx', $cols, true));
check('olt_rx column exists', in_array('olt_rx', $cols, true));

// 4. telnet driver persists the new fields (via upsert)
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
    'onu_index' => 7,
    'ont_serial' => 'TESTTIMESTAMP',
    'state' => 'offline_los',
    'raw_state' => 'offline',
    'last_regist_at' => '2026-08-07 20:08:24',
    'last_deregist_at' => '2026-08-07 20:17:56',
    'last_deregist_reason' => 'Onu Los',
    'alive_time' => '00:09:32',
], 'test');

$r = db_fetch_one('SELECT * FROM onu_link_status WHERE olt_id = :olt AND pon_port = 2 AND onu_index = 7', ['olt' => $testOltId]);
check('upsert persists last_regist_at', $r !== null && $r['last_regist_at'] === '2026-08-07 20:08:24');
check('upsert persists last_deregist_at', $r !== null && $r['last_deregist_at'] === '2026-08-07 20:17:56');
check('upsert persists last_deregist_reason', $r !== null && $r['last_deregist_reason'] === 'Onu Los');
check('upsert persists alive_time', $r !== null && $r['alive_time'] === '00:09:32');

// 5. monitoring page exposes the new columns
$monitorPage = file_get_contents('C:/laragon/www/NoxRadius/pages/main/monitoring.php');
check('monitoring shows last deregist time', strpos($monitorPage, '>Last Deregist</th>') !== false);
check('monitoring shows deregist reason', strpos($monitorPage, '>Deregist Reason</th>') !== false);
check('monitoring shows alive time', strpos($monitorPage, '>Alive Time</th>') !== false);

echo "Result: {$pass} passed, {$fail} failed\n";
exit($fail > 0 ? 1 : 0);
