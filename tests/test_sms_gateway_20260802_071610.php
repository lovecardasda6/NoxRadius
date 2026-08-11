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

check('migration exists', is_file($root . '/database/migrations/20260802071610_create_sms_gateway_tables.sql'));

check('sms_gateway_config table exists', db_fetch_one('SHOW TABLES LIKE :t', ['t' => 'sms_gateway_config']) !== null);
check('sms_logs table exists', db_fetch_one('SHOW TABLES LIKE :t', ['t' => 'sms_logs']) !== null);

$configCols = array_column(db_query('SHOW COLUMNS FROM sms_gateway_config')->fetchAll(PDO::FETCH_ASSOC), 'Field');
foreach (['created_by', 'updated_by', 'created_at', 'updated_at', 'deleted_by', 'deleted_at', 'deleted_remarks'] as $col) {
    check("sms_gateway_config has $col", in_array($col, $configCols, true));
}

$logCols = array_column(db_query('SHOW COLUMNS FROM sms_logs')->fetchAll(PDO::FETCH_ASSOC), 'Field');
foreach (['recipient', 'message', 'status', 'response', 'error_message', 'sent_by', 'created_by', 'created_at'] as $col) {
    check("sms_logs has $col", in_array($col, $logCols, true));
}

check('helper has sms_gateway_config', function_exists('sms_gateway_config'));
check('helper has sms_gateway_config_save', function_exists('sms_gateway_config_save'));
check('helper has sms_gateway_send', function_exists('sms_gateway_send'));
check('helper has sms_gateway_build_payload', function_exists('sms_gateway_build_payload'));

$defaultPayload = sms_gateway_build_payload('', '+639171234567', 'Hello world');
check('default payload is JSON', json_decode($defaultPayload, true) !== null);
$decoded = json_decode($defaultPayload, true);
check('default payload has to', ($decoded['to'] ?? '') === '+639171234567');
check('default payload has message', ($decoded['message'] ?? '') === 'Hello world');

$templatePayload = sms_gateway_build_payload('{"to":"{phone}","body":"{message}"}', '+639171234567', 'Templated');
check('template payload replaces {phone}', strpos($templatePayload, '+639171234567') !== false);
check('template payload replaces {message}', strpos($templatePayload, 'Templated') !== false);

$emptyConfig = sms_gateway_send(['gateway_url' => ''], '+639171234567', 'test');
check('send fails when URL empty', $emptyConfig['success'] === false);
check('send empty URL error message', $emptyConfig['error'] !== '');

db_query('START TRANSACTION');

$id = sms_gateway_config_save([
    'gateway_name' => 'Test Gateway',
    'gateway_url' => 'http://127.0.0.1:1/',
    'auth_token' => 'tok',
    'username' => '',
    'password' => '',
    'sms_template' => '',
    'is_active' => 1,
]);
check('config insert returns id', (int) $id > 0);

$saved = sms_gateway_config();
check('config saved with name', ($saved['gateway_name'] ?? '') === 'Test Gateway');
check('config saved created_by', (int) ($saved['created_by'] ?? 0) === 1);

sms_gateway_config_save([
    'gateway_name' => 'Updated Gateway',
    'gateway_url' => 'http://127.0.0.1:1/',
    'auth_token' => 'tok2',
    'username' => '',
    'password' => '',
    'sms_template' => '',
    'is_active' => 0,
]);
check('config singleton still one row', (int) db_fetch_one('SELECT COUNT(*) AS count FROM sms_gateway_config')['count'] === 1);
$updated = sms_gateway_config();
check('config update persisted name', ($updated['gateway_name'] ?? '') === 'Updated Gateway');
check('config update sets updated_by', (int) ($updated['updated_by'] ?? 0) === 1);

// Real HTTP path against a local mock gateway (stream wrapper)
class MockGatewayWrapper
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

        $this->body = json_encode([
            'ok' => true,
            'received' => [
                'method' => $http['method'] ?? '',
                'header' => $http['header'] ?? '',
                'content' => $http['content'] ?? '',
            ],
        ]);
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

stream_wrapper_register('mockgw', 'MockGatewayWrapper');

$httpConfig = [
    'gateway_url' => 'mockgw://gateway/',
    'auth_token' => 'test-token',
    'username' => '',
    'password' => '',
    'sms_template' => '',
];
$good = sms_gateway_send($httpConfig, '+639171234567', 'Mock message');
check('HTTP send succeeds with valid token', $good['success'] === true);
check('HTTP send returns gateway body', $good['response'] !== '' && strpos($good['response'], '"ok":true') !== false);

$httpOptions = MockGatewayWrapper::$lastOptions;
check('request method is POST', ($httpOptions['method'] ?? '') === 'POST');
check('Authorization header sent', strpos((string) ($httpOptions['header'] ?? ''), 'Authorization: test-token') !== false);
check('JSON content sent with recipient', strpos((string) ($httpOptions['content'] ?? ''), '+639171234567') !== false);
check('JSON content sent with message', strpos((string) ($httpOptions['content'] ?? ''), 'Mock message') !== false);

$templateConfig = $httpConfig;
$templateConfig['sms_template'] = '{"to":"{phone}","body":"{message}"}';
$tpl = sms_gateway_send($templateConfig, '+639171234567', 'Templated msg');
check('HTTP send succeeds with template', $tpl['success'] === true);
check('template body uses body key', strpos((string) (MockGatewayWrapper::$lastOptions['content'] ?? ''), '"body":"Templated msg"') !== false);

stream_wrapper_unregister('mockgw');

$page = file_get_contents($root . '/pages/sms-gateway/index.php');
check('page guarded by sms_gateway.view', strpos($page, "auth_require_permission('sms_gateway.view')") !== false);
check('page has # column', strpos($page, '>#</th>') !== false);
check('page has gateway config form', strpos($page, 'id="smsConfigForm"') !== false);
check('page has gateway_url field', strpos($page, 'id="gateway_url"') !== false);
check('page has auth_token field', strpos($page, 'id="auth_token"') !== false);
check('page has sms_template field', strpos($page, 'id="sms_template"') !== false);
check('page has send form', strpos($page, 'id="smsSendForm"') !== false);
check('page has recipients field', strpos($page, 'id="recipients"') !== false);
check('page has message field', strpos($page, 'id="message"') !== false);
check('page has smsLogTable', strpos($page, 'id="smsLogTable"') !== false);
check('page calls initCrud smsGateway', strpos($page, "initCrud('smsGateway')") !== false);

$configSave = file_get_contents($root . '/ajax/sms-gateway/config_save.php');
check('config_save requires sms_gateway.manage', strpos($configSave, "auth_require_permission('sms_gateway.manage')") !== false);
check('config_save requires csrf', strpos($configSave, 'csrf_require()') !== false);
check('config_save validates gateway_url', strpos($configSave, 'Gateway URL is required') !== false);
check('config_save logs audit', strpos($configSave, 'audit_log(') !== false);

$send = file_get_contents($root . '/ajax/sms-gateway/send.php');
check('send requires sms_gateway.manage', strpos($send, "auth_require_permission('sms_gateway.manage')") !== false);
check('send requires csrf', strpos($send, 'csrf_require()') !== false);
check('send validates recipients', strpos($send, 'At least one valid recipient') !== false);
check('send validates message', strpos($send, 'Message is required') !== false);
check('send limits 160 chars', strpos($send, '160') !== false);
check('send checks gateway enabled', strpos($send, 'is disabled') !== false);
check('send logs audit', strpos($send, 'audit_log(') !== false);

$crud = file_get_contents($root . '/assets/js/crud.js');
check('crud.js has initSmsGateway', strpos($crud, 'CRUD.initSmsGateway') !== false);
check('crud.js posts to config_save', strpos($crud, 'config_save.php') !== false);
check('crud.js posts to send.php', strpos($crud, 'sms-gateway/send.php') !== false);

$sidebar = file_get_contents($root . '/templates/partials/sidebar.php');
check('sidebar no longer has SMS Gateway under System', strpos($sidebar, "'page' => 'sms-gateway'") === false && strpos($sidebar, "'label' => 'SMS Gateway'") === false);
check('sidebar no longer gates SMS Gateway by permission', strpos($sidebar, "'permission' => 'sms_gateway.view'") === false);

$auth = file_get_contents($root . '/helpers/auth.php');
check('staff has sms_gateway.manage', strpos($auth, 'sms_gateway.manage') !== false);
check('viewer has sms_gateway.view', strpos($auth, "sms_gateway.view") !== false);

db_query('ROLLBACK');

echo "\nResult: $pass passed, $fail failed\n";
exit($fail > 0 ? 1 : 0);
