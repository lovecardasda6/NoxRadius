<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/auth.php';
require_once __DIR__ . '/../../helpers/subscribers.php';

header('Content-Type: application/json');

if (!auth_can('networks.view') && !auth_can('subscribers.view')) {
    http_response_code(403);
    echo json_encode(['error' => 'Forbidden']);
    exit;
}

$term = trim((string) ($_GET['term'] ?? ''));
$limit = 20;

$params = [];
$like = '';
if ($term !== '') {
    $like = 'AND (s.first_name LIKE :term OR s.middle_name LIKE :term OR s.last_name LIKE :term OR s.pppoe_username LIKE :term';
    $params['term'] = '%' . $term . '%';
    if (is_numeric($term)) {
        $termId = ((int) $term) - 100000;
        if ($termId > 0) {
            $like .= ' OR s.id = :termId';
            $params['termId'] = $termId;
        }
    }
    $like .= ')';
}

$rows = db_fetch_all(
    "SELECT s.id, s.first_name, s.middle_name, s.last_name, s.suffix, s.pppoe_username, s.status
     FROM subscribers s
     LEFT JOIN subscriber_onu so ON so.subscriber_id = s.id
     WHERE s.deleted_at IS NULL
       AND so.id IS NULL
       $like
     ORDER BY s.last_name, s.first_name
     LIMIT " . (int) $limit,
    $params
);

$result = [];
foreach ($rows as $r) {
    $result[] = [
        'id' => (int) $r['id'],
        'account_id' => 100000 + (int) $r['id'],
        'name' => subscriber_full_name($r),
        'pppoe_username' => $r['pppoe_username'],
        'status' => $r['status'],
    ];
}

echo json_encode($result);