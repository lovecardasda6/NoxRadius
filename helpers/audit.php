<?php

function audit_log(
    string $module,
    string $action,
    string $description,
    array|string|null $prevRecord = null,
    array|string|null $newRecord = null
): void {
    $user = auth_user();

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
