<?php

declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/audit.php';

function freeradius_username(array $subscriber): string
{
    if (($subscriber['auth_type'] ?? 'pppoe') === 'ipoe') {
        $mac = strtoupper(str_replace('-', ':', trim((string) ($subscriber['mac_address'] ?? ''))));

        return $mac !== '' ? $mac : (string) $subscriber['pppoe_username'];
    }

    return (string) $subscriber['pppoe_username'];
}

function freeradius_plan_rate(?array $plan): ?string
{
    if ($plan === null) {
        return null;
    }

    $speed = strtolower(trim((string) ($plan['speed'] ?? '')));
    if ($speed === '' || preg_match('/([0-9]+(?:\.[0-9]+)?)\s*(k|m|g)?/', $speed, $m) !== 1) {
        return null;
    }

    $unit = match (strtolower($m[2] ?? 'm')) {
        'k' => 'k',
        'g' => 'G',
        default => 'M',
    };

    return $m[1] . $unit . '/' . $m[1] . $unit;
}

function freeradius_alternate_username(array $subscriber): ?string
{
    if (($subscriber['auth_type'] ?? 'pppoe') === 'ipoe') {
        $u = trim((string) ($subscriber['pppoe_username'] ?? ''));

        return $u !== '' ? $u : null;
    }

    $mac = strtoupper(str_replace('-', ':', trim((string) ($subscriber['mac_address'] ?? ''))));

    return $mac !== '' ? $mac : null;
}

function freeradius_subscriber_check_attributes(array $subscriber): array
{
    if (empty($subscriber['id'])) {
        return [];
    }

    return db_fetch_all(
        'SELECT id, attribute_name, op, value
         FROM subscriber_check
         WHERE subscriber_id = :subId AND deleted_at IS NULL
         ORDER BY id',
        ['subId' => (int) $subscriber['id']]
    ) ?: [];
}

function freeradius_plan_check_attributes(?array $plan): array
{
    if ($plan === null || empty($plan['id'])) {
        return [];
    }

    return db_fetch_all(
        'SELECT id, attribute_name, op, value
         FROM internet_plan_check
         WHERE internet_plan_id = :planId AND deleted_at IS NULL
         ORDER BY id',
        ['planId' => (int) $plan['id']]
    ) ?: [];
}

function freeradius_plan_reply_attributes(?array $plan): array
{
    if ($plan === null || empty($plan['id'])) {
        return [];
    }

    return db_fetch_all(
        'SELECT id, attribute_name, op, value
         FROM internet_plan_reply
         WHERE internet_plan_id = :planId AND deleted_at IS NULL
         ORDER BY id',
        ['planId' => (int) $plan['id']]
    ) ?: [];
}

function freeradius_subscriber_reply_attributes(array $subscriber): array
{
    if (empty($subscriber['id'])) {
        return [];
    }

    return db_fetch_all(
        'SELECT id, attribute_name, op, value, is_removed
         FROM subscriber_reply
         WHERE subscriber_id = :subId AND deleted_at IS NULL
         ORDER BY id',
        ['subId' => (int) $subscriber['id']]
    ) ?: [];
}

function freeradius_reject_apply(string $username): void
{
    $username = trim($username);
    if ($username === '') {
        return;
    }

    freeradius_reject_clear($username);

    db_insert('radcheck', audit_add_columns([
        'username' => $username,
        'attribute' => 'Auth-Type',
        'op' => ':=',
        'value' => 'Reject',
    ]));
}

function freeradius_reject_clear(string $username): void
{
    $username = trim($username);
    if ($username === '') {
        return;
    }

    db_delete('radcheck', 'username = :u AND attribute = :attr', ['u' => $username, 'attr' => 'Auth-Type']);
}

function freeradius_sync_subscriber(array $subscriber): array
{
    $username = freeradius_username($subscriber);

    $toRemove = array_values(array_unique(array_filter([
        $username,
        trim((string) ($subscriber['radius_username'] ?? '')),
        freeradius_alternate_username($subscriber),
    ])));

    foreach ($toRemove as $u) {
        db_delete('radcheck', 'username = :u', ['u' => $u]);
        db_delete('radreply', 'username = :u', ['u' => $u]);
    }

    $plan = null;
    if (($subscriber['plan_id'] ?? null) !== null) {
        $plan = db_fetch_one(
            'SELECT * FROM internet_plans WHERE id = :id AND deleted_at IS NULL',
            ['id' => (int) $subscriber['plan_id']]
        );
    }

    $checks = [];
    $replies = [];

    if (($subscriber['auth_type'] ?? 'pppoe') === 'ipoe') {
        $checks[] = ['username' => $username, 'attribute' => 'Auth-Type', 'op' => ':=', 'value' => 'Accept'];
        $mac = strtoupper(str_replace('-', ':', trim((string) ($subscriber['mac_address'] ?? ''))));
        if ($mac !== '') {
            $checks[] = ['username' => $username, 'attribute' => 'Calling-Station-Id', 'op' => ':=', 'value' => $mac];
        }
    } else {
        $checks[] = [
            'username' => $username,
            'attribute' => 'Cleartext-Password',
            'op' => ':=',
            'value' => (string) $subscriber['radius_password'],
        ];
        $sim = (int) ($subscriber['simultaneous_use'] ?? 1);
        if ($sim > 0) {
            $checks[] = ['username' => $username, 'attribute' => 'Simultaneous-Use', 'op' => ':=', 'value' => (string) $sim];
        }
    }

    $replyRows = [];
    $rate = freeradius_plan_rate($plan);
    if ($rate !== null) {
        $replyRows['Mikrotik-Rate-Limit'] = ['username' => $username, 'attribute' => 'Mikrotik-Rate-Limit', 'op' => '=', 'value' => $rate];
    }

    $subscriberReplyRows = freeradius_subscriber_reply_attributes($subscriber);
    $subscriberReplyNames = array_unique(array_column($subscriberReplyRows, 'attribute_name'));

    foreach (freeradius_plan_reply_attributes($plan) as $row) {
        if (in_array($row['attribute_name'], $subscriberReplyNames, true)) {
            continue;
        }
        $replyRows[$row['attribute_name']] = [
            'username' => $username,
            'attribute' => $row['attribute_name'],
            'op' => $row['op'],
            'value' => $row['value'],
        ];
    }

    foreach ($subscriberReplyRows as $row) {
        if ((int) $row['is_removed'] === 1) {
            unset($replyRows[$row['attribute_name']]);
            continue;
        }
        $replyRows[$row['attribute_name']] = [
            'username' => $username,
            'attribute' => $row['attribute_name'],
            'op' => $row['op'],
            'value' => $row['value'],
        ];
    }

    foreach ($replyRows as $row) {
        db_insert('radreply', audit_add_columns($row));
    }

    $checkRows = [];
    foreach ($checks as $row) {
        $checkRows[$row['attribute']] = $row;
    }

    foreach (freeradius_plan_check_attributes($plan) as $row) {
        $checkRows[$row['attribute_name']] = [
            'username' => $username,
            'attribute' => $row['attribute_name'],
            'op' => $row['op'],
            'value' => $row['value'],
        ];
    }

    foreach (freeradius_subscriber_check_attributes($subscriber) as $row) {
        $checkRows[$row['attribute_name']] = [
            'username' => $username,
            'attribute' => $row['attribute_name'],
            'op' => $row['op'],
            'value' => $row['value'],
        ];
    }

    // The billing-managed expiration date is authoritative: when the
    // subscriber has one, push it as a FreeRADIUS Expiration check item so
    // the NAS rejects expired accounts. Inserted last so it wins over any
    // plan/subscriber Expiration attribute.
    $expiration = trim((string) ($subscriber['expiration_date'] ?? ''));
    if ($expiration !== '') {
        $checkRows['Expiration'] = [
            'username' => $username,
            'attribute' => 'Expiration',
            'op' => ':=',
            'value' => $expiration,
        ];
    }

    // Suspended accounts are hard-rejected at the NAS regardless of any other
    // check item (overrides the IPoE Auth-Type := Accept above). Renewals set
    // the status back to active before re-syncing, which drops this row.
    if (($subscriber['status'] ?? '') === 'suspended') {
        $checkRows['Auth-Type'] = [
            'username' => $username,
            'attribute' => 'Auth-Type',
            'op' => ':=',
            'value' => 'Reject',
        ];
    }

    foreach ($checkRows as $row) {
        db_insert('radcheck', audit_add_columns($row));
    }

    db_update('subscribers', audit_update_columns(['radius_username' => $username]), 'id = :id', ['id' => (int) $subscriber['id']]);

    return [
        'username' => $username,
        'auth_type' => (string) ($subscriber['auth_type'] ?? 'pppoe'),
        'checks' => count($checkRows),
        'replies' => count($replyRows),
    ];
}
