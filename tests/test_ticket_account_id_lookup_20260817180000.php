<?php

declare(strict_types=1);

/**
 * Tests for Account ID lookup in ticket execution:
 *   - AJAX endpoint for subscriber lookup by account ID
 *   - Accepts ACCT-XXXXX (account number) or bare subscriber ID
 *   - Maps account number (100000+id) to subscriber_id
 *   - Ticket install page uses account ID input with Enter-to-lookup
 *   - Auto-maps subscriber data (NAP, port, ONU serial)
 */

error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING & ~E_DEPRECATED);
ob_start();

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

// ------------------------------------------------ AJAX endpoint
$endpoint = file_get_contents($root . '/ajax/technician/ticket_account_lookup.php');

check('endpoint file exists', $endpoint !== false);
check('endpoint requires tech session', strpos($endpoint, 'tech_require()') !== false);
check('endpoint strips ACCT- prefix', strpos($endpoint, "preg_replace('/^ACCT-/i'") !== false);
check('endpoint strips leading zeros', strpos($endpoint, "preg_replace('/^0+/'") !== false);
check('endpoint converts account number to subscriber id', strpos($endpoint, '100000') !== false);
check('endpoint queries subscriber by id', strpos($endpoint, "s.id = :id") !== false);
check('endpoint returns node_id', strpos($endpoint, 'node_id') !== false);
check('endpoint returns nap_name', strpos($endpoint, 'nap_name') !== false);
check('endpoint returns port_number', strpos($endpoint, 'port_number') !== false);
check('endpoint returns ont_serial', strpos($endpoint, 'ont_serial') !== false);
check('endpoint returns documents', strpos($endpoint, 'subscriber_documents') !== false);
check('endpoint uses json_response', strpos($endpoint, 'json_response(true') !== false);
check('endpoint rejects non-positive input', strpos($endpoint, 'accountIdNum <= 0') !== false);

// ------------------------------------------------ ticket-install.php
$installPage = file_get_contents($root . '/pages/technician/ticket-install.php');

check('page label says Account ID Number', strpos($installPage, 'Account ID Number') !== false);
check('page placeholder mentions ACCT- format', strpos($installPage, 'ACCT-00001 or 00001') !== false);
check('page has NX_TICKET_ACCOUNT_LOOKUP_URL usage', strpos($installPage, 'NX_TICKET_ACCOUNT_LOOKUP_URL') !== false);
check('page uses keydown Enter to trigger lookup', strpos($installPage, 'keydown') !== false && strpos($installPage, '"Enter"') !== false);
check('page strips ACCT- prefix in JS', strpos($installPage, "/^ACCT-/i") !== false);
check('page auto-fills NAP on success', strpos($installPage, 'tagAutoFillSubscriber') !== false);
check('page pads account ID with zeros', strpos($installPage, 'padStart(5') !== false);
check('page shows feedback text on lookup', strpos($installPage, 'Looking up') !== false);
check('page shows subscriber name on success', strpos($installPage, 'Subscriber mapped:') !== false);

// ------------------------------------------------ _ticket_page_end.php
$pageEnd = file_get_contents($root . '/pages/technician/_ticket_page_end.php');
check('page end defines NX_TICKET_ACCOUNT_LOOKUP_URL', strpos($pageEnd, 'NX_TICKET_ACCOUNT_LOOKUP_URL') !== false);

$output = ob_get_clean();
echo ($pass + $fail) . " checks: $pass passed, $fail failed\n";
echo $output;
exit($fail === 0 ? 0 : 1);
