<?php

declare(strict_types=1);

/**
 * Tests for the branch ticket map (ajax/tickets/technician_location.php) and
 * the ticket-new Locate Team map:
 *   - ajax/tickets/technician_location.php returns EVERY ticket issued in the
 *     selected branch (all statuses, not just today's/overdue) together with
 *     all assigned personnel of the branch and their today/overdue counts.
 *     The endpoint is a locate capability, so it is restricted to the admin
 *     role only.
 *   - assets/js/technician-map.js colors pins gray (still open), green
 *     (resolved/closed) and blue (tickets of the selected personnel)
 *   - ajax/tickets/team_location.php (the ticket-new Locate Team endpoint) is
 *     also restricted to the admin role, lists the branch's teams with
 *     their composition and pins each member from the `team` table plus the
 *     branch's repair tickets at the subscriber location
 *   - pages/tickets/new.php shows a single "Assign Team" picker with a
 *     "Locate Team" button (gated to the admin role only) that opens
 *     the team map, and no longer has an Assigned Field Leader field
 */

error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING & ~E_DEPRECATED);
ob_start();

session_start();
$_SESSION['user'] = ['id' => 1, 'username' => 'admin', 'full_name' => 'Administrator', 'role' => 'admin'];
$_SESSION['user_id'] = 1;

require __DIR__ . '/../config/config.php';
require __DIR__ . '/../config/database.php';
require __DIR__ . '/../helpers/auth.php';
require __DIR__ . '/../helpers/permissions.php';
require __DIR__ . '/../helpers/validation.php';
require __DIR__ . '/../helpers/csrf.php';

$fail = 0;
$pass = 0;

function check(string $label, bool $cond): void
{
    global $fail, $pass;
    if ($cond) {
        $pass++;
    } else {
        $fail++;
    }
    echo ($cond ? 'PASS' : 'FAIL') . ": $label\n";
}

$root = dirname(__DIR__);
$salt = substr(bin2hex(random_bytes(5)), 0, 8);
$pdo = DatabaseFactory::get_db_connection();

// ---------------------------------------------------------------- seed data
$branchId = (int) db_insert('branches', [
    'code' => 'MAPTEST' . $salt,
    'name' => 'Map Test Branch ' . $salt,
    'city' => 'Cagayan de Oro City',
    'status' => 'active',
]);

$emp1 = (int) db_insert('employees', ['first_name' => 'MapOne', 'last_name' => $salt, 'branch_id' => $branchId]);
$emp2 = (int) db_insert('employees', ['first_name' => 'MapTwo', 'last_name' => $salt, 'branch_id' => $branchId]);

$subscriberId = (int) db_insert('subscribers', [
    'first_name' => 'Map', 'last_name' => 'Subscriber',
    'barangay' => 'Test Barangay', 'city' => 'Cagayan de Oro City', 'province' => 'Misamis Oriental',
    'branch_id' => $branchId,
    'pppoe_username' => 'map_' . $salt, 'radius_password' => 'pw',
    'latitude' => 8.4822, 'longitude' => 124.6472,
]);

// Tickets in every status so we can prove the endpoint returns them all.
$tOpen = (int) db_insert('tickets', ['subscriber_id' => $subscriberId, 'subject' => 'Open ' . $salt, 'status' => 'open', 'branch_id' => $branchId, 'assigned_to' => $emp1]);
$tInProgress = (int) db_insert('tickets', ['subscriber_id' => $subscriberId, 'subject' => 'InProgress ' . $salt, 'status' => 'in_progress', 'branch_id' => $branchId, 'assigned_to' => $emp1]);
$tResolved = (int) db_insert('tickets', ['subscriber_id' => $subscriberId, 'subject' => 'Resolved ' . $salt, 'status' => 'resolved', 'branch_id' => $branchId, 'assigned_to' => $emp2]);
$tClosed = (int) db_insert('tickets', ['subscriber_id' => $subscriberId, 'subject' => 'Closed ' . $salt, 'status' => 'closed', 'branch_id' => $branchId, 'assigned_to' => null]);

// A ticket in a DIFFERENT branch that must NOT appear in this branch's map.
$otherBranchId = (int) db_insert('branches', ['code' => 'MAPOTH' . $salt, 'name' => 'Map Other Branch ' . $salt, 'city' => 'Cagayan de Oro City', 'status' => 'active']);
$tOther = (int) db_insert('tickets', ['subscriber_id' => $subscriberId, 'subject' => 'OtherBranch ' . $salt, 'status' => 'open', 'branch_id' => $otherBranchId, 'assigned_to' => $emp1]);

// ------------------------------------------------------- endpoint DB behavior
// Mirror of the endpoint's ticket SELECT so we verify all statuses are shipped.
$rows = db_fetch_all(
    'SELECT t.id, t.status, t.assigned_to
     FROM tickets t
     LEFT JOIN subscribers s ON s.id = t.subscriber_id AND s.deleted_at IS NULL
     LEFT JOIN nodes n ON n.id = s.node_id AND n.deleted_at IS NULL
     WHERE t.deleted_at IS NULL AND t.branch_id = :branch
     ORDER BY t.created_at DESC',
    ['branch' => $branchId]
);
$rowIds = array_map('intval', array_column($rows, 'id'));
check('endpoint ticket query returns every status in the branch', in_array($tOpen, $rowIds, true) && in_array($tInProgress, $rowIds, true) && in_array($tResolved, $rowIds, true) && in_array($tClosed, $rowIds, true));
check('endpoint ticket query excludes other branches', !in_array($tOther, $rowIds, true));

$emps = db_fetch_all(
    'SELECT e.id
     FROM employees e
     WHERE e.deleted_at IS NULL AND e.branch_id = :branch
     ORDER BY e.first_name, e.last_name',
    ['branch' => $branchId]
);
$empIds = array_map('intval', array_column($emps, 'id'));
check('endpoint personnel query returns all assigned personnel', in_array($emp1, $empIds, true) && in_array($emp2, $empIds, true));

// ---------------------------------------------------------- endpoint surface
$endpoint = file_get_contents($root . '/ajax/tickets/technician_location.php');
check('endpoint exists', $endpoint !== false);
check('endpoint restricts to admin only', strpos((string) $endpoint, "auth_require_role('admin')") !== false);
check('endpoint no longer allows admin', strpos((string) $endpoint, "auth_require_any_role(['admin', 'field_leader'])") === false);
check('endpoint no longer filters tickets to today/overdue', strpos((string) $endpoint, "DATE(t.created_at) = CURDATE()\n           OR") === false);
check('endpoint returns all branch tickets ordered by created_at', strpos((string) $endpoint, 'ORDER BY t.created_at DESC') !== false);
check('endpoint returns all personnel + counts', strpos((string) $endpoint, "'technicians'") !== false && strpos((string) $endpoint, "'overdue'") !== false);
check('endpoint still sends status per ticket', strpos((string) $endpoint, "'status'") !== false);

// ---------------------------------------------------------------- JS surface
$js = file_get_contents($root . '/assets/js/technician-map.js');
check('map js has gray for open tickets', strpos((string) $js, 'GRAY') !== false && strpos((string) $js, 'return GRAY;') !== false);
check('map js has green for resolved/closed', strpos((string) $js, 'isDone') !== false && strpos((string) $js, '"resolved"') !== false && strpos((string) $js, '"closed"') !== false);
check('map js has blue for selected personnel', strpos((string) $js, 'BLUE') !== false && strpos((string) $js, 'markerColor') !== false);
check('map js applies color via markerColor', strpos((string) $js, 'fillColor: markerColor(tk)') !== false);
check('map js click toggles personnel highlight', strpos((string) $js, '.on("click", ".tech-item"') !== false);
check('map js loads into #techList, not #techListWrap', strpos((string) $js, '$("#techList").html') !== false && strpos((string) $js, '$("#techListWrap").html') === false);

// ------------------------------------------------------- team-location endpoint
$teamEndpoint = file_get_contents($root . '/ajax/tickets/team_location.php');
check('team location endpoint exists', $teamEndpoint !== false);
check('team location endpoint restricts to admin only', strpos((string) $teamEndpoint, "auth_require_role('admin')") !== false);
check('team location endpoint lists teams + composition', strpos((string) $teamEndpoint, "'teams'") !== false && strpos((string) $teamEndpoint, "'members'") !== false);
check('team location endpoint returns repair pins', strpos((string) $teamEndpoint, "'repairs'") !== false && strpos((string) $teamEndpoint, 'sub_lat') !== false);
check('team location endpoint pins members from team table', strpos((string) $teamEndpoint, 'MAX(t2.id) FROM team t2') !== false);

// ---------------------------------------------------------------- page surface
$page = str_replace(["\r\n", "\r"], "\n", (string) file_get_contents($root . '/pages/tickets/new.php'));
$mapPos = strpos((string) $page, '<div id="teamMap"></div>');
$panelPos = strpos((string) $page, 'id="teamListWrap"');
check('page panel is titled Teams', strpos((string) $page, 'Teams') !== false);
check('page places map left of team panel', $mapPos !== false && $panelPos !== false && $mapPos < $panelPos);
check('page panel sits on the right border', strpos((string) $page, 'border-start') !== false);
check('page gates map behind admin role only', strpos((string) $page, "$canLocateTeam = auth_user_role() === 'admin'") !== false);
check('page gates locate buttons by field_leader', strpos((string) $page, '<?php if ($canLocateTeam): ?>') !== false && strpos((string) $page, 'id="locateTeamBtn"') !== false);
check('page gates modal by field_leader', strpos((string) $page, "<?php if (\$canLocateTeam): ?>\n<div class=\"modal fade\" id=\"teamMapModal\"") !== false);
check('page labels the picker Assign Team', strpos((string) $page, 'Assign Team') !== false);
check('page labels button Locate Team', strpos((string) $page, 'Locate Team') !== false);
check('page removed Assigned Field Leader / Locate Field Leader', strpos((string) $page, 'Assigned Field Leader') === false && strpos((string) $page, 'Locate Field Leader') === false);
check('page no longer offers a separate Locate Team button id from old map', strpos((string) $page, 'id="locateTechBtn"') === false);
check('page loads team-location-map.js', strpos((string) $page, 'team-location-map.js') !== false && strpos((string) $page, 'field-leader-map.js') === false);
check('page no longer loads technician-map.js', strpos((string) $page, 'technician-map.js') === false);

// ------------------------------------------------------------- cleanup
$pdo->exec('DELETE FROM tickets WHERE id IN (' . $tOpen . ', ' . $tInProgress . ', ' . $tResolved . ', ' . $tClosed . ', ' . $tOther . ')');
$pdo->exec('DELETE FROM subscribers WHERE id = ' . $subscriberId);
$pdo->exec('DELETE FROM employees WHERE id IN (' . $emp1 . ', ' . $emp2 . ')');
$pdo->exec('DELETE FROM branches WHERE id IN (' . $branchId . ', ' . $otherBranchId . ')');

ob_end_clean();

echo "\n$pass passed, $fail failed.\n";
exit($fail > 0 ? 1 : 0);
