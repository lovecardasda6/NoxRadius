<?php

declare(strict_types=1);

session_start();

require_once 'C:/laragon/www/NoxRadius/config/config.php';
require_once 'C:/laragon/www/NoxRadius/config/database.php';
require_once 'C:/laragon/www/NoxRadius/helpers/auth.php';
require_once 'C:/laragon/www/NoxRadius/helpers/csrf.php';
require_once 'C:/laragon/www/NoxRadius/helpers/validation.php';
require_once 'C:/laragon/www/NoxRadius/helpers/audit.php';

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

$COLUMNS = ['created_by', 'updated_by', 'created_at', 'updated_at', 'deleted_by', 'deleted_at', 'deleted_remarks'];
$TABLES = ['users', 'branches', 'employees', 'nodes', 'nas', 'radacct', 'radcheck', 'radgroupcheck', 'radgroupreply', 'radreply', 'radusergroup', 'radpostauth', 'radgroupmember', 'radippool'];

check('migration exists', file_exists('C:/laragon/www/NoxRadius/database/migrations/20260801111752_add_record_audit_columns.sql'));

foreach ($TABLES as $table) {
    $cols = array_column(db_query("SHOW COLUMNS FROM `$table`")->fetchAll(PDO::FETCH_ASSOC), 'Field');
    $missing = array_values(array_diff($COLUMNS, $cols));
    check("audit columns on $table", empty($missing));
}

$cols = array_column(db_query('SHOW COLUMNS FROM audit_logs')->fetchAll(PDO::FETCH_ASSOC), 'Field');
check('audit_logs has no deleted_at', !in_array('deleted_at', $cols, true));

check('helpers/audit.php has audit_add_columns', function_exists('audit_add_columns'));
check('helpers/audit.php has audit_update_columns', function_exists('audit_update_columns'));
check('helpers/audit.php has soft_delete', function_exists('soft_delete'));
check('helpers/audit.php has audit_created_by', function_exists('audit_created_by'));

check('audit_add_columns sets created_by', (audit_add_columns(['name' => 'x'])['created_by'] ?? null) === 1);
check('audit_update_columns sets updated_by', (audit_update_columns(['name' => 'x'])['updated_by'] ?? null) === 1);

db_query('START TRANSACTION');

$baseVisibleCount = count(db_fetch_all('SELECT id FROM branches WHERE deleted_at IS NULL'));

$id = db_insert('branches', audit_add_columns([
    'name' => 'Soft Delete Branch',
    'code' => 'SOFT',
    'address' => '1 Soft St',
    'city' => 'Softville',
    'status' => 'active',
]));
check('insert with audit columns ok', (int) $id > 0);

$row = db_fetch_one('SELECT * FROM branches WHERE id = :id', ['id' => $id]);
check('created_by recorded', (int) $row['created_by'] === 1);
check('created_at recorded', $row['created_at'] !== null);
check('not deleted initially', $row['deleted_at'] === null);

db_update('branches', audit_update_columns(['city' => 'Updated City']), 'id = :id', ['id' => $id]);
$row = db_fetch_one('SELECT * FROM branches WHERE id = :id', ['id' => $id]);
check('updated_by recorded', (int) $row['updated_by'] === 1);
check('updated_at recorded', $row['updated_at'] !== null);

$affected = soft_delete('branches', $id, 'Test remarks');
check('soft_delete returns affected row', (int) $affected === 1);

$row = db_fetch_one('SELECT * FROM branches WHERE id = :id', ['id' => $id]);
check('deleted_at set', $row['deleted_at'] !== null);
check('deleted_by set', (int) $row['deleted_by'] === 1);
check('deleted_remarks set', $row['deleted_remarks'] === 'Test remarks');

$visible = db_fetch_all('SELECT id FROM branches WHERE deleted_at IS NULL');
check('soft-deleted record hidden from list', count($visible) === $baseVisibleCount);

$secondDelete = soft_delete('branches', $id, 'again');
check('soft_delete ignores already deleted', (int) $secondDelete === 0);

$row = db_fetch_one('SELECT * FROM branches WHERE id = :id', ['id' => $id]);
check('record still exists in table', $row !== null);

db_query('ROLLBACK');

$branchPage = file_get_contents('C:/laragon/www/NoxRadius/pages/branches/index.php');
check('branches page filters deleted_at IS NULL', strpos($branchPage, 'deleted_at IS NULL') !== false);

$empPage = file_get_contents('C:/laragon/www/NoxRadius/pages/employees/index.php');
check('employees page filters deleted_at IS NULL', strpos($empPage, 'deleted_at IS NULL') !== false);

$nodePage = file_get_contents('C:/laragon/www/NoxRadius/pages/networks/nodes.php');
check('nodes page filters deleted_at IS NULL', strpos($nodePage, 'deleted_at IS NULL') !== false);

$nasPage = file_get_contents('C:/laragon/www/NoxRadius/pages/networks/nas.php');
check('nas page filters deleted_at IS NULL', strpos($nasPage, 'deleted_at IS NULL') !== false);

$mapPage = file_get_contents('C:/laragon/www/NoxRadius/pages/networks/live-map.php');
check('live map filters deleted_at IS NULL', strpos($mapPage, 'deleted_at IS NULL') !== false);

$search = file_get_contents('C:/laragon/www/NoxRadius/ajax/networks/search_nodes.php');
check('search_nodes filters deleted_at IS NULL', strpos($search, 'deleted_at IS NULL') !== false);

$saveBranch = file_get_contents('C:/laragon/www/NoxRadius/ajax/branches/save.php');
check('branch save sets created_by', strpos($saveBranch, 'audit_add_columns') !== false);
check('branch save sets updated_by', strpos($saveBranch, 'audit_update_columns') !== false);

$delBranch = file_get_contents('C:/laragon/www/NoxRadius/ajax/branches/delete.php');
check('branch delete uses soft_delete', strpos($delBranch, 'soft_delete') !== false);
check('branch delete reads remarks', strpos($delBranch, "['remarks']") !== false);

$saveEmp = file_get_contents('C:/laragon/www/NoxRadius/ajax/employees/save.php');
check('employee save sets created_by', strpos($saveEmp, 'audit_add_columns') !== false);

$delEmp = file_get_contents('C:/laragon/www/NoxRadius/ajax/employees/delete.php');
check('employee delete uses soft_delete', strpos($delEmp, 'soft_delete') !== false);

$saveNode = file_get_contents('C:/laragon/www/NoxRadius/ajax/networks/save.php');
check('node save sets created_by', strpos($saveNode, 'audit_add_columns') !== false);

$delNode = file_get_contents('C:/laragon/www/NoxRadius/ajax/networks/delete.php');
check('node delete uses soft_delete', strpos($delNode, 'soft_delete') !== false);

$saveNas = file_get_contents('C:/laragon/www/NoxRadius/ajax/networks/save_nas.php');
check('nas save sets created_by', strpos($saveNas, 'audit_add_columns') !== false);

$delNas = file_get_contents('C:/laragon/www/NoxRadius/ajax/networks/delete_nas.php');
check('nas delete uses soft_delete', strpos($delNas, 'soft_delete') !== false);

$crud = file_get_contents('C:/laragon/www/NoxRadius/assets/js/crud.js');
check('crud.js has confirmDelete', strpos($crud, 'confirmDelete') !== false);
check('crud.js sends remarks', strpos($crud, 'remarks') !== false);

$guidelines = file_get_contents('C:/laragon/www/NoxRadius/project-init/_appendable_guidelines.md');
check('guidelines have Section 17 soft delete', strpos($guidelines, '17.') !== false && strpos($guidelines, 'soft delete') !== false);

echo "\nResult: $pass passed, $fail failed\n";
