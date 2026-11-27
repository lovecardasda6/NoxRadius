<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

auth_logout();

header('Location: ' . BASE_URL . '/login.php');
exit;
