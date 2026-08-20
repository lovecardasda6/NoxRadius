<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/auth.php';
require_once __DIR__ . '/../../helpers/csrf.php';
require_once __DIR__ . '/../../helpers/validation.php';
require_once __DIR__ . '/../../helpers/payments.php';

auth_require_permission('payments.reconcile');
csrf_require();

$term = trim((string) ($_GET['term'] ?? ''));
$limit = max(1, min(500, (int) ($_GET['limit'] ?? 200)));
$category = trim((string) ($_GET['category'] ?? ''));

json_response(true, '', ['subscribers' => payment_subscriber_search($term, $limit, $category)]);
