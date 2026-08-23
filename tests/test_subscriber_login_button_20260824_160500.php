<?php

declare(strict_types=1);

$pass = 0;
$fail = 0;
function check(string $name, bool $ok): void
{
    global $pass, $fail;
    if ($ok) { $pass++; echo "PASS: $name\n"; }
    else { $fail++; echo "FAIL: $name\n"; }
}

$landing = file_get_contents('C:/laragon/www/NoxRadius/index.php');
check('landing page exists', $landing !== false);
check('navbar has subscriber login button', strpos($landing, 'href="pages/subscriber-portal/login.php"') !== false);
check('navbar button labeled Subscriber Login', substr_count($landing, 'Subscriber Login') >= 2);
check('cta band also links subscriber portal', strpos($landing, 'btn btn-light-custom') !== false && strpos($landing, '<i class="bi bi-person-circle me-1"></i>Subscriber Login') !== false);
check('admin login still present', strpos($landing, "href=\"login.php\" class=\"btn btn-outline-secondary btn-sm\"") !== false);

check('subscriber portal login target exists', file_exists('C:/laragon/www/NoxRadius/pages/subscriber-portal/login.php'));

echo "\n{$pass} passed, {$fail} failed\n";
exit($fail === 0 ? 0 : 1);
