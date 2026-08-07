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
require_once 'C:/laragon/www/NoxRadius/helpers/freeradius.php';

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

check('plan rate 25 Mbps', freeradius_plan_rate(['speed' => '25 Mbps']) === '25M/25M');
check('plan rate 512 kbps', freeradius_plan_rate(['speed' => '512 kbps']) === '512k/512k');
check('plan rate 1 Gbps', freeradius_plan_rate(['speed' => '1 Gbps']) === '1G/1G');
check('plan rate no unit defaults to M', freeradius_plan_rate(['speed' => '100']) === '100M/100M');
check('plan rate empty speed', freeradius_plan_rate(['speed' => '']) === null);
check('plan rate no plan', freeradius_plan_rate(null) === null);

check('username pppoe uses pppoe_username', freeradius_username(['auth_type' => 'pppoe', 'pppoe_username' => 'juandelacruz', 'mac_address' => 'aa:bb:cc:dd:ee:ff']) === 'juandelacruz');
check('username ipoe uses mac uppercase', freeradius_username(['auth_type' => 'ipoe', 'pppoe_username' => 'juandelacruz', 'mac_address' => 'aa-bb-cc-dd-ee-ff']) === 'AA:BB:CC:DD:EE:FF');
check('username ipoe falls back when mac empty', freeradius_username(['auth_type' => 'ipoe', 'pppoe_username' => 'juandelacruz', 'mac_address' => '']) === 'juandelacruz');

check('alternate username for ipoe is pppoe', freeradius_alternate_username(['auth_type' => 'ipoe', 'pppoe_username' => 'juandelacruz', 'mac_address' => 'aa:bb:cc:dd:ee:ff']) === 'juandelacruz');
check('alternate username for pppoe is mac', freeradius_alternate_username(['auth_type' => 'pppoe', 'pppoe_username' => 'juandelacruz', 'mac_address' => 'aa-bb-cc-dd-ee-ff']) === 'AA:BB:CC:DD:EE:FF');
check('alternate username for pppoe without mac', freeradius_alternate_username(['auth_type' => 'pppoe', 'pppoe_username' => 'juandelacruz', 'mac_address' => '']) === null);

$cols = [];
foreach (db_fetch_all('SHOW COLUMNS FROM subscribers') as $c) {
    $cols[$c['Field']] = $c;
}
check('subscribers has radius_username column', isset($cols['radius_username']));
check('radius_username is nullable', ($cols['radius_username']['Null'] ?? '') === 'YES');

db_query('START TRANSACTION');

$planId = db_insert('internet_plans', audit_add_columns([
    'name' => 'Test Plan ' . getmypid(),
    'speed' => '50 Mbps',
    'monthly_fee' => 1000.00,
    'description' => '',
    'is_active' => 1,
]));
check('temp plan created', (int) $planId > 0);

$subId = db_insert('subscribers', audit_add_columns([
    'first_name' => 'Radius',
    'middle_name' => '',
    'last_name' => 'Push',
    'suffix' => '',
    'country' => 'Philippines',
    'barangay' => 'Barangay Test',
    'city' => 'Test City',
    'province' => 'Test Province',
    'client_type' => 'Residential',
    'status' => 'active',
    'plan_id' => (int) $planId,
    'pppoe_username' => 'radpush' . getmypid(),
    'radius_password' => '1234567890',
    'simultaneous_use' => 2,
    'auth_type' => 'pppoe',
]));
check('subscriber insert ok', (int) $subId > 0);

$sub = db_fetch_one('SELECT * FROM subscribers WHERE id = :id', ['id' => $subId]);
$res = freeradius_sync_subscriber($sub);
check('sync returns pppoe username', $res['username'] === $sub['pppoe_username']);
check('sync reports checks', $res['checks'] === 2);
check('sync reports replies', $res['replies'] === 1);

$checks = db_fetch_all('SELECT attribute, op, value FROM radcheck WHERE username = :u', ['u' => $sub['pppoe_username']]);
$byAttr = [];
foreach ($checks as $c) {
    $byAttr[$c['attribute']] = $c;
}
check('radcheck has Cleartext-Password', isset($byAttr['Cleartext-Password']) && $byAttr['Cleartext-Password']['value'] === '1234567890');
check('radcheck Cleartext op :=', ($byAttr['Cleartext-Password']['op'] ?? '') === ':=');
check('radcheck has Simultaneous-Use', isset($byAttr['Simultaneous-Use']) && $byAttr['Simultaneous-Use']['value'] === '2');

$replies = db_fetch_all('SELECT attribute, op, value FROM radreply WHERE username = :u', ['u' => $sub['pppoe_username']]);
check('radreply has Mikrotik-Rate-Limit', count($replies) === 1 && $replies[0]['attribute'] === 'Mikrotik-Rate-Limit' && $replies[0]['value'] === '50M/50M');

$sub = db_fetch_one('SELECT * FROM subscribers WHERE id = :id', ['id' => $subId]);
check('radius_username stored after pppoe push', ($sub['radius_username'] ?? '') === $sub['pppoe_username']);

freeradius_sync_subscriber($sub);
$checksAfter = db_fetch_all('SELECT attribute FROM radcheck WHERE username = :u', ['u' => $sub['pppoe_username']]);
check('resync overwrites without duplicating', count($checksAfter) === 2);

db_update('subscribers', audit_update_columns(['auth_type' => 'ipoe', 'mac_address' => 'aa:bb:cc:dd:ee:ff']), 'id = :id', ['id' => $subId]);
$sub = db_fetch_one('SELECT * FROM subscribers WHERE id = :id', ['id' => $subId]);
$res = freeradius_sync_subscriber($sub);
check('ipoe sync uses mac username', $res['username'] === 'AA:BB:CC:DD:EE:FF');

$checksIpoe = db_fetch_all('SELECT attribute, op, value FROM radcheck WHERE username = :u', ['u' => 'AA:BB:CC:DD:EE:FF']);
$byAttrIpoe = [];
foreach ($checksIpoe as $c) {
    $byAttrIpoe[$c['attribute']] = $c;
}
check('ipoe radcheck has Auth-Type', isset($byAttrIpoe['Auth-Type']) && $byAttrIpoe['Auth-Type']['value'] === 'Accept');
check('ipoe radcheck has Calling-Station-Id', isset($byAttrIpoe['Calling-Station-Id']) && $byAttrIpoe['Calling-Station-Id']['value'] === 'AA:BB:CC:DD:EE:FF');
check('ipoe radcheck has no Cleartext-Password', !isset($byAttrIpoe['Cleartext-Password']));

$pppoeChecksAfterIpoe = db_fetch_all('SELECT attribute FROM radcheck WHERE username = :u', ['u' => $sub['pppoe_username']]);
check('pppoe radcheck removed after ipoe switch', count($pppoeChecksAfterIpoe) === 0);
$pppoeRepliesAfterIpoe = db_fetch_all('SELECT attribute FROM radreply WHERE username = :u', ['u' => $sub['pppoe_username']]);
check('pppoe radreply removed after ipoe switch', count($pppoeRepliesAfterIpoe) === 0);
$sub = db_fetch_one('SELECT * FROM subscribers WHERE id = :id', ['id' => $subId]);
check('radius_username updated to mac after ipoe push', ($sub['radius_username'] ?? '') === 'AA:BB:CC:DD:EE:FF');

db_update('subscribers', audit_update_columns(['auth_type' => 'pppoe']), 'id = :id', ['id' => $subId]);
$sub = db_fetch_one('SELECT * FROM subscribers WHERE id = :id', ['id' => $subId]);
$res = freeradius_sync_subscriber($sub);
check('switch back to pppoe uses pppoe username', $res['username'] === $sub['pppoe_username']);

$macChecksAfterPppoe = db_fetch_all('SELECT attribute FROM radcheck WHERE username = :u', ['u' => 'AA:BB:CC:DD:EE:FF']);
check('ipoe radcheck removed after pppoe switch', count($macChecksAfterPppoe) === 0);
$macRepliesAfterPppoe = db_fetch_all('SELECT attribute FROM radreply WHERE username = :u', ['u' => 'AA:BB:CC:DD:EE:FF']);
check('ipoe radreply removed after pppoe switch', count($macRepliesAfterPppoe) === 0);
$back = db_fetch_all('SELECT attribute FROM radcheck WHERE username = :u', ['u' => $sub['pppoe_username']]);
check('pppoe radcheck restored after switch back', count($back) === 2);
$backReplies = db_fetch_all('SELECT attribute FROM radreply WHERE username = :u', ['u' => $sub['pppoe_username']]);
check('pppoe radreply restored after switch back', count($backReplies) === 1);
$sub = db_fetch_one('SELECT * FROM subscribers WHERE id = :id', ['id' => $subId]);
check('radius_username updated back to pppoe', ($sub['radius_username'] ?? '') === $sub['pppoe_username']);

db_query('ROLLBACK');

$view = file_get_contents('C:/laragon/www/NoxRadius/pages/subscribers/view.php');
check('view has push button', strpos($view, 'id="btnPushRadius"') !== false && strpos($view, 'Push to Radcheck/radreply') !== false);
check('view gates push button by permission', strpos($view, 'btnPushRadius') !== false && strpos($view, '$canManage') !== false);
check('view push posts to radius_push.php', strpos($view, '../../ajax/subscribers/radius_push.php') !== false);

$push = file_get_contents('C:/laragon/www/NoxRadius/ajax/subscribers/radius_push.php');
check('radius_push requires permission', strpos($push, "auth_require_permission('subscribers.manage')") !== false);
check('radius_push requires csrf', strpos($push, 'csrf_require()') !== false);
check('radius_push validates subscriber', strpos($push, 'Subscriber not found.') !== false);
check('radius_push blocks ipoe without mac', strpos($push, 'No device MAC address set') !== false);
check('radius_push calls sync', strpos($push, 'freeradius_sync_subscriber($subscriber)') !== false);
check('radius_push audits', strpos($push, "audit_log('subscribers'") !== false && strpos($push, 'radcheck/radreply') !== false);

$helper = file_get_contents('C:/laragon/www/NoxRadius/helpers/freeradius.php');
check('helper has sync function', strpos($helper, 'function freeradius_sync_subscriber') !== false);
check('helper has username function', strpos($helper, 'function freeradius_username') !== false);
check('helper has plan rate function', strpos($helper, 'function freeradius_plan_rate') !== false);
check('helper writes Cleartext-Password', strpos($helper, 'Cleartext-Password') !== false);
check('helper writes Mikrotik-Rate-Limit', strpos($helper, 'Mikrotik-Rate-Limit') !== false);
check('helper writes Calling-Station-Id', strpos($helper, 'Calling-Station-Id') !== false);
check('helper overwrites existing rows', strpos($helper, "db_delete('radcheck'") !== false && strpos($helper, "db_delete('radreply'") !== false);
check('helper removes previous pushed username', strpos($helper, 'radius_username') !== false && strpos($helper, 'freeradius_alternate_username') !== false);
check('helper deletes for all candidate usernames', strpos($helper, '$toRemove') !== false && strpos($helper, 'foreach ($toRemove as $u)') !== false);
check('helper stores pushed username', strpos($helper, "['radius_username' => \$username]") !== false);

$migration = file_get_contents('C:/laragon/www/NoxRadius/database/migrations/20260808000000_add_radius_username_to_subscribers.sql');
check('migration adds radius_username', strpos($migration, 'radius_username') !== false && strpos($migration, 'VARCHAR(64)') !== false);

echo "\nResult: $pass passed, $fail failed\n";
exit($fail > 0 ? 1 : 0);
