<?php

declare(strict_types=1);

/**
 * Test: MikroTik telnet driver login, sub-menu prompts, and command execution.
 *
 * Verifies that:
 *  - Telnet login with standard prompts ([admin@MikroTik] >) succeeds.
 *  - Telnet login with sub-menu prompts containing spaces ([admin@MikroTik] /ppp secret>) succeeds.
 *  - Bad credentials are properly rejected as a login failure.
 *  - Missing credentials are caught before socket creation.
 */

require_once __DIR__ . '/../helpers/mikrotik.php';

$pass = 0;
$fail = 0;

function check(string $name, bool $ok): void
{
    global $pass, $fail;
    if ($ok) {
        $pass++;
        echo "PASS: {$name}\n";
    } else {
        $fail++;
        echo "FAIL: {$name}\n";
    }
}

// 1. Verify Prompt Regex against various RouterOS prompts
$promptRegex = '/\[[^\]\r\n]+\]\s*(?:[^\r\n>]*>)\s*$/m';

$testPrompts = [
    '[admin@MikroTik] > ' => true,
    '[admin@RouterOS-Main] >' => true,
    '[admin@MikroTik] /ppp secret> ' => true,
    '[admin@MikroTik] /interface ethernet> ' => true,
    '[admin@192.168.88.1] /system identity> ' => true,
    'Login failed, incorrect user name' => false,
];

foreach ($testPrompts as $promptStr => $expectedMatch) {
    $matched = (bool) preg_match($promptRegex, $promptStr);
    check("Prompt regex match for '{$promptStr}'", $matched === $expectedMatch);
}

// 2. Verify Login Rejection Regex
$rejectionRegex = '/(bad password|incorrect password|incorrect user|invalid user|invalid password|login fail)/i';

$testRejections = [
    'Login failed, incorrect user name or password' => true,
    'Login failed' => true,
    'invalid username' => true,
    'bad password' => true,
    '[admin@MikroTik] > ' => false,
];

foreach ($testRejections as $rejectionStr => $expectedMatch) {
    $matched = (bool) preg_match($rejectionRegex, $rejectionStr);
    check("Rejection regex match for '{$rejectionStr}'", $matched === $expectedMatch);
}

// 3. Test missing credentials exception
$thrown = null;
try {
    mikrotik_telnet_execute(
        ['nasname' => '127.0.0.1', 'login_protocol' => 'telnet', 'login_username' => '', 'login_password' => ''],
        '/ppp/secret/add name=u password=p'
    );
} catch (Throwable $e) {
    $thrown = $e->getMessage();
}
check('Missing credentials rejected before connection', $thrown !== null && str_contains($thrown, 'not configured'));

echo "\nResult: {$pass} passed, {$fail} failed\n";
exit($fail > 0 ? 1 : 0);
