<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/auth.php';
require_once __DIR__ . '/../helpers/csrf.php';
require_once __DIR__ . '/../helpers/audit.php';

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
$timestamp = '20261209_123816';

$_SESSION['user_id'] = 1;
$_SESSION['user'] = ['id' => 1, 'username' => 'admin', 'full_name' => 'Administrator', 'role' => 'admin'];

// --------------------------------------------------------------- migration
$migration = $root . '/database/migrations/20261209123816_create_node_reports_tables.sql';
check('node reports migration exists', is_file($migration));
$migrationSql = is_file($migration) ? file_get_contents($migration) : '';
check('migration creates node_reports', strpos($migrationSql, 'CREATE TABLE IF NOT EXISTS node_reports') !== false);
check('migration creates node_report_attachments', strpos($migrationSql, 'CREATE TABLE IF NOT EXISTS node_report_attachments') !== false);
check('reports table has subject/issue/repair_done/body', strpos($migrationSql, 'subject VARCHAR(255) NOT NULL') !== false && strpos($migrationSql, 'issue TEXT NULL') !== false && strpos($migrationSql, 'repair_done TEXT NULL') !== false && strpos($migrationSql, 'body TEXT NULL') !== false);
check('attachments table stores file data and size', strpos($migrationSql, 'file_data LONGTEXT NOT NULL') !== false && strpos($migrationSql, 'file_size INT UNSIGNED') !== false);
check('both tables carry audit/soft-delete columns', substr_count($migrationSql, 'deleted_at DATETIME NULL') >= 2 && substr_count($migrationSql, 'created_by INT UNSIGNED NULL') >= 2);
check('migration is additive (no drops)', stripos($migrationSql, 'DROP ') === false);

$applied = db_fetch_one('SELECT COUNT(*) AS c FROM migrations WHERE filename = :f', ['f' => '20261209123816_create_node_reports_tables.sql']);
check('migration recorded as applied', $applied !== null && (int) $applied['c'] === 1);
$tables = db_fetch_one("SELECT COUNT(*) AS c FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN ('node_reports', 'node_report_attachments')");
check('both report tables exist in the database', $tables !== null && (int) $tables['c'] === 2);

// ------------------------------------------------------------- save endpoint
$save = file_get_contents($root . '/ajax/networks/node_report_save.php');
check('save endpoint exists', $save !== false);
check('save endpoint requires networks.manage', strpos($save, "auth_require_permission('networks.manage')") !== false);
check('save endpoint requires CSRF', strpos($save, 'csrf_require()') !== false);
check('save endpoint trims inputs', strpos($save, 'trim_inputs($_POST)') !== false);
check('save endpoint requires subject', strpos($save, 'Report subject is required.') !== false);
check('save endpoint requires issue/repair/body content', strpos($save, 'Please describe the issue, the repair done, or add report details.') !== false);
check('save endpoint validates the node exists', strpos($save, 'Node not found.') !== false && strpos($save, 'deleted_at IS NULL') !== false);
check('save endpoint limits attachments to 10 files / 10 MB / 25 MB total', strpos($save, '$maxFiles = 10') !== false && strpos($save, '10 * 1024 * 1024') !== false && strpos($save, '25 * 1024 * 1024') !== false);
check('save endpoint allowlists file types', strpos($save, "'application/pdf'") !== false && strpos($save, "'image/png'") !== false && strpos($save, "'application/zip'") !== false);
check('save endpoint validates base64 payloads', strpos($save, 'base64_decode') !== false && strpos($save, ';base64,') !== false);
check('save endpoint inserts inside a transaction', strpos($save, 'START TRANSACTION') !== false && strpos($save, 'COMMIT') !== false && strpos($save, 'ROLLBACK') !== false);
check('save endpoint writes an audit log without file data', strpos($save, "audit_log('node_reports', 'add'") !== false && strpos($save, "'attachments' => \$attachmentNames") !== false);

// ---------------------------------------------------------- download endpoint
$download = file_get_contents($root . '/ajax/networks/node_report_attachment.php');
check('download endpoint exists', $download !== false);
check('download endpoint requires networks.view', strpos($download, "auth_require_permission('networks.view')") !== false);
check('download endpoint hides soft-deleted reports/attachments', strpos($download, 'r.deleted_at IS NULL') !== false && strpos($download, 'a.deleted_at IS NULL') !== false);
check('download endpoint streams decoded bytes with safe headers', strpos($download, 'base64_decode') !== false && strpos($download, 'Content-Disposition') !== false && strpos($download, 'nosniff') !== false);

// ---------------------------------------------------------------- node-view
$page = file_get_contents($root . '/pages/networks/node-view.php');
check('node-view still requires networks.view', strpos($page, "auth_require_permission('networks.view')") !== false);
check('node-view fetches reports newest first', strpos($page, 'FROM node_reports r') !== false && strpos($page, 'ORDER BY r.created_at DESC, r.id DESC') !== false);
check('node-view batch-fetches attachments (no N+1)', strpos($page, 'node_report_attachments') !== false && strpos($page, 'reportAttachmentsByReport') !== false);
check('Add Report button present for managers', strpos($page, 'data-bs-target="#reportModal"') !== false && strpos($page, 'Add Report') !== false);
check('reports card present with count', strpos($page, 'id="nodeReportsCard"') !== false);
check('report modal present', strpos($page, 'id="reportModal"') !== false && strpos($page, 'id="reportForm"') !== false);
check('modal has subject/body fields', strpos($page, 'name="subject"') !== false && strpos($page, 'name="body"') !== false);
check('modal has issue and repair-done fields', strpos($page, 'name="issue"') !== false && strpos($page, 'name="repair_done"') !== false);
check('modal has drag-drop zone', strpos($page, 'id="reportDropzone"') !== false && strpos($page, 'Drag &amp; drop') !== false);
check('modal has multi-file input', strpos($page, 'id="reportFileInput"') !== false && strpos($page, 'multiple') !== false);
check('modal has attachment preview area', strpos($page, 'id="reportAttachmentPreview"') !== false);
check('timeline shows issue and repair sections', strpos($page, 'Issue / What Happened') !== false && strpos($page, 'Repair Done') !== false);
check('timeline links file attachments to the download endpoint', strpos($page, 'node_report_attachment.php?id=') !== false);
check('timeline shows image attachments as thumbnails', strpos($page, 'report-attachment-thumb') !== false);

// --------------------------------------------------------------------- JS
check('JS queues files via FileReader data URLs', strpos($page, 'FileReader') !== false && strpos($page, 'readAsDataURL') !== false);
check('JS handles dragenter/dragover/drop on the dropzone', strpos($page, '"dragenter", "dragover"') !== false || strpos($page, "'dragenter'") !== false || strpos($jsText = $page, 'dragenter') !== false && strpos($page, 'addReportFiles(e.dataTransfer') !== false);
check('JS highlights the dropzone while dragging', strpos($page, 'drag-over') !== false);
check('JS accepts pasted files while the modal is open', strpos($page, '"paste"') !== false && strpos($page, 'e.clipboardData.files') !== false && strpos($page, 'reportModal') !== false);
check('JS enforces the 10-file limit', strpos($page, 'MAX_REPORT_FILES = 10') !== false);
check('JS enforces the 10 MB per-file limit', strpos($page, 'MAX_REPORT_FILE_BYTES = 10 * 1024 * 1024') !== false);
check('JS guesses missing mime types by extension', strpos($page, 'guessReportMime') !== false);
check('JS renders removable previews', strpos($page, 'btn-remove-report-file') !== false && strpos($page, 'renderReportPreviews') !== false);
check('JS submits attachments as JSON data URLs to the save endpoint', strpos($page, 'node_report_save.php') !== false && strpos($page, 'JSON.stringify({ name: f.name, mime: f.mime, data: f.dataUrl })') !== false);
check('JS validates subject/content before submit', strpos($page, 'Report subject is required.') !== false && strpos($page, 'Please describe the issue, the repair done, or add report details.') !== false);
check('JS disables submit handling with off/on', strpos($page, '$("#reportForm").off("submit").on("submit"') !== false);
check('JS clears the queue when the modal closes', strpos($page, 'hidden.bs.modal') !== false && strpos($page, 'reportFiles = []') !== false);

// ------------------------------------------------------------ database round-trip
db_query('START TRANSACTION');
try {
    $reportId = db_insert('node_reports', audit_add_columns([
        'node_id' => 1,
        'subject' => 'TEST report ' . $timestamp,
        'issue' => 'Test issue',
        'repair_done' => 'Test repair',
        'body' => null,
    ]));
    check('database insert report ok', (int) $reportId > 0);

    $attachmentId = db_insert('node_report_attachments', audit_add_columns([
        'report_id' => $reportId,
        'file_name' => 'test.txt',
        'mime_type' => 'text/plain',
        'file_size' => 5,
        'file_data' => 'data:text/plain;base64,aGVsbG8=',
    ]));
    check('database insert attachment ok', (int) $attachmentId > 0);

    $row = db_fetch_one(
        'SELECT r.subject, a.file_name, a.file_size FROM node_reports r INNER JOIN node_report_attachments a ON a.report_id = r.id WHERE r.id = :id',
        ['id' => $reportId]
    );
    check('database join returns report + attachment', $row !== null && $row['subject'] === 'TEST report ' . $timestamp && $row['file_name'] === 'test.txt');
} catch (Throwable $e) {
    check('database round-trip without exception (' . $e->getMessage() . ')', false);
}
db_query('ROLLBACK');

echo "\nResult: $pass passed, $fail failed\n";
exit($fail > 0 ? 1 : 0);
