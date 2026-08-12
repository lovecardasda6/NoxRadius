<?php

declare(strict_types=1);

/**
 * Test: MikroTik telnet driver login and command execution.
 *
 * Verifies that:
 *  - A successful telnet login with correct credentials runs the command.
 *  - RouterOS v7 IAC negotiation (subnegotiation) bytes do not leak into the
 *    output buffer or break prompt detection.
 *  - Bad credentials are reported as a login rejection instead of the confusing
 *    behaviour of treating a dropped connection as success.
 */

$serverFile = __DIR__ . '/test_fake_mikrotik_telnet_server.php';

require_once __DIR__ . '/../helpers/mikrotik.php';

$pass = 0;
$fail = 0;
$skip = 0;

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

/**
 * Start the fake router and wait until it is listening.
 *
 * @return array{proc, pipes}|null null when the server could not bind port 23.
 */
function start_router(string $mode): ?array
{
    global $serverFile;
    $proc = proc_open(
        [PHP_BINARY, $serverFile, $mode],
        [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
        $pipes
    );
    if (!is_resource($proc)) {
        return null;
    }
    fclose($pipes[0]);

    stream_set_blocking($pipes[1], true);
    $deadline = microtime(true) + 3;
    $ready = false;
    while (microtime(true) < $deadline) {
        $line = fgets($pipes[1]);
        if ($line !== false && str_contains($line, 'READY')) {
            $ready = true;
            break;
        }
        if (feof($pipes[1])) {
            break;
        }
    }
    stream_set_blocking($pipes[1], false);

    if (!$ready) {
        $err = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        proc_close($proc);
        echo "SKIP: fake router could not bind port 23: " . trim((string) $err) . "\n";
        return null;
    }

    return ['proc' => $proc, 'out' => $pipes[1], 'err' => $pipes[2]];
}

function stop_router(?array $ctx): void
{
    if ($ctx === null) {
        return;
    }
    fclose($ctx['out']);
    fclose($ctx['err']);
    proc_close($ctx['proc']);
}

$success = [
    'login succeeds on v6 banner' => 'success',
    'login succeeds on v7 banner with IAC burst' => 'v7',
];

foreach ($success as $name => $mode) {
    $router = start_router($mode);
    if ($router === null) {
        $skip++;
        continue;
    }
    try {
        $res = mikrotik_telnet_execute(
            ['nasname' => '127.0.0.1', 'login_protocol' => 'telnet', 'login_username' => 'admin', 'login_password' => 'secret123'],
            '/ppp/secret/add name=u password=p'
        );
        check($name, str_contains($res['output'], 'done') && $res['error'] === '');
        check($name . ' (no negotiation bytes in output)', !str_contains($res['output'], "\x01") && !str_contains($res['output'], "\x1b"));
    } catch (Throwable $e) {
        check($name, false);
        echo "      error: " . $e->getMessage() . "\n";
    }
    stop_router($router);
    usleep(300000);
}

$rejected = [
    'bad password is rejected' => ['success', 'admin', 'wrongpass'],
    'wrong user is rejected' => ['v7', 'nobody', 'whatever'],
];

foreach ($rejected as $name => [$mode, $user, $passwd]) {
    $router = start_router($mode);
    if ($router === null) {
        $skip++;
        continue;
    }
    $thrown = null;
    try {
        mikrotik_telnet_execute(
            ['nasname' => '127.0.0.1', 'login_protocol' => 'telnet', 'login_username' => $user, 'login_password' => $passwd],
            '/ppp/secret/add name=u password=p'
        );
    } catch (Throwable $e) {
        $thrown = $e->getMessage();
    }
    check($name, $thrown !== null && str_contains($thrown, 'bad username or password'));
    stop_router($router);
    usleep(300000);
}

// Missing credentials must be caught before any network activity.
$thrown = null;
try {
    mikrotik_telnet_execute(
        ['nasname' => '127.0.0.1', 'login_protocol' => 'telnet', 'login_username' => '', 'login_password' => ''],
        '/ppp/secret/add name=u password=p'
    );
} catch (Throwable $e) {
    $thrown = $e->getMessage();
}
check('missing credentials are rejected', $thrown !== null && str_contains($thrown, 'not configured'));

echo "\nResult: $pass passed, $fail failed, $skip skipped\n";
exit($fail > 0 ? 1 : 0);
