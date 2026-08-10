<?php

function subscriber_full_name(array $s): string
{
    $parts = array_filter([
        $s['first_name'] ?? '',
        $s['middle_name'] ?? '',
        $s['last_name'] ?? '',
        $s['suffix'] ?? '',
    ], fn($v) => trim((string) $v) !== '');

    return implode(' ', $parts);
}

function subscriber_generate_username(string $firstName, string $lastName, ?string $middleName = null): string
{
    $raw = strtolower(
        $firstName
        . ($middleName !== null && trim($middleName) !== '' ? substr($middleName, 0, 1) : '')
        . $lastName
    );
    $raw = preg_replace('/[^a-z0-9]/', '', $raw);

    return $raw !== '' ? $raw : 'subscriber';
}

function subscriber_generate_pin(int $length = 10): string
{
    if ($length < 1) {
        $length = 10;
    }

    if ($length === 1) {
        return (string) random_int(0, 9);
    }

    $pin = (string) random_int(1, 9);

    for ($i = 1; $i < $length; $i++) {
        $pin .= (string) random_int(0, 9);
    }

    return $pin;
}

function subscriber_parse_dob(string $value): string|false|null
{
    $value = trim($value);

    if ($value === '') {
        return null;
    }

    foreach (['d/m/Y', 'd-m-Y', 'Y-m-d'] as $format) {
        $date = DateTime::createFromFormat($format, $value);

        if ($date !== false && $date->format($format) === $value) {
            return $date->format('Y-m-d');
        }
    }

    return false;
}

function subscriber_statuses(): array
{
    return ['pending', 'active', 'suspended', 'disconnected'];
}

function subscriber_client_types(): array
{
    return ['Residential', 'Business', 'Enterprise', 'Government', 'Other'];
}

function subscriber_genders(): array
{
    return ['Male', 'Female', 'Other', 'Prefer not to say'];
}

function subscriber_account_id(int $subscriberId): string
{
    return 'ACCT-' . (100000 + $subscriberId);
}

/**
 * Resolve the current OLT link health for a list of subscriber IDs.
 *
 * Uses the same mapping rules as the Monitoring page: one current polled
 * onu_link_status row per subscriber, matched serial-first, then falling back
 * to the mapped PON port / ONU index. Returns a list keyed by subscriber_id
 * (missing subscriber IDs simply have no entry). Safe for empty input.
 */
function subscriber_link_health_by_ids(array $subscriberIds): array
{
    $ids = array_values(array_unique(array_filter(array_map('intval', $subscriberIds), fn($v) => $v > 0)));

    if ($ids === []) {
        return [];
    }

    $in = implode(',', $ids);

    $rows = db_fetch_all(
        'SELECT s.id AS subscriber_id,
                so.id AS so_id, so.olt_id AS mapped_olt_id, so.ont_serial AS mapped_serial,
                ol.olt_id AS live_olt_id, ol.pon_port AS live_pon_port, ol.onu_index AS live_onu_index,
                ol.ont_serial AS live_serial,
                ol.state AS link_state, ol.raw_state AS link_raw,
                ol.last_seen AS link_last_seen, ol.last_change AS link_last_change,
                ol.last_regist_at, ol.last_deregist_at, ol.last_deregist_reason,
                ol.alive_time, ol.onu_rx, ol.olt_rx
         FROM subscribers s
         LEFT JOIN subscriber_onu so ON so.subscriber_id = s.id
         LEFT JOIN onu_link_status ol ON (
            (so.ont_serial IS NOT NULL
             AND ol.ont_serial = so.ont_serial
             AND ol.olt_id = IFNULL(so.olt_id, ol.olt_id)
             AND ol.id = (
                 SELECT ol2.id
                 FROM onu_link_status ol2
                 WHERE ol2.ont_serial = so.ont_serial
                   AND ol2.olt_id = IFNULL(so.olt_id, ol2.olt_id)
                 ORDER BY ol2.last_seen DESC, ol2.id DESC
                 LIMIT 1
             ))
            OR (so.ont_serial IS NULL AND so.olt_id IS NOT NULL
                AND ol.olt_id = so.olt_id AND ol.pon_port = so.pon_port AND ol.onu_index = so.onu_index)
         )
         WHERE s.id IN (' . $in . ') AND s.deleted_at IS NULL'
    );

    $keyed = [];
    foreach ($rows as $row) {
        $keyed[(int) $row['subscriber_id']] = $row;
    }

    return $keyed;
}
