<?php

declare(strict_types=1);

/**
 * PhpTelnet — a self-contained, no-Composer PHP Telnet client.
 *
 * Handles full IAC negotiation, ANSI/VT100 stripping, configurable prompts,
 * and send/receive with per-operation timeouts.  Designed for MikroTik RouterOS
 * but usable with any standard Telnet server.
 *
 * Vendored manually — no Composer required.
 * Original inspiration: https://github.com/graze/telnet-client
 * License: MIT
 */

class PhpTelnet
{
    // Telnet control bytes
    private const IAC  = "\xFF";
    private const WILL = "\xFB";
    private const WONT = "\xFC";
    private const DO   = "\xFD";
    private const DONT = "\xFE";
    private const SB   = "\xFA"; // sub-negotiate start
    private const SE   = "\xF0"; // sub-negotiate end

    /** @var resource|null */
    private $socket = null;

    private int $timeout;

    /**
     * @param int $timeout Per-read timeout in seconds.
     */
    public function __construct(int $timeout = 10)
    {
        $this->timeout = $timeout;
    }

    // -----------------------------------------------------------------------
    // Public API
    // -----------------------------------------------------------------------

    /**
     * Open a TCP connection to host:port.
     *
     * @throws RuntimeException
     */
    public function connect(string $host, int $port = 23): void
    {
        $errno = 0;
        $errstr = '';
        $socket = @stream_socket_client(
            "tcp://{$host}:{$port}",
            $errno,
            $errstr,
            $this->timeout
        );
        if ($socket === false) {
            throw new RuntimeException("PhpTelnet: cannot connect to {$host}:{$port} — {$errstr} ({$errno})");
        }
        stream_set_blocking($socket, false);
        $this->socket = $socket;
    }

    /**
     * Close the connection (safe to call multiple times).
     */
    public function close(): void
    {
        if ($this->socket !== null) {
            @fclose($this->socket);
            $this->socket = null;
        }
    }

    /**
     * Send a line (appends CRLF automatically).
     *
     * @throws RuntimeException
     */
    public function writeln(string $line): void
    {
        $this->assertConnected();
        $written = @fwrite($this->socket, $line . "\r\n");
        if ($written === false) {
            throw new RuntimeException('PhpTelnet: write failed.');
        }
        @fflush($this->socket);
    }

    /**
     * Read until one of the given string/regex prompts appears in the buffer,
     * or until $waitSeconds elapses.
     *
     * Each element of $prompts is tried first as a plain-string case-insensitive
     * substring match, and then as a PCRE regex (prefix with "/" to force regex).
     *
     * Returns the accumulated clean text (IAC and ANSI stripped).
     *
     * @param string[] $prompts
     * @throws RuntimeException on timeout when $throwOnTimeout is true.
     */
    public function readUntil(array $prompts, int $waitSeconds = -1, bool $throwOnTimeout = false): string
    {
        $this->assertConnected();
        $deadline = microtime(true) + ($waitSeconds < 0 ? $this->timeout : $waitSeconds);
        $raw    = '';
        $clean  = '';
        $state  = 0;
        $subCmd = 0;

        while (microtime(true) < $deadline) {
            // Use stream_select so we never block beyond the deadline.
            $read  = [$this->socket];
            $write = [];
            $exc   = [];
            $tvSec  = 0;
            $tvUsec = 50000; // 50 ms poll
            $n = @stream_select($read, $write, $exc, $tvSec, $tvUsec);
            if ($n === false || $n === 0) {
                continue;
            }

            $chunk = @fread($this->socket, 4096);
            if ($chunk === false || $chunk === '') {
                if (feof($this->socket)) {
                    break;
                }
                continue;
            }

            // Process byte-by-byte: strip IAC, ANSI, respond to negotiations.
            for ($i = 0, $len = strlen($chunk); $i < $len; $i++) {
                $b = ord($chunk[$i]);

                if ($state === 0) {
                    if ($b === 0xFF) { // IAC
                        $state = 1;
                    } elseif ($b === 0x1B) { // ESC
                        $state = 5;
                    } elseif ($b === 0x00 || ($b < 0x20 && $b !== 0x09 && $b !== 0x0A && $b !== 0x0D)) {
                        // drop stray control bytes (NUL, non-printable except HT/LF/CR)
                    } else {
                        $clean .= $chunk[$i];
                        foreach ($prompts as $p) {
                            if ($this->matches($clean, $p)) {
                                return $clean;
                            }
                        }
                    }
                } elseif ($state === 1) { // after IAC
                    if ($b === 0xFF) {
                        $clean .= "\xFF"; $state = 0;
                    } elseif ($b === 0xFA) { // SB
                        $state = 3;
                    } elseif ($b >= 0xFB && $b <= 0xFE) { // WILL/WONT/DO/DONT
                        $subCmd = $b; $state = 2;
                    } else {
                        $state = 0;
                    }
                } elseif ($state === 2) { // option byte after WILL/WONT/DO/DONT
                    // Answer: DO→WONT, WILL→DONT
                    if ($subCmd === 0xFD) {
                        @fwrite($this->socket, self::IAC . self::WONT . chr($b));
                    } elseif ($subCmd === 0xFB) {
                        @fwrite($this->socket, self::IAC . self::DONT . chr($b));
                    }
                    $subCmd = 0; $state = 0;
                } elseif ($state === 3) { // inside SB
                    if ($b === 0xFF) { $state = 4; }
                } elseif ($state === 4) { // IAC inside SB
                    $state = ($b === 0xF0) ? 0 : 3; // SE ends SB
                } elseif ($state === 5) { // after ESC
                    $state = ($b === 0x5B) ? 6   // CSI [
                           : ($b === 0x5D ? 7    // OSC ]
                           : ($b === 0x28 || $b === 0x29 || $b === 0x23 ? 9 // charset
                           : 0));
                } elseif ($state === 6) { // CSI — consume until final byte 0x40-0x7E
                    if ($b >= 0x40 && $b <= 0x7E) { $state = 0; }
                } elseif ($state === 7) { // OSC — consume until BEL or ESC
                    if ($b === 0x07) { $state = 0; }
                    elseif ($b === 0x1B) { $state = 8; }
                } elseif ($state === 8) { // ESC inside OSC
                    $state = ($b === 0x5C) ? 0 : 7;
                } elseif ($state === 9) { // charset byte
                    $state = 0;
                }
            }
        }

        if ($throwOnTimeout) {
            throw new RuntimeException('PhpTelnet: timed out waiting for prompt. Last output: ' . substr($clean, -200));
        }
        return $clean;
    }

    // -----------------------------------------------------------------------
    // Internals
    // -----------------------------------------------------------------------

    /** @throws RuntimeException */
    private function assertConnected(): void
    {
        if ($this->socket === null) {
            throw new RuntimeException('PhpTelnet: not connected.');
        }
    }

    /**
     * Test whether $buffer contains (or matches) $pattern.
     * If $pattern starts with "/" it is treated as a PCRE regex, otherwise
     * case-insensitive substring.
     */
    private function matches(string $buffer, string $pattern): bool
    {
        if (str_starts_with($pattern, '/')) {
            return (bool) @preg_match($pattern, $buffer);
        }
        return stripos($buffer, $pattern) !== false;
    }
}
