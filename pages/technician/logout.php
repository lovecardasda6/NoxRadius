<?php

declare(strict_types=1);

require_once __DIR__ . '/../../bootstrap.php';

require_once __DIR__ . '/../../helpers/technician.php';

tech_logout();

header('Location: ' . BASE_URL . '/pages/technician/login.php');
exit;
