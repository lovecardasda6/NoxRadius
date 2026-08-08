<?php

declare(strict_types=1);

session_start();

require_once 'C:/laragon/www/NoxRadius/config/config.php';
require_once 'C:/laragon/www/NoxRadius/config/database.php';
require_once 'C:/laragon/www/NoxRadius/helpers/db_helper.php';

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

// migration file exists
check(
    'migration file exists',
    is_file('C:/laragon/www/NoxRadius/database/migrations/20260807004509_seed_vsol_olt.sql')
);

// migration recorded as applied
check(
    'migration recorded as applied',
    db_fetch_one('SELECT id FROM migrations WHERE filename = :f', ['f' => '20260807004509_seed_vsol_olt.sql']) !== null
);

// VSOL row present
$olt = db_fetch_one(
    "SELECT * FROM olt_devices WHERE management_ip = :ip AND deleted_at IS NULL",
    ['ip' => '10.99.0.254']
);
check('vsol olt row registered', $olt !== null);

if ($olt !== null) {
    check('model is VSOL V1600GS-F', $olt['model'] === 'VSOL V1600GS-F');
    check('management port is telnet 23', (int) $olt['management_port'] === 23);
    check('telnet username stored', $olt['ssh_username'] === 'paul');
    check('telnet password stored', $olt['ssh_password'] === 'Cartajena12!');
    check('poller enabled', (int) $olt['poller_enabled'] === 1);
    check('onu max set', (int) $olt['onu_max'] === 128);
}

echo "Result: {$pass} passed, {$fail} failed\n";
exit($fail > 0 ? 1 : 0);