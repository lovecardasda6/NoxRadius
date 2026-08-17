<?php

declare(strict_types=1);

require_once __DIR__ . '/db_helper.php';

function olt_states(): array
{
    return ['online', 'offline_po', 'offline_los', 'wait_auth', 'offline_unknown'];
}

function olt_state_label(string $state): string
{
    return match ($state) {
        'online' => 'Online',
        'offline_po' => 'Offline · Power',
        'offline_los' => 'Offline · LOS',
        'wait_auth' => 'Waiting Auth',
        default => 'Offline',
    };
}

function olt_state_color(string $state): string
{
    return match ($state) {
        'online' => '#16a34a',
        'offline_po' => '#6b7280',
        'offline_los' => '#dc2626',
        'wait_auth' => '#d97706',
        default => '#f97316',
    };
}

function olt_state_short(string $state): string
{
    return match ($state) {
        'online' => 'online',
        'offline_po' => 'offline/po',
        'offline_los' => 'offline/los',
        'wait_auth' => 'wait/auth',
        default => 'offline',
    };
}

/**
 * Render an OLT deregist reason as a colored badge: LOS-type reasons (e.g.
 * "Onu Los") as a red badge, power-type reasons ("Power Off" / Dying Gasp) as a
 * gray badge, anything else as plain muted text. Empty reasons render an em-dash.
 */
function olt_deregist_badge(?string $reason): string
{
    $reason = trim((string) $reason);
    if ($reason === '') {
        return '<span class="text-muted-c">&mdash;</span>';
    }
    $esc = htmlspecialchars($reason);
    $low = strtolower($reason);
    if (str_contains($low, 'los')) {
        return '<span class="badge text-bg-danger">' . $esc . '</span>';
    }
    if (str_contains($low, 'power') || str_contains($low, 'dying')) {
        return '<span class="badge text-bg-secondary">' . $esc . '</span>';
    }
    return '<span class="text-muted-c">' . $esc . '</span>';
}

/**
 * Map a vendor raw ONU state (VSOL GPON terminology) to our canonical link state.
 * - Working  -> online
 * - Dying Gasp -> offline_po (power lost at the ONT)
 * - LOS -> offline_los (no light / fiber cut)
 * - Waiting Auth -> wait_auth (ONU detected but not yet authorized)
 * - anything else offline (Offline, Auth Fail, Config Fail, Deactivated) -> offline_unknown
 */
function olt_parse_vsol_state(string $raw): string
{
    $raw = strtolower(trim($raw));
    return match (true) {
        str_contains($raw, 'working'), str_contains($raw, 'online') => 'online',
        str_contains($raw, 'dying'), str_contains($raw, 'power') => 'offline_po',
        str_contains($raw, 'los'), str_contains($raw, 'signal'), str_contains($raw, 'fibre') => 'offline_los',
        str_contains($raw, 'wait'), str_contains($raw, 'authz') => 'wait_auth',
        default => 'offline_unknown',
    };
}

/**
 * Insert or update the latest per-ONU link status row. Only bumps last_change when the state changes.
 *
 * ONU identity is the ONT serial — it is fixed on the device — while the PON
 * port / ONU index can change dynamically on VSOL when an ONU is deleted from
 * the OLT and re-added. To keep the table consistent (one row per serial, at
 * its CURRENT index) the upsert relocates a serial that reappears at a new
 * slot: the stale row at the old index is removed, and any row now occupying
 * the target slot (a displaced ONU) is replaced by the polled one.
 */
function olt_upsert_link_status(array $row, ?string $source = 'poller'): void
{
    $oltId = (int) $row['olt_id'];
    $ponPort = (int) ($row['pon_port'] ?? 1);
    $onuIndex = (int) $row['onu_index'];
    $state = $row['state'] ?? 'offline_unknown';
    if (!in_array($state, olt_states(), true)) {
        $state = 'offline_unknown';
    }
    $serial = ($row['ont_serial'] ?? '') === '' ? null : strtoupper(trim((string) $row['ont_serial']));
    $macAddr = ($row['mac_address'] ?? '') === '' ? null : strtoupper(trim((string) $row['mac_address']));
    $raw = ($row['raw_state'] ?? '') === '' ? null : trim((string) $row['raw_state']);
    $regist = ($row['last_regist_at'] ?? '') === '' ? null : trim((string) $row['last_regist_at']);
    $deregist = ($row['last_deregist_at'] ?? '') === '' ? null : trim((string) $row['last_deregist_at']);
    $reason = ($row['last_deregist_reason'] ?? '') === '' ? null : trim((string) $row['last_deregist_reason']);
    $alive = ($row['alive_time'] ?? '') === '' ? null : trim((string) $row['alive_time']);
    $onuRx = ($row['onu_rx'] ?? '') === '' ? null : trim((string) $row['onu_rx']);
    $oltRx = ($row['olt_rx'] ?? '') === '' ? null : trim((string) $row['olt_rx']);
    $now = date('Y-m-d H:i:s');

    $existing = db_fetch_one(
        'SELECT id, state, ont_serial FROM onu_link_status WHERE olt_id = :olt AND pon_port = :pon AND onu_index = :onu',
        ['olt' => $oltId, 'pon' => $ponPort, 'onu' => $onuIndex]
    );

    if ($serial !== null) {
        // The serial is matched case-insensitively (utf8mb4_unicode_ci), so one
        // ONT serial can legitimately match several rows — case-variant copies
        // left behind by older poller runs. Only the row at the CURRENT slot may
        // survive; every other row carrying this serial is stale and is removed,
        // otherwise a subscriber keeps resolving to an old slot with a stale state.
        $serialRows = db_fetch_all(
            'SELECT id, pon_port, onu_index FROM onu_link_status WHERE olt_id = :olt AND ont_serial = :serial',
            ['olt' => $oltId, 'serial' => $serial]
        );
        foreach ($serialRows as $sr) {
            if ((int) $sr['pon_port'] !== $ponPort || (int) $sr['onu_index'] !== $onuIndex) {
                db_delete('onu_link_status', 'id = :id', ['id' => (int) $sr['id']]);
            }
        }

        // If the row now occupying the polled slot belongs to a different ONT
        // serial (a displaced ONU), drop it so the polled ONU takes the slot.
        if ($existing !== null) {
            $existingSerial = ($existing['ont_serial'] ?? '') === '' ? null : strtoupper(trim((string) $existing['ont_serial']));
            if ($existingSerial !== null && $existingSerial !== $serial) {
                db_delete('onu_link_status', 'id = :id', ['id' => (int) $existing['id']]);
                $existing = null;
            }
        }
    }

    if ($existing === null) {
        db_insert('onu_link_status', [
            'olt_id' => $oltId,
            'pon_port' => $ponPort,
            'onu_index' => $onuIndex,
            'ont_serial' => $serial,
            'mac_address' => $macAddr,
            'state' => $state,
            'raw_state' => $raw,
            'last_regist_at' => $regist,
            'last_deregist_at' => $deregist,
            'last_deregist_reason' => $reason,
            'alive_time' => $alive,
            'onu_rx' => $onuRx,
            'olt_rx' => $oltRx,
            'last_seen' => $now,
            'last_change' => $now,
            'source' => $source,
        ]);
        return;
    }

    $data = [
        'ont_serial' => $serial,
        'mac_address' => $macAddr,
        'state' => $state,
        'raw_state' => $raw,
        'last_regist_at' => $regist,
        'last_deregist_at' => $deregist,
        'last_deregist_reason' => $reason,
        'alive_time' => $alive,
        'onu_rx' => $onuRx,
        'olt_rx' => $oltRx,
        'last_seen' => $now,
        'source' => $source,
    ];
    if ((string) $existing['state'] !== $state) {
        $data['last_change'] = $now;
    }
    db_update('onu_link_status', $data, 'id = :id', ['id' => (int) $existing['id']]);
}

/**
 * Resolve the latest stored link-status row for an ONU by its ONT serial
 * (case-insensitive, the serial is fixed on the device while the PON port /
 * ONU index can change dynamically). Returns null when the serial is unknown.
 */
function olt_link_status_by_serial(int $oltId, string $serial): ?array
{
    $serial = trim($serial);
    if ($serial === '') {
        return null;
    }
    return db_fetch_one(
        'SELECT * FROM onu_link_status WHERE olt_id = :olt AND ont_serial = :serial ORDER BY id DESC LIMIT 1',
        ['olt' => $oltId, 'serial' => strtoupper($serial)]
    );
}

/**
 * Resolve an ONU's CURRENT slot by polling the OLT and matching the ONT serial
 * against the live ONU list. The PON port / ONU index reported back is the one
 * the ONU has right now, so the caller can then fetch optical status at that
 * exact index. Returns null when the serial is not present on the OLT (the ONU
 * may be offline or was deleted from the device).
 */
function olt_resolve_live_onu_by_serial(array $olt, string $serial, ?object $driver = null): ?array
{
    $serial = trim($serial);
    if ($serial === '') {
        return null;
    }
    try {
        $rows = $driver !== null ? $driver->poll() : olt_driver($olt)->poll();
    } catch (\Throwable $e) {
        return null;
    }
    foreach ($rows as $row) {
        $rowSerial = trim((string) ($row['ont_serial'] ?? ''));
        if ($rowSerial !== '' && strcasecmp($rowSerial, $serial) === 0) {
            return $row;
        }
    }
    return null;
}

/**
 * Build the poller driver for an OLT device based on its device type and
 * management protocol. Only VSOL is supported for now; other vendor types
 * report an explicit error.
 */
function olt_driver(array $olt): object
{
    $type = strtoupper((string) ($olt['device_type'] ?? 'VSOL'));
    $protocol = strtolower((string) ($olt['management_protocol'] ?? 'telnet'));
    if ($type === 'VSOL') {
        if ($protocol === 'telnet') {
            return new VsolV1600GSTelnetDriver($olt);
        }
        return new VsolV1600GSFDriver($olt);
    }
    throw new \RuntimeException('Poller driver not implemented for device type "' . $type . '". Only VSOL is supported at this time.');
}

/**
 * Poll an OLT device and persist per-ONU link states.
 * Returns a summary array. When $simulate is true, reads the bundled sample dataset instead
 * of contacting the device, so the pipeline can be exercised without a live OLT.
 */
function olt_refresh_device(array $olt, bool $simulate = false): array
{
    $oltId = (int) $olt['id'];
    $summary = ['olt_id' => $oltId, 'rows' => 0, 'error' => null];

    try {
        $rows = $simulate ? olt_sample_onus($olt) : olt_driver($olt)->poll();
        foreach ($rows as $row) {
            $row['olt_id'] = $oltId;
            olt_upsert_link_status($row, $simulate ? 'simulate' : 'poller');
        }
        $summary['rows'] = count($rows);
        db_update('olt_devices', ['last_polled_at' => date('Y-m-d H:i:s'), 'last_poll_error' => null], 'id = :id', ['id' => $oltId]);
    } catch (\Throwable $e) {
        $summary['error'] = mb_substr($e->getMessage(), 0, 500);
        db_update('olt_devices', ['last_poll_error' => $summary['error']], 'id = :id', ['id' => $oltId]);
    }

    return $summary;
}

/**
 * Deterministic sample ONU states used by --simulate mode (VSOL V1600GS-F, single PON port).
 */
function olt_sample_onus(array $olt): array
{
    $rows = [];
    $states = [
        1 => ['Dying Gasp', 'VSOLTEST0001'],
        2 => ['Working', 'VSOLTEST0002'],
        3 => ['LOS', 'VSOLTEST0003'],
        4 => ['Working', 'VSOLTEST0004'],
        5 => ['Offline', 'VSOLTEST0005'],
        6 => ['Waiting Auth', 'VSOLTEST0006'],
    ];
    foreach ($states as $index => [$raw, $serial]) {
        $rows[] = [
            'pon_port' => 1,
            'onu_index' => $index,
            'ont_serial' => $serial,
            'mac_address' => null,
            'raw_state' => $raw,
            'state' => olt_parse_vsol_state($raw),
        ];
    }
    return $rows;
}

class VsolV1600GSFDriver
{
    /** @var array */
    private array $olt;

    public function __construct(array $olt)
    {
        $this->olt = $olt;
    }

    /**
     * Fetch per-ONU rows from a VSOL V1600GS-F.
     *
     * VSOL GPON MIB enterprise base: 1.3.6.1.4.1.37950.1.1.6
     * The per-ONU state table rows expose the ONU phase state (Working / LOS /
     * Dying Gasp / Offline / Auth Fail / Config Fail / Deactivated) and the ONT
     * serial. The exact table OIDs differ across VSOL firmware generations, so the
     * base OID is walked and rows parsed from the instance suffix.
     *
     * Requires the PHP snmp extension (or a functional snmpwalk binary on PATH).
     * Falls back to an offline_unknown entry if the device cannot be queried.
     */
    public function poll(): array
    {
        $ip = trim((string) ($this->olt['management_ip'] ?? ''));
        if ($ip === '') {
            throw new \RuntimeException('OLT has no management IP configured.');
        }
        if (!function_exists('snmp2_real_walk')) {
            throw new \RuntimeException('PHP snmp extension is not available. Install it or run the poller with --simulate.');
        }

        $community = trim((string) ($this->olt['snmp_community'] ?? 'public'));
        $rows = [];
        foreach ($this->olt_walk_table("1.3.6.1.4.1.37950.1.1.6.1.1") as $suffix => $value) {
            $parts = explode('.', $suffix);
            if (count($parts) < 2) {
                continue;
            }
            $onuIndex = (int) end($parts);
            if ($onuIndex < 1) {
                continue;
            }
            $rows[] = [
                'pon_port' => 1,
                'onu_index' => $onuIndex,
                'ont_serial' => $this->olt_walk_scalar("1.3.6.1.4.1.37950.1.1.6.1.2." . $onuIndex),
                'raw_state' => $value,
                'state' => olt_parse_vsol_state((string) $value),
            ];
        }

        if (count($rows) === 0) {
            throw new \RuntimeException("SNMP walk returned no ONU rows for {$ip}. Verify the MIB base OID for this firmware.");
        }
        return $rows;
    }

    private function olt_walk_table(string $oid): array
    {
        snmp_set_oid_numeric_print(true);
        $res = snmp2_real_walk($this->olt['management_ip'], $this->olt['snmp_community'], $oid);
        $out = [];
        foreach ((array) $res as $full => $v) {
            $full = (string) $full;
            $pos = strrpos($full, '.' . $oid);
            $suffix = $pos === false ? '' : substr($full, $pos + strlen($oid) + 1);
            $out[$suffix] = trim((string) $v, "\"\n ");
        }
        return $out;
    }

    private function olt_walk_scalar(string $oid): string
    {
        $res = @snmp2_get($this->olt['management_ip'], $this->olt['snmp_community'], $oid);
        return is_string($res) ? trim($res, "\"\n ") : '';
    }
}

/**
 * VSOL V1600GS-F telnet driver.
 *
 * Connects over plain telnet (no SSH/SNMP needed) and pulls the ONU table per
 * PON port with the exact CLI sequence used on the device:
 *     enable → config terminal → interface gpon <board>/<port> → show onu state
 *
 * GPON boards always start at 0 (see the OLT's number_of_boards count), so the
 * poller loops board 0..number_of_boards-1 and port 1..pon_port_count, issuing
 * `interface gpon <board>/<port>` for each combination. A single ONU's live
 * detail can also be fetched with fetchOnuInfo(), which runs
 * `show onu time-stamp <N>` and `show onu optical-info <N>` inside the same
 * interface context.
 *
 * The device's "show onu state" output is emitted with ANSI cursor-forward
 * control codes (ESC[nC) acting as column separators; rows carry the ONU index
 * (pon:onu), the phase state and the ONT serial. It is merged with
 * "show onu time" which reports the last registration / deregistration
 * timestamps and the last deregister reason (e.g. Dying Gasp / Onu Los), and
 * with "show onu rx-power" which reports ONU_Rx / OLT_Rx optical levels (dBm).
 * Ports that do not exist on the device return "% Unknown command" and are
 * skipped gracefully.
 */
class VsolV1600GSTelnetDriver
{
    private const CMD_TIMEOUT = 15;

    /** @var array */
    private array $olt;

    /** @var resource|null */
    private $socket = null;

    public function __construct(array $olt)
    {
        $this->olt = $olt;
    }

    public function poll(): array
    {
        $ip = trim((string) ($this->olt['management_ip'] ?? ''));
        if ($ip === '') {
            throw new \RuntimeException('OLT has no management IP configured.');
        }
        $port = max(1, (int) ($this->olt['management_port'] ?? 23));
        $username = trim((string) ($this->olt['ssh_username'] ?? ''));
        $password = (string) ($this->olt['ssh_password'] ?? '');
        if ($username === '' || $password === '') {
            throw new \RuntimeException('OLT telnet credentials are not configured.');
        }

        try {
            $this->connect($ip, $port);
            $this->login($username, $password);
            $this->enterEnable($password);
            $this->sendCommand('config terminal', ['/gpon-olt\(config\)#\s*$/']);

            $boardCount = $this->numberOfBoards();
            $ponCount = max(1, (int) ($this->olt['pon_port_count'] ?? 1));
            $rows = [];
            for ($board = 0; $board < $boardCount; $board++) {
                for ($pon = 1; $pon <= $ponCount; $pon++) {
                    foreach ($this->pollPort($board, $pon) as $row) {
                        $rows[] = $row;
                    }
                }
            }
            return $rows;
        } finally {
            $this->close();
        }
    }

    private function connect(string $ip, int $port): void
    {
        $errno = 0;
        $errstr = '';
        $socket = @stream_socket_client("tcp://{$ip}:{$port}", $errno, $errstr, 10);
        if ($socket === false) {
            throw new \RuntimeException("Telnet connection to {$ip}:{$port} failed: {$errstr} ({$errno}).");
        }
        stream_set_timeout($socket, 3);
        $this->socket = $socket;
    }

    /**
     * Fetch live detail for a single ONU by running `show onu time-stamp <N>`
     * and `show onu optical-info <N>` inside `interface gpon <board>/<pon>`.
     * Returns the parsed fields plus the raw device output for both commands.
     */
    public function fetchOnuInfo(int $ponPort, int $onuIndex): array
    {
        $ip = trim((string) ($this->olt['management_ip'] ?? ''));
        if ($ip === '') {
            throw new \RuntimeException('OLT has no management IP configured.');
        }
        $port = max(1, (int) ($this->olt['management_port'] ?? 23));
        $username = trim((string) ($this->olt['ssh_username'] ?? ''));
        $password = (string) ($this->olt['ssh_password'] ?? '');
        if ($username === '' || $password === '') {
            throw new \RuntimeException('OLT telnet credentials are not configured.');
        }

        try {
            $this->connect($ip, $port);
            $this->login($username, $password);
            $this->enterEnable($password);
            $this->sendCommand('config terminal', ['/gpon-olt\(config\)#\s*$/']);
            if (!$this->enterInterfaceGpon(0, $ponPort)) {
                throw new \RuntimeException("PON port {$ponPort} does not exist on this OLT.");
            }
            $timeStampOut = $this->sendCommand("show onu time-stamp {$onuIndex}", ['/gpon-olt\(config-pon-\d+\/\d+\)#\s*$/']);
            $opticalOut = $this->sendCommand("show onu optical-info {$onuIndex}", ['/gpon-olt\(config-pon-\d+\/\d+\)#\s*$/']);
            return [
                'time_stamp' => $this->parseDetail($timeStampOut),
                'optical_info' => $this->parseDetail($opticalOut),
                'time_stamp_raw' => $timeStampOut,
                'optical_info_raw' => $opticalOut,
            ];
        } finally {
            $this->close();
        }
    }

    private function enterInterfaceGpon(int $board, int $pon): bool
    {
        $out = $this->sendCommand("interface gpon {$board}/{$pon}", [
            '/gpon-olt\(config-pon-\d+\/\d+\)#\s*$/',
            '/gpon-olt\(config\)#\s*$/',
        ]);
        return !preg_match('/Unknown command|Invalid|error/i', $out);
    }

    /**
     * Number of GPON boards on the OLT. Boards always start at 0, so the poller
     * iterates board 0..number_of_boards-1. Defaults to 1 (single-board OLTs).
     */
    private function numberOfBoards(): int
    {
        $boards = (int) ($this->olt['number_of_boards'] ?? 1);
        return $boards < 1 ? 1 : $boards;
    }

    private function login(string $username, string $password): void
    {
        $out = $this->readUntil(['/Login\s*:/', '/[Uu]sername\s*:/']);
        fwrite($this->socket, $username . "\r\n");
        $out = $this->readUntil(['/Password\s*:/', '/[Ii]ncorrect/', '/[Ff]ailed/']);
        if (preg_match('/[Ii]ncorrect|[Ff]ailed/', $out)) {
            throw new \RuntimeException('Telnet login rejected: bad username or password.');
        }
        fwrite($this->socket, $password . "\r\n");
        $out = $this->readUntil(['/gpon-olt[>#]\s*$/', '/[Ii]ncorrect/', '/Bad UserName/', '/Too many failures/']);
        if (!preg_match('/gpon-olt[>#]\s*$/', $out)) {
            throw new \RuntimeException('Telnet login rejected: bad username or password.');
        }
    }

    private function enterEnable(string $password): void
    {
        fwrite($this->socket, "enable\r\n");
        $out = $this->readUntil(['/Password\s*:/', '/gpon-olt#\s*$/']);
        if (preg_match('/Password\s*:/', $out)) {
            fwrite($this->socket, $password . "\r\n");
            $out = $this->readUntil(['/gpon-olt#\s*$/', '/Bad UserName/', '/Too many failures/', '/[Ff]ailed/']);
        }
        if (!preg_match('/gpon-olt#\s*$/', $out)) {
            throw new \RuntimeException('OLT enable password rejected.');
        }
    }

    private function pollPort(int $board, int $pon): array
    {
        if (!$this->enterInterfaceGpon($board, $pon)) {
            return []; // PON port does not exist on this device — skip it
        }
        $stateOut = $this->sendCommand('show onu state', ['/gpon-olt\(config-pon-\d+\/\d+\)#\s*$/']);
        if (preg_match('/Unknown command/i', $stateOut)) {
            return [];
        }
        $rows = $this->parseOnuState($stateOut, $pon);

        $timeOut = $this->sendCommand('show onu time', ['/gpon-olt\(config-pon-\d+\/\d+\)#\s*$/']);
        if (!preg_match('/Unknown command/i', $timeOut)) {
            $timeRows = $this->parseOnuTime($timeOut);
            foreach ($rows as $i => $row) {
                $key = (int) $row['onu_index'];
                if (isset($timeRows[$key])) {
                    $rows[$i]['last_regist_at'] = $timeRows[$key]['last_regist_at'];
                    $rows[$i]['last_deregist_at'] = $timeRows[$key]['last_deregist_at'];
                    $rows[$i]['last_deregist_reason'] = $timeRows[$key]['last_deregist_reason'];
                    $rows[$i]['alive_time'] = $timeRows[$key]['alive_time'];
                }
            }
        }

        $rxOut = $this->sendCommand('show onu rx-power', ['/gpon-olt\(config-pon-\d+\/\d+\)#\s*$/']);
        if (!preg_match('/Unknown command/i', $rxOut)) {
            $rxRows = $this->parseOnuRxPower($rxOut);
            foreach ($rows as $i => $row) {
                $key = (int) $row['onu_index'];
                if (isset($rxRows[$key])) {
                    $rows[$i]['onu_rx'] = $rxRows[$key]['onu_rx'];
                    $rows[$i]['olt_rx'] = $rxRows[$key]['olt_rx'];
                }
            }
        }
        return $rows;
    }

    private function sendCommand(string $cmd, array $patterns): string
    {
        fwrite($this->socket, $cmd . "\r\n");
        return $this->readUntil($patterns);
    }

    private function readUntil(array $patterns, int $timeoutSec = self::CMD_TIMEOUT): string
    {
        $buffer = '';
        $deadline = microtime(true) + $timeoutSec;
        while (microtime(true) < $deadline) {
            $chunk = fread($this->socket, 8192);
            if ($chunk !== false && $chunk !== '') {
                $buffer .= $chunk;
            }
            $clean = $this->stripTelnet($buffer);
            foreach ($patterns as $p) {
                if (preg_match($p, $clean)) {
                    return $clean;
                }
            }
            if ($chunk === false || $chunk === '') {
                usleep(200000);
            }
        }
        throw new \RuntimeException('Telnet read timed out waiting for the OLT prompt.');
    }

    /**
     * Parse `show onu state` output issued inside `interface gpon 0/<port>`.
     * Rows carry the phase state (working / offline) and the ONT serial, keyed
     * by the ONU index (pon:onu).
     */
    private function parseOnuState(string $output, int $ponPort): array
    {
        $rows = [];
        $clean = $this->stripTelnet($output);
        // The device emits `\r ESC[nC` between columns, so turn that into a
        // real field separator before splitting the rows.
        $normalized = (string) preg_replace('/\r\x1b\[\d+C/', "\t", $clean);
        $lines = preg_split('/\r\n|\r|\n/', $normalized);
        foreach ($lines as $line) {
            if (!preg_match('/^(\d+):(\d+)/', $line, $m)) {
                continue;
            }
            $onuIndex = (int) $m[2];
            $fields = array_values(array_filter(array_map(
                fn ($f) => trim($this->stripAnsi($f)),
                explode("\t", $line)
            ), fn ($f) => $f !== ''));
            $phase = trim((string) ($fields[3] ?? ''));
            $serial = trim((string) ($fields[4] ?? ''));
            $rows[] = [
                'pon_port' => $ponPort,
                'onu_index' => $onuIndex,
                'ont_serial' => $serial !== '' ? $serial : null,
                'raw_state' => $phase !== '' ? $phase : null,
                'state' => olt_parse_vsol_state($phase),
                'last_regist_at' => null,
                'last_deregist_at' => null,
                'last_deregist_reason' => null,
                'alive_time' => null,
                'onu_rx' => null,
                'olt_rx' => null,
            ];
        }
        return $rows;
    }

    /**
     * Parse `show onu rx-power` output issued inside `interface gpon 0/<port>`.
     * Reports ONU_Rx (receive power at the ONU) and OLT_Rx (receive power at
     * the OLT), in dBm. Returns rows keyed by ONU index.
     */
    private function parseOnuRxPower(string $output): array
    {
        $rows = [];
        $clean = $this->stripTelnet($output);
        $normalized = (string) preg_replace('/\r\x1b\[\d+C/', "\t", $clean);
        $lines = preg_split('/\r\n|\r|\n/', $normalized);
        foreach ($lines as $line) {
            if (!preg_match('/^(\d+)/', $line, $m)) {
                continue;
            }
            $onuIndex = (int) $m[1];
            $fields = array_values(array_filter(array_map(
                fn ($f) => trim($this->stripAnsi($f)),
                explode("\t", $line)
            ), fn ($f) => $f !== ''));
            $rows[$onuIndex] = [
                'onu_rx' => $this->normalizeRxPower($fields[1] ?? ''),
                'olt_rx' => $this->normalizeRxPower($fields[2] ?? ''),
            ];
        }
        return $rows;
    }

    private function normalizeRxPower(string $v): ?string
    {
        $v = trim($v);
        return ($v === '' || $v === 'N/A') ? null : $v;
    }

    /**
     * Parse `show onu time` output issued inside `interface gpon 0/<port>`.
     * Reports the last registration / deregistration timestamps, the last
     * deregister reason (e.g. Dying Gasp / Onu Los) and the alive time.
     * Returns rows keyed by ONU index.
     */
    private function parseOnuTime(string $output): array
    {
        $rows = [];
        $clean = $this->stripTelnet($output);
        $normalized = (string) preg_replace('/\r\x1b\[\d+C/', "\t", $clean);
        $lines = preg_split('/\r\n|\r|\n/', $normalized);
        foreach ($lines as $line) {
            if (!preg_match('/^(\d+)\/(\d+)/', $line, $m)) {
                continue;
            }
            $onuIndex = (int) $m[2];
            $fields = array_values(array_filter(array_map(
                fn ($f) => trim($this->stripAnsi($f)),
                explode("\t", $line)
            ), fn ($f) => $f !== ''));
            $rows[$onuIndex] = [
                'last_regist_at' => $this->normalizeOnuTime($fields[1] ?? ''),
                'last_deregist_at' => $this->normalizeOnuTime($fields[2] ?? ''),
                'last_deregist_reason' => $this->normalizeReason($fields[3] ?? ''),
                'alive_time' => $this->normalizeAliveTime($fields[4] ?? ''),
            ];
        }
        return $rows;
    }

    /**
     * Tolerant parser for single-ONU detail commands (`show onu time-stamp <N>`,
     * `show onu optical-info <N>`). The device may emit key:value lines or an
     * ANSI-aligned table; both forms are handled. Unknown-command responses are
     * ignored. Returns ['kind', 'fields', 'rows'] so callers can render the
     * parsed fields and always fall back to the raw output.
     */
    private function parseDetail(string $output): array
    {
        $clean = $this->stripTelnet($output);
        $normalized = (string) preg_replace('/\r\x1b\[\d+C/', "\t", $clean);
        $lines = preg_split('/\r\n|\r|\n/', $normalized);

        $fields = [];
        $rows = [];
        $header = null;
        $prevSignificant = '';
        foreach ($lines as $line) {
            $line = trim($this->stripAnsi($line));
            if ($line === '' || stripos($line, '% unknown command') !== false) {
                continue;
            }
            if (str_contains($line, "\t")) {
                $cells = array_values(array_filter(array_map(
                    fn ($f) => trim($this->stripAnsi($f)),
                    explode("\t", $line)
                ), fn ($f) => $f !== ''));
                if (count($cells) >= 2) {
                    $rows[] = $cells;
                }
                continue;
            }
            if (preg_match('/^[-_=\s]{3,}$/', $line)) {
                $header = $prevSignificant;
                continue;
            }
            if (preg_match('/^([^:=\t]{1,60}?)\s*[:=]\s*(.+)$/', $line, $m)) {
                $key = trim($m[1]);
                if ($key !== '') {
                    $fields[$key] = $this->normalizeDetailValue($m[2]);
                }
                $prevSignificant = '';
                continue;
            }
            $prevSignificant = $line;
        }

        if (count($fields) > 0) {
            return ['kind' => 'kv', 'fields' => $fields, 'rows' => []];
        }

        if (count($rows) >= 1) {
            $headerCells = $header !== null ? array_values(array_filter(
                preg_split('/\s{2,}/', $header),
                fn ($c) => trim($c) !== ''
            )) : [];
            $data = $rows[0];
            $mapped = [];
            foreach ($data as $i => $cell) {
                $key = isset($headerCells[$i])
                    ? strtolower((string) preg_replace('/[^A-Za-z0-9]+/', '_', $headerCells[$i]))
                    : 'field_' . ($i + 1);
                if ($key !== '') {
                    $mapped[$key] = $this->normalizeDetailValue($cell);
                }
            }
            return ['kind' => 'table', 'fields' => $mapped, 'rows' => $rows];
        }

        return ['kind' => 'raw', 'fields' => [], 'rows' => []];
    }

    private function normalizeDetailValue(string $v): string
    {
        $v = trim($v);
        return ($v === '' || strtolower($v) === 'n/a' || $v === '-') ? '' : $v;
    }

    /** Device timestamps look like 2026:08:07 20:08:24 -> MySQL DATETIME. */
    private function normalizeOnuTime(string $v): ?string
    {
        $v = trim($v);
        if ($v === '' || $v === 'N/A') {
            return null;
        }
        $v = (string) preg_replace('/^(\d{4}):(\d{2}):(\d{2})\s+/', '$1-$2-$3 ', $v);
        return $v !== '' ? $v : null;
    }

    private function normalizeReason(string $v): ?string
    {
        $v = trim($v);
        return ($v === '' || $v === 'N/A') ? null : $v;
    }

    private function normalizeAliveTime(string $v): ?string
    {
        $v = trim($v);
        return ($v === '' || $v === 'N/A') ? null : $v;
    }

    private function stripTelnet(string $data): string
    {
        $out = '';
        $len = strlen($data);
        for ($i = 0; $i < $len; $i++) {
            $c = ord($data[$i]);
            if ($c === 255) { // IAC
                if ($i + 1 < $len) {
                    $cmd = ord($data[$i + 1]);
                    $i++;
                    if ($cmd >= 251 && $cmd <= 254 && $i + 1 < $len) {
                        $i++; // skip negotiation option byte
                    }
                }
                continue;
            }
            $out .= $data[$i];
        }
        return $out;
    }

    private function stripAnsi(string $s): string
    {
        return (string) preg_replace('/\x1b\[[0-9;?]*[A-Za-z]/', '', $s);
    }

    private function close(): void
    {
        if (is_resource($this->socket)) {
            @fclose($this->socket);
        }
        $this->socket = null;
    }
}
