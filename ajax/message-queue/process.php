<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/auth.php';
require_once __DIR__ . '/../../helpers/validation.php';
require_once __DIR__ . '/../../helpers/message_queue.php';

auth_require_permission('email_gateway.manage');

$result = message_queue_process(50);

json_response(true, 'Queue processed: ' . $result['sent'] . ' sent, ' . $result['failed'] . ' failed.', $result);
