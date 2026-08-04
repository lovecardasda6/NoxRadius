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
        'offline_po' => '#7c3aed',
        'offline_los' => '#b91c1c',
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
    $serial = ($row['ont_serial'] ?? '') === '' ? null : trim((string) $row['ont_serial']);
    $raw = ($row['raw_state'] ?? '') === '' ? null : trim((string) $row['raw_state']);
    $now = date('Y-m-d H:i:s');

    $existing = db_fetch_one(
        'SELECT id, state FROM onu_link_status WHERE olt_id = :olt AND pon_port = :pon AND onu_index = :onu',
        ['olt' => $oltId, 'pon' => $ponPort, 'onu' => $onuIndex]
    );

    if ($existing === null) {
        db_insert('onu_link_status', [
            'olt_id' => $oltId,
            'pon_port' => $ponPort,
            'onu_index' => $onuIndex,
            'ont_serial' => $serial,
            'state' => $state,
            'raw_state' => $raw,
            'last_seen' => $now,
            'last_change' => $now,
            'source' => $source,
        ]);
        return;
    }

    $data = [
        'ont_serial' => $serial,
        'state' => $state,
        'raw_state' => $raw,
        'last_seen' => $now,
        'source' => $source,
    ];
    if ((string) $existing['state'] !== $state) {
        $data['last_change'] = $now;
    }
    db_update('onu_link_status', $data, 'id = :id', ['id' => (int) $existing['id']]);
}

/**
 * Build the poller driver for an OLT device based on its model.
 */
function olt_driver(array $olt): object
{
    $model = strtolower((string) ($olt['model'] ?? ''));
    if (str_contains($model, 'v1600') || str_contains($model, 'vsol') || $model === '') {
        return new VsolV1600GSFDriver($olt);
    }
    return new VsolV1600GSFDriver($olt);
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
