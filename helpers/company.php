<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/db_helper.php';

if (!function_exists('company_config')) {
    function company_config(): ?array
    {
        return db_fetch_one(
            'SELECT * FROM company_info WHERE deleted_at IS NULL ORDER BY id ASC LIMIT 1'
        );
    }
}

if (!function_exists('company_config_save')) {
    function company_config_save(array $data): int
    {
        $existing = company_config();

        if ($existing) {
            db_update('company_info', $data, 'id = :id AND deleted_at IS NULL', ['id' => (int) $existing['id']]);
            return (int) $existing['id'];
        }

        return db_insert('company_info', $data);
    }
}

if (!function_exists('company_name')) {
    function company_name(): string
    {
        static $name = null;
        if ($name === null) {
            $config = company_config();
            $name = $config !== null && trim((string) $config['company_name']) !== ''
                ? trim((string) $config['company_name'])
                : 'NoxRadius';
        }
        return $name;
    }
}

if (!function_exists('company_logo')) {
    function company_logo(): string
    {
        static $logo = null;
        if ($logo === null) {
            $config = company_config();
            $logo = $config !== null ? (string) ($config['company_logo'] ?? '') : '';
        }
        return $logo;
    }
}
