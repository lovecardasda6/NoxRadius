<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/auth.php';

header('Content-Type: application/json');

auth_require_permission('users.manage');

$term = trim((string) ($_GET['term'] ?? ''));
$currentUserId = (int) ($_GET['current_user_id'] ?? 0);

$sql = 'SELECT e.id, e.first_name, e.last_name, e.position, e.branch_id, e.user_id,
               b.name AS branch_name
        FROM employees e
        LEFT JOIN branches b ON b.id = e.branch_id
        WHERE e.deleted_at IS NULL
          AND e.status = "active"
          AND (e.user_id IS NULL OR e.user_id = :uid)
          AND (e.first_name LIKE :term
               OR e.last_name LIKE :term
               OR CONCAT(e.first_name, " ", e.last_name) LIKE :term
               OR COALESCE(b.name, "") LIKE :term)
        ORDER BY e.last_name, e.first_name
        LIMIT 50';

$employees = db_fetch_all($sql, [
    'uid' => $currentUserId,
    'term' => '%' . $term . '%',
]);

echo json_encode($employees);
