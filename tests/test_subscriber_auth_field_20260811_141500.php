<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/auth.php';
require_once __DIR__ . '/../helpers/csrf.php';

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

$root = dirname(__DIR__);

$_SESSION['user_id'] = 1;
$_SESSION['user'] = ['id' => 1, 'username' => 'admin', 'full_name' => 'Administrator', 'role' => 'admin'];

$migration = file_get_contents($root . '/database/migrations/20260811140000_add_auth_field_and_device_nas_to_subscribers.sql');
check('migration adds auth_field', strpos($migration, "ADD COLUMN auth_field VARCHAR(20) NOT NULL DEFAULT ''radius''") !== false);
check('migration adds device_nas_id', strpos($migration, 'ADD COLUMN device_nas_id INT UNSIGNED NULL') !== false);
check('migration is guarded', strpos($migration, 'information_schema.columns') !== false);

$columns = DatabaseFactory::get_db_connection()->query('SHOW COLUMNS FROM subscribers')->fetchAll(PDO::FETCH_ASSOC);
$colNames = array_column($columns, 'Field');
check('db has auth_field column', in_array('auth_field', $colNames, true));
check('db has device_nas_id column', in_array('device_nas_id', $colNames, true));

$page = file_get_contents($root . '/pages/subscribers/view.php');
check('page fetches NAS list', strpos($page, 'FROM nas') !== false && strpos($page, 'deleted_at IS NULL') !== false);
check('page has Authentication Field label', strpos($page, 'Authentication Field') !== false);
check('page has Radius Server option', strpos($page, '>Radius Server</option>') !== false);
check('page has In-Device Secret option', strpos($page, '>In-Device Secret</option>') !== false);
check('page has Select NAS label', strpos($page, 'Select NAS') !== false);
check('page has auth_field select', strpos($page, 'id="ntw_auth_field"') !== false);
check('page has device NAS select', strpos($page, 'id="ntw_device_nas_id"') !== false);
check('page defaults auth field to radius', strpos($page, "auth_field'] ?? 'radius'") !== false);
check('page renders NAS options from list', strpos($page, '$nasList as $nas') !== false);
check('page toggles device NAS field', strpos($page, 'ntw_device_nas_field') !== false && strpos($page, 'syncAuthField') !== false);

$save = file_get_contents($root . '/ajax/subscribers/quick_update.php');
check('save validates auth field', strpos($save, 'Invalid authentication field.') !== false);
check('save validates device NAS required', strpos($save, 'Select a NAS device for In-Device Secret authentication.') !== false);
check('save validates NAS exists', strpos($save, 'Invalid NAS device.') !== false);
check('save persists auth_field', strpos($save, "['radius', 'device']") !== false && strpos($save, "'auth_field'") !== false);
check('save persists device_nas_id', strpos($save, "'device_nas_id'") !== false);
check('save forces radius for ipoe', strpos($save, '$after[\'auth_field\'] = \'radius\'') !== false);

echo "\nResult: $pass passed, $fail failed\n";
exit($fail > 0 ? 1 : 0);
