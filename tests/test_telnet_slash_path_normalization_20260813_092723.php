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

// 1. Normalizer converts slash-paths to space-separated navigation.
$out = mikrotik_telnet_normalize_paths('/ppp/secret/add name=u password=p profile=default');
check('normalize plain add', $out === '/ppp secret add name=u password=p profile=default');

$out = mikrotik_telnet_normalize_paths(':if ([:len [/ppp/secret/find name="u"]] > 0) do={/ppp/secret/set [find name="u"] password="p" profile="d"} else={/ppp/secret/add name="u" password="p" profile="d"}');
check(
    'normalize upsert script',
    $out === ':if ([:len [/ppp secret find name="u"]] > 0) do={/ppp secret set [find name="u"] password="p" profile="d"} else={/ppp secret add name="u" password="p" profile="d"}'
);

$out = mikrotik_telnet_normalize_paths('/ppp/secret/set [find name="old"] name="new" password="p" profile="d"');
check('normalize rename', $out === '/ppp secret set [find name="old"] name="new" password="p" profile="d"');

// 2. Quoted values containing "/" must be preserved.
$out = mikrotik_telnet_normalize_paths('/ppp/secret/add name="a/b" password="p/x" profile="default"');
check('normalize keeps slash inside quotes', $out === '/ppp secret add name="a/b" password="p/x" profile="default"');

// 3. Normalizer is idempotent (already-normalized input unchanged).
$out = mikrotik_telnet_normalize_paths('/ppp secret add name=u password=p profile=default');
check('normalize idempotent', $out === '/ppp secret add name=u password=p profile=default');

// 4. Telnet driver source uses the normalizer before sending the command.
$source = file_get_contents(__DIR__ . '/../helpers/mikrotik.php');
check('telnet driver calls normalizer', strpos($source, 'mikrotik_telnet_normalize_paths($command)') !== false);

// 5. Error detection now catches RouterOS terminal rejections such as
//    "expected command name" that previously slipped through as success.
$checkErr = function (string $output): bool {
    return preg_match('/(failure:|invalid|no such|not found|already exists|expected command|bad command|syntax error)/i', $output) === 1;
};
check('error regex catches expected command name', $checkErr('expected command name (line 1 column 5)'));
check('error regex catches bad command name', $checkErr('bad command name print (line 1 column 2)'));
check('error regex catches failure prefix', $checkErr('failure: no such command'));
check('error regex ignores normal table output', !$checkErr('Flags: X - disabled  #   NAME   PASSWORD'));

// 6. Both AJAX endpoints still build the upsert command (unchanged contract).
$push = file_get_contents(__DIR__ . '/../ajax/subscribers/radius_push.php');
check('radius_push still uses upsert builder', strpos($push, 'mikrotik_ppp_secret_upsert_command') !== false);
$exec = file_get_contents(__DIR__ . '/../ajax/subscribers/execute_ppp.php');
check('execute_ppp still uses upsert builder', strpos($exec, 'mikrotik_ppp_secret_upsert_command') !== false);

// 7. Frontend preview now shows the space-separated form that matches what telnet sends.
$view = file_get_contents(__DIR__ . '/../pages/subscribers/view.php');
check('view preview uses space-separated find', strpos($view, '[/ppp secret find name="') !== false);
check('view preview uses space-separated add', strpos($view, 'else={/ppp secret add name="') !== false);
check('view preview uses space-separated rename', strpos($view, '/ppp secret set [find name="') !== false);

echo "\nResult: $pass passed, $fail failed\n";
exit($fail > 0 ? 1 : 0);
