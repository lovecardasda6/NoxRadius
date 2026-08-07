<?php

declare(strict_types=1);

session_start();

require_once 'C:/laragon/www/NoxRadius/config/config.php';
require_once 'C:/laragon/www/NoxRadius/config/database.php';
require_once 'C:/laragon/www/NoxRadius/helpers/auth.php';
require_once 'C:/laragon/www/NoxRadius/helpers/csrf.php';
require_once 'C:/laragon/www/NoxRadius/helpers/validation.php';
require_once 'C:/laragon/www/NoxRadius/helpers/audit.php';
require_once 'C:/laragon/www/NoxRadius/helpers/subscribers.php';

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

$_SESSION['user_id'] = 1;
$_SESSION['user'] = ['id' => 1, 'username' => 'admin', 'full_name' => 'Administrator', 'role' => 'admin'];

check('validate_mac accepts colons', validate_mac('AA:BB:CC:DD:EE:FF'));
check('validate_mac accepts dashes', validate_mac('aa-bb-cc-dd-ee-ff'));
check('validate_mac accepts lowercase', validate_mac('aa:bb:cc:dd:ee:ff'));
check('validate_mac rejects short', !validate_mac('AA:BB:CC:DD:EE'));
check('validate_mac rejects long', !validate_mac('AA:BB:CC:DD:EE:FF:00'));
check('validate_mac rejects bad chars', !validate_mac('GG:BB:CC:DD:EE:FF'));
check('validate_mac rejects empty', !validate_mac(''));
check('validate_mac rejects no separator', !validate_mac('AABBCCDDEEFF'));
check('normalize_mac uppercases and unifies separators', normalize_mac('aa-bb-cc-dd-ee-ff') === 'AA:BB:CC:DD:EE:FF');

$columns = [];
foreach (db_fetch_all('SHOW COLUMNS FROM subscribers') as $c) {
    $columns[$c['Field']] = $c;
}
check('subscribers has auth_type column', isset($columns['auth_type']));
check('auth_type defaults to pppoe', ($columns['auth_type']['Default'] ?? '') === 'pppoe');
check('auth_type is not null', ($columns['auth_type']['Null'] ?? '') === 'NO');
check('subscribers has mac_address column', isset($columns['mac_address']));
check('mac_address is nullable', ($columns['mac_address']['Null'] ?? '') === 'YES');

db_query('START TRANSACTION');

$subId = db_insert('subscribers', audit_add_columns([
    'first_name' => 'Auth',
    'middle_name' => '',
    'last_name' => 'Test',
    'suffix' => '',
    'country' => 'Philippines',
    'barangay' => 'Barangay Test',
    'city' => 'Test City',
    'province' => 'Test Province',
    'client_type' => 'Residential',
    'status' => 'pending',
    'pppoe_username' => 'authtest1',
    'radius_password' => '1234567890',
    'simultaneous_use' => 1,
]));
check('subscriber insert ok', (int) $subId > 0);

$sub = db_fetch_one('SELECT * FROM subscribers WHERE id = :id', ['id' => $subId]);
check('auth_type defaults to pppoe on insert', ($sub['auth_type'] ?? '') === 'pppoe');
check('mac_address null on insert', ($sub['mac_address'] ?? null) === null);

db_update('subscribers', audit_update_columns([
    'auth_type' => 'ipoe',
    'mac_address' => 'AA:BB:CC:DD:EE:FF',
]), 'id = :id', ['id' => $subId]);
$sub = db_fetch_one('SELECT * FROM subscribers WHERE id = :id', ['id' => $subId]);
check('auth_type persisted as ipoe', ($sub['auth_type'] ?? '') === 'ipoe');
check('mac_address persisted', ($sub['mac_address'] ?? '') === 'AA:BB:CC:DD:EE:FF');

db_update('subscribers', audit_update_columns([
    'auth_type' => 'pppoe',
    'mac_address' => null,
]), 'id = :id', ['id' => $subId]);
$sub = db_fetch_one('SELECT * FROM subscribers WHERE id = :id', ['id' => $subId]);
check('switch back to pppoe clears mac', ($sub['auth_type'] ?? '') === 'pppoe' && ($sub['mac_address'] ?? null) === null);

db_query('ROLLBACK');

$view = file_get_contents('C:/laragon/www/NoxRadius/pages/subscribers/view.php');
check('view has auth type select', strpos($view, 'id="ntw_auth_type"') !== false && strpos($view, 'name="auth_type"') !== false);
check('view auth select has pppoe option', strpos($view, 'value="pppoe"') !== false && strpos($view, 'PPPoE (username + password)') !== false);
check('view auth select has ipoe option', strpos($view, 'value="ipoe"') !== false && strpos($view, 'IPoE (device MAC address)') !== false);
check('view auth select gates by permission', strpos($view, '$dis') !== false);
check('view pppoe fields wrapper', strpos($view, 'id="ntw_pppoe_fields"') !== false);
check('view ipoe fields wrapper hidden by default', strpos($view, 'id="ntw_ipoe_fields"') !== false && strpos($view, 'd-none') !== false);
check('view has mac address input', strpos($view, 'id="ntw_mac_address"') !== false && strpos($view, 'name="mac_address"') !== false && strpos($view, 'placeholder="AA:BB:CC:DD:EE:FF"') !== false);
check('view keeps pppoe username field', strpos($view, 'id="ntw_pppoe_username"') !== false && strpos($view, 'name="pppoe_username"') !== false);
check('view keeps radius password field', strpos($view, 'id="ntw_radius_password"') !== false && strpos($view, 'name="radius_password"') !== false);
check('view keeps simultaneous use field', strpos($view, 'id="ntw_simultaneous_use"') !== false && strpos($view, 'name="simultaneous_use"') !== false);
check('view has syncAuthFields toggle', strpos($view, 'syncAuthFields') !== false && strpos($view, 'toggleClass("d-none"') !== false);
check('view toggles required on pppoe fields', strpos($view, '$("#ntw_pppoe_username").prop("required", false)') !== false && strpos($view, '$("#ntw_radius_password").prop("required", false)') !== false);

$quickUpdate = file_get_contents('C:/laragon/www/NoxRadius/ajax/subscribers/quick_update.php');
check('quick_update validates auth type', strpos($quickUpdate, 'Invalid authentication type') !== false && strpos($quickUpdate, "['pppoe', 'ipoe']") !== false);
check('quick_update persists auth type', strpos($quickUpdate, "\$after['auth_type'] = \$authType;") !== false);
check('quick_update requires mac for ipoe', strpos($quickUpdate, 'Device MAC address is required for IPoE authentication') !== false);
check('quick_update validates mac format', strpos($quickUpdate, 'validate_mac($mac)') !== false && strpos($quickUpdate, 'Invalid MAC address') !== false);
check('quick_update normalizes mac', strpos($quickUpdate, 'normalize_mac($mac)') !== false);
check('quick_update persists mac', strpos($quickUpdate, "\$after['mac_address']") !== false);
check('quick_update clears mac for pppoe', strpos($quickUpdate, "\$after['mac_address'] = \$mac === '' ? null : normalize_mac(\$mac);") !== false);
check('quick_update preserves password when blank', strpos($quickUpdate, "\$after['radius_password'] = \$password === '' ? \$subscriber['radius_password'] : \$password;") !== false);

$validation = file_get_contents('C:/laragon/www/NoxRadius/helpers/validation.php');
check('validation.php has validate_mac', strpos($validation, 'function validate_mac') !== false);
check('validation.php has normalize_mac', strpos($validation, 'function normalize_mac') !== false);

$migration = file_get_contents('C:/laragon/www/NoxRadius/database/migrations/20260807235500_add_auth_type_and_mac_to_subscribers.sql');
check('migration adds auth_type', strpos($migration, 'auth_type') !== false && strpos($migration, "DEFAULT 'pppoe'") !== false);
check('migration adds mac_address', strpos($migration, 'mac_address') !== false && strpos($migration, 'VARCHAR(17)') !== false);

echo "\nResult: $pass passed, $fail failed\n";
exit($fail > 0 ? 1 : 0);
