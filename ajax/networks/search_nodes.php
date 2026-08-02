<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/auth.php';

header('Content-Type: application/json');

if (!auth_can('networks.view')) {
    http_response_code(403);
    echo json_encode(['error' => 'Forbidden']);
    exit;
}

$term = trim((string) ($_GET['term'] ?? ''));
$limit = 20;

if ($term !== '') {
    $nodes = db_fetch_all(
        'SELECT id, name, type, is_active
         FROM nodes
         WHERE (name LIKE :term
            OR type LIKE :term)
           AND deleted_at IS NULL
         ORDER BY name
         LIMIT ' . (int) $limit,
        [':term' => '%' . $term . '%']
    );
} else {
    $nodes = db_fetch_all(
        'SELECT id, name, type, is_active
         FROM nodes
         WHERE deleted_at IS NULL
         ORDER BY name
         LIMIT ' . (int) $limit
    );
}

echo json_encode($nodes);
