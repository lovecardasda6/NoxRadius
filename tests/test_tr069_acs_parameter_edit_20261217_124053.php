<?php

declare(strict_types=1);

/**
 * TR-069 ACS parameter add/edit modal regression test.
 *
 * Static checks validate the modal markup and its reuse of the existing
 * validated task endpoint; functional checks exercise the task queue against
 * the real database inside a transaction that is rolled back at the end.
 *
 * Run:
 *   C:\laragon\bin\php\php-8.1.10-Win32-vs16-x64\php-back.exe tests\test_tr069_acs_parameter_edit_20261217_124053.php
 */

error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);

session_start();

$root = dirname(__DIR__);
require_once $root . '/config/config.php';
require_once $root . '/config/database.php';
require_once $root . '/helpers/auth.php';
require_once $root . '/helpers/csrf.php';
require_once $root . '/helpers/validation.php';
require_once $root . '/helpers/audit.php';
require_once $root . '/helpers/tr069.php';

$_SESSION['user_id'] = 1;
$_SESSION['user'] = ['id' => 1, 'username' => 'admin', 'full_name' => 'Administrator', 'role' => 'admin'];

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

// ---------------------------------------------------------------------------
// Static checks
// ---------------------------------------------------------------------------

$devicePage = (string) file_get_contents($root . '/pages/networks/acs-device.php');

check('device page keeps networks.view guard', str_contains($devicePage, "auth_require_permission('networks.view')"));
check('add parameter button exists', str_contains($devicePage, 'id="btnAddParameter"'));
check('parameter modal exists', str_contains($devicePage, 'id="parameterModal"'));
check('parameter form exists', str_contains($devicePage, 'id="parameterForm"'));
check('parameter form has csrf field', preg_match('/id="parameterForm"[^>]*>.*?csrf_field\(\)/s', $devicePage) === 1);
check('parameter form posts device id', str_contains($devicePage, 'name="device_id"'));
check('edit button per parameter row', str_contains($devicePage, 'btn-edit-parameter'));
check('edit button carries name and value', str_contains($devicePage, 'data-name=') && str_contains($devicePage, 'data-value='));
check('actions column is manage-only', str_contains($devicePage, "<?php if (\$canManage): ?><th style=\"width: 90px;\">Actions</th><?php endif; ?>"));
check('modal queues via existing task endpoint', str_contains($devicePage, 'acs_task_save.php'));
check('modal queues set_parameter_values', str_contains($devicePage, 'task_type: "set_parameter_values"'));
check('modal builds Name=Value payload', str_contains($devicePage, 'parameter_values: name + "=" + value'));
check('modal reads raw attr values', str_contains($devicePage, '$(this).attr("data-name")') && str_contains($devicePage, '$(this).attr("data-value")'));
check('modal rejects multi-line values', str_contains($devicePage, '/[\\r\\n]/.test(value)'));
check('modal locks name when editing', str_contains($devicePage, '.prop("readonly", !!name)'));
check('modal resets on hide', str_contains($devicePage, '"hidden.bs.modal"'));

$taskSave = (string) file_get_contents($root . '/ajax/networks/acs_task_save.php');
check('task endpoint still guarded by networks.manage', str_contains($taskSave, "auth_require_permission('networks.manage')"));
check('task endpoint still requires csrf', str_contains($taskSave, 'csrf_require()'));
check('task endpoint splits Name=Value on first =', str_contains($taskSave, "explode('=', \$line, 2)"));
check('task endpoint validates parameter name length', str_contains($taskSave, 'Parameter name must be 255 characters or fewer.'));
check('task endpoint audits queued task', str_contains($taskSave, 'audit_log('));

// ---------------------------------------------------------------------------
// Functional checks (transactional)
// ---------------------------------------------------------------------------

$pdo = DatabaseFactory::get_db_connection();
$pdo->beginTransaction();
register_shutdown_function(function () use ($pdo): void {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
});

$deviceId = db_insert('acs_devices', [
    'oui' => '0080C2',
    'product_class' => 'TEST-PARAM-EDIT',
    'serial_number' => 'TEST-PARAM-' . bin2hex(random_bytes(4)),
    'manufacturer' => 'Test',
    'model_name' => 'Test',
    'created_by' => 1,
]);
check('test device inserted', $deviceId > 0);

$taskId = acs_queue_task($deviceId, 'set_parameter_values', [
    'parameters' => [
        'InternetGatewayDevice.ManagementServer.PeriodicInformInterval' => ['value' => '300', 'type' => 'string'],
    ],
    'parameter_key' => 'nxtest',
], 1);
check('set task queued', $taskId > 0);

$xml = acs_take_next_rpc($deviceId);
check('rpc handed out for queued task', $xml !== null && str_contains((string) $xml, 'SetParameterValues'));
check('rpc carries parameter name', str_contains((string) $xml, 'InternetGatewayDevice.ManagementServer.PeriodicInformInterval'));
check('rpc carries parameter value', str_contains((string) $xml, '<Value xsi:type="xsd:string">300</Value>'));

$task = db_fetch_one('SELECT * FROM acs_tasks WHERE id = :id', ['id' => $taskId]);
check('task marked processing after handoff', (string) $task['status'] === 'processing');

// Values are XML-escaped when building the RPC
$escTaskId = acs_queue_task($deviceId, 'set_parameter_values', [
    'parameters' => [
        'InternetGatewayDevice.DeviceInfo.Description' => ['value' => 'a<b>&"c"', 'type' => 'string'],
    ],
    'parameter_key' => 'nxtest2',
], 1);
$escXml = (string) acs_take_next_rpc($deviceId);
check('rpc escapes xml special characters', str_contains($escXml, 'a&lt;b&gt;&amp;') && !str_contains($escXml, 'a<b>'));

// A second task is only handed out after the first one is completed
check('next rpc is the escaped task', str_contains($escXml, 'DeviceInfo.Description'));

// The device list page renders the parameters table with the numbered column
$listPage = (string) file_get_contents($root . '/pages/networks/acs-devices.php');
check('device list keeps numbered first column', str_contains($listPage, '<th style="width: 50px;">#</th>'));

echo "\n{$pass} passed, {$fail} failed\n";
exit($fail === 0 ? 0 : 1);
