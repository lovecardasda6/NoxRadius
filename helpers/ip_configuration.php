<?php

declare(strict_types=1);

function ip_config_list(): array
{
    return db_fetch_all(
        'SELECT id, cidr, ip_range_from, ip_range_to, notes, created_at, updated_at
         FROM ip_configurations
         WHERE deleted_at IS NULL
         ORDER BY cidr'
    );
}

function ip_config_get(int $id): ?array
{
    return db_fetch_one(
        'SELECT id, cidr, ip_range_from, ip_range_to, notes, created_at, updated_at
         FROM ip_configurations
         WHERE id = :id AND deleted_at IS NULL',
        ['id' => $id]
    );
}

function ip_config_save(array $data, int $id = 0): int
{
    if ($id > 0) {
        db_update('ip_configurations', audit_update_columns($data), 'id = :id', ['id' => $id]);
        return $id;
    }

    return db_insert('ip_configurations', audit_add_columns($data));
}

function ip_config_delete(int $id, ?string $remarks = null): int
{
    return soft_delete('ip_configurations', $id, $remarks);
}

function ip_config_note_list(int $ipConfigId): array
{
    return db_fetch_all(
        'SELECT id, ip_configuration_id, cidr, ip_range_from, ip_range_to, notes, sort_order
         FROM ip_configuration_notes
         WHERE ip_configuration_id = :pid AND deleted_at IS NULL
         ORDER BY sort_order ASC, id ASC',
        ['pid' => $ipConfigId]
    );
}

function ip_config_note_get(int $id): ?array
{
    return db_fetch_one(
        'SELECT id, ip_configuration_id, cidr, ip_range_from, ip_range_to, notes, sort_order
         FROM ip_configuration_notes
         WHERE id = :id AND deleted_at IS NULL',
        ['id' => $id]
    );
}

function ip_config_note_save(array $data, int $id = 0): int
{
    if ($id > 0) {
        db_update('ip_configuration_notes', audit_update_columns($data), 'id = :id', ['id' => $id]);
        return $id;
    }

    $max = (int) (db_fetch_one(
        'SELECT COALESCE(MAX(sort_order), 0) + 1 AS next_order
         FROM ip_configuration_notes
         WHERE ip_configuration_id = :pid AND deleted_at IS NULL',
        ['pid' => (int) $data['ip_configuration_id']]
    )['next_order'] ?? 1);

    $data['sort_order'] = $max;
    return db_insert('ip_configuration_notes', audit_add_columns($data));
}

function ip_config_note_delete(int $id, ?string $remarks = null): int
{
    return soft_delete('ip_configuration_notes', $id, $remarks);
}

function ip_config_note_move(int $id, string $direction): bool
{
    $note = ip_config_note_get($id);
    if ($note === null) {
        return false;
    }

    $pid = (int) $note['ip_configuration_id'];
    $order = (int) $note['sort_order'];

    $sql = $direction === 'up'
        ? 'SELECT id, sort_order
           FROM ip_configuration_notes
           WHERE ip_configuration_id = :pid AND deleted_at IS NULL AND sort_order < :o
           ORDER BY sort_order DESC, id DESC LIMIT 1'
        : 'SELECT id, sort_order
           FROM ip_configuration_notes
           WHERE ip_configuration_id = :pid AND deleted_at IS NULL AND sort_order > :o
           ORDER BY sort_order ASC, id ASC LIMIT 1';

    $neighbor = db_fetch_one($sql, ['pid' => $pid, 'o' => $order]);
    if ($neighbor === null) {
        return false;
    }

    db_update('ip_configuration_notes', ['sort_order' => $order], 'id = :id', ['id' => (int) $neighbor['id']]);
    db_update('ip_configuration_notes', ['sort_order' => (int) $neighbor['sort_order']], 'id = :id', ['id' => $id]);
    return true;
}
