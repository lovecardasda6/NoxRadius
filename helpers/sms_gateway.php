<?php

declare(strict_types=1);

function sms_gateway_config(): ?array
{
    return db_fetch_one('SELECT * FROM sms_gateway_config WHERE deleted_at IS NULL ORDER BY id ASC LIMIT 1');
}

function sms_gateway_config_save(array $data): int
{
    $config = sms_gateway_config();

    if ($config === null) {
        return db_insert('sms_gateway_config', audit_add_columns($data));
    }

    db_update('sms_gateway_config', audit_update_columns($data), 'id = :id', ['id' => $config['id']]);

    return (int) $config['id'];
}

/**
 * Send an SMS through the Traccar SMS Gateway HTTP API.
 *
 * @return array{success: bool, response: string, error: string}
 */
function sms_gateway_send(array $config, string $to, string $message): array
{
    $url = trim((string) ($config['gateway_url'] ?? ''));

    if ($url === '') {
        return ['success' => false, 'response' => '', 'error' => 'Gateway URL is not configured.'];
    }

    $payload = sms_gateway_build_payload((string) ($config['sms_template'] ?? ''), $to, $message);
    $headers = ['Content-Type: application/json'];

    $token = trim((string) ($config['auth_token'] ?? ''));
    if ($token !== '') {
        $headers[] = 'Authorization: ' . $token;
    }

    $options = [
        'http' => [
            'method' => 'POST',
            'header' => implode("\r\n", $headers),
            'content' => $payload,
            'ignore_errors' => true,
            'timeout' => 15,
        ],
    ];

    $username = trim((string) ($config['username'] ?? ''));
    $password = trim((string) ($config['password'] ?? ''));

    if ($username !== '') {
        $options['http']['header'] .= "\r\nAuthorization: Basic " . base64_encode($username . ':' . $password);
    }

    $context = stream_context_create($options);

    $response = @file_get_contents($url, false, $context);

    if ($response === false) {
        $error = error_get_last()['message'] ?? 'Unable to reach the SMS gateway.';
        return ['success' => false, 'response' => '', 'error' => $error];
    }

    return ['success' => true, 'response' => $response, 'error' => ''];
}

function sms_gateway_build_payload(string $template, string $to, string $message): string
{
    if (trim($template) !== '') {
        $body = str_replace(['{phone}', '{message}'], [$to, $message], $template);
    } else {
        $body = json_encode(['to' => $to, 'message' => $message], JSON_UNESCAPED_UNICODE);
    }

    return $body;
}

/**
 * Normalize a phone number to international format.
 * Accepts "+639XXXXXXXXX", "639XXXXXXXXX", "09XXXXXXXXX" and "9XXXXXXXXX".
 */
function sms_normalize_phone(string $num): string
{
    $num = preg_replace('/[\s\-().]/', '', trim($num));

    if ($num === '') {
        return '';
    }

    if (strlen($num) === 11 && substr($num, 0, 2) === '09') {
        return '+63' . substr($num, 1);
    }

    if (strlen($num) === 10 && $num[0] === '9') {
        return '+63' . $num;
    }

    if (strlen($num) === 12 && substr($num, 0, 2) === '63') {
        return '+' . $num;
    }

    return $num;
}

/**
 * Parse a raw recipient list into normalized, deduplicated phone numbers.
 * Accepts newlines, commas and semicolons as separators.
 */
function sms_parse_recipients(string $raw): array
{
    $raw = str_replace([',', ';'], "\n", $raw);
    $lines = preg_split('/\r\n|\r|\n/', $raw);
    $numbers = [];

    foreach ($lines as $line) {
        $line = trim($line);

        if ($line === '') {
            continue;
        }

        $num = sms_normalize_phone($line);

        if (preg_match('/^\+?[0-9]{7,15}$/', $num)) {
            $numbers[] = $num;
            continue;
        }

        // The line may hold several numbers separated by spaces (e.g. pasted from a
        // contact list). Strip spaces/dashes from each token before validating.
        foreach (preg_split('/\s+/', $line) as $token) {
            if ($token === '') {
                continue;
            }
            $candidate = sms_normalize_phone($token);
            if (preg_match('/^\+?[0-9]{7,15}$/', $candidate)) {
                $numbers[] = $candidate;
            }
        }
    }

    return array_values(array_unique($numbers));
}

/**
 * Build a short, human-readable summary of failed bulk sends.
 */
function sms_failures_summary(array $failures): string
{
    if (count($failures) === 0) {
        return '';
    }

    $parts = [];
    foreach ($failures as $failure) {
        $parts[] = $failure['recipient'] . ($failure['error'] !== '' ? ' (' . $failure['error'] . ')' : '');
    }

    if (count($parts) > 3) {
        $head = array_slice($parts, 0, 3);
        return 'Failed: ' . implode('; ', $head) . ' (+' . (count($parts) - 3) . ' more).';
    }

    return 'Failed: ' . implode('; ', $parts) . '.';
}

function sms_templates_list(): array
{
    return db_fetch_all('SELECT * FROM sms_templates WHERE deleted_at IS NULL ORDER BY template_name ASC');
}

function sms_template_get(int $id): ?array
{
    return db_fetch_one('SELECT * FROM sms_templates WHERE id = :id AND deleted_at IS NULL', ['id' => $id]);
}

function sms_template_save(array $data, int $id = 0): int
{
    if ($id > 0) {
        db_update('sms_templates', audit_update_columns($data), 'id = :id', ['id' => $id]);
        return $id;
    }

    return db_insert('sms_templates', audit_add_columns($data));
}

function sms_template_delete(int $id, ?string $remarks = null): int
{
    return soft_delete('sms_templates', $id, $remarks);
}
