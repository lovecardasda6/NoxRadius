<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/csrf.php';
require_once __DIR__ . '/../../helpers/validation.php';
require_once __DIR__ . '/../../helpers/subscriber_portal.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(false, 'Method not allowed.', [], 405);
}

if (!sub_portal_check()) {
    json_response(false, 'Your session has expired. Please sign in again.', [], 401);
}

csrf_require();

$portalUserId = (int) sub_portal_user_id();
$input = trim_inputs($_POST);
$raw = (string) ($input['account_id'] ?? '');

if ($raw === '') {
    json_response(false, 'Account ID is required.');
}

$accountNumber = sub_portal_parse_account_number($raw);

if ($accountNumber === null || $accountNumber <= 100000) {
    json_response(false, 'Enter a valid Account ID number, e.g. ACCT-100001.');
}

$subscriber = sub_portal_find_subscriber_by_account_number($accountNumber);

if ($subscriber === null) {
    json_response(false, 'No subscriber account was found for that Account ID.');
}

$subscriberId = (int) $subscriber['id'];

if (sub_portal_is_linked($portalUserId, $subscriberId)) {
    json_response(
        false,
        subscriber_full_name($subscriber) . ' (' . subscriber_account_id($subscriberId) . ') is already added to your portal.'
    );
}

try {
    sub_portal_link_account($portalUserId, $subscriberId);
} catch (Throwable $e) {
    error_log('subscriber portal add_account failed: ' . $e->getMessage());
    json_response(false, 'Unable to add the account right now. Please try again.', [], 500);
}

json_response(true, 'Account added successfully.', [
    'subscriber_id' => $subscriberId,
    'account_id' => subscriber_account_id($subscriberId),
    'name' => subscriber_full_name($subscriber),
]);
