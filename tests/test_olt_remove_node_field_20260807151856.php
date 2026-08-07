<?php

declare(strict_types=1);

session_start();

require_once 'C:/laragon/www/NoxRadius/config/config.php';
require_once 'C:/laragon/www/NoxRadius/config/database.php';
require_once 'C:/laragon/www/NoxRadius/helpers/db_helper.php';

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

$page = file_get_contents('C:/laragon/www/NoxRadius/pages/networks/olt-management.php');
$save = file_get_contents('C:/laragon/www/NoxRadius/ajax/networks/olt_save.php');

// 1. Topology Node field removed from the page form
check('page has no topology node select', !str_contains($page, 'Topology Node'));
check('page has no node_id form field', !str_contains($page, 'name="node_id"'));
check('page has no olt_node_id input', !str_contains($page, 'olt_node_id'));

// 2. Node column removed from the table
check('page has no Node table column', !str_contains($page, 'data-node-name'));
check('page has no node_name render', !str_contains($page, 'node_name'));

// 3. Save endpoint no longer handles node_id
check('save no longer validates node_id', !str_contains($save, 'node_id'));
check('save no longer persists node_id', !str_contains($save, "'node_id'"));

// 4. The rest of the device fields are still intact
foreach (['device_type', 'device_code', 'management_protocol', 'management_port'] as $f) {
    check("page still has $f", str_contains($page, $f));
}
check('page still has is_active toggle', str_contains($page, 'id="is_active"'));
check('save still persists device fields', str_contains($save, 'device_code'));
check('save still persists is_active', str_contains($save, 'is_active'));

echo "Result: {$pass} passed, {$fail} failed\n";
exit($fail > 0 ? 1 : 0);
