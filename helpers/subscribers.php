<?php

function subscriber_full_name(array $s): string
{
    $parts = array_filter([
        $s['first_name'] ?? '',
        $s['middle_name'] ?? '',
        $s['last_name'] ?? '',
        $s['suffix'] ?? '',
    ], fn($v) => trim((string) $v) !== '');

    return implode(' ', $parts);
}

function subscriber_generate_username(string $firstName, string $lastName, ?string $middleName = null): string
{
    $raw = strtolower(
        $firstName
        . ($middleName !== null && trim($middleName) !== '' ? substr($middleName, 0, 1) : '')
        . $lastName
    );
    $raw = preg_replace('/[^a-z0-9]/', '', $raw);

    return $raw !== '' ? $raw : 'subscriber';
}

function subscriber_generate_pin(int $length = 10): string
{
    if ($length < 1) {
        $length = 10;
    }

    if ($length === 1) {
        return (string) random_int(0, 9);
    }

    $pin = (string) random_int(1, 9);

    for ($i = 1; $i < $length; $i++) {
        $pin .= (string) random_int(0, 9);
    }

    return $pin;
}

function subscriber_parse_dob(string $value): string|false|null
{
    $value = trim($value);

    if ($value === '') {
        return null;
    }

    foreach (['d/m/Y', 'd-m-Y', 'Y-m-d'] as $format) {
        $date = DateTime::createFromFormat($format, $value);

        if ($date !== false && $date->format($format) === $value) {
            return $date->format('Y-m-d');
        }
    }

    return false;
}

function subscriber_statuses(): array
{
    return ['pending', 'active', 'suspended', 'disconnected'];
}

function subscriber_client_types(): array
{
    return ['Residential', 'Business', 'Enterprise', 'Government', 'Other'];
}

function subscriber_genders(): array
{
    return ['Male', 'Female', 'Other', 'Prefer not to say'];
}
