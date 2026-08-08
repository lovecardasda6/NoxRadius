<?php

declare(strict_types=1);

require_once __DIR__ . '/db_helper.php';
require_once __DIR__ . '/audit.php';

/**
 * Absolute path to the backup storage folder (created on demand).
 */
function db_backup_dir(): string
{
    $dir = __DIR__ . '/../resources/uploads/backups';

    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }

    return realpath($dir) ?: $dir;
}

/**
 * Active database driver name: 'mysql' or 'sqlite'.
 */
function db_backup_driver(): string
{
    $pdo = DatabaseFactory::get_db_connection();

    return strtolower((string) $pdo->getAttribute(PDO::ATTR_DRIVER_NAME));
}

/**
 * All base tables in the current database.
 */
function db_backup_tables(string $driver): array
{
    if ($driver === 'sqlite') {
        return array_column(
            db_fetch_all("SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%' ORDER BY name"),
            'name'
        );
    }

    return array_column(
        db_fetch_all(
            'SELECT TABLE_NAME AS t FROM information_schema.TABLES
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_TYPE = "BASE TABLE" ORDER BY TABLE_NAME'
        ),
        't'
    );
}

/**
 * Column names of a table, in declaration order.
 */
function db_backup_table_columns(string $driver, string $table): array
{
    if ($driver === 'sqlite') {
        return array_column(db_fetch_all('PRAGMA table_info(' . $table . ')'), 'name');
    }

    return array_column(db_fetch_all('SHOW COLUMNS FROM `' . $table . '`'), 'Field');
}

/**
 * CREATE TABLE statement for a table, in the native dialect.
 */
function db_backup_create_table_sql(string $driver, string $table): string
{
    if ($driver === 'sqlite') {
        $row = db_fetch_one(
            "SELECT sql FROM sqlite_master WHERE type = 'table' AND name = :name",
            ['name' => $table]
        );

        return (string) ($row['sql'] ?? '');
    }

    $row = db_fetch_one('SHOW CREATE TABLE `' . $table . '`');

    return (string) ($row['Create Table'] ?? '');
}

/**
 * Escape a value into a SQL literal (NULL / number / quoted string).
 */
function db_backup_quote_value(mixed $value): string
{
    if ($value === null) {
        return 'NULL';
    }

    if (is_int($value) || is_float($value)) {
        return (string) $value;
    }

    return DatabaseFactory::get_db_connection()->quote((string) $value);
}

/**
 * Generate a full SQL dump of the current database.
 *
 * @return array{success: bool, content: string, tables: int, bytes: int, message: string}
 */
function db_backup_dump(): array
{
    try {
        $driver = db_backup_driver();
        $tables = db_backup_tables($driver);
        $out = [];
        $out[] = '-- NoxRadius database backup';
        $out[] = '-- Generated: ' . date('Y-m-d H:i:s');
        $out[] = '-- Driver: ' . $driver;
        $out[] = '-- Tables: ' . count($tables);
        $out[] = '';

        if ($driver === 'mysql') {
            $out[] = 'SET FOREIGN_KEY_CHECKS = 0;';
            $out[] = '';
        }

        foreach ($tables as $table) {
            $id = $driver === 'sqlite' ? '"' . $table . '"' : '`' . $table . '`';
            $out[] = '--';
            $out[] = '-- Table: ' . $table;
            $out[] = '--';
            $out[] = 'DROP TABLE IF EXISTS ' . $id . ';';
            $out[] = rtrim((string) db_backup_create_table_sql($driver, $table), ';') . ';';
            $out[] = '';

            $rows = db_fetch_all('SELECT * FROM ' . $id);

            if (count($rows) === 0) {
                continue;
            }

            $cols = db_backup_table_columns($driver, $table);
            $colList = implode(', ', array_map(
                fn (string $c): string => $driver === 'sqlite' ? '"' . $c . '"' : '`' . $c . '`',
                $cols
            ));

            $values = [];
            foreach ($rows as $row) {
                $vals = [];
                foreach ($cols as $col) {
                    $vals[] = db_backup_quote_value($row[$col] ?? null);
                }
                $values[] = '(' . implode(', ', $vals) . ')';
            }

            $out[] = 'INSERT INTO ' . $id . ' (' . $colList . ') VALUES' . "\n" . implode(",\n", $values) . ';';
            $out[] = '';
        }

        if ($driver === 'mysql') {
            $out[] = 'SET FOREIGN_KEY_CHECKS = 1;';
            $out[] = '';
        }

        $content = implode("\n", $out);

        return [
            'success' => true,
            'content' => $content,
            'tables' => count($tables),
            'bytes' => strlen($content),
            'message' => '',
        ];
    } catch (Throwable $e) {
        return [
            'success' => false,
            'content' => '',
            'tables' => 0,
            'bytes' => 0,
            'message' => $e->getMessage(),
        ];
    }
}

/**
 * Human-readable byte size.
 */
function db_backup_format_bytes(int $bytes): string
{
    if ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 2) . ' MB';
    }

    if ($bytes >= 1024) {
        return number_format($bytes / 1024, 1) . ' KB';
    }

    return $bytes . ' B';
}

/**
 * Create a backup snapshot: dump the database to disk and register it.
 *
 * @return array{success: bool, id: int, file_name: string, message: string}
 */
function db_backup_create(?string $notes = null): array
{
    $dump = db_backup_dump();

    if (!$dump['success']) {
        return [
            'success' => false,
            'id' => 0,
            'file_name' => '',
            'message' => 'Backup failed: ' . $dump['message'],
        ];
    }

    $driver = db_backup_driver();
    $fileName = 'noxradius_' . date('Ymd_His') . '_' . $driver . '.sql';
    $filePath = db_backup_dir() . DIRECTORY_SEPARATOR . $fileName;

    if (@file_put_contents($filePath, $dump['content']) === false) {
        return [
            'success' => false,
            'id' => 0,
            'file_name' => $fileName,
            'message' => 'Unable to write backup file to storage.',
        ];
    }

    $id = db_insert('db_backups', audit_add_columns([
        'file_name' => $fileName,
        'file_path' => $filePath,
        'file_size' => $dump['bytes'],
        'table_count' => $dump['tables'],
        'format' => $driver,
        'status' => 'success',
        'notes' => $notes !== null && trim($notes) !== '' ? mb_substr(trim($notes), 0, 255) : null,
    ]));

    audit_log(
        'database_backups',
        'add',
        'Created database backup ' . $fileName
            . ' (' . $dump['tables'] . ' tables, ' . db_backup_format_bytes($dump['bytes']) . ')',
        null,
        ['file_name' => $fileName, 'size' => $dump['bytes'], 'tables' => $dump['tables']]
    );

    return [
        'success' => true,
        'id' => $id,
        'file_name' => $fileName,
        'message' => 'Database backup created ('
            . $dump['tables'] . ' tables, ' . db_backup_format_bytes($dump['bytes']) . ').',
    ];
}

/**
 * Recent backup records, newest first.
 */
function db_backup_list(): array
{
    return db_fetch_all(
        'SELECT b.*, u.full_name AS created_by_name
         FROM db_backups b
         LEFT JOIN users u ON u.id = b.created_by
         WHERE b.deleted_at IS NULL
         ORDER BY b.created_at DESC, b.id DESC'
    );
}

/**
 * A single non-deleted backup record, or null.
 */
function db_backup_get(int $id): ?array
{
    return db_fetch_one(
        'SELECT * FROM db_backups WHERE id = :id AND deleted_at IS NULL',
        ['id' => $id]
    );
}

/**
 * Soft-delete a backup record and remove its file from storage.
 */
function db_backup_delete(int $id): bool
{
    $backup = db_backup_get($id);

    if ($backup === null) {
        return false;
    }

    $path = (string) ($backup['file_path'] ?? '');

    if ($path !== '' && is_file($path)) {
        @unlink($path);
    }

    soft_delete('db_backups', $id, 'Deleted via Database Backup menu');

    audit_log(
        'database_backups',
        'delete',
        'Deleted database backup ' . $backup['file_name'],
        ['file_name' => $backup['file_name'], 'size' => (int) ($backup['file_size'] ?? 0)],
        null
    );

    return true;
}
