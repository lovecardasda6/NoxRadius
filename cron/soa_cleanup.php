<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('This script is CLI-only.');
}

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/message_queue.php';

$dir = __DIR__ . '/../resources/uploads/soa';

if (!is_dir($dir)) {
    echo '[' . date('Y-m-d H:i:s') . '] SOA cleanup: directory does not exist.' . PHP_EOL;
    exit(0);
}

$utoff = strtotime('-30 days');
$deleted = 0;
$failed = 0;

$files = glob($dir . '/SOA-*.pdf');
foreach ($files as $file) {
    if (!is_file($file)) {
        continue;
    }
    if (filemtime($file) < $utoff) {
        if (unlink($file)) {
            $deleted++;
        } else {
            $failed++;
        }
    }
}

echo '[' . date('Y-m-d H:i:s') . '] SOA cleanup: ' . $deleted . ' deleted, ' . $failed . ' failed.' . PHP_EOL;
exit(0);
