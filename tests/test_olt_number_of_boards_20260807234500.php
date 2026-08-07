<?php

declare(strict_types=1);

session_start();

require_once 'C:/laragon/www/NoxRadius/config/config.php';
require_once 'C:/laragon/www/NoxRadius/config/database.php';
require_once 'C:/laragon/www/NoxRadius/helpers/db_helper.php';
require_once 'C:/laragon/www/NoxRadius/helpers/olt.php';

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

// 1. migration file exists + recorded as applied
check(
    'migration file exists',
    is_file('C:/laragon/www/NoxRadius/database/migrations/20260807234500_add_number_of_boards_to_olt_devices.sql')
);
check(
    'migration recorded as applied',
    db_fetch_one('SELECT id FROM migrations WHERE filename = :f', ['f' => '20260807234500_add_number_of_boards_to_olt_devices.sql']) !== null
);

// 2. column exists
$cols = array_column(
    DatabaseFactory::get_db_connection()->query('SHOW COLUMNS FROM olt_devices')->fetchAll(PDO::FETCH_ASSOC),
    'Field'
);
check('number_of_boards column exists', in_array('number_of_boards', $cols, true));

// 3. existing VSOL OLT row defaulted to 1 board
$olt = db_fetch_one(
    'SELECT number_of_boards FROM olt_devices WHERE management_ip = :ip AND deleted_at IS NULL',
    ['ip' => '10.99.0.254']
);
check('vsol OLT row number_of_boards is 1', $olt !== null && (int) $olt['number_of_boards'] === 1);

// 4. save endpoint validates + persists number_of_boards
$save = file_get_contents('C:/laragon/www/NoxRadius/ajax/networks/olt_save.php');
check('save validates number_of_boards', str_contains($save, 'number_of_boards'));
check('save rejects < 1', str_contains($save, 'Number of boards must be between 1 and 32'));
check('save persists number_of_boards', str_contains($save, "'number_of_boards' => \$numberOfBoards"));

// 5. management page exposes Number of Board field + column
$page = file_get_contents('C:/laragon/www/NoxRadius/pages/networks/olt-management.php');
check('page has Number of Board form field', str_contains($page, 'id="number_of_boards"'));
check('page labels field Number of Board', str_contains($page, 'Number of Board'));
check('page has Boards column header', str_contains($page, '<th>Boards</th>'));
check('page renders number_of_boards cell', str_contains($page, "<?= (int) \$olt['number_of_boards'] ?>"));
check('page edit populates number_of_boards', str_contains($page, 'tr.data("number-of-boards")'));
check('page add resets number_of_boards to 1', str_contains($page, '$("#number_of_boards").val(1)'));

// 6. telnet driver reads number_of_boards for the board loop
$driver = new VsolV1600GSTelnetDriver(['number_of_boards' => 2]);
$ref = new ReflectionClass($driver);
$boardRef = $ref->getMethod('numberOfBoards');
$boardRef->setAccessible(true);
check('numberOfBoards reads configured value', $boardRef->invoke($driver) === 2);

// 7. poller iterates board 0..N-1 x port 1..P
$oltSrc = file_get_contents('C:/laragon/www/NoxRadius/helpers/olt.php');
check('poller outer loop over boards', str_contains($oltSrc, 'for ($board = 0; $board < $boardCount; $board++)'));
check('poller inner loop over ports', str_contains($oltSrc, 'for ($pon = 1; $pon <= $ponCount; $pon++)'));
check('interface gpon uses board/pon', str_contains($oltSrc, 'interface gpon {$board}/{$pon}'));
check('pollPort takes board and pon', str_contains($oltSrc, 'private function pollPort(int $board, int $pon)'));

echo "Result: {$pass} passed, {$fail} failed\n";
exit($fail > 0 ? 1 : 0);
