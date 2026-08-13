<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../helpers/technician.php';

tech_require();

header('Location: ' . BASE_URL . '/pages/technician/dashboard.php');
exit;