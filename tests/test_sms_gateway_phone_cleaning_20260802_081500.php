<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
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
check('helper has sms_parse_recipients', function_exists('sms_parse_recipients'));

// Spaces and dashes are stripped inside a single number.
check('normalize strips spaces', sms_normalize_phone('0917 123 4567') === '+639171234567');
check('normalize strips dashes', sms_normalize_phone('0917-123-4567') === '+639171234567');
check('normalize strips dashes on 09', sms_normalize_phone('0909-957-5101') === '+639099575101');
check('normalize strips spaces on 09', sms_normalize_phone('0909 957 5101') === '+639099575101');
check('normalize strips +63 spaced/dashed', sms_normalize_phone('+63 917-123-4567') === '+639171234567');
check('normalize strips 639 spaced', sms_normalize_phone('63917 123 4567') === '+639171234567');

// A recipient list whose entries contain spaces/dashes is cleaned.
$parsed = sms_parse_recipients("0909-957-5101\n0992-633-0882\n0917 123 4567");
check('list with spaces/dashes parsed', count($parsed) === 3);
check('first dashed number normalized', in_array('+639099575101', $parsed, true));
check('second dashed number normalized', in_array('+639926330882', $parsed, true));

// Numbers pasted space-separated on a single line are split into separate recipients.
$spaceList = sms_parse_recipients('09099575101 09926330882');
check('space-separated single line split', count($spaceList) === 2);
check('space-separated first number', in_array('+639099575101', $spaceList, true));
check('space-separated second number', in_array('+639926330882', $spaceList, true));

// Comma/semicolon lists with spaces and dashes.
$mixed = sms_parse_recipients('0909-957-5101, 0992 633 0882; +63 917 123 4567');
check('mixed separators parsed', count($mixed) === 3);

// Deduplication after cleaning.
$deduped = sms_parse_recipients("0909 957 5101\n0909-957-5101");
check('dedupes cleaned numbers', count($deduped) === 1 && $deduped[0] === '+639099575101');

// Invalid entries are still dropped.
$invalid = sms_parse_recipients("09099575101\nnot-a-number\n123\n+63917");
check('drops invalid numbers', count($invalid) === 1 && $invalid[0] === '+639099575101');

echo "\nResult: $pass passed, $fail failed\n";
exit($fail > 0 ? 1 : 0);
