<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/technician.php';

tech_require();

$id = (int) ($_GET['id'] ?? 0);

if ($id <= 0) {
    header('Location: tickets.php');
    exit;
}

$ticket = db_fetch_one(
    'SELECT id, type, category FROM tickets WHERE id = :id AND deleted_at IS NULL',
    ['id' => $id]
);

if ($ticket === null) {
    header('Location: tickets.php');
    exit;
}

$type = $ticket['type'] ?? 'repair';
$category = $ticket['category'] ?? '';

if ($category === 'internal') {
    header('Location: ticket-internal.php?id=' . $id);
} elseif ($type === 'install') {
    header('Location: ticket-install.php?id=' . $id);
} else {
    header('Location: ticket-repair.php?id=' . $id);
}
exit;
