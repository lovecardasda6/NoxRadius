<?php

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../helpers/env.php';

load_env(__DIR__ . '/../.env');

if (!defined('BASE_URL')) {
    define('BASE_URL', env('APP_URL', '/NoxRadius'));
}

return [
    'database' => [
        'driver' => env('DB_DRIVER', 'mysql'),
        'host' => env('DB_HOST', '127.0.0.1'),
        'database' => env('DB_DATABASE', 'noxradius'),
        'username' => env('DB_USERNAME', 'root'),
        'password' => env('DB_PASSWORD', ''),
    ],
    'base_url' => env('APP_URL', '/NoxRadius'),
    'timezone' => env('APP_TIMEZONE', 'Asia/Manila'),
];
