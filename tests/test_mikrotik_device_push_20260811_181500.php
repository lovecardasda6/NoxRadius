<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/auth.php';
require_once __DIR__ . '/../helpers/csrf.php';
require_once __DIR__ . '/../helpers/mikrotik.php';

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

check('helper exists', is_file($root . '/helpers/mikrotik.php'));

$cmd = mikrotik_ppp_secret_command('paul', 'secret123', 'default');
check('command builder builds ppp secret', $cmd === '/ppp/secret/add name=paul password=secret123 profile=default');
check('command builder defaults profile', mikrotik_ppp_secret_command('u', 'p') === '/ppp/secret/add name=u password=p profile=default');

$upsert = mikrotik_ppp_secret_upsert_command('u', 'p', 'default');
check('upsert updates existing secret', strpos($upsert, '/ppp/secret/set') !== false && strpos($upsert, '/ppp/secret/find name="u"') !== false);
check('upsert falls back to add', strpos($upsert, '/ppp/secret/add name="u"') !== false);
$upsertRename = mikrotik_ppp_secret_upsert_command('new', 'p', 'default', 'old');
check('upsert renames previous record', strpos($upsertRename, 'find name="old"') !== false && strpos($upsertRename, 'name="new"') !== false);
check('upsert quotes profile', strpos($upsertRename, 'profile="default"') !== false);
check('upsert rename is short without if conditions', strpos($upsertRename, ':if') === false && strpos($upsertRename, 'else={') === false);

$words = mikrotik_parse_command('/ppp/secret/add name=paul password=secret123 profile=default');
check('api parser keeps command path', $words[0] === '/ppp/secret/add');
check('api parser prefixes equals on attrs', in_array('=name=paul', $words, true) && in_array('=password=secret123', $words, true) && in_array('=profile=default', $words, true));

$nas = ['nasname' => '10.0.0.1', 'login_protocol' => 'snmp', 'login_username' => 'admin', 'login_password' => 'pass'];
$thrown = null;
try {
    mikrotik_execute($nas, $cmd);
} catch (Throwable $e) {
    $thrown = $e->getMessage();
}
check('snmp protocol is rejected', $thrown !== null && str_contains($thrown, 'cannot manage'));

$nas2 = ['nasname' => '10.0.0.1', 'login_protocol' => '', 'login_username' => 'admin', 'login_password' => 'pass'];
$thrown = null;
try {
    mikrotik_execute($nas2, $cmd);
} catch (Throwable $e) {
    $thrown = $e->getMessage();
}
check('missing protocol is rejected', $thrown !== null && str_contains($thrown, 'No supported login protocol'));

$nas3 = ['nasname' => '10.0.0.1', 'login_protocol' => 'ssh', 'login_username' => 'admin', 'login_password' => 'pass'];
$thrown = null;
try {
    mikrotik_execute($nas3, $cmd);
} catch (Throwable $e) {
    $thrown = $e->getMessage();
}
// When the ssh2 extension is installed, the driver attempts a real connection
// and reports the connect failure instead of the "extension missing" message.
check('ssh without reachable host gives connect error', $thrown !== null && (str_contains($thrown, 'Could not connect') || str_contains($thrown, 'ssh2 extension')));

$push = file_get_contents($root . '/ajax/subscribers/radius_push.php');
check('push requires manage permission', strpos($push, "auth_require_permission('subscribers.manage')") !== false);
check('push includes mikrotik helper', strpos($push, 'helpers/mikrotik.php') !== false);
check('push syncs radius', strpos($push, 'freeradius_sync_subscriber') !== false);
check('push fetches nas with login credentials', strpos($push, 'login_protocol, login_username, login_password') !== false);
check('push only runs for device auth', strpos($push, "['auth_field'] ?? 'radius') === 'device'") !== false);
check('push builds ppp secret upsert command', strpos($push, 'mikrotik_ppp_secret_upsert_command') !== false);
check('push defaults profile', strpos($push, '$profileName = \'default\';') !== false);
check('push executes on nas', strpos($push, 'mikrotik_execute($nas, $deviceCommand)') !== false);
check('push audits device push', strpos($push, "audit_log('subscribers', 'update', 'Pushed PPP secret to NAS") !== false);
check('push reports device output', strpos($push, "'device_command' => \$deviceCommand") !== false && strpos($push, "'device_output' =>") !== false);

echo "\nResult: $pass passed, $fail failed\n";
exit($fail > 0 ? 1 : 0);
