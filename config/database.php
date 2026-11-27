<?php

require_once __DIR__ . '/../helpers/db_helper.php';

class MySQLToSQLitePDO extends PDO
{
}

class DatabaseFactory
{
    private static ?PDO $connection = null;

    public static function get_db_connection(): PDO
    {
        if (self::$connection !== null) {
            return self::$connection;
        }

        $config = require __DIR__ . '/config.php';
        $db = $config['database'];

        $driver = $db['driver'] ?? 'mysql';

        if ($driver === 'sqlite') {
            $dsn = 'sqlite:' . $db['database'];
        } else {
            $dsn = sprintf('mysql:host=%s;dbname=%s;charset=utf8mb4', $db['host'], $db['database']);
        }

        self::$connection = new MySQLToSQLitePDO($dsn, $db['username'] ?? null, $db['password'] ?? null);
        self::$connection->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        if ($driver === 'sqlite') {
            self::$connection->exec('PRAGMA foreign_keys = ON');
        }

        return self::$connection;
    }
}
