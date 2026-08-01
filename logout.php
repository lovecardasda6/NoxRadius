<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/helpers/auth.php';

auth_logout();

header('Location: ' . BASE_URL . '/login.php');
exit;
