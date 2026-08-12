<?php

declare(strict_types=1);

/**
 * MikroTik RouterOS device driver.
 *
 * Executes RouterOS CLI commands on a NAS using the login credentials stored on
 * the NAS record (login_protocol / login_username / login_password). Supported
 * transports: "telnet" (port 23, backed by PhpTelnet), "api" (RouterOS binary
 * API, port 8728), "ssh" (requires php-ssh2 extension). "snmp" is rejected.
 */

require_once __DIR__ . '/vendor/PhpTelnet.php';

function mikrotik_login_protocols(): array
{
    return ['snmp', 'ssh', 'telnet', 'api'];
}

/**
 * Execute a RouterOS CLI command on the NAS and return ['output', 'error'].
 *
 * @param array $nas     NAS row with nasname, login_protocol, login_username, login_password.
 * @param string $command Full CLI command, e.g. "/ppp/secret/add name=u password=p profile=default".
 *
 * @throws RuntimeException When the device cannot be reached, credentials are
 *                          missing, the protocol is unsupported, or the device
 *                          rejected the command.
 */
function mikrotik_execute(array $nas, string $command): array
{
    
    $protocol = strtolower(trim((string) ($nas['login_protocol'] ?? '')));
    return match ($protocol) {
        'telnet' => mikrotik_telnet_execute($nas, $command),
        'api' => mikrotik_api_execute($nas, $command),
        'ssh' => mikrotik_ssh_execute($nas, $command),
        'snmp' => throw new RuntimeException('The SNMP protocol cannot manage /ppp secret entries on RouterOS.'),
        default => throw new RuntimeException('No supported login protocol configured on the NAS.'),
    };
}

/**
 * Build the "/ppp/secret/add" command used for In-Device Secret injection.
 */
function mikrotik_ppp_secret_command(string $username, string $password, string $profile = 'default'): string
{
    return '/ppp/secret/add name=' . $username . ' password=' . $password . ' profile=' . $profile;
}

/**
 * Connect to the NAS and run a command over plain Telnet (backed by PhpTelnet).
 *
 * Uses the vendored PhpTelnet class (helpers/vendor/PhpTelnet.php) which
 * handles full IAC negotiation, ANSI stripping, and non-blocking I/O via
 * stream_select — far more reliable than a hand-rolled fgetc() loop.
 */
function mikrotik_telnet_execute(array $nas, string $command): array
{
    $host     = (string) trim($nas['nasname']);
    $port     = 23;
    $username = (string) ($nas['login_username'] ?? '');
    $password = (string) ($nas['login_password'] ?? '');

    if ($username === '' || $password === '') {
        throw new RuntimeException("NAS login credentials are not configured for {$host}.");
    }

    // RouterOS prompts: root [admin@MikroTik] > or sub-menu [admin@MikroTik] /ppp secret>
    $promptRegex = '/\[[^\]\r\n]+\]\s*[^\r\n>]*>\s*$/';

    $telnet = new PhpTelnet(10);
    try {
        $telnet->connect($host, $port);

        // Wait for the Login prompt.
        $loginBanner = $telnet->readUntil(['Login:', 'login:'], 12);
        if (stripos($loginBanner, 'login:') === false) {
            throw new RuntimeException("No 'Login:' prompt received from {$host}. Device response: " . substr($loginBanner, -200));
        }

        // Send username and wait for Password prompt.
        $telnet->writeln($username);
        $afterUser = $telnet->readUntil(['Password:', 'password:'], 10);
        if (stripos($afterUser, 'password:') === false) {
            // Device may have rejected at username stage.
            if (preg_match('/(bad password|incorrect|invalid|login fail|failed)/i', $afterUser)) {
                throw new RuntimeException("Telnet login to {$host} was rejected (bad username or password).");
            }
            throw new RuntimeException("No 'Password:' prompt received from {$host}.");
        }

        // Send password and wait for the RouterOS prompt.
        $telnet->writeln($password);
        $afterPass = $telnet->readUntil([$promptRegex, 'Login:', 'login:'], 15);

        // Re-prompting Login: means credentials were rejected.
        if (preg_match('/Login:\s*$/mi', $afterPass)) {
            throw new RuntimeException("Telnet login to {$host} was rejected (bad username or password).");
        }
        if (preg_match('/(bad password|incorrect password|incorrect user|invalid user|invalid password|login fail)/i', $afterPass)) {
            throw new RuntimeException("Telnet login to {$host} was rejected (bad username or password).");
        }
        if (!preg_match($promptRegex, $afterPass)) {
            $tail = trim(preg_replace('/[^\x20-\x7E]/', '?', substr($afterPass, -160)));
            throw new RuntimeException("Telnet login to {$host} could not be confirmed — prompt not found. Device response: " . ($tail !== '' ? $tail : '(no output)'));
        }

        // Execute the command and read until the next prompt.
        $telnet->writeln($command);
        $cmdOutput = $telnet->readUntil([$promptRegex], 15);

        // Graceful quit.
        $telnet->writeln('/quit');
        $telnet->readUntil(['Session closed', 'Disconnected', $promptRegex], 5);

    } finally {
        $telnet->close();
    }

    // Strip the echoed command line and trailing prompt from output.
    $lines = explode("\n", str_replace("\r\n", "\n", $cmdOutput));
    // Drop first line (echoed command) and last line (prompt).
    if (count($lines) > 2) {
        array_shift($lines);
        array_pop($lines);
    }
    $output = trim(implode("\n", $lines));

    $error = '';
    if (preg_match('/(failure:|invalid|no such|not found|already exists)/i', $output)) {
        $error = $output;
    }

    return ['output' => $output, 'error' => $error];
}

/**
 * Read bytes from a socket until a plain string or regex appears in the buffer.
 * Strips telnet IAC negotiation sequences (including subnegotiation payloads),
 * ANSI escape sequences and stray control bytes so they never pollute the
 * output buffer. Returns true when the condition is met or the stream reached
 * EOF, false on timeout. When a stream reaches EOF without the condition being
 * met, the optional $eof reference is set to true.
 *
 * @param resource $socket
 */
function mikrotik_pump($socket, string &$buffer, int $maxSeconds, ?string $untilStr, ?string $untilRegex, ?bool &$eof = null): bool
{
    $deadline = microtime(true) + $maxSeconds;
    if ($eof !== null) {
        $eof = false;
    }
    // 0 normal, 1 after IAC, 2 wait option byte, 3 in subnegotiation,
    // 4 IAC inside subnegotiation, 5 after ESC, 6 in ANSI CSI sequence,
    // 7 in ANSI OSC sequence, 8 after ESC inside OSC, 9 after charset intro
    $state = 0;
    $cmd = 0;

    while (microtime(true) < $deadline) {
        $c = fgetc($socket);
        if ($c === false) {
            $meta = stream_get_meta_data($socket);
            if (!empty($meta['timed_out'])) {
                return false;
            }
            if ($eof !== null) {
                $eof = true;
            }
            return true; // EOF
        }

        $b = ord($c);

        if ($state === 0) {
            if ($b === 255) {
                $state = 1;
                continue;
            }
            if ($b === 0) {
                continue;
            }
            if ($b === 27) {
                $state = 5;
                continue;
            }
            if ($b < 32 && $b !== 9 && $b !== 10 && $b !== 13) {
                continue; // drop stray control bytes
            }
            $buffer .= chr($b);
            if ($untilStr !== null && stripos($buffer, $untilStr) !== false) {
                return true;
            }
            if ($untilRegex !== null && preg_match($untilRegex, $buffer)) {
                return true;
            }
            continue;
        }

        if ($state === 1) {
            if ($b === 255) {
                $buffer .= chr(255);
                $state = 0;
            } elseif ($b === 250) {
                $state = 3; // SB: discard everything until IAC SE
            } elseif ($b >= 251 && $b <= 254) {
                $cmd = $b; // WILL/WONT/DO/DONT followed by an option byte
                $state = 2;
            } else {
                $state = 0; // SE, NOP, DM, BRK, IP, AO, AYT, EC, EL, GA, ...
            }
            continue;
        }

        if ($state === 2) {
            // Answer the server's option negotiation so devices that wait for a
            // reply before showing the login banner (e.g. RouterOS v7) continue.
            // DO <opt> -> WONT <opt>, WILL <opt> -> DONT <opt>.
            if ($cmd === 253) {
                @fwrite($socket, chr(255) . chr(252) . chr($b));
            } elseif ($cmd === 251) {
                @fwrite($socket, chr(255) . chr(254) . chr($b));
            }
            $cmd = 0;
            $state = 0;
            continue;
        }

        if ($state === 3) {
            if ($b === 255) {
                $state = 4;
            }
            continue;
        }

        if ($state === 4) {
            $state = ($b === 240) ? 0 : 3;
            continue;
        }

        if ($state === 5) {
            if ($b === 91) { // ESC [ -> CSI
                $state = 6;
            } elseif ($b === 93) { // ESC ] -> OSC
                $state = 7;
            } elseif ($b === 40 || $b === 41 || $b === 35) { // ESC ( ) # charset
                $state = 9;
            } else {
                $state = 0;
            }
            continue;
        }

        if ($state === 6) {
            if ($b >= 0x40 && $b <= 0x7E) {
                $state = 0; // final byte of the CSI sequence
            }
            continue;
        }

        if ($state === 7) {
            if ($b === 7) {
                $state = 0; // BEL terminates OSC
            } elseif ($b === 27) {
                $state = 8;
            }
            continue;
        }

        if ($state === 8) {
            $state = ($b === 92) ? 0 : 7; // ESC \ terminates OSC
            continue;
        }

        if ($state === 9) {
            $state = 0; // consume the single charset byte
        }
    }

    return false;
}

/**
 * Execute a command through the RouterOS API binary protocol (port 8728).
 */
function mikrotik_api_execute(array $nas, string $command): array
{
    $host = (string) $nas['nasname'];
    $port = 8728;
    $username = (string) ($nas['login_username'] ?? '');
    $password = (string) ($nas['login_password'] ?? '');

    if ($username === '' || $password === '') {
        throw new RuntimeException("NAS login credentials are not configured for {$host}.");
    }

    $socket = @stream_socket_client("tcp://{$host}:{$port}", $errno, $errstr, 10);
    if ($socket === false) {
        throw new RuntimeException("Could not connect to {$host}:{$port} ({$errstr}).");
    }
    stream_set_timeout($socket, 10);

    try {
        mikrotik_api_write_sentence($socket, ['/login', '=name=' . $username, '=password=' . $password]);
        $login = mikrotik_api_read_sentence($socket);
        if (mikrotik_api_is_trap($login)) {
            throw new RuntimeException("API login to {$host} was rejected: " . mikrotik_api_trap_message($login));
        }

        $ret = mikrotik_api_ret_token($login);
        if ($ret !== null) {
            $challenge = pack('H*', $ret);
            $response = md5("\x00" . $password . $challenge);
            mikrotik_api_write_sentence($socket, ['/login', '=name=' . $username, '=response=0x' . $response]);
            $login = mikrotik_api_read_sentence($socket);
            if (mikrotik_api_is_trap($login)) {
                throw new RuntimeException("API login to {$host} was rejected: " . mikrotik_api_trap_message($login));
            }
        }

        $words = mikrotik_parse_command($command);
        mikrotik_api_write_sentence($socket, $words);
        $response = mikrotik_api_read_sentence($socket);

        $output = implode("\n", $response);
        $error = '';
        if (mikrotik_api_is_trap($response)) {
            $error = mikrotik_api_trap_message($response);
        }

        return ['output' => $output, 'error' => $error];
    } finally {
        fclose($socket);
    }
}

/**
 * Execute a command over SSH. Requires the ssh2 extension.
 */
function mikrotik_ssh_execute(array $nas, string $command): array
{
    $host = (string) $nas['nasname'];
    $username = (string) ($nas['login_username'] ?? '');
    $password = (string) ($nas['login_password'] ?? '');

    if (!function_exists('ssh2_connect')) {
        throw new RuntimeException('The SSH login protocol requires the php ssh2 extension, which is not installed on this server. Use telnet or api instead.');
    }
    if ($username === '' || $password === '') {
        throw new RuntimeException("NAS login credentials are not configured for {$host}.");
    }

    $connection = ssh2_connect($host, 22);
    if ($connection === false) {
        throw new RuntimeException("Could not connect to {$host} on port 22.");
    }
    if (!ssh2_auth_password($connection, $username, $password)) {
        throw new RuntimeException("SSH login to {$host} was rejected (bad username or password).");
    }

    $stream = ssh2_exec($connection, $command);
    if ($stream === false) {
        throw new RuntimeException("Failed to run the command on {$host}.");
    }
    stream_set_blocking($stream, true);
    $output = stream_get_contents($stream);
    fclose($stream);

    $error = '';
    if (preg_match('/(failure:|invalid|no such|not found|already exists)/i', (string) $output, $m)) {
        $error = trim((string) $output);
    }

    return ['output' => trim((string) $output), 'error' => $error];
}

/**
 * Split a RouterOS CLI command string into API words: the first token is the
 * command path, remaining tokens become "=attr=value" words.
 */
function mikrotik_parse_command(string $command): array
{
    $parts = preg_split('/\s+/', trim($command));
    $path = array_shift($parts);
    $words = [$path];
    foreach ($parts as $part) {
        if ($part === '') {
            continue;
        }
        $words[] = str_starts_with($part, '=') ? $part : '=' . $part;
    }
    return $words;
}

function mikrotik_api_write_word($socket, string $word): void
{
    $len = strlen($word);
    if ($len < 0x80) {
        fwrite($socket, chr($len));
    } elseif ($len < 0x4000) {
        fwrite($socket, chr(($len >> 8) | 0x80) . chr($len & 0xFF));
    } elseif ($len < 0x200000) {
        fwrite($socket, chr(($len >> 16) | 0xC0) . chr(($len >> 8) & 0xFF) . chr($len & 0xFF));
    } else {
        fwrite($socket, chr(0xE0) . chr(($len >> 16) & 0xFF) . chr(($len >> 8) & 0xFF) . chr($len & 0xFF));
    }
    fwrite($socket, $word);
}

function mikrotik_api_write_sentence($socket, array $words): void
{
    foreach ($words as $word) {
        mikrotik_api_write_word($socket, $word);
    }
    fwrite($socket, "\x00");
}

function mikrotik_api_read_word($socket): string
{
    $first = fread($socket, 1);
    if ($first === false || $first === '') {
        throw new RuntimeException('RouterOS API connection was closed unexpectedly.');
    }
    $b = ord($first);
    if ($b === 0) {
        return '';
    }

    $len = 0;
    if ($b < 0x80) {
        $len = $b;
    } elseif ($b < 0xC0) {
        $len = (($b & 0x7F) << 8) | ord(fread($socket, 1));
    } elseif ($b < 0xE0) {
        $len = (($b & 0x3F) << 16) | (ord(fread($socket, 1)) << 8) | ord(fread($socket, 1));
    } else {
        $len = (ord(fread($socket, 1)) << 16) | (ord(fread($socket, 1)) << 8) | ord(fread($socket, 1));
    }

    $word = '';
    while (strlen($word) < $len) {
        $chunk = fread($socket, $len - strlen($word));
        if ($chunk === false || $chunk === '') {
            throw new RuntimeException('RouterOS API connection was closed unexpectedly.');
        }
        $word .= $chunk;
    }
    return $word;
}

function mikrotik_api_read_sentence($socket): array
{
    $words = [];
    while (true) {
        $word = mikrotik_api_read_word($socket);
        if ($word === '') {
            return $words;
        }
        $words[] = $word;
    }
}

function mikrotik_api_is_trap(array $sentence): bool
{
    foreach ($sentence as $word) {
        if (str_starts_with($word, '!trap')) {
            return true;
        }
    }
    return false;
}

function mikrotik_api_trap_message(array $sentence): string
{
    foreach ($sentence as $word) {
        if (str_starts_with($word, '=message=')) {
            return substr($word, 9);
        }
    }
    return implode("\n", $sentence);
}

function mikrotik_api_ret_token(array $sentence): ?string
{
    foreach ($sentence as $word) {
        if (str_starts_with($word, '=ret=')) {
            return substr($word, 5);
        }
    }
    return null;
}
