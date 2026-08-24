<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../helpers/subscriber_portal.php';

sub_portal_logout();

header('Location: ' . BASE_URL . '/pages/subscriber-portal/login.php');
exit;
