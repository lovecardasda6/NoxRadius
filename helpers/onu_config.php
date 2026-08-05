<?php

declare(strict_types=1);

function onu_get_config(int $oltId, int $ponPort, int $onuIndex): array
{
    $cfg = db_fetch_one(
        'SELECT * FROM onu_config WHERE olt_id = :olt AND pon_port = :pon AND onu_index = :onu',
        ['olt' => $oltId, 'pon' => $ponPort, 'onu' => $onuIndex]
    ) ?? [];

    $cfg = array_merge([
        'onu_type' => null,
        'config_preset' => null,
        'rx_signal' => null,
        'olt_rx_signal' => null,
        'distance' => null,
        'attached_vlan' => null,
        'onu_mode' => null,
        'wan_mode' => null,
        'wan_vlan' => null,
        'wan_username' => null,
        'wan_password' => null,
        'tr069_profile' => null,
        'mgmt_ip' => null,
        'note' => null,
        'last_pushed_at' => null,
    ], $cfg);

    $cfg['service_ports'] = onu_config_service_ports($oltId, $ponPort, $onuIndex);
    $cfg['ethernet_ports'] = onu_config_ethernet_ports($oltId, $ponPort, $onuIndex);
    $cfg['wifi_ssids'] = onu_config_wifi_ssids($oltId, $ponPort, $onuIndex);

    return $cfg;
}

function onu_config_service_ports(int $oltId, int $ponPort, int $onuIndex): array
{
    return db_fetch_all(
        'SELECT * FROM onu_service_ports WHERE olt_id = :olt AND pon_port = :pon AND onu_index = :onu ORDER BY id ASC',
        ['olt' => $oltId, 'pon' => $ponPort, 'onu' => $onuIndex]
    );
}

function onu_config_ethernet_ports(int $oltId, int $ponPort, int $onuIndex): array
{
    return db_fetch_all(
        'SELECT * FROM onu_ethernet_ports WHERE olt_id = :olt AND pon_port = :pon AND onu_index = :onu ORDER BY id ASC',
        ['olt' => $oltId, 'pon' => $ponPort, 'onu' => $onuIndex]
    );
}

function onu_config_wifi_ssids(int $oltId, int $ponPort, int $onuIndex): array
{
    return db_fetch_all(
        'SELECT * FROM onu_wifi_ssids WHERE olt_id = :olt AND pon_port = :pon AND onu_index = :onu ORDER BY band ASC, id ASC',
        ['olt' => $oltId, 'pon' => $ponPort, 'onu' => $onuIndex]
    );
}

function onu_config_save(int $oltId, int $ponPort, int $onuIndex, array $input): void
{
    $main = [
        'onu_type' => onu_null_str($input['onu_type'] ?? ''),
        'config_preset' => onu_null_str($input['config_preset'] ?? ''),
        'onu_mode' => onu_null_str($input['onu_mode'] ?? ''),
        'wan_mode' => onu_null_str($input['wan_mode'] ?? ''),
        'wan_vlan' => (($input['wan_vlan'] ?? '') !== '' && (int) $input['wan_vlan'] > 0) ? (int) $input['wan_vlan'] : null,
        'wan_username' => onu_null_str($input['wan_username'] ?? ''),
        'wan_password' => onu_null_str($input['wan_password'] ?? ''),
        'tr069_profile' => onu_null_str($input['tr069_profile'] ?? ''),
        'mgmt_ip' => onu_null_str($input['mgmt_ip'] ?? ''),
        'attached_vlan' => (($input['attached_vlan'] ?? '') !== '' && (int) $input['attached_vlan'] > 0) ? (int) $input['attached_vlan'] : null,
        'note' => (($input['note'] ?? '') !== '') ? trim((string) $input['note']) : null,
        'updated_by' => auth_user_id(),
    ];

    $key = ['olt_id' => $oltId, 'pon_port' => $ponPort, 'onu_index' => $onuIndex];
    $existing = db_fetch_one(
        'SELECT id FROM onu_config WHERE olt_id = :olt_id AND pon_port = :pon_port AND onu_index = :onu_index',
        $key
    );

    if ($existing === null) {
        db_insert('onu_config', array_merge($key, $main));
    } else {
        db_update('onu_config', $main, 'id = :id', ['id' => (int) $existing['id']]);
    }

    onu_config_replace_rows(
        'onu_service_ports',
        $oltId,
        $ponPort,
        $onuIndex,
        $input['service_ports'] ?? []
    );
    onu_config_replace_rows(
        'onu_ethernet_ports',
        $oltId,
        $ponPort,
        $onuIndex,
        $input['ethernet_ports'] ?? []
    );
    onu_config_replace_rows(
        'onu_wifi_ssids',
        $oltId,
        $ponPort,
        $onuIndex,
        $input['wifi_ssids'] ?? []
    );
}

function onu_config_mark_pushed(int $oltId, int $ponPort, int $onuIndex): void
{
    $key = ['olt_id' => $oltId, 'pon_port' => $ponPort, 'onu_index' => $onuIndex];
    $existing = db_fetch_one(
        'SELECT id FROM onu_config WHERE olt_id = :olt_id AND pon_port = :pon_port AND onu_index = :onu_index',
        $key
    );

    if ($existing === null) {
        db_insert('onu_config', array_merge($key, [
            'last_pushed_at' => date('Y-m-d H:i:s'),
            'updated_by' => auth_user_id(),
        ]));
        return;
    }

    db_update('onu_config', [
        'last_pushed_at' => date('Y-m-d H:i:s'),
        'updated_by' => auth_user_id(),
    ], 'id = :id', ['id' => (int) $existing['id']]);
}

function onu_null_str(string $value): ?string
{
    $value = trim($value);
    return $value === '' ? null : $value;
}

/**
 * Replace all child rows for a config table for the given ONU key (delete + insert).
 */
function onu_config_replace_rows(string $table, int $oltId, int $ponPort, int $onuIndex, array $rows): void
{
    db_delete($table, 'olt_id = :olt AND pon_port = :pon AND onu_index = :onu', [
        'olt' => $oltId,
        'pon' => $ponPort,
        'onu' => $onuIndex,
    ]);

    $allowed = match ($table) {
        'onu_service_ports' => ['service_port_id', 'cvlan', 'user_vlan', 'download', 'upload'],
        'onu_ethernet_ports' => ['port_name', 'admin_state', 'port_mode', 'dhcp'],
        'onu_wifi_ssids' => ['band', 'port_name', 'admin_state', 'port_mode', 'ssid', 'dhcp'],
        default => [],
    };

    if ($allowed === []) {
        return;
    }

    $userId = auth_user_id();

    foreach ($rows as $row) {
        if (!is_array($row) || $row === []) {
            continue;
        }

        $data = ['olt_id' => $oltId, 'pon_port' => $ponPort, 'onu_index' => $onuIndex];

        foreach ($allowed as $col) {
            $val = $row[$col] ?? '';
            if (is_array($val)) {
                $val = '';
            }
            $data[$col] = onu_null_str((string) $val);
        }

        $data['updated_by'] = $userId;
        db_insert($table, $data);
    }
}