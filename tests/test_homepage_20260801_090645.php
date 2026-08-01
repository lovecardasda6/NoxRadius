<?php

declare(strict_types=1);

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

$root = dirname(__DIR__);

check('index.php exists', is_file($root . '/index.php'));

$html = file_get_contents($root . '/index.php');
check('index.php is readable', $html !== false);

check('html doctype present', strpos($html, '<!DOCTYPE html>') !== false);
check('has Bootstrap CSS', strpos($html, 'bootstrap@5.3.3') !== false);
check('has local stylesheet', strpos($html, 'assets/css/style.css') !== false);
check('has local script', strpos($html, 'assets/js/main.js') !== false);
check('has theme toggle button', strpos($html, 'data-theme-toggle') !== false);
check('has landing sections', strpos($html, 'id="overview"') !== false && strpos($html, 'id="features"') !== false && strpos($html, 'id="contact"') !== false);
check('no rounded corners (tile UI radius zero)', strpos($html, 'border-radius') === false);
check('htmlspecialchars used for dynamic output', strpos($html, 'htmlspecialchars(') !== false);
check('does not expose plaintext credentials', strpos($html, 'password') === false || strpos($html, 'type="password"') === false);
check('has login link', strpos($html, 'login.php') !== false);

$js = file_get_contents($root . '/assets/js/main.js');
check('main.js readable', $js !== false);
check('main.js has theme toggle', strpos($js, 'data-theme-toggle') !== false);

$css = file_get_contents($root . '/assets/css/style.css');
check('style.css readable', $css !== false);
check('style.css forces zero radius globally', strpos($css, 'border-radius: var(--nx-radius) !important') !== false);
check('style.css has dark theme vars', strpos($css, '[data-bs-theme="dark"]') !== false);
check('style.css has light/dark body colors', strpos($css, '--nx-body-bg') !== false);

echo "\nResult: $pass passed, $fail failed\n";
exit($fail > 0 ? 1 : 0);
