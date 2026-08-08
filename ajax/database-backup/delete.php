<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/auth.php';
require_once __DIR__ . '/../../helpers/csrf.php';
require_once __DIR__ . '/../../helpers/validation.php';
require_once __DIR__ . '/../../helpers/database_backup.php';

auth_require_permission('backups.manage');
csrf_require();

$id = (int) ($_POST['id'] ?? 0);

if ($id <= 0 || !db_backup_delete($id)) {
    json_response(false, 'Backup record not found.');
}

json_response(true, 'Backup deleted.');
