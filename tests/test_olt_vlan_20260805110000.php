<?php

declare(strict_types=1);

error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);

session_start();

require_once 'C:/laragon/www/NoxRadius/config/config.php';
require_once 'C:/laragon/www/NoxRadius/config/database.php';
require_once 'C:/laragon/www/NoxRadius/helpers/auth.php';
require_once 'C:/laragon/www/NoxRadius/helpers/csrf.php';
require_once 'C:/laragon/www/NoxRadius/helpers/validation.php';
require_once 'C:/laragon/www/NoxRadius/helpers/audit.php';

$_SESSION['user_id'] = 1;
$_SESSION['user'] = ['id' => 1, 'username' => 'admin', 'full_name' => 'Administrator', 'role' => 'admin'];

$pass = 0;
$fail = 0;
function check(string $name, bool $ok): void
{
    global $pass, $fail;
    if ($ok) { $pass++; echo "PASS: $name\n"; }
    else { $fail++; echo "FAIL: $name\n"; }
}

// The vlan_id column added to olt_devices was reverted in favour of a dedicated vlans table.
$drop = file_get_contents('C:/laragon/www/NoxRadius/database/migrations/20260805120000_drop_vlan_id_from_olt_devices.sql');
check('drop migration exists', $drop !== false);
check('drop migration removes vlan_id', strpos($drop, 'DROP COLUMN vlan_id') !== false);
check('drop migration marked destructive', stripos($drop, 'Destructive: YES') !== false);

$page = file_get_contents('C:/laragon/www/NoxRadius/pages/networks/olt-management.php');
check('olt page has no VLAN ID column', strpos($page, '<th>VLAN ID</th>') === false);
check('olt page has no vlan_id input', strpos($page, 'id="vlan_id"') === false);
check('olt page has no data-vlan-id', strpos($page, 'data-vlan-id') === false);

$save = file_get_contents('C:/laragon/www/NoxRadius/ajax/networks/olt_save.php');
check('olt save no longer persists vlan_id', strpos($save, "'vlan_id'") === false);
check('olt save keeps onu max validation', strpos($save, 'ONU max must be between 1 and 256') !== false);

$migration = file_get_contents('C:/laragon/www/NoxRadius/database/migrations/20260805130000_create_vlans_table.sql');
check('vlans migration exists', $migration !== false);
check('vlans migration creates table', strpos($migration, 'CREATE TABLE vlans') !== false);
check('vlans table has vlan_id column', strpos($migration, 'vlan_id INT UNSIGNED') !== false);
check('vlans table unique on vlan_id', strpos($migration, 'UNIQUE KEY uq_vlans_id') !== false);
check('vlans table has soft-delete columns', strpos($migration, 'deleted_at') !== false && strpos($migration, 'deleted_remarks') !== false);

echo "\nResult: $pass passed, $fail failed\n";
