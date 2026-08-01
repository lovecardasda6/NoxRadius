<?php

function db_query(string $sql, array $params = []): PDOStatement
{
    $stmt = DatabaseFactory::get_db_connection()->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}

function db_fetch_all(string $sql, array $params = []): array
{
    return db_query($sql, $params)->fetchAll(PDO::FETCH_ASSOC);
}

function db_fetch_one(string $sql, array $params = []): ?array
{
    $rows = db_fetch_all($sql, $params);
    return $rows[0] ?? null;
}

function db_insert(string $table, array $data): int
{
    $cols = array_keys($data);
    $ph = ':' . implode(', :', $cols);
    $sql = sprintf('INSERT INTO %s (%s) VALUES (%s)', $table, implode(', ', $cols), $ph);
    db_query($sql, $data);
    return (int) DatabaseFactory::get_db_connection()->lastInsertId();
}

function db_update(string $table, array $data, string $where, array $params = []): int
{
    $sets = [];
    foreach (array_keys($data) as $col) {
        $sets[] = $col . ' = :' . $col;
    }
    $sql = sprintf('UPDATE %s SET %s WHERE %s', $table, implode(', ', $sets), $where);
    $all = array_merge($data, $params);
    return db_query($sql, $all)->rowCount();
}

function db_delete(string $table, string $where, array $params = []): int
{
    $sql = sprintf('DELETE FROM %s WHERE %s', $table, $where);
    return db_query($sql, $params)->rowCount();
}

function db_count(string $sql, array $params = []): int
{
    return (int) db_fetch_one($sql, $params)['count'];
}
