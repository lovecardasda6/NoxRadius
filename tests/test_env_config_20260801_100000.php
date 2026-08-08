<?php

declare(strict_types=1);

session_start();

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

check('.env file exists', is_file($root . '/.env'));
check('helpers/env.php exists', is_file($root . '/helpers/env.php'));
check('config.php exists', is_file($root . '/config/config.php'));
check('login.php loads config.php', strpos(file_get_contents($root . '/login.php'), "require_once __DIR__ . '/config/config.php';") !== false);

require_once $root . '/helpers/env.php';

$config = require $root . '/config/config.php';

check('BASE_URL is defined', defined('BASE_URL'));
check('BASE_URL value', BASE_URL === 'https://noxradius.test');
check('env() reads APP_URL', env('APP_URL') === 'https://noxradius.test');
check('env() reads DB_DATABASE', env('DB_DATABASE') === 'noxradius');
check('env() falls back to default', env('NONEXISTENT_KEY', 'fallback') === 'fallback');
check('env() returns null without default', env('NONEXISTENT_KEY') === null);
check('config array has database key', isset($config['database']));
check('config database driver', ($config['database']['driver'] ?? '') === 'mysql');

echo "\nResult: $pass passed, $fail failed\n";
exit($fail > 0 ? 1 : 0);
