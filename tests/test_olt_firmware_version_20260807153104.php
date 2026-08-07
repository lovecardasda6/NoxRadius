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

// 1. migration file exists
check(
    'migration file exists',
    is_file('C:/laragon/www/NoxRadius/database/migrations/20260807153104_add_firmware_version_to_olt_devices.sql')
);

// 2. migration recorded as applied
check(
    'migration recorded as applied',
    db_fetch_one('SELECT id FROM migrations WHERE filename = :f', ['f' => '20260807153104_add_firmware_version_to_olt_devices.sql']) !== null
);

// 3. firmware_version column exists
$cols = array_column(
    DatabaseFactory::get_db_connection()->query('SHOW COLUMNS FROM olt_devices')->fetchAll(PDO::FETCH_ASSOC),
    'Field'
);
check('firmware_version column exists', in_array('firmware_version', $cols, true));

// 4. save endpoint validates and persists firmware_version
$save = file_get_contents('C:/laragon/www/NoxRadius/ajax/networks/olt_save.php');
check('save validates firmware version', str_contains($save, 'Firmware version is required'));
check('save persists firmware_version', str_contains($save, "'firmware_version'"));

// 5. page exposes the form field
$page = file_get_contents('C:/laragon/www/NoxRadius/pages/networks/olt-management.php');
check('page has firmware_version form field', str_contains($page, 'id="firmware_version"'));
check('page marks firmware as required', str_contains($page, 'Firmware Version <span class="text-danger">*</span>'));
check('page has firmware data attribute', str_contains($page, 'data-firmware-version'));
check('page has Firmware table column', str_contains($page, '<th>Firmware</th>'));
check('edit handler loads firmware version', str_contains($page, '$("#firmware_version").val(tr.data("firmware-version"))'));

echo "Result: {$pass} passed, {$fail} failed\n";
exit($fail > 0 ? 1 : 0);
