<?php

function trim_inputs(array $data): array
{
    foreach ($data as $key => $value) {
        if (is_string($value)) {
            $data[$key] = trim($value);
        }
    }

    return $data;
}

function validate_required(array $data, array $fields): array
{
    $errors = [];

    foreach ($fields as $field) {
        if (!isset($data[$field]) || $data[$field] === '') {
            $errors[$field] = 'The ' . str_replace('_', ' ', $field) . ' field is required';
        }
    }

    return $errors;
}

function validate_email(string $value): bool
{
    return filter_var($value, FILTER_VALIDATE_EMAIL) !== false;
}

function validate_length(string $value, int $min, int $max): bool
{
    $len = mb_strlen($value);

    return $len >= $min && $len <= $max;
}

function validate_mac(string $value): bool
{
    return preg_match('/^([0-9A-Fa-f]{2}[:-]){5}[0-9A-Fa-f]{2}$/', $value) === 1;
}

function normalize_mac(string $value): string
{
    return strtoupper(str_replace('-', ':', $value));
}

function json_response(bool $success, string $message, array $data = [], int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode(array_merge(['success' => $success, 'message' => $message], $data));
    exit;
}
