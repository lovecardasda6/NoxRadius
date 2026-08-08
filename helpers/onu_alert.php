<?php

declare(strict_types=1);

require_once __DIR__ . '/db_helper.php';
require_once __DIR__ . '/olt.php';
require_once __DIR__ . '/sms_gateway.php';

/**
 * Canonical trigger states for ONU offline alerts. `offline_los` is the LOS /
 * "Onu Los" condition; `offline_po` (Dying Gasp) can be enabled per deployment.
 */
function onu_alert_states(): array
{
    return ['offline_los', 'offline_po'];
}

/**
 * The single alert configuration row, or null when none exists.
 */
function onu_alert_config(): ?array
{
    return db_fetch_one('SELECT * FROM onu_alert_config WHERE deleted_at IS NULL ORDER BY id ASC LIMIT 1');
}

/**
 * Sensible defaults used when the config row is missing.
 */
function onu_alert_config_defaults(): array
{
    return [
        'webhook_url' => '',
        'webhook_secret' => '',
        'webhook_enabled' => 0,
        'sms_enabled' => 0,
        'alert_recipients' => null,
        'trigger_states' => 'offline_los',
        'poll_interval_minutes' => 5,
        'message_prefix' => '',
    ];
}

/**
 * Upsert the single alert configuration row. Returns the config id.
 */
function onu_alert_config_save(array $data): int
{
    $config = onu_alert_config();

    if ($config === null) {
        return db_insert('onu_alert_config', audit_add_columns($data));
    }

    db_update('onu_alert_config', audit_update_columns($data), 'id = :id', ['id' => $config['id']]);

    return (int) $config['id'];
}

/**
 * Sanitized list of trigger states (only canonical values, deduplicated).
 */
function onu_alert_trigger_states(array $config): array
{
    $raw = str_replace(' ', ',', (string) ($config['trigger_states'] ?? 'offline_los'));
    $valid = [];
    foreach (explode(',', $raw) as $state) {
        $state = trim($state);
        if ($state !== '' && in_array($state, onu_alert_states(), true) && !in_array($state, $valid, true)) {
            $valid[] = $state;
        }
    }

    return count($valid) > 0 ? $valid : ['offline_los'];
}

/**
 * Build the subscriber display name from an offender row.
 */
function onu_alert_subscriber_name(array $offender): string
{
    $first = (string) ($offender['first_name'] ?? '');
    $last = (string) ($offender['last_name'] ?? '');
    $suffix = (string) ($offender['suffix'] ?? '');
    $name = trim($first . ' ' . $last . ($suffix !== '' ? ' ' . $suffix : ''));

    return $name !== '' ? $name : 'Unregistered';
}

/**
 * ONUs currently in an offline trigger state (LOS, optional Dying Gasp) or with
 * an LOS deregist reason. Enriched with OLT and subscriber context.
 */
function onu_alert_offenders(array $config): array
{
    $triggers = onu_alert_trigger_states($config);
    $placeholders = implode(',', array_fill(0, count($triggers), '?'));

    return db_fetch_all(
        "SELECT ol.olt_id, ol.pon_port, ol.onu_index, ol.ont_serial, ol.state, ol.raw_state,
                ol.last_deregist_reason, ol.last_change,
                o.model AS olt_model, o.device_code AS olt_code, o.management_ip AS olt_ip,
                s.id AS subscriber_id, s.first_name, s.last_name, s.suffix
         FROM onu_link_status ol
         JOIN olt_devices o ON o.id = ol.olt_id AND o.deleted_at IS NULL
         LEFT JOIN subscriber_onu so
                ON (ol.ont_serial IS NOT NULL AND so.ont_serial = ol.ont_serial)
                OR (ol.ont_serial IS NULL AND so.olt_id = ol.olt_id AND so.pon_port = ol.pon_port AND so.onu_index = ol.onu_index)
         LEFT JOIN subscribers s ON s.id = so.subscriber_id AND s.deleted_at IS NULL
         WHERE (ol.state IN (" . $placeholders . ")
                OR LOWER(COALESCE(ol.last_deregist_reason, '')) LIKE '%los%')
         ORDER BY o.id, ol.pon_port, ol.onu_index",
        $triggers
    );
}

/**
 * The open alert for a given ONU, if any (dedup guard).
 */
function onu_alert_open_for_onu(int $oltId, int $ponPort, int $onuIndex): ?array
{
    return db_fetch_one(
        'SELECT * FROM onu_alerts
         WHERE olt_id = :olt AND pon_port = :pon AND onu_index = :onu
           AND status = "open" AND deleted_at IS NULL
         LIMIT 1',
        ['olt' => $oltId, 'pon' => $ponPort, 'onu' => $onuIndex]
    );
}

/**
 * Human-readable alert message (webhook / in-app log).
 */
function onu_alert_message(array $offender, array $config, string $subscriberName): string
{
    $prefix = trim((string) ($config['message_prefix'] ?? ''));
    $oltCode = (string) ($offender['olt_code'] ?? '');
    $oltIp = (string) ($offender['olt_ip'] ?? '');
    $serial = (string) ($offender['ont_serial'] ?? '');
    $reason = (string) ($offender['last_deregist_reason'] ?? '');
    $raw = (string) ($offender['raw_state'] ?? '');

    $text = sprintf(
        'OLT Alert — ONU offline (%s). OLT %s (%s) · PON %d/%d%s%s · Subscriber: %s · Reason: %s · Detected %s',
        olt_state_label((string) ($offender['state'] ?? 'offline_los')),
        $oltCode !== '' ? $oltCode : $oltIp,
        $oltIp,
        (int) $offender['pon_port'],
        (int) $offender['onu_index'],
        $serial !== '' ? ' · SN ' . $serial : '',
        $raw !== '' && $raw !== $reason ? ' (' . $raw . ')' : '',
        $subscriberName,
        $reason !== '' ? $reason : '—',
        date('Y-m-d H:i:s')
    );

    return $prefix !== '' ? $prefix . ' ' . $text : $text;
}

/**
 * Short SMS message (kept within 160 characters).
 */
function onu_alert_sms_message(array $offender, string $subscriberName): string
{
    $oltIp = (string) ($offender['olt_ip'] ?? '');
    $serial = (string) ($offender['ont_serial'] ?? '');
    $reason = (string) ($offender['last_deregist_reason'] ?? '');

    return sprintf(
        '[OLT ALERT] ONU offline (LOS) PON %d/%d%s, %s. Subscriber: %s. Reason: %s. %s',
        (int) $offender['pon_port'],
        (int) $offender['onu_index'],
        $serial !== '' ? ' SN ' . $serial : '',
        $oltIp,
        mb_substr($subscriberName, 0, 40),
        $reason !== '' ? $reason : '—',
        date('m-d H:i')
    );
}

/**
 * JSON payload posted to the alert webhook (Telegram / any messaging API).
 */
function onu_alert_webhook_payload(array $offender, string $message): array
{
    return [
        'event' => 'onu_offline',
        'severity' => 'critical',
        'title' => 'OLT ONU offline',
        'message' => $message,
        'olt' => [
            'id' => (int) $offender['olt_id'],
            'code' => (string) ($offender['olt_code'] ?? ''),
            'model' => (string) ($offender['olt_model'] ?? ''),
            'ip' => (string) ($offender['olt_ip'] ?? ''),
        ],
        'onu' => [
            'pon_port' => (int) $offender['pon_port'],
            'onu_index' => (int) $offender['onu_index'],
            'ont_serial' => (string) ($offender['ont_serial'] ?? ''),
            'state' => (string) ($offender['state'] ?? ''),
            'raw_state' => (string) ($offender['raw_state'] ?? ''),
            'deregist_reason' => (string) ($offender['last_deregist_reason'] ?? ''),
            'last_change' => (string) ($offender['last_change'] ?? ''),
        ],
        'subscriber' => [
            'id' => isset($offender['subscriber_id']) ? (int) $offender['subscriber_id'] : null,
            'name' => onu_alert_subscriber_name($offender),
        ],
        'detected_at' => date('Y-m-d H:i:s'),
    ];
}

/**
 * POST the payload to the configured webhook URL (JSON).
 *
 * @return array{success: bool, response: string, error: string}
 */
function onu_alert_send_webhook(array $config, array $payload): array
{
    $url = trim((string) ($config['webhook_url'] ?? ''));

    if ($url === '') {
        return ['success' => false, 'response' => '', 'error' => 'Webhook URL is not configured.'];
    }

    $headers = ['Content-Type: application/json'];

    $secret = trim((string) ($config['webhook_secret'] ?? ''));
    if ($secret !== '') {
        $headers[] = 'Authorization: Bearer ' . $secret;
    }

    $options = [
        'http' => [
            'method' => 'POST',
            'header' => implode("\r\n", $headers),
            'content' => json_encode($payload, JSON_UNESCAPED_UNICODE),
            'ignore_errors' => true,
            'timeout' => 10,
        ],
    ];

    $context = stream_context_create($options);
    $response = @file_get_contents($url, false, $context);

    if ($response === false) {
        $error = error_get_last()['message'] ?? 'Unable to reach the alert webhook.';
        return ['success' => false, 'response' => '', 'error' => $error];
    }

    return ['success' => true, 'response' => $response, 'error' => ''];
}

/**
 * Send the alert SMS to the configured admin recipient(s) via the SMS gateway,
 * logging each send into sms_logs.
 *
 * @return array{sent: int, failed: int, failures: array}
 */
function onu_alert_send_sms(array $config, string $message): array
{
    $gateway = sms_gateway_config();
    if ($gateway === null || (int) ($gateway['is_active'] ?? 0) !== 1) {
        return ['sent' => 0, 'failed' => 0, 'failures' => []];
    }

    $recipients = sms_parse_recipients((string) ($config['alert_recipients'] ?? ''));
    $sent = 0;
    $failed = 0;
    $failures = [];

    foreach ($recipients as $number) {
        $result = sms_gateway_send($gateway, $number, $message);

        db_insert('sms_logs', [
            'recipient' => $number,
            'message' => $message,
            'status' => $result['success'] ? 'sent' : 'failed',
            'response' => $result['response'] !== '' ? $result['response'] : null,
            'error_message' => $result['error'] !== '' ? $result['error'] : null,
            'sent_by' => null,
            'created_by' => null,
        ]);

        if ($result['success']) {
            $sent++;
        } else {
            $failed++;
            $failures[] = ['recipient' => $number, 'error' => $result['error']];
        }
    }

    return ['sent' => $sent, 'failed' => $failed, 'failures' => $failures];
}

/**
 * Create an open alert for an offline ONU and fire the configured channels.
 * Returns 0 when an open alert already exists for that ONU (no duplicate alerts).
 */
function onu_alert_create(array $offender, array $config): int
{
    $oltId = (int) $offender['olt_id'];
    $ponPort = (int) $offender['pon_port'];
    $onuIndex = (int) $offender['onu_index'];

    if (onu_alert_open_for_onu($oltId, $ponPort, $onuIndex) !== null) {
        return 0;
    }

    $subscriberName = onu_alert_subscriber_name($offender);
    $message = onu_alert_message($offender, $config, $subscriberName);
    $now = date('Y-m-d H:i:s');

    $channels = ['webhook' => null, 'sms' => null];
    $failedChannels = [];

    if ((int) ($config['webhook_enabled'] ?? 0) === 1) {
        $channels['webhook'] = onu_alert_send_webhook($config, onu_alert_webhook_payload($offender, $message));
        if (!$channels['webhook']['success']) {
            $failedChannels[] = 'webhook: ' . $channels['webhook']['error'];
        }
    }

    if ((int) ($config['sms_enabled'] ?? 0) === 1) {
        $channels['sms'] = onu_alert_send_sms($config, onu_alert_sms_message($offender, $subscriberName));
        if ($channels['sms']['sent'] === 0) {
            $failedChannels[] = 'sms';
        }
    }

    $note = '';
    if (count($failedChannels) > 0) {
        $note = ' [channel errors: ' . implode(', ', $failedChannels) . ']';
    }

    return db_insert('onu_alerts', audit_add_columns([
        'olt_id' => $oltId,
        'pon_port' => $ponPort,
        'onu_index' => $onuIndex,
        'ont_serial' => ($offender['ont_serial'] ?? '') === '' ? null : (string) $offender['ont_serial'],
        'subscriber_id' => isset($offender['subscriber_id']) ? (int) $offender['subscriber_id'] : null,
        'state' => (string) ($offender['state'] ?? 'offline_los'),
        'raw_state' => ($offender['raw_state'] ?? '') === '' ? null : (string) $offender['raw_state'],
        'deregist_reason' => ($offender['last_deregist_reason'] ?? '') === '' ? null : (string) $offender['last_deregist_reason'],
        'message' => mb_substr($message, 0, 500) . $note,
        'status' => 'open',
        'sent_at' => $now,
    ]));
}

/**
 * Manually resolve an alert by id.
 */
function onu_alert_resolve(int $id, ?string $reason = null): int
{
    return db_update(
        'onu_alerts',
        [
            'status' => 'resolved',
            'resolved_at' => date('Y-m-d H:i:s'),
            'resolved_by' => null,
            'resolve_reason' => $reason !== null && $reason !== '' ? $reason : 'Manually resolved',
            'updated_by' => null,
        ],
        'id = :id AND status = "open" AND deleted_at IS NULL',
        ['id' => $id]
    );
}

/**
 * Resolve every open alert whose ONU is no longer offline (back online).
 * Returns the number of alerts resolved.
 */
function onu_alert_resolve_recovered(): int
{
    $open = db_fetch_all('SELECT * FROM onu_alerts WHERE status = "open" AND deleted_at IS NULL');
    $resolved = 0;

    foreach ($open as $alert) {
        $oltId = (int) $alert['olt_id'];
        $serial = ($alert['ont_serial'] ?? '') !== '' ? (string) $alert['ont_serial'] : '';

        if ($serial !== '') {
            // Resolve by the fixed ONT serial first — the ONU may have been
            // re-added at a different PON port / ONU index since the alert.
            $status = db_fetch_one(
                'SELECT state FROM onu_link_status WHERE olt_id = :olt AND ont_serial = :serial ORDER BY id DESC LIMIT 1',
                ['olt' => $oltId, 'serial' => strtoupper($serial)]
            );
        } else {
            $status = db_fetch_one(
                'SELECT state FROM onu_link_status WHERE olt_id = :olt AND pon_port = :pon AND onu_index = :onu',
                ['olt' => $oltId, 'pon' => (int) $alert['pon_port'], 'onu' => (int) $alert['onu_index']]
            );
        }

        if ($status === null || (string) $status['state'] === 'online') {
            $resolved += db_update(
                'onu_alerts',
                [
                    'status' => 'resolved',
                    'resolved_at' => date('Y-m-d H:i:s'),
                    'resolved_by' => null,
                    'resolve_reason' => 'ONU back online',
                    'updated_by' => null,
                ],
                'id = :id AND status = "open"',
                ['id' => (int) $alert['id']]
            );
        }
    }

    return $resolved;
}

/**
 * Poll every active OLT, raise open alerts for offline ONUs and resolve alerts
 * for ONUs that recovered. Used by the cron script and testable directly.
 *
 * @return array{polled: int, onus_updated: int, alerts_created: int, alerts_resolved: int, errors: array}
 */
function onu_alert_tick(): array
{
    $olts = db_fetch_all('SELECT * FROM olt_devices WHERE is_active = 1 AND deleted_at IS NULL ORDER BY id');

    $polled = 0;
    $onusUpdated = 0;
    $errors = [];

    foreach ($olts as $olt) {
        $summary = olt_refresh_device($olt);
        $polled++;
        $onusUpdated += (int) $summary['rows'];

        if ($summary['error'] !== null) {
            $errors[] = sprintf('%s (%s): %s', $olt['device_code'], $olt['management_ip'], $summary['error']);
        }
    }

    $alertsCreated = 0;
    $alertsResolved = 0;

    $config = onu_alert_config();

    if ($config !== null) {
        foreach (onu_alert_offenders($config) as $offender) {
            if (onu_alert_create($offender, $config) > 0) {
                $alertsCreated++;
            }
        }

        $alertsResolved = onu_alert_resolve_recovered();
    }

    return [
        'polled' => $polled,
        'onus_updated' => $onusUpdated,
        'alerts_created' => $alertsCreated,
        'alerts_resolved' => $alertsResolved,
        'errors' => $errors,
    ];
}

/**
 * Recent alert log rows, newest first, enriched with OLT and subscriber names.
 */
function onu_alert_list(int $limit = 100): array
{
    return db_fetch_all(
        'SELECT a.*, o.model AS olt_model, o.device_code AS olt_code, o.management_ip AS olt_ip,
                s.first_name, s.last_name, s.suffix
         FROM onu_alerts a
         LEFT JOIN olt_devices o ON o.id = a.olt_id
         LEFT JOIN subscribers s ON s.id = a.subscriber_id
         WHERE a.deleted_at IS NULL
         ORDER BY a.created_at DESC, a.id DESC
         LIMIT ' . (int) $limit
    );
}

function onu_alert_open_count(): int
{
    $row = db_fetch_one('SELECT COUNT(*) AS c FROM onu_alerts WHERE status = "open" AND deleted_at IS NULL');

    return (int) ($row['c'] ?? 0);
}
