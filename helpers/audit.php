<?php

function audit_actor(): ?array
{
    // Admin portal session takes precedence. Fall back to the technician
    // (field leader) portal session so tech-portal actions are recorded
    // with the acting user instead of "system".
    if (function_exists('auth_user') && auth_user() !== null) {
        return auth_user();
    }
    if (function_exists('tech_user') && tech_user() !== null) {
        return tech_user();
    }
    return null;
}

function audit_log(
    string $module,
    string $action,
    string $description,
    array|string|null $prevRecord = null,
    array|string|null $newRecord = null
): void {
    $user = audit_actor();

    db_insert('audit_logs', [
        'user_id' => $user['id'] ?? null,
        'username' => $user['username'] ?? 'system',
        'module' => $module,
        'action' => $action,
        'description' => $description,
        'prev_record' => $prevRecord !== null ? json_encode($prevRecord) : null,
        'new_record' => $newRecord !== null ? json_encode($newRecord) : null,
    ]);
}

function audit_encode(array $record): string
{
    return json_encode($record, JSON_UNESCAPED_UNICODE);
}

function audit_created_by(): ?int
{
    return auth_user_id();
}

function audit_add_columns(array $data): array
{
    $data['created_by'] = auth_user_id();
    return $data;
}

function audit_update_columns(array $data): array
{
    $data['updated_by'] = auth_user_id();
    return $data;
}

function soft_delete(string $table, int $id, ?string $remarks = null): int
{
    $data = [
        'deleted_by' => auth_user_id(),
        'deleted_at' => date('Y-m-d H:i:s'),
        'deleted_remarks' => $remarks !== null && $remarks !== '' ? $remarks : null,
    ];
    return db_update($table, $data, 'id = :id AND deleted_at IS NULL', ['id' => $id]);
}
