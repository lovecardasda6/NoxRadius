<?php

declare(strict_types=1);

/**
 * Subscriber self-service portal authentication helpers.
 *
 * The subscriber portal (pages/subscriber-portal/*) lets an internet
 * subscriber create their own login (email + password), link one or more of
 * their internet accounts by Account ID (ACCT-100000+id), and view each
 * account's profile, payments, and Statement of Account.
 *
 * It keeps a SEPARATE session namespace so a signed-in subscriber never
 * shares the admin/staff session and vice versa.
 */

require_once __DIR__ . '/db_helper.php';
require_once __DIR__ . '/subscribers.php';

const SUBSCRIBER_PORTAL_SESSION_USER_ID = 'sub_portal_user_id';
const SUBSCRIBER_PORTAL_SESSION_USER = 'sub_portal_user';

function sub_portal_check(): bool
{
    return isset($_SESSION[SUBSCRIBER_PORTAL_SESSION_USER_ID])
        && !empty($_SESSION[SUBSCRIBER_PORTAL_SESSION_USER_ID]);
}

function sub_portal_require(): void
{
    if (!sub_portal_check()) {
        header('Location: ' . BASE_URL . '/pages/subscriber-portal/login.php');
        exit;
    }
}

function sub_portal_user(): ?array
{
    return $_SESSION[SUBSCRIBER_PORTAL_SESSION_USER] ?? null;
}

function sub_portal_user_id(): ?int
{
    return $_SESSION[SUBSCRIBER_PORTAL_SESSION_USER_ID] ?? null;
}

function sub_portal_login(array $user): void
{
    $_SESSION[SUBSCRIBER_PORTAL_SESSION_USER_ID] = $user['id'];
    $_SESSION[SUBSCRIBER_PORTAL_SESSION_USER] = $user;
}

function sub_portal_logout(): void
{
    unset(
        $_SESSION[SUBSCRIBER_PORTAL_SESSION_USER_ID],
        $_SESSION[SUBSCRIBER_PORTAL_SESSION_USER]
    );
}

/**
 * Extract a numeric value from a raw Account ID input. Accepts "ACCT-100042",
 * "acct-100042" or a bare "100042". Returns null when nothing numeric remains.
 */
function sub_portal_parse_account_number(string $raw): ?int
{
    $digits = preg_replace('/[^0-9]/', '', $raw);

    if ($digits === '' || $digits === null) {
        return null;
    }

    return (int) $digits;
}

/**
 * Fetch one active subscriber by its public Account ID number
 * (the 100000 + id portion). Returns null when the account does not exist
 * or the subscriber record was soft-deleted.
 */
function sub_portal_find_subscriber_by_account_number(int $accountNumber): ?array
{
    $subscriberId = $accountNumber - 100000;

    if ($subscriberId < 1) {
        return null;
    }

    return db_fetch_one(
        'SELECT id, first_name, middle_name, last_name, suffix, status
         FROM subscribers
         WHERE id = :id AND deleted_at IS NULL
         LIMIT 1',
        ['id' => $subscriberId]
    );
}

/**
 * Whether the portal user already linked the given subscriber.
 */
function sub_portal_is_linked(int $portalUserId, int $subscriberId): bool
{
    $row = db_fetch_one(
        'SELECT id FROM subscriber_portal_accounts
         WHERE portal_user_id = :uid AND subscriber_id = :sid AND deleted_at IS NULL
         LIMIT 1',
        ['uid' => $portalUserId, 'sid' => $subscriberId]
    );

    return $row !== null;
}

/**
 * Link a portal user to a subscriber. Returns the new link row id.
 */
function sub_portal_link_account(int $portalUserId, int $subscriberId): int
{
    return db_insert('subscriber_portal_accounts', [
        'portal_user_id' => $portalUserId,
        'subscriber_id' => $subscriberId,
        'created_by' => $portalUserId,
    ]);
}

/**
 * All internet accounts linked to the given portal user, with plan summary.
 */
function sub_portal_linked_accounts(int $portalUserId): array
{
    return db_fetch_all(
        'SELECT s.id, s.first_name, s.middle_name, s.last_name, s.suffix,
                s.status, s.email, s.phone, s.expiration_date,
                p.name AS plan_name, p.speed AS plan_speed, p.monthly_fee AS plan_fee,
                spa.created_at AS linked_at
         FROM subscriber_portal_accounts spa
         INNER JOIN subscribers s ON s.id = spa.subscriber_id AND s.deleted_at IS NULL
         LEFT JOIN internet_plans p ON p.id = s.plan_id AND p.deleted_at IS NULL
         WHERE spa.portal_user_id = :uid AND spa.deleted_at IS NULL
         ORDER BY spa.created_at ASC, s.id ASC',
        ['uid' => $portalUserId]
    );
}

/**
 * Whether the given subscriber is linked to the given portal user AND still
 * active. Used to authorize access to an account detail page.
 */
function sub_portal_can_access_subscriber(int $portalUserId, int $subscriberId): bool
{
    return sub_portal_is_linked($portalUserId, $subscriberId);
}
