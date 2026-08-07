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

// 1. migration files exist + recorded as applied
check(
    'board_index migration file exists',
    is_file('C:/laragon/www/NoxRadius/database/migrations/20260807223000_add_board_index_to_olt_devices.sql')
);
check(
    'number_of_boards migration file exists',
    is_file('C:/laragon/www/NoxRadius/database/migrations/20260807234500_add_number_of_boards_to_olt_devices.sql')
);
check(
    'number_of_boards migration recorded as applied',
    db_fetch_one('SELECT id FROM migrations WHERE filename = :f', ['f' => '20260807234500_add_number_of_boards_to_olt_devices.sql']) !== null
);

// 2. columns exist
$cols = array_column(
    DatabaseFactory::get_db_connection()->query('SHOW COLUMNS FROM olt_devices')->fetchAll(PDO::FETCH_ASSOC),
    'Field'
);
check('board_index column exists', in_array('board_index', $cols, true));
check('number_of_boards column exists', in_array('number_of_boards', $cols, true));

// 3. existing VSOL OLT row backfilled to 1 board
$olt = db_fetch_one(
    "SELECT board_index, number_of_boards FROM olt_devices WHERE management_ip = :ip AND deleted_at IS NULL",
    ['ip' => '10.99.0.254']
);
check('vsol OLT row board_index is 0', $olt !== null && (int) $olt['board_index'] === 0);
check('vsol OLT row number_of_boards is 1', $olt !== null && (int) $olt['number_of_boards'] === 1);

// 4. save endpoint validates + persists number_of_boards
$save = file_get_contents('C:/laragon/www/NoxRadius/ajax/networks/olt_save.php');
check('save validates number_of_boards', str_contains($save, 'number_of_boards'));
check('save validates board range 1-32', str_contains($save, 'Number of boards must be between 1 and 32'));
check('save persists number_of_boards', str_contains($save, "'number_of_boards' => \$numberOfBoards"));

// 5. management page exposes number_of_boards field + column
$page = file_get_contents('C:/laragon/www/NoxRadius/pages/networks/olt-management.php');
check('page has number_of_boards form field', str_contains($page, 'id="number_of_boards"'));
check('page has Boards column header', str_contains($page, '<th>Boards</th>'));
check('page renders number_of_boards cell', str_contains($page, "data-number-of-boards=") && str_contains($page, "<?= (int) \$olt['number_of_boards'] ?>"));
check('page edit populates number_of_boards', str_contains($page, 'tr.data("number-of-boards")'));
check('page add resets number_of_boards to 1', str_contains($page, '$("#number_of_boards").val(1)'));

// 6. telnet driver uses number_of_boards in interface gpon
$driver = new VsolV1600GSTelnetDriver(['id' => 4, 'management_ip' => '10.99.0.254', 'management_port' => 23, 'pon_port_count' => 1, 'number_of_boards' => 1]);
$ref = new ReflectionClass($driver);

$boardRef = $ref->getMethod('numberOfBoards');
$boardRef->setAccessible(true);
check('numberOfBoards default 1 when absent', $boardRef->invoke($driver) === 1);

$driverBoard = new VsolV1600GSTelnetDriver(['number_of_boards' => 4]);
$boardRef2 = new ReflectionClass($driverBoard);
$boardRef2M = $boardRef2->getMethod('numberOfBoards');
$boardRef2M->setAccessible(true);
check('numberOfBoards reads configured value', $boardRef2M->invoke($driverBoard) === 4);

$driverNeg = new VsolV1600GSTelnetDriver(['number_of_boards' => 0]);
$boardRef3 = new ReflectionClass($driverNeg);
$boardRef3M = $boardRef3->getMethod('numberOfBoards');
$boardRef3M->setAccessible(true);
check('numberOfBoards clamps zeros to 1', $boardRef3M->invoke($driverNeg) === 1);

// 7. poller loops board 0..number_of_boards-1 x pon 1..pon_port_count
$oltSrc = file_get_contents('C:/laragon/www/NoxRadius/helpers/olt.php');
check('poller loops boards', str_contains($oltSrc, 'for ($board = 0; $board < $boardCount; $board++)'));
check('poller loops ports', str_contains($oltSrc, 'for ($pon = 1; $pon <= $ponCount; $pon++)'));
check('driver builds interface gpon with board', str_contains($oltSrc, 'interface gpon {$board}/{$pon}'));
check('driver no longer hardcodes board 0', str_contains($oltSrc, 'interface gpon 0/{$pon}') === false);

// 8. onu-info page shows board separately from port
$info = file_get_contents('C:/laragon/www/NoxRadius/pages/networks/onu-info.php');
check('onu-info selects olt_board', str_contains($info, 'o.board_index AS olt_board'));
check('onu-info Board row uses olt_board', str_contains($info, "<?= (int) \$onu['olt_board'] ?>"));
check('onu-info gpon id includes board', str_contains($info, "gpon-onu_1/<?= (int) \$onu['olt_board'] ?>/<?= (int) \$onu['pon_port'] ?>"));

echo "Result: {$pass} passed, {$fail} failed\n";
exit($fail > 0 ? 1 : 0);
