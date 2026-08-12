<?php

declare(strict_types=1);

/**
 * Test helper: fake MikroTik RouterOS telnet server for the telnet driver tests.
 *
 * Binds 127.0.0.1:23 (the port the driver uses) and speaks a simplified
 * RouterOS telnet login/command sequence. Prints "READY" to stdout once the
 * socket is bound so the test knows when it can connect.
 *
 * Supported modes (argv[1]):
 *   - success : correct credentials, plain v6-style banner
 *   - v7      : correct credentials, RouterOS v7 banner plus IAC negotiation burst
 *   - badpass : always rejects credentials ("bad password", then closes)
 */

$mode = $argv[1] ?? 'success';

$server = @stream_socket_server('tcp://127.0.0.1:23', $errno, $errstr);
if ($server === false) {
    fwrite(STDERR, "cannot bind port 23: $errstr\n");
    exit(2);
}

echo "READY\n";
flush();

$conn = @stream_socket_accept($server, 40);
if ($conn === false) {
    exit(0);
}

$readLine = function () use ($conn): string {
    $line = '';
    while (true) {
        $c = fgetc($conn);
        if ($c === false) {
            return $line;
        }
        $line .= $c;
        if (substr($line, -2) === "\r\n") {
            return rtrim($line, "\r\n");
        }
    }
};

// All modes start like the real RouterOS v7 telnet daemon: it sends an option
// negotiation burst and waits for the client's replies before printing Login.
fwrite($conn, chr(255) . chr(253) . chr(24)); // DO TERMINAL-TYPE
fwrite($conn, chr(255) . chr(253) . chr(32)); // DO SUPPRESS-GO-AHEAD
fwrite($conn, chr(255) . chr(253) . chr(35)); // DO WINDOW-SIZE
fwrite($conn, chr(255) . chr(253) . chr(39)); // DO NEW-ENVIRON
fwrite($conn, chr(255) . chr(251) . chr(1));  // WILL ECHO
fwrite($conn, chr(255) . chr(251) . chr(3));  // WILL SUPPRESS-GO-AHEAD

// read the client's negotiation replies (IAC WONT/DONT <opt> x6)
for ($i = 0; $i < 6; $i++) {
    $reply = fread($conn, 3);
}

if ($mode === 'v7') {
    fwrite($conn, "MikroTik v7.15.2 (stable)\r\nRouterBOARD hEX S\r\n---\r\nMikroTik Login: ");
} else {
    fwrite($conn, "MikroTik v6.48.6 (stable) Login: ");
}

$user = $readLine();
fwrite($conn, "Password: ");
$pass = $readLine();

if ($mode === 'badpass' || $user !== 'admin' || $pass !== 'secret123') {
    fwrite($conn, "\r\nbad password\r\n");
    fclose($conn);
    exit(0);
}

fwrite($conn, "\r\n[admin@MikroTik] > ");

if ($mode === 'v7') {
    // negotiation junk sent right after the prompt (worst case)
    fwrite($conn, chr(255) . chr(250) . chr(24) . chr(1) . chr(255) . chr(240));
}

$cmd = $readLine();
fwrite(STDOUT, "[server] command: $cmd\n");
fwrite($conn, "\r\n  done\r\n\r\n[admin@MikroTik] > ");
$readLine();
fclose($conn);
exit(0);
