<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/auth.php';
require_once __DIR__ . '/../helpers/csrf.php';
require_once __DIR__ . '/../helpers/validation.php';
require_once __DIR__ . '/../helpers/audit.php';
require_once __DIR__ . '/../helpers/sms_gateway.php';

$pass = 0;
$fail = 0;

function check(string $name, bool $ok): void
{
    global $pass, $fail;
    if ($ok) {
        $pass++;
        echo "PASS: $name\n";
    } else {
        $fail++;
        echo "FAIL: $name\n";
    }
}

$_SESSION['user_id'] = 1;
$_SESSION['user'] = ['id' => 1, 'username' => 'admin', 'full_name' => 'Administrator', 'role' => 'admin'];

$root = __DIR__ . '/..';

check('helper has sms_parse_recipients', function_exists('sms_parse_recipients'));
check('helper has sms_failures_summary', function_exists('sms_failures_summary'));

$parsed = sms_parse_recipients("+639171234567\n+639171234568, +639171234569; 0917-123-4570");
check('parses newline, comma, semicolon', count($parsed) === 4);
check('normalizes 09 local number to +63', in_array('+639171234570', $parsed, true));
check('keeps plus sign', in_array('+639171234567', $parsed, true));

$deduped = sms_parse_recipients("+639171234567\n+639171234567\n+639171234568");
check('deduplicates numbers', count($deduped) === 2);

$invalid = sms_parse_recipients("+639171234567\nnot-a-number\n123\n+63917");
check('drops invalid numbers', count($invalid) === 1);

$empty = sms_parse_recipients('');
check('empty input yields empty array', count($empty) === 0);

check('failures summary empty', sms_failures_summary([]) === '');
$summary = sms_failures_summary([
    ['recipient' => '+639171234567', 'error' => 'timeout'],
]);
check('failures summary lists recipient + error', strpos($summary, '+639171234567') !== false && strpos($summary, 'timeout') !== false);
$longSummary = sms_failures_summary([
    ['recipient' => 'a', 'error' => ''],
    ['recipient' => 'b', 'error' => ''],
    ['recipient' => 'c', 'error' => ''],
    ['recipient' => 'd', 'error' => ''],
]);
check('failures summary truncates with +N more', strpos($longSummary, '+1 more') !== false);

$page = file_get_contents($root . '/pages/sms-gateway/index.php');
check('page has recipients textarea', strpos($page, 'id="recipients"') !== false && strpos($page, 'name="recipients"') !== false);
check('page shows bulk hint', strpos($page, 'Bulk supported') !== false);
check('page has recipients count element', strpos($page, 'id="recipientsCount"') !== false);
check('page no longer has single recipient input', strpos($page, 'id="recipient"') === false);

$send = file_get_contents($root . '/ajax/sms-gateway/send.php');
check('send reads recipients field', strpos($send, "['recipients']") !== false);
check('send keeps single recipient fallback', strpos($send, "['recipient']") !== false);
check('send validates at least one recipient', strpos($send, 'At least one valid recipient') !== false);
check('send loops over recipients', strpos($send, 'foreach ($recipients as $recipientNumber)') !== false);
check('send records per-recipient log', strpos($send, "db_insert('sms_logs',") !== false);
check('send writes bulk audit summary', strpos($send, 'bulk send') !== false);
check('send returns total/sent/failed', strpos($send, "'total' => \$total") !== false);
check('send returns failures detail', strpos($send, "'failures' => \$failures") !== false);
check('send refuses when none sent', strpos($send, 'No SMS could be sent') !== false);

$crud = file_get_contents($root . '/assets/js/crud.js');
check('crud counts recipients', strpos($crud, 'countRecipients') !== false);
check('crud updates recipientsCount', strpos($crud, 'recipientsCount') !== false);
check('crud handles partial failure warning', strpos($crud, 'res.failed > 0') !== false);

db_query('START TRANSACTION');

$id = sms_gateway_config_save([
    'gateway_name' => 'Bulk Test',
    'gateway_url' => 'mockgw://gateway/',
    'auth_token' => 'test-token',
    'username' => '',
    'password' => '',
    'sms_template' => '',
    'is_active' => 1,
]);

class BulkMockGatewayWrapper
{
    public $context;
    private $body = '';
    private $position = 0;
    public static $lastOptions = null;

    public function stream_open($path, $mode, $options, &$openedPath): bool
    {
        $opts = stream_context_get_options($this->context);
        $http = $opts['http'] ?? [];
        self::$lastOptions = $http;
        $body = json_decode($http['content'] ?? '{}', true);
        $this->body = json_encode(['ok' => true, 'to' => $body['to'] ?? '']);
        $this->position = 0;

        return true;
    }

    public function stream_read($count)
    {
        if ($this->position >= strlen($this->body)) {
            return false;
        }
        $chunk = substr($this->body, $this->position, $count);
        $this->position += strlen($chunk);

        return $chunk;
    }

    public function stream_eof(): bool
    {
        return $this->position >= strlen($this->body);
    }

    public function stream_stat(): array
    {
        return [];
    }

    public function stream_close(): bool
    {
        return true;
    }
}

stream_wrapper_register('mockgw', 'BulkMockGatewayWrapper');

$config = sms_gateway_config();

foreach (['+639171234571', '+639171234572', '+639171234573'] as $num) {
    $res = sms_gateway_send($config, $num, 'Bulk test message');
    check("send to $num succeeds", $res['success'] === true);
    check("send to $num uses correct to", strpos($res['response'], $num) !== false);
}

check('sms_logs table exists', count(db_fetch_all('SHOW TABLES LIKE "sms_logs"')) === 1);

stream_wrapper_unregister('mockgw');

db_query('ROLLBACK');

echo "\nResult: $pass passed, $fail failed\n";
exit($fail > 0 ? 1 : 0);
