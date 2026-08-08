<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/auth.php';
require_once __DIR__ . '/../../helpers/database_backup.php';

auth_require_permission('backups.manage');

$id = (int) ($_GET['id'] ?? 0);
$backup = db_backup_get($id);

if ($backup === null) {
    http_response_code(404);
    exit('Backup record not found.');
}

$path = (string) ($backup['file_path'] ?? '');

if ($path === '' || !is_file($path)) {
    http_response_code(404);
    exit('Backup file is missing.');
}

header('Content-Type: application/sql; charset=utf-8');
header('Content-Disposition: attachment; filename="' . basename($path) . '"');
header('Content-Length: ' . (string) filesize($path));
header('Cache-Control: private, max-age=0, must-revalidate');
header('Pragma: public');
header('X-Content-Type-Options: nosniff');

readfile($path);
exit;
