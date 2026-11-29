<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/auth.php';

$passed = 0;
$failed = 0;

function check(string $label, bool $condition): void
{
    global $passed, $failed;
    if ($condition) {
        $passed++;
        echo "PASS: $label\n";
    } else {
        $failed++;
        echo "FAIL: $label\n";
    }
}

$root = dirname(__DIR__);

// --- DB column still present (restore source of truth) ---
$cols = db_fetch_all('SHOW COLUMNS FROM tickets');
$colNames = array_map(function ($r) { return $r['Field']; }, $cols);
check('DB tickets has category column', in_array('category', $colNames, true));

// --- pages/tickets/new.php ---
$newPage = file_get_contents($root . '/pages/tickets/new.php');
check('new.php has categoryFieldCol', strpos($newPage, 'id="categoryFieldCol"') !== false);
check('new.php has category select', strpos($newPage, '<select class="form-select" id="category" name="category">') !== false);
check('new.php category has billing option', strpos($newPage, '<option value="billing">Billing</option>') !== false);
check('new.php category has technical option', strpos($newPage, '<option value="technical" selected>Technical</option>') !== false);
check('new.php category has installation option', strpos($newPage, '<option value="installation">Installation</option>') !== false);
check('new.php category has internal option', strpos($newPage, '<option value="internal">Internal</option>') !== false);
check('new.php toggles categoryFieldCol on install', strpos($newPage, '$("#categoryFieldCol").toggleClass("d-none", isInstall);') !== false);

// --- pages/tickets/index.php ---
$indexPage = file_get_contents($root . '/pages/tickets/index.php');
check('index.php has Category column header', strpos($indexPage, '<th>Category</th>') !== false);
check('index.php renders category cell', strpos($indexPage, "<?= htmlspecialchars(\$t['category']) ?>") !== false);
check('index.php edit button carries data-category', strpos($indexPage, 'data-category="<?= htmlspecialchars($t[\'category\']) ?>"') !== false);
check('index.php modal has category select', strpos($indexPage, '<label for="category" class="form-label">Category</label>') !== false && strpos($indexPage, '<select class="form-select" id="category" name="category">') !== false);

// --- pages/tickets/escalated.php ---
$escPage = file_get_contents($root . '/pages/tickets/escalated.php');
check('escalated.php has Category column header', strpos($escPage, '<th>Category</th>') !== false);
check('escalated.php renders category cell', strpos($escPage, "<?= htmlspecialchars(\$t['category']) ?>") !== false);
check('escalated.php edit button carries data-category', strpos($escPage, 'data-category="<?= htmlspecialchars($t[\'category\']) ?>"') !== false);
check('escalated.php modal has category select', strpos($escPage, '<label for="category" class="form-label">Category</label>') !== false && strpos($escPage, '<select class="form-select" id="category" name="category">') !== false);

// --- pages/tickets/view.php ---
$viewPage = file_get_contents($root . '/pages/tickets/view.php');
check('view.php has Category detail row', strpos($viewPage, '<dt class="col-sm-3">Category</dt>') !== false);
check('view.php renders category value', strpos($viewPage, "<dd class=\"col-sm-9\"><?= \$h(\$ticket['category']) ?></dd>") !== false);

// --- pages/subscribers/view.php (tickets tab) ---
$subView = file_get_contents($root . '/pages/subscribers/view.php');
check('subscribers/view.php has Category column header', strpos($subView, '<th>Category</th>') !== false);
check('subscribers/view.php renders category cell', strpos($subView, "<?= htmlspecialchars(\$ticket['category']) ?>") !== false);

// --- ajax/tickets/save.php ---
$save = file_get_contents($root . '/ajax/tickets/save.php');
check('save.php validates categories', strpos($save, "\$validCategories = ['billing', 'technical', 'installation', 'internal', 'other'];") !== false);
check('save.php defaults unknown category to other', strpos($save, "in_array(\$input['category'] ?? '', \$validCategories, true) ? \$input['category'] : 'other'") !== false);
check('save.php forces installation on install type', strpos($save, "\$category = 'installation';") !== false);
check('save.php writes category column', strpos($save, "'category' => \$category,") !== false);

// --- assets/js/crud.js ---
$crud = file_get_contents($root . '/assets/js/crud.js');
check('crud.js prefills category on edit', strpos($crud, '$("#category").val($btn.data("category"));') !== false);
check('crud.js sends category on submit', strpos($crud, 'category: type === "install" ? "installation" : $("#category").val()') !== false);

// --- sidebar LOS badge removed with the hidden LOS menu ---
$side = file_get_contents($root . '/templates/partials/sidebar.php');
check('sidebar no longer has los badge count block', strpos($side, '$losBadgeCount') === false);
check('sidebar no longer renders los badge markup', strpos($side, "if (\$child['page'] === 'los-subscribers' && \$losBadgeCount > 0)") === false);

echo "\nResult: $passed passed, $failed failed\n";
exit($failed > 0 ? 1 : 0);
