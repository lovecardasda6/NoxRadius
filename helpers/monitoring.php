<?php

declare(strict_types=1);

/**
 * Read-only helpers for the CRM subscriber monitoring view.
 *
 * The database stores the canonical OLT state separately from the raw vendor
 * state and deregistration reason. These helpers keep the display/filter rules
 * in one place and avoid database-specific date/numeric expressions.
 */

function monitoring_filter_views(): array
{
    return ['all', 'online', 'long_offline', 'high_reading', 'los_wired'];
}

function monitoring_normalize_view(?string $view): string
{
    $view = strtolower(trim((string) $view));

    return in_array($view, monitoring_filter_views(), true) ? $view : 'all';
}

function monitoring_normalize_olt_id($value): int
{
    $value = trim((string) ($value ?? ''));

    if ($value === '' || !ctype_digit($value)) {
        return 0;
    }

    $oltId = (int) $value;

    return $oltId > 0 ? $oltId : 0;
}

function monitoring_normalize_pon($value): int
{
    $value = trim((string) ($value ?? ''));

    if ($value === '' || !ctype_digit($value)) {
        return 0;
    }

    $pon = (int) $value;

    return $pon > 0 ? $pon : 0;
}

/**
 * Derive the operator-facing offline cause from the canonical state, raw OLT
 * state and deregistration reason. "Wired Down" is derived because it is not a
 * separate stored canonical state.
 */
function monitoring_offline_cause(array $row): string
{
    $state = strtolower(trim((string) ($row['link_state'] ?? '')));
    $raw = strtolower(trim((string) ($row['link_raw'] ?? '')));
    $reason = strtolower(trim((string) ($row['last_deregist_reason'] ?? '')));

    if ($state === 'online') {
        return '';
    }

    if ($state === 'wait_auth' || str_contains($raw, 'wait') || str_contains($reason, 'wait')) {
        return 'Waiting Auth';
    }

    if (
        str_contains($raw, 'wired')
        || str_contains($reason, 'wired')
        || str_contains($raw, 'ethernet')
        || str_contains($reason, 'ethernet')
        || str_contains($raw, 'link down')
        || str_contains($reason, 'link down')
    ) {
        return 'Wired Down';
    }

    if (
        $state === 'offline_po'
        || str_contains($raw, 'dying')
        || str_contains($raw, 'power')
        || str_contains($reason, 'dying')
        || str_contains($reason, 'power')
    ) {
        return 'Power Off';
    }

    if (
        $state === 'offline_los'
        || str_contains($raw, 'los')
        || str_contains($raw, 'signal')
        || str_contains($raw, 'fibre')
        || str_contains($reason, 'los')
    ) {
        return 'Onu Los';
    }

    return 'Offline';
}

function monitoring_offline_cause_class(string $cause): string
{
    return match ($cause) {
        'Onu Los' => 'text-bg-danger',
        'Wired Down' => 'text-bg-warning',
        'Power Off' => 'text-bg-secondary',
        'Waiting Auth' => 'text-bg-warning',
        default => 'text-bg-secondary',
    };
}

/**
 * Normalize a FreeRADIUS radpostauth reply for display.
 *
 * @return array{label: string, class: string}
 */
function monitoring_auth_result(?string $reply): array
{
    $reply = trim((string) $reply);
    if ($reply === '') {
        return ['label' => 'No attempt', 'class' => 'secondary'];
    }

    $lower = strtolower($reply);
    if (str_contains($lower, 'accept')) {
        return ['label' => 'Accepted', 'class' => 'success'];
    }
    if (str_contains($lower, 'reject')) {
        return ['label' => 'Rejected', 'class' => 'danger'];
    }

    return ['label' => $reply, 'class' => 'warning'];
}

function monitoring_is_high_reading($reading, float $thresholdDbm = -23.0): bool
{
    $value = trim((string) ($reading ?? ''));
    if ($value === '' || !is_numeric($value)) {
        return false;
    }

    return (float) $value > $thresholdDbm;
}

function monitoring_is_long_offline(array $row, ?DateTimeImmutable $now = null, int $days = 7): bool
{
    $state = strtolower(trim((string) ($row['link_state'] ?? '')));
    if ($state === 'online' || $state === 'wait_auth' || $state === '') {
        return false;
    }

    $timestamp = trim((string) ($row['link_last_change'] ?? ''));
    if ($timestamp === '') {
        $timestamp = trim((string) ($row['link_last_seen'] ?? ''));
    }
    if ($timestamp === '') {
        return false;
    }

    try {
        $offlineSince = new DateTimeImmutable($timestamp);
    } catch (Exception) {
        return false;
    }

    $now ??= new DateTimeImmutable('now');
    $cutoff = $now->modify('-' . max(1, $days) . ' days');

    return $offlineSince <= $cutoff;
}

function monitoring_filter_rows(array $rows, ?string $view, ?DateTimeImmutable $now = null): array
{
    $view = monitoring_normalize_view($view);
    if ($view === 'all') {
        return array_values($rows);
    }

    $now ??= new DateTimeImmutable('now');

    return array_values(array_filter($rows, static function (array $row) use ($view, $now): bool {
        $state = strtolower(trim((string) ($row['link_state'] ?? '')));

        return match ($view) {
            'online' => $state === 'online',
            'long_offline' => monitoring_is_long_offline($row, $now),
            'high_reading' => monitoring_is_high_reading($row['onu_rx'] ?? null),
            'los_wired' => in_array(monitoring_offline_cause($row), ['Onu Los', 'Wired Down'], true),
            default => true,
        };
    }));
}

/**
 * Resolve the OLT/PON slot the OLT currently reports, falling back to the
 * subscriber mapping when no live polled slot is available.
 *
 * @return array{olt_id: int, pon_port: int}
 */
function monitoring_effective_olt_pon(array $row): array
{
    $liveOltId = (int) ($row['live_olt_id'] ?? 0);
    $livePon = (int) ($row['live_pon_port'] ?? 0);

    if ($liveOltId > 0 && $livePon > 0) {
        return ['olt_id' => $liveOltId, 'pon_port' => $livePon];
    }

    return [
        'olt_id' => (int) ($row['mapped_olt_id'] ?? 0),
        'pon_port' => (int) ($row['mapped_pon_port'] ?? 0),
    ];
}

/**
 * Keep only rows whose effective OLT/PON matches. A PON without a valid OLT
 * is ignored, matching the page's filter normalization.
 */
function monitoring_filter_olt_pon(array $rows, $oltId, $pon = 0): array
{
    $oltId = monitoring_normalize_olt_id($oltId);
    $pon = monitoring_normalize_pon($pon);

    if ($oltId === 0) {
        return array_values($rows);
    }

    return array_values(array_filter($rows, static function (array $row) use ($oltId, $pon): bool {
        $slot = monitoring_effective_olt_pon($row);

        if ($slot['olt_id'] !== $oltId) {
            return false;
        }

        return $pon === 0 || $slot['pon_port'] === $pon;
    }));
}

/**
 * PON numbers offered for one OLT: configured ports plus any PON actually
 * present in the authorized rows, so a misconfigured port is still reachable.
 *
 * @return list<int>
 */
function monitoring_pon_options(array $rows, int $oltId, int $configuredPorts = 0): array
{
    if ($oltId <= 0) {
        return [];
    }

    $pons = [];
    for ($port = 1; $port <= $configuredPorts; $port++) {
        $pons[$port] = $port;
    }

    foreach ($rows as $row) {
        $slot = monitoring_effective_olt_pon($row);
        if ($slot['olt_id'] === $oltId && $slot['pon_port'] > 0) {
            $pons[$slot['pon_port']] = $slot['pon_port'];
        }
    }

    sort($pons);

    return $pons;
}

/**
 * @return array<int, list<int>>
 */
function monitoring_pon_options_by_olt(array $rows, array $olts): array
{
    $options = [];
    foreach ($olts as $olt) {
        $oltId = (int) ($olt['id'] ?? 0);
        if ($oltId <= 0) {
            continue;
        }

        $options[$oltId] = monitoring_pon_options($rows, $oltId, (int) ($olt['pon_port_count'] ?? 0));
    }

    return $options;
}
