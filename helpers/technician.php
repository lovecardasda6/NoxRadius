<?php

declare(strict_types=1);

/**
 * Technician (field leader) portal authentication & PIN helpers.
 *
 * The technician portal (pages/technician/*) is a dedicated, PWA-friendly
 * experience for field leaders. It runs off the SAME users table (reusing the
 * existing employee roles) but keeps a SEPARATE session namespace so a field
 * leader signed in through the mobile portal does not inherit the full admin
 * session and vice versa.
 */

require_once __DIR__ . '/permissions.php';

const TECH_SESSION_USER_ID = 'tech_user_id';
const TECH_SESSION_USER = 'tech_user';

const TECH_ALLOWED_ROLES = ['field_leader'];

function tech_check(): bool
{
    return isset($_SESSION[TECH_SESSION_USER_ID]) && !empty($_SESSION[TECH_SESSION_USER_ID]);
}

function tech_require(): void
{
    if (!tech_check()) {
        header('Location: ' . BASE_URL . '/pages/technician/login.php');
        exit;
    }
}

function tech_user(): ?array
{
    return $_SESSION[TECH_SESSION_USER] ?? null;
}

function tech_user_id(): ?int
{
    return $_SESSION[TECH_SESSION_USER_ID] ?? null;
}

function tech_user_role(): ?string
{
    return $_SESSION[TECH_SESSION_USER]['role'] ?? null;
}

/**
 * Whether the technician portal session is a team login (teams table) rather
 * than a user (field_leader) login. Team sessions carry a `team_id` marker.
 */
function tech_is_team(): bool
{
    return !empty($_SESSION[TECH_SESSION_USER]['team_id'] ?? null);
}

/** The team id for a team portal session, or null for a user session. */
function tech_team_id(): ?int
{
    $tid = $_SESSION[TECH_SESSION_USER]['team_id'] ?? null;
    return $tid !== null ? (int) $tid : null;
}

/**
 * Permission check for the technician portal session (mirrors auth_can but
 * evaluates the field leader's own session/role).
 */
function tech_can(string $permission): bool
{
    if (!tech_check()) {
        return false;
    }

    $perms = role_permissions_from_db((string) tech_user_role());

    if (in_array('*', $perms, true)) {
        return true;
    }

    return in_array($permission, $perms, true);
}

function tech_require_permission(string $permission): void
{
    if (!tech_can($permission)) {
        http_response_code(403);
        exit('Forbidden');
    }
}

function tech_login(array $user): void
{
    $_SESSION[TECH_SESSION_USER_ID] = $user['id'];
    $_SESSION[TECH_SESSION_USER] = $user;
}

function tech_logout(): void
{
    unset($_SESSION[TECH_SESSION_USER_ID], $_SESSION[TECH_SESSION_USER]);
}

/** Hash a 4-6 digit PIN before storing it. */
function tech_pin_hash(string $pin): string
{
    return password_hash($pin, PASSWORD_DEFAULT);
}

/** Verify a submitted PIN against the stored hash. */
function tech_pin_verify(string $pin, ?string $hash): bool
{
    if ($hash === null || $hash === '') {
        return false;
    }
    return password_verify($pin, (string) $hash);
}