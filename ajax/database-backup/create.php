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

$input = trim_inputs($_POST);
$notes = (string) ($input['notes'] ?? '');

$result = db_backup_create($notes);

json_response($result['success'], $result['message'], ['id' => $result['id']]);
