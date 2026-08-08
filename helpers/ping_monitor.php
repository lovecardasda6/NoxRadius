<?php

declare(strict_types=1);

/**
 * Ping a target and report reachability in a locale-independent way.
 *
 * Reply packets are counted by matching the "TTL=" token that every successful
 * ICMP echo reply carries on both Windows and POSIX ping implementations, so the
 * result does not depend on the ping output language.
 *
 * @return array{success: bool, received: int, sent: int, loss_percent: int, output: string, error: string}
 */
function ping_device(string $target, int $packets = 4): array
{
    $packets = max(1, min($packets, 100));
    $target = trim($target);

    if ($target === '') {
        return ['success' => false, 'received' => 0, 'sent' => $packets, 'loss_percent' => 100, 'output' => '', 'error' => 'Ping target is empty.'];
    }

    if (PHP_OS_FAMILY === 'Windows') {
        $cmd = 'ping -n ' . $packets . ' -w 2000 ' . escapeshellarg($target);
    } else {
        $cmd = 'ping -c ' . $packets . ' -W 2 ' . escapeshellarg($target);
    }

    $start = microtime(true);
    $output = [];
    $exit = 0;
    exec($cmd . ' 2>&1', $output, $exit);

    $text = implode("\n", $output);
    $received = preg_match_all('/[Tt][Tt][Ll]\s*=/', $text);
    $loss = (int) round((1 - ($received / $packets)) * 100);

    return [
        'success' => $received >= $packets,
        'received' => $received,
        'sent' => $packets,
        'loss_percent' => $loss,
        'output' => $text,
        'error' => $exit !== 0 && $received === 0 ? 'Ping failed: device did not respond.' : '',
    ];
}

function ping_targets_list(bool $activeOnly = false): array
{
    $sql = 'SELECT * FROM ping_targets WHERE deleted_at IS NULL';

    if ($activeOnly) {
        $sql .= ' AND is_active = 1';
    }

    return db_fetch_all($sql . ' ORDER BY name ASC');
}

function ping_target_get(int $id): ?array
{
    return db_fetch_one(
        'SELECT * FROM ping_targets WHERE id = :id AND deleted_at IS NULL',
        ['id' => $id]
    );
}

function ping_target_save(array $data, int $id = 0): int
{
    if ($id > 0) {
        db_update('ping_targets', audit_update_columns($data), 'id = :id', ['id' => $id]);
        return $id;
    }

    return db_insert('ping_targets', audit_add_columns($data));
}

function ping_target_delete(int $id, ?string $remarks = null): int
{
    return soft_delete('ping_targets', $id, $remarks);
}

/**
 * Execute a CLI command (used for timeout / success actions).
 *
 * @return array{success: bool, output: string}
 */
function ping_run_action(?string $command): array
{
    $command = trim((string) $command);

    if ($command === '') {
        return ['success' => true, 'output' => ''];
    }

    $output = [];
    $exit = 0;
    exec($command . ' 2>&1', $output, $exit);

    return [
        'success' => $exit === 0,
        'output' => implode("\n", $output),
    ];
}

/**
 * Ping one target, apply the state-change logic and execute the matching action.
 *
 * The timeout action fires when the device transitions to offline (including the
 * first check if the device is already unreachable); the success action fires when
 * a previously offline device comes back online. Baseline-online checks are silent.
 *
 * @return array{status: string, changed: bool, action: string, action_fired: bool, action_output: string, summary: string}
 */
function ping_monitor_check(int $id): array
{
    $target = ping_target_get($id);

    if ($target === null) {
        return ['status' => 'unknown', 'changed' => false, 'action' => '', 'action_fired' => false, 'action_output' => '', 'summary' => 'Ping target not found.'];
    }

    $packets = max(1, (int) $target['packet_count']);
    $ping = ping_device((string) $target['target'], $packets);

    $newStatus = $ping['received'] >= $packets ? 'online' : 'offline';
    $oldStatus = (string) $target['last_status'];
    $changed = $oldStatus !== $newStatus;

    $action = '';
    $actionFired = false;
    $actionOutput = '';

    if ($newStatus === 'offline' && $oldStatus !== 'offline') {
        $action = (string) $target['timeout_action'];
        $actionFired = true;
    } elseif ($newStatus === 'online' && $oldStatus === 'offline') {
        $action = (string) $target['success_action'];
        $actionFired = true;
    }

    if ($actionFired) {
        $run = ping_run_action($action);
        $actionOutput = $run['output'];

        if (!$run['success']) {
            $actionOutput .= ($actionOutput !== '' ? "\n" : '') . 'Action exited with a non-zero code.';
        }
    }

    $summary = sprintf(
        '%s packets sent, %s received (%s%% loss) — %s',
        $ping['sent'],
        $ping['received'],
        $ping['loss_percent'],
        $newStatus
    );

    if ($changed) {
        db_update('ping_targets', [
            'last_status' => $newStatus,
            'last_checked_at' => date('Y-m-d H:i:s'),
            'last_change_at' => date('Y-m-d H:i:s'),
        ], 'id = :id', ['id' => $id]);
    } else {
        db_update('ping_targets', [
            'last_checked_at' => date('Y-m-d H:i:s'),
        ], 'id = :id', ['id' => $id]);
    }

    return [
        'status' => $newStatus,
        'changed' => $changed,
        'action' => $action,
        'action_fired' => $actionFired,
        'action_output' => $actionOutput,
        'summary' => $summary,
    ];
}

/**
 * Process all ping targets that are due for a check. Used by the monitor daemon.
 *
 * @return array{checked: int, changed: array<int, array{status: string, action_fired: bool}>}
 */
function ping_monitor_tick(): array
{
    $targets = ping_targets_list(true);

    $checked = 0;
    $changes = [];

    foreach ($targets as $target) {
        $lastChecked = (int) strtotime((string) $target['last_checked_at']);
        $interval = max(5, (int) $target['interval_seconds']);

        if ($lastChecked > 0 && (time() - $lastChecked) < $interval) {
            continue;
        }

        $result = ping_monitor_check((int) $target['id']);
        $checked++;

        if ($result['changed']) {
            $changes[$target['id']] = [
                'status' => $result['status'],
                'action_fired' => $result['action_fired'],
            ];
        }
    }

    return ['checked' => $checked, 'changed' => $changes];
}
