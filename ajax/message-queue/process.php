<?php

declare(strict_types=1);

require_once __DIR__ . '/../../bootstrap.php';

require_once __DIR__ . '/../../helpers/message_queue.php';

auth_require_permission('email_gateway.manage');

$result = message_queue_process(50);

json_response(true, 'Queue processed: ' . $result['sent'] . ' sent, ' . $result['failed'] . ' failed.', $result);
