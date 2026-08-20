<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('This script is CLI-only.');
}

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/message_queue.php';

$batchSize = isset($argv[1]) ? max(1, (int) $argv[1]) : 20;

$result = message_queue_process($batchSize);

$duration = (int) round((microtime(true) - ($_SERVER['REQUEST_TIME_FLOAT'] ?? microtime(true))) * 1000);

echo '[' . date('Y-m-d H:i:s') . '] Queue processed: '
    . $result['sent'] . ' sent, ' . $result['failed'] . ' failed'
    . ' (' . $result['processed'] . ' total) in ' . $duration . ' ms' . PHP_EOL;

exit(0);
