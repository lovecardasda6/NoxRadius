<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/auth.php';
require_once __DIR__ . '/../../helpers/csrf.php';
require_once __DIR__ . '/../../helpers/validation.php';

if (!auth_check()) {
    json_response(false, 'Session expired. Please log in again.', [], 401);
}
if (!auth_can('subscribers.view')) {
    json_response(false, 'You do not have permission to view retention interactions.', [], 403);
}

$subscriberId = (int) ($_GET['subscriber_id'] ?? 0);

if ($subscriberId <= 0) {
    json_response(false, 'Invalid subscriber.');
}

$subscriber = db_fetch_one(
    'SELECT id FROM subscribers WHERE id = :id AND deleted_at IS NULL',
    ['id' => $subscriberId]
);

if ($subscriber === null) {
    json_response(false, 'Subscriber not found.');
}

$interactions = db_fetch_all(
    'SELECT ri.id, ri.interaction_type, ri.contact_value, ri.outcome, ri.notes,
            ri.created_at, COALESCE(NULLIF(u.full_name, ""), u.username) AS logged_by
     FROM retention_interactions ri
     LEFT JOIN users u ON u.id = ri.created_by
     WHERE ri.subscriber_id = :id AND ri.deleted_at IS NULL
     ORDER BY ri.created_at DESC, ri.id DESC',
    ['id' => $subscriberId]
);

json_response(true, 'Interactions loaded.', [
    'count' => count($interactions),
    'interactions' => $interactions,
]);
