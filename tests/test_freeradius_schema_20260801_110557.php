<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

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

$expected = [
    'radacct', 'radcheck', 'radgroupcheck', 'radgroupreply', 'radreply',
    'radusergroup', 'radpostauth', 'radgroupmember', 'radippool', 'nas',
];

foreach ($expected as $table) {
    $exists = db_fetch_one(
        'SELECT COUNT(*) AS c FROM information_schema.tables
         WHERE table_schema = DATABASE() AND table_name = :t',
        [':t' => $table]
    );
    check("table $table exists", (int) $exists['c'] === 1);
}

$migration = file_get_contents(__DIR__ . '/../database/migrations/20260801110557_create_freeradius_schema.sql');
check('migration mentions radacct', strpos($migration, 'CREATE TABLE radacct') !== false);
check('migration mentions radcheck', strpos($migration, 'CREATE TABLE radcheck') !== false);
check('migration mentions nas', strpos($migration, 'CREATE TABLE nas') !== false);
check('migration safe header', strpos($migration, 'Destructive: NO') !== false);

$cols = db_fetch_all('SELECT COLUMN_NAME FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = "radacct"');
$colNames = array_column($cols, 'COLUMN_NAME');
check('radacct has acctsessiontime', in_array('acctsessiontime', $colNames, true));
check('radacct has framedipaddress', in_array('framedipaddress', $colNames, true));

echo "\nResult: $pass passed, $fail failed\n";
exit($fail > 0 ? 1 : 0);
