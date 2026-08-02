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

check('helper has sms_normalize_phone', function_exists('sms_normalize_phone'));
check('helper has sms_templates_list', function_exists('sms_templates_list'));
check('helper has sms_template_get', function_exists('sms_template_get'));
check('helper has sms_template_save', function_exists('sms_template_save'));
check('helper has sms_template_delete', function_exists('sms_template_delete'));

check('normalize 09XXXXXXXXX', sms_normalize_phone('09171234567') === '+639171234567');
check('normalize 9XXXXXXXXX', sms_normalize_phone('9171234567') === '+639171234567');
check('normalize 639XXXXXXXXX', sms_normalize_phone('639171234567') === '+639171234567');
check('normalize +639XXXXXXXXX unchanged', sms_normalize_phone('+639171234567') === '+639171234567');
check('normalize with dashes', sms_normalize_phone('0917-123-4567') === '+639171234567');
check('normalize with spaces', sms_normalize_phone('+63 917 123 4567') === '+639171234567');
check('normalize with parens', sms_normalize_phone('(0917)1234567') === '+639171234567');
check('normalize empty string', sms_normalize_phone('') === '');

$mixed = sms_parse_recipients("09171234567\n+639171234567\n+63 917 123 4567");
check('mixed formats dedupe to one number', count($mixed) === 1 && $mixed[0] === '+639171234567');

$mixedBulk = sms_parse_recipients("09171234567, +639171234568; 639171234569\nnot-a-number");
check('bulk mixed formats parsed', count($mixedBulk) === 3);
check('bulk first number normalized', in_array('+639171234567', $mixedBulk, true));

db_query('START TRANSACTION');

$baseCount = count(sms_templates_list());

$id = sms_template_save(['template_name' => 'Payment Reminder', 'body' => 'Dear customer, your payment is due today.', 'is_active' => 1]);
check('template insert returns id > 0', $id > 0);

$row = sms_template_get($id);
check('template get returns row', $row !== null);
check('template name saved', $row['template_name'] === 'Payment Reminder');
check('template body saved', $row['body'] === 'Dear customer, your payment is due today.');
check('template active by default', (int) $row['is_active'] === 1);
check('template created_by set', (int) $row['created_by'] === 1);

sms_template_save(['template_name' => 'Outage Notice', 'body' => 'Maintenance in progress, service will resume shortly.', 'is_active' => 1]);
check('template list grows by two', count(sms_templates_list()) === $baseCount + 2);
check('template list contains Outage Notice', in_array('Outage Notice', array_column(sms_templates_list(), 'template_name'), true));

sms_template_save(['template_name' => 'Payment Reminder Updated', 'body' => 'Your balance is overdue.', 'is_active' => 0], $id);
$updated = sms_template_get($id);
check('template update name', $updated['template_name'] === 'Payment Reminder Updated');
check('template update body', $updated['body'] === 'Your balance is overdue.');
check('template update inactive', (int) $updated['is_active'] === 0);

sms_template_delete($id, 'Replaced with new reminder');
$deleted = db_fetch_one('SELECT * FROM sms_templates WHERE id = :id', ['id' => $id]);
check('template soft deleted_at set', $deleted['deleted_at'] !== null);
check('template soft delete remarks', $deleted['deleted_remarks'] === 'Replaced with new reminder');
check('template excluded from list', count(sms_templates_list()) === $baseCount + 1);
check('template get returns null after delete', sms_template_get($id) === null);

$auditLogsTable = count(db_fetch_all('SHOW TABLES LIKE "audit_logs"')) === 1;
check('audit_logs table exists', $auditLogsTable);

db_query('ROLLBACK');

$page = file_get_contents($root . '/pages/sms-gateway/index.php');
check('page has template select', strpos($page, 'id="templateSelect"') !== false);
check('page has templates table', strpos($page, 'id="smsTemplateTable"') !== false);
check('page has add template button', strpos($page, 'id="addTemplateBtn"') !== false);
check('page has template modal form', strpos($page, 'id="smsTemplateForm"') !== false);
check('page has template body counter', strpos($page, 'id="templateBodyCount"') !== false);
check('page has space/dash hint', strpos($page, 'Spaces and dashes are ignored') !== false);
check('page has use-template button class', strpos($page, 'btn-use-template') !== false);

$save = file_get_contents($root . '/ajax/sms-gateway/template_save.php');
check('save has manage permission', strpos($save, "auth_require_permission('sms_gateway.manage')") !== false);
check('save has csrf check', strpos($save, 'csrf_require()') !== false);
check('save validates name', strpos($save, 'Template name is required.') !== false);
check('save validates body', strpos($save, 'Message body is required.') !== false);
check('save enforces 160 limit', strpos($save, 'must not exceed 160 characters') !== false);
check('save audits add/update', strpos($save, "audit_log('sms_gateway'") !== false);

$delete = file_get_contents($root . '/ajax/sms-gateway/template_delete.php');
check('delete has manage permission', strpos($delete, "auth_require_permission('sms_gateway.manage')") !== false);
check('delete uses soft delete', strpos($delete, 'sms_template_delete') !== false);
check('delete audits', strpos($delete, "audit_log('sms_gateway'") !== false);

$crud = file_get_contents($root . '/assets/js/crud.js');
check('crud inits template table', strpos($crud, '#smsTemplateTable') !== false);
check('crud loads template on select change', strpos($crud, 'templateSelect') !== false);
check('crud use-template handler', strpos($crud, 'btn-use-template') !== false);
check('crud template form submit', strpos($crud, 'template_save.php') !== false);
check('crud template delete handler', strpos($crud, 'template_delete.php') !== false);

$mig = file_get_contents($root . '/database/migrations/20260802075000_create_sms_templates_table.sql');
check('migration creates table', strpos($mig, 'CREATE TABLE sms_templates') !== false);
check('migration has audit columns', strpos($mig, 'deleted_remarks') !== false);

echo "\nResult: $pass passed, $fail failed\n";
exit($fail > 0 ? 1 : 0);
