<?php

/**
 * TR-069 (CWMP) Auto Configuration Server helpers.
 *
 * The ACS receives CWMP SOAP requests from CPEs at cwmp.php, keeps the last
 * known device state in acs_devices / acs_parameters, and executes queued
 * RPCs from acs_tasks on the next CPE session.
 *
 * This file is required by the CPE-facing endpoint and by the Networks UI.
 */

const ACS_CWMP_NAMESPACE = 'urn:dslforum-org:cwmp-1-0';
const ACS_MAX_BODY_BYTES = 5242880;      // 5 MB SOAP bodies
const ACS_NONCE_TTL = 300;               // seconds a digest nonce stays valid
const ACS_TASK_STALE_SECONDS = 600;      // processing task considered timed out
const ACS_ONLINE_WINDOW_SECONDS = 600;   // device considered online after contact
const ACS_COOKIE_NAME = 'nx_acs_device';

// ---------------------------------------------------------------------------
// Configuration
// ---------------------------------------------------------------------------

function acs_cwmp_url(): string
{
    return rtrim(BASE_URL, '/') . '/cwmp.php';
}

/**
 * Credentials CPEs use to authenticate against the ACS (HTTP Digest).
 * Configured in .env; the same values must be entered on the ONU/CPE.
 */
function acs_credentials(): array
{
    return [
        'username' => (string) env('ACS_USERNAME', 'acs'),
        'password' => (string) env('ACS_PASSWORD', 'acs'),
    ];
}

function acs_realm(): string
{
    return 'NoxRadius ACS';
}

// ---------------------------------------------------------------------------
// HTTP Digest authentication (CPE -> ACS)
// ---------------------------------------------------------------------------

function acs_make_nonce(): string
{
    $issued = (string) time();
    $random = bin2hex(random_bytes(8));
    $signature = substr(hash_hmac('sha256', $issued . ':' . $random, acs_credentials()['password']), 0, 16);

    return base64_encode($issued . ':' . $random . ':' . $signature);
}

function acs_validate_nonce(string $nonce): bool
{
    $decoded = base64_decode($nonce, true);
    if ($decoded === false) {
        return false;
    }

    $parts = explode(':', $decoded);
    if (count($parts) !== 3) {
        return false;
    }

    [$issued, $random, $signature] = $parts;
    if (!ctype_digit($issued) || (time() - (int) $issued) > ACS_NONCE_TTL) {
        return false;
    }

    $expected = substr(hash_hmac('sha256', $issued . ':' . $random, acs_credentials()['password']), 0, 16);

    return hash_equals($expected, $signature);
}

function acs_authorization_header(): string
{
    foreach (['HTTP_AUTHORIZATION', 'REDIRECT_HTTP_AUTHORIZATION', 'PHP_AUTH_DIGEST'] as $key) {
        if (!empty($_SERVER[$key])) {
            return (string) $_SERVER[$key];
        }
    }

    if (function_exists('getallheaders')) {
        foreach ((array) getallheaders() as $name => $value) {
            if (strtolower((string) $name) === 'authorization' && (string) $value !== '') {
                return (string) $value;
            }
        }
    }

    return '';
}

/**
 * Parse a "Digest key=value" Authorization header into an associative array.
 * The value may arrive without the "Digest " prefix (Apache's PHP_AUTH_DIGEST).
 */
function acs_parse_digest_header(string $header): array
{
    $raw = trim($header);

    if (stripos($raw, 'Digest') === 0) {
        $raw = trim(substr($raw, 6));
    } elseif (stripos($raw, 'Basic') === 0) {
        return [];
    }

    if ($raw === '') {
        return [];
    }

    $parts = [];
    preg_match_all('/(\w+)=(?:"([^"]*)"|([^,\s]+))/', $raw, $matches, PREG_SET_ORDER);

    foreach ($matches as $match) {
        $parts[$match[1]] = $match[2] !== '' ? $match[2] : $match[3];
    }

    return $parts;
}

function acs_digest_authorized(): bool
{
    $credentials = acs_credentials();
    $auth = acs_parse_digest_header(acs_authorization_header());

    if ($auth === [] || empty($auth['username']) || empty($auth['response']) || empty($auth['nonce'])) {
        return false;
    }

    if (!hash_equals($credentials['username'], (string) $auth['username'])) {
        return false;
    }

    if (!acs_validate_nonce((string) $auth['nonce'])) {
        return false;
    }

    $realm = (string) ($auth['realm'] ?? acs_realm());
    $uri = (string) ($auth['uri'] ?? ($_SERVER['REQUEST_URI'] ?? '/'));
    $method = (string) ($_SERVER['REQUEST_METHOD'] ?? 'POST');

    $ha1 = md5($auth['username'] . ':' . $realm . ':' . $credentials['password']);
    $ha2 = md5($method . ':' . $uri);

    if (!empty($auth['qop'])) {
        if ((string) $auth['qop'] !== 'auth' || empty($auth['nc']) || empty($auth['cnonce'])) {
            return false;
        }
        $expected = md5($ha1 . ':' . $auth['nonce'] . ':' . $auth['nc'] . ':' . $auth['cnonce'] . ':' . $auth['qop'] . ':' . $ha2);
    } else {
        $expected = md5($ha1 . ':' . $auth['nonce'] . ':' . $ha2);
    }

    return hash_equals($expected, strtolower((string) $auth['response']));
}

function acs_send_digest_challenge(): void
{
    http_response_code(401);
    header(sprintf(
        'WWW-Authenticate: Digest realm="%s", qop="auth", nonce="%s", opaque="%s"',
        acs_realm(),
        acs_make_nonce(),
        md5(acs_realm())
    ));
    header('Content-Type: text/plain');
    echo 'Unauthorized';
    exit;
}

// ---------------------------------------------------------------------------
// Device identification between CPE requests (cookie, then source IP)
// ---------------------------------------------------------------------------

function acs_device_cookie_value(int $deviceId): string
{
    $signature = substr(hash_hmac('sha256', (string) $deviceId, acs_credentials()['password']), 0, 16);

    return $deviceId . '.' . $signature;
}

function acs_set_device_cookie(int $deviceId): void
{
    if (headers_sent()) {
        return;
    }

    $basePath = parse_url(BASE_URL, PHP_URL_PATH);
    $basePath = is_string($basePath) && $basePath !== '' ? $basePath : '/';

    setcookie(ACS_COOKIE_NAME, acs_device_cookie_value($deviceId), [
        'expires' => time() + 86400,
        'path' => $basePath,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

function acs_device_id_from_request(): ?int
{
    $cookie = (string) ($_COOKIE[ACS_COOKIE_NAME] ?? '');
    if ($cookie !== '') {
        $parts = explode('.', $cookie, 2);
        if (count($parts) === 2 && ctype_digit($parts[0])) {
            $expected = substr(hash_hmac('sha256', $parts[0], acs_credentials()['password']), 0, 16);
            if (hash_equals($expected, $parts[1])) {
                return (int) $parts[0];
            }
        }
    }

    // Many CPEs do not keep cookies; fall back to the last device seen at this IP.
    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
    if ($ip !== '') {
        $row = db_fetch_one(
            'SELECT id FROM acs_devices
             WHERE last_ip = :ip AND deleted_at IS NULL
             ORDER BY last_contact_at DESC, id DESC LIMIT 1',
            ['ip' => $ip]
        );
        if ($row !== null) {
            return (int) $row['id'];
        }
    }

    return null;
}

// ---------------------------------------------------------------------------
// SOAP / CWMP XML
// ---------------------------------------------------------------------------

function acs_escape(string $value): string
{
    return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
}

/**
 * Parse a CWMP SOAP envelope. Returns method name, the RPC DOMElement and the
 * CWMP namespace used by the CPE, or [] when the payload is not valid SOAP.
 */
function acs_parse_soap(string $xml): array
{
    if (trim($xml) === '') {
        return [];
    }

    $dom = new DOMDocument();
    $previous = libxml_use_internal_errors(true);
    $loaded = $dom->loadXML($xml, LIBXML_NONET);
    libxml_clear_errors();
    libxml_use_internal_errors($previous);

    if (!$loaded) {
        return [];
    }

    $body = null;
    foreach ($dom->getElementsByTagNameNS('http://schemas.xmlsoap.org/soap/envelope/', 'Body') as $node) {
        $body = $node;
        break;
    }
    if ($body === null) {
        foreach ($dom->getElementsByTagName('Body') as $node) {
            $body = $node;
            break;
        }
    }
    if ($body === null) {
        return [];
    }

    foreach ($body->childNodes as $child) {
        if ($child instanceof DOMElement) {
            return [
                'method' => (string) $child->localName,
                'element' => $child,
                'ns' => (string) ($child->namespaceURI ?? ACS_CWMP_NAMESPACE),
            ];
        }
    }

    return [];
}

function acs_soap_envelope(string $body, string $cwmpNamespace = ACS_CWMP_NAMESPACE): string
{
    return '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
        . '<soap-env:Envelope xmlns:soap-env="http://schemas.xmlsoap.org/soap/envelope/" '
        . 'xmlns:soap="http://schemas.xmlsoap.org/soap/encoding/" '
        . 'xmlns:cwmp="' . acs_escape($cwmpNamespace) . '" '
        . 'xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance" '
        . 'xmlns:xsd="http://www.w3.org/2001/XMLSchema">'
        . '<soap-env:Header/>'
        . '<soap-env:Body>' . $body . '</soap-env:Body>'
        . '</soap-env:Envelope>';
}

function acs_direct_child(DOMElement $parent, string $localName): ?DOMElement
{
    foreach ($parent->childNodes as $child) {
        if ($child instanceof DOMElement && $child->localName === $localName) {
            return $child;
        }
    }

    return null;
}

function acs_first_text(DOMElement $parent, string $localName): ?string
{
    foreach ($parent->getElementsByTagName('*') as $node) {
        if ($node instanceof DOMElement && $node->localName === $localName) {
            return trim($node->textContent);
        }
    }

    return null;
}

/**
 * Read every ParameterValueStruct below $root into [name => ['value', 'type']].
 */
function acs_parse_parameter_list(DOMElement $root): array
{
    $params = [];

    foreach ($root->getElementsByTagName('ParameterValueStruct') as $struct) {
        if (!$struct instanceof DOMElement) {
            continue;
        }

        $nameNode = acs_direct_child($struct, 'Name');
        $valueNode = acs_direct_child($struct, 'Value');
        if ($nameNode === null || $valueNode === null) {
            continue;
        }

        $name = trim($nameNode->textContent);
        if ($name === '') {
            continue;
        }

        $type = $valueNode->getAttributeNS('http://www.w3.org/2001/XMLSchema-instance', 'type');
        if ($type === '') {
            $type = $valueNode->getAttribute('xsi:type');
        }
        if (str_contains($type, ':')) {
            $type = substr($type, (int) strrpos($type, ':') + 1);
        }

        $params[$name] = [
            'value' => $valueNode->textContent,
            'type' => $type !== '' ? $type : null,
        ];
    }

    return $params;
}

// ---------------------------------------------------------------------------
// Devices and parameters
// ---------------------------------------------------------------------------

function acs_device_label(array $device): string
{
    $serial = (string) ($device['serial_number'] ?? 'unknown');
    $product = (string) ($device['product_class'] ?? '');

    return $product !== '' ? $serial . ' (' . $product . ')' : $serial;
}

function acs_touch_device(int $deviceId, string $ip = ''): void
{
    $data = ['last_contact_at' => date('Y-m-d H:i:s')];
    if ($ip !== '') {
        $data['last_ip'] = $ip;
    }

    db_update('acs_devices', $data, 'id = :id', ['id' => $deviceId]);
}

/**
 * Register / refresh a device from an Inform message and return its id.
 */
function acs_handle_inform(DOMElement $inform, string $ip = ''): int
{
    $oui = strtoupper(acs_first_text($inform, 'OUI') ?? '');
    $productClass = acs_first_text($inform, 'ProductClass') ?? '';
    $serial = strtoupper(acs_first_text($inform, 'SerialNumber') ?? '');
    $manufacturer = acs_first_text($inform, 'Manufacturer') ?? '';

    if ($oui === '') {
        $oui = '000000';
    }
    if ($productClass === '') {
        $productClass = 'Unknown';
    }
    if ($serial === '') {
        $serial = 'UNKNOWN';
    }

    $now = date('Y-m-d H:i:s');
    $device = db_fetch_one(
        'SELECT * FROM acs_devices
         WHERE oui = :oui AND product_class = :product_class AND serial_number = :serial
         ORDER BY id ASC LIMIT 1',
        ['oui' => $oui, 'product_class' => $productClass, 'serial' => $serial]
    );

    $data = [
        'oui' => $oui,
        'product_class' => $productClass,
        'serial_number' => $serial,
        'manufacturer' => $manufacturer !== '' ? $manufacturer : null,
        'last_ip' => $ip !== '' ? $ip : null,
        'last_inform_at' => $now,
        'last_contact_at' => $now,
    ];

    if ($device !== null) {
        // A soft-deleted device that informs again is restored, never duplicated.
        if ($device['deleted_at'] !== null) {
            $data['deleted_at'] = null;
            $data['deleted_by'] = null;
            $data['deleted_remarks'] = null;
        }
        db_update('acs_devices', $data, 'id = :id', ['id' => $device['id']]);
        $deviceId = (int) $device['id'];
    } else {
        $deviceId = db_insert('acs_devices', $data);
    }

    $params = acs_parse_parameter_list($inform);
    if ($params !== []) {
        acs_store_parameters($deviceId, $params);
        acs_sync_device_from_parameters($deviceId);
    }

    $commandKey = acs_first_text($inform, 'CommandKey') ?? '';
    foreach ($inform->getElementsByTagName('EventCode') as $event) {
        acs_log_event($deviceId, trim((string) $event->textContent), $commandKey, $ip);
    }

    return $deviceId;
}

/**
 * Insert or update parameter values for a device in bulk.
 */
function acs_store_parameters(int $deviceId, array $params): void
{
    if ($params === []) {
        return;
    }

    $existing = [];
    foreach (db_fetch_all('SELECT id, name FROM acs_parameters WHERE device_id = :d', ['d' => $deviceId]) as $row) {
        $existing[(string) $row['name']] = (int) $row['id'];
    }

    foreach ($params as $name => $info) {
        $name = trim((string) $name);
        if ($name === '') {
            continue;
        }

        $value = $info['value'] ?? null;
        $type = $info['type'] ?? null;

        if (isset($existing[$name])) {
            $update = ['value' => $value];
            if ($type !== null) {
                $update['data_type'] = $type;
            }
            db_update('acs_parameters', $update, 'id = :id', ['id' => $existing[$name]]);
        } else {
            db_insert('acs_parameters', [
                'device_id' => $deviceId,
                'name' => $name,
                'value' => $value,
                'data_type' => $type,
            ]);
        }
    }
}

/**
 * Mirror well-known parameters (ConnectionRequest*, version info) to acs_devices
 * so the ACS can initiate connection requests and show device details.
 */
function acs_sync_device_from_parameters(int $deviceId): void
{
    $rows = db_fetch_all(
        "SELECT name, value FROM acs_parameters
         WHERE device_id = :d AND (
               name LIKE '%.ConnectionRequestURL'
            OR name LIKE '%.ConnectionRequestUsername'
            OR name LIKE '%.ConnectionRequestPassword'
            OR name LIKE '%.SoftwareVersion'
            OR name LIKE '%.HardwareVersion'
            OR name LIKE '%.ModelName'
            OR name LIKE '%.Manufacturer'
         )",
        ['d' => $deviceId]
    );

    $data = [];
    foreach ($rows as $row) {
        $name = (string) $row['name'];
        $value = (string) ($row['value'] ?? '');

        if (str_ends_with($name, '.ConnectionRequestURL')) {
            $data['connection_request_url'] = $value !== '' ? $value : null;
        } elseif (str_ends_with($name, '.ConnectionRequestUsername')) {
            $data['connection_request_username'] = $value !== '' ? $value : null;
        } elseif (str_ends_with($name, '.ConnectionRequestPassword')) {
            $data['connection_request_password'] = $value !== '' ? $value : null;
        } elseif (str_ends_with($name, '.SoftwareVersion')) {
            $data['software_version'] = $value !== '' ? $value : null;
        } elseif (str_ends_with($name, '.HardwareVersion')) {
            $data['hardware_version'] = $value !== '' ? $value : null;
        } elseif (str_ends_with($name, '.ModelName')) {
            $data['model_name'] = $value !== '' ? $value : null;
        } elseif (str_ends_with($name, '.Manufacturer') && !isset($data['manufacturer'])) {
            $data['manufacturer'] = $value !== '' ? $value : null;
        }
    }

    if ($data !== []) {
        db_update('acs_devices', $data, 'id = :id', ['id' => $deviceId]);
    }
}

// ---------------------------------------------------------------------------
// Events / logs
// ---------------------------------------------------------------------------

function acs_event_name(string $code): string
{
    return acs_event_label($code);
}

/**
 * Resolve a TR-069 event code to a readable name. Codes may carry extra
 * tokens, e.g. "4 VALUE CHANGE" or "M Reboot".
 */
function acs_event_label(string $code): string
{
    $map = [
        '0' => 'Bootstrap', '1' => 'Boot', '2' => 'Periodic', '3' => 'Scheduled',
        '4' => 'Value Change', '5' => 'Kicked', '6' => 'Connection Request',
        '7' => 'Transfer Complete', '8' => 'Diagnostics Complete', '9' => 'Request Download',
        'M Reboot' => 'Reboot', 'M ScheduleInform' => 'Schedule Inform',
        'M Download' => 'Download', 'M Upload' => 'Upload',
    ];

    if (isset($map[$code])) {
        return $map[$code];
    }
    if (preg_match('/^(\d+)/', $code, $match)) {
        return $map[$match[1]] ?? ('Event ' . $match[1]);
    }
    if (preg_match('/^(M \w+)/', $code, $match)) {
        return $map[$match[1]] ?? ('Event ' . $match[1]);
    }

    return 'Event ' . $code;
}

function acs_log_event(int $deviceId, string $code, string $commandKey = '', string $ip = '', ?string $payload = null): void
{
    if ($code === '') {
        return;
    }

    db_insert('acs_events', [
        'device_id' => $deviceId,
        'event_code' => substr($code, 0, 16),
        'event_name' => substr(acs_event_name($code), 0, 64),
        'command_key' => $commandKey !== '' ? substr($commandKey, 0, 128) : null,
        'message_type' => 'inform',
        'payload' => $payload,
        'ip_address' => $ip !== '' ? $ip : null,
    ]);
}

function acs_log_message(int $deviceId, string $messageType, ?string $payload = null, string $ip = '', string $commandKey = ''): void
{
    db_insert('acs_events', [
        'device_id' => $deviceId,
        'event_code' => null,
        'event_name' => substr($messageType, 0, 64),
        'command_key' => $commandKey !== '' ? substr($commandKey, 0, 128) : null,
        'message_type' => substr($messageType, 0, 64),
        'payload' => $payload !== null ? substr($payload, 0, 60000) : null,
        'ip_address' => $ip !== '' ? $ip : null,
    ]);
}

// ---------------------------------------------------------------------------
// Task queue
// ---------------------------------------------------------------------------

function acs_task_types(): array
{
    return [
        'get_parameter_values' => 'Get Parameter Values',
        'set_parameter_values' => 'Set Parameter Values',
        'reboot' => 'Reboot',
        'factory_reset' => 'Factory Reset',
        'download' => 'Download (Firmware/Config)',
    ];
}

function acs_queue_task(int $deviceId, string $taskType, array $payload, ?int $userId = null): int
{
    return db_insert('acs_tasks', [
        'device_id' => $deviceId,
        'task_type' => $taskType,
        'payload' => json_encode($payload),
        'status' => 'pending',
        'command_key' => 'nx' . date('YmdHis') . bin2hex(random_bytes(3)),
        'created_by' => $userId,
    ]);
}

/**
 * Return the next pending task for a device, marking it as processing.
 * Stale processing tasks (CPE never responded) are failed first.
 */
function acs_next_task(int $deviceId): ?array
{
    db_query(
        "UPDATE acs_tasks
         SET status = 'failed', last_error = 'Timed out waiting for CPE response', completed_at = :now
         WHERE device_id = :device AND status = 'processing'
           AND sent_at IS NOT NULL AND sent_at < :stale",
        [
            'now' => date('Y-m-d H:i:s'),
            'device' => $deviceId,
            'stale' => date('Y-m-d H:i:s', time() - ACS_TASK_STALE_SECONDS),
        ]
    );

    $task = db_fetch_one(
        "SELECT * FROM acs_tasks
         WHERE device_id = :device AND status = 'pending'
         ORDER BY id ASC LIMIT 1",
        ['device' => $deviceId]
    );
    if ($task === null) {
        return null;
    }

    db_update('acs_tasks', [
        'status' => 'processing',
        'attempts' => (int) $task['attempts'] + 1,
        'sent_at' => date('Y-m-d H:i:s'),
    ], 'id = :id', ['id' => $task['id']]);

    $task['status'] = 'processing';

    return $task;
}

function acs_complete_processing_task(int $deviceId, string $result): void
{
    $task = db_fetch_one(
        "SELECT id FROM acs_tasks WHERE device_id = :device AND status = 'processing' ORDER BY id DESC LIMIT 1",
        ['device' => $deviceId]
    );
    if ($task === null) {
        return;
    }

    db_update('acs_tasks', [
        'status' => 'done',
        'result' => substr($result, 0, 60000),
        'completed_at' => date('Y-m-d H:i:s'),
    ], 'id = :id', ['id' => $task['id']]);
}

function acs_fail_processing_task(int $deviceId, string $error): void
{
    $task = db_fetch_one(
        "SELECT id FROM acs_tasks WHERE device_id = :device AND status = 'processing' ORDER BY id DESC LIMIT 1",
        ['device' => $deviceId]
    );
    if ($task === null) {
        return;
    }

    db_update('acs_tasks', [
        'status' => 'failed',
        'last_error' => substr($error, 0, 60000),
        'completed_at' => date('Y-m-d H:i:s'),
    ], 'id = :id', ['id' => $task['id']]);
}

/**
 * Build the CWMP RPC XML for a queued task. Returns '' for unsupported tasks.
 */
function acs_build_rpc(array $task): string
{
    $payload = json_decode((string) ($task['payload'] ?? ''), true);
    if (!is_array($payload)) {
        $payload = [];
    }
    $commandKey = (string) ($task['command_key'] ?? '');

    switch ((string) $task['task_type']) {
        case 'get_parameter_values':
            $names = $payload['names'] ?? [];
            if (!is_array($names) || $names === []) {
                return '';
            }
            $inner = '<cwmp:GetParameterValues><ParameterNames>';
            foreach ($names as $name) {
                $inner .= '<string>' . acs_escape((string) $name) . '</string>';
            }
            $inner .= '</ParameterNames></cwmp:GetParameterValues>';

            return acs_soap_envelope($inner);

        case 'set_parameter_values':
            $params = $payload['parameters'] ?? [];
            if (!is_array($params) || $params === []) {
                return '';
            }
            $inner = '<cwmp:SetParameterValues><ParameterList>';
            foreach ($params as $name => $entry) {
                $value = is_array($entry) ? (string) ($entry['value'] ?? '') : (string) $entry;
                $type = is_array($entry) ? (string) ($entry['type'] ?? 'string') : 'string';
                $inner .= '<ParameterValueStruct>'
                    . '<Name>' . acs_escape((string) $name) . '</Name>'
                    . '<Value xsi:type="xsd:' . acs_escape($type) . '">' . acs_escape($value) . '</Value>'
                    . '</ParameterValueStruct>';
            }
            $inner .= '</ParameterList>'
                . '<ParameterKey>' . acs_escape((string) ($payload['parameter_key'] ?? '')) . '</ParameterKey>'
                . '</cwmp:SetParameterValues>';

            return acs_soap_envelope($inner);

        case 'reboot':
            return acs_soap_envelope('<cwmp:Reboot CommandKey="' . acs_escape($commandKey) . '"/>');

        case 'factory_reset':
            return acs_soap_envelope('<cwmp:FactoryReset CommandKey="' . acs_escape($commandKey) . '"/>');

        case 'download':
            $url = (string) ($payload['url'] ?? '');
            if ($url === '') {
                return '';
            }
            $attributes = [
                'CommandKey' => $commandKey,
                'FileType' => (string) ($payload['file_type'] ?? '1'),
                'URL' => $url,
            ];
            foreach (['Username' => 'username', 'Password' => 'password', 'TargetFileName' => 'target_file_name'] as $attribute => $key) {
                if ((string) ($payload[$key] ?? '') !== '') {
                    $attributes[$attribute] = (string) $payload[$key];
                }
            }
            $attributes['FileSize'] = '0';
            $attributes['DelaySeconds'] = '0';

            $attrText = '';
            foreach ($attributes as $name => $value) {
                $attrText .= ' ' . $name . '="' . acs_escape((string) $value) . '"';
            }

            return acs_soap_envelope('<cwmp:Download' . $attrText . '/>');
    }

    return '';
}

/**
 * Mark the next pending task as processing and return its RPC XML.
 * Tasks whose payload cannot be turned into a valid RPC are failed.
 */
function acs_take_next_rpc(int $deviceId): ?string
{
    for ($i = 0; $i < 10; $i++) {
        $task = acs_next_task($deviceId);
        if ($task === null) {
            return null;
        }

        $xml = acs_build_rpc($task);
        if ($xml !== '') {
            return $xml;
        }

        db_update('acs_tasks', [
            'status' => 'failed',
            'last_error' => 'Unsupported task type or empty payload',
            'completed_at' => date('Y-m-d H:i:s'),
        ], 'id = :id', ['id' => $task['id']]);
    }

    return null;
}

// ---------------------------------------------------------------------------
// Incoming CWMP message handling
// ---------------------------------------------------------------------------

function acs_inform_response(string $namespace = ACS_CWMP_NAMESPACE): string
{
    return acs_soap_envelope(
        '<cwmp:InformResponse><MaxEnvelopes>1</MaxEnvelopes></cwmp:InformResponse>',
        $namespace
    );
}

function acs_get_rpc_methods_response(string $namespace = ACS_CWMP_NAMESPACE): string
{
    $methods = [
        'Inform', 'GetRPCMethods', 'TransferComplete',
        'GetParameterValues', 'SetParameterValues', 'Reboot', 'FactoryReset', 'Download',
    ];
    $inner = '<cwmp:GetRPCMethodsResponse><MethodList>';
    foreach ($methods as $method) {
        $inner .= '<string>' . $method . '</string>';
    }
    $inner .= '</MethodList></cwmp:GetRPCMethodsResponse>';

    return acs_soap_envelope($inner, $namespace);
}

/**
 * Handle one CWMP HTTP payload and return the response to send.
 *
 * @return array{device_id: int|null, status: int, body: string}
 */
function acs_dispatch_message(string $raw, ?int $deviceId = null, string $ip = ''): array
{
    $result = ['device_id' => $deviceId, 'status' => 204, 'body' => ''];

    $parsed = $raw !== '' ? acs_parse_soap($raw) : [];

    if ($parsed === []) {
        // Empty POST: the CPE is ready for the next RPC (or to end the session).
        if ($deviceId !== null) {
            acs_touch_device($deviceId, $ip);
            $xml = acs_take_next_rpc($deviceId);
            if ($xml !== null) {
                $result['status'] = 200;
                $result['body'] = $xml;
            }
        }

        return $result;
    }

    $method = (string) $parsed['method'];
    $element = $parsed['element'];
    $namespace = (string) ($parsed['ns'] ?? ACS_CWMP_NAMESPACE);

    if ($method === 'Inform') {
        $deviceId = acs_handle_inform($element, $ip);
        $result['device_id'] = $deviceId;
        $result['status'] = 200;
        $result['body'] = acs_inform_response($namespace);

        return $result;
    }

    if ($deviceId !== null) {
        acs_touch_device($deviceId, $ip);
    }

    if ($method === 'GetRPCMethods') {
        $result['status'] = 200;
        $result['body'] = acs_get_rpc_methods_response($namespace);

        return $result;
    }

    if ($method === 'TransferComplete') {
        if ($deviceId !== null) {
            $commandKey = acs_first_text($element, 'CommandKey') ?? '';
            $faultCode = acs_first_text($element, 'FaultCode') ?? '';
            acs_log_message(
                $deviceId,
                'TransferComplete',
                'CommandKey=' . $commandKey . ($faultCode !== '' ? ' FaultCode=' . $faultCode : ''),
                $ip,
                $commandKey
            );
        }
        $result['status'] = 200;
        $result['body'] = acs_soap_envelope('<cwmp:TransferCompleteResponse/>', $namespace);

        return $result;
    }

    if ($method === 'Fault') {
        $faultCode = acs_first_text($element, 'FaultCode') ?? '';
        $faultString = acs_first_text($element, 'FaultString') ?? '';
        if ($deviceId !== null) {
            acs_fail_processing_task($deviceId, trim($faultCode . ' ' . $faultString));
            acs_log_message($deviceId, 'Fault', trim($faultCode . ' ' . $faultString), $ip);
        }
    } elseif (str_ends_with($method, 'Response')) {
        if ($deviceId !== null) {
            $failure = '';
            if ($method === 'SetParameterValuesResponse') {
                $status = acs_first_text($element, 'Status') ?? '0';
                if ((int) $status !== 0) {
                    $failure = 'SetParameterValues failed with status ' . $status;
                }
            } elseif ($method === 'DownloadResponse') {
                $status = (int) (acs_first_text($element, 'Status') ?? 0);
                if ($status > 1) {
                    $failure = 'Download failed with status ' . $status;
                }
            }

            if ($failure !== '') {
                acs_fail_processing_task($deviceId, $failure);
            } else {
                acs_complete_processing_task($deviceId, $raw);
            }

            acs_log_message($deviceId, $method, null, $ip);

            if ($method === 'GetParameterValuesResponse') {
                $params = acs_parse_parameter_list($element);
                if ($params !== []) {
                    acs_store_parameters($deviceId, $params);
                    acs_sync_device_from_parameters($deviceId);
                }
            }
        }
    } else {
        // Unknown method: acknowledge with an empty body so the CPE can close.
        return $result;
    }

    if ($deviceId !== null) {
        $xml = acs_take_next_rpc($deviceId);
        if ($xml !== null) {
            $result['status'] = 200;
            $result['body'] = $xml;

            return $result;
        }
    }

    return $result;
}

/**
 * Entry point for cwmp.php: authenticate the CPE, process the payload and emit
 * the CWMP response.
 */
function acs_handle_http_request(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        http_response_code(405);
        header('Allow: POST');
        header('Content-Type: text/plain');
        echo 'TR-069 CWMP endpoint. CPEs must POST here.';
        exit;
    }

    if (!acs_digest_authorized()) {
        acs_send_digest_challenge();
    }

    $raw = (string) file_get_contents('php://input');
    if (strlen($raw) > ACS_MAX_BODY_BYTES) {
        http_response_code(413);
        exit;
    }

    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
    $deviceId = acs_device_id_from_request();
    $result = acs_dispatch_message($raw, $deviceId, $ip);

    if ($result['device_id'] !== null) {
        acs_set_device_cookie((int) $result['device_id']);
    }

    if ((int) $result['status'] === 204 || $result['body'] === '') {
        http_response_code(204);
        exit;
    }

    http_response_code(200);
    header('Content-Type: text/xml; charset=utf-8');
    echo $result['body'];
    exit;
}

// ---------------------------------------------------------------------------
// ACS -> CPE connection request
// ---------------------------------------------------------------------------

/**
 * Ask the CPE to open a CWMP session now (TR-069 Connection Request).
 *
 * @return array{success: bool, message: string}
 */
function acs_send_connection_request(int $deviceId): array
{
    $device = db_fetch_one('SELECT * FROM acs_devices WHERE id = :id AND deleted_at IS NULL', ['id' => $deviceId]);
    if ($device === null) {
        return ['success' => false, 'message' => 'Device not found.'];
    }

    $url = (string) ($device['connection_request_url'] ?? '');
    if ($url === '') {
        return ['success' => false, 'message' => 'Device has not reported a ConnectionRequestURL yet.'];
    }

    $username = (string) ($device['connection_request_username'] ?? '');
    $password = (string) ($device['connection_request_password'] ?? '');
    if ($username === '') {
        $username = (string) env('ACS_CR_USERNAME', '');
    }
    if ($password === '') {
        $password = (string) env('ACS_CR_PASSWORD', '');
    }

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_HTTPAUTH => CURLAUTH_DIGEST | CURLAUTH_BASIC,
        CURLOPT_USERPWD => $username . ':' . $password,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
    ]);

    $body = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $error = curl_error($ch);
    curl_close($ch);

    acs_log_message(
        $deviceId,
        'ConnectionRequest',
        'HTTP ' . $code . ($error !== '' ? ' ' . $error : ''),
        (string) ($_SERVER['REMOTE_ADDR'] ?? '')
    );

    if ($body === false) {
        return ['success' => false, 'message' => 'Connection request failed: ' . $error];
    }

    return [
        'success' => $code >= 200 && $code < 300,
        'message' => 'Connection request returned HTTP ' . $code . '.',
    ];
}
