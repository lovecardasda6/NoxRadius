<?php

declare(strict_types=1);

require_once __DIR__ . '/onu_alert.php';

/**
 * Registry of the application's scheduled cron scripts.
 * Each entry maps a script key to its file path, display title, purpose
 * and the schedule it should be registered with on the server.
 *
 * @return array<string, array{file: string, title: string, description: string, schedule: string}>
 */
function cron_jobs_list(): array
{
    return [
        'gps_sync' => [
            'file' => __DIR__ . '/../cron/gps_sync.php',
            'title' => 'GPS Sync',
            'description' => 'Synchronizes subscriber GPS coordinates from the tracker source.',
            'schedule' => 'Every 5 minutes',
        ],
        'olt_onu_status' => [
            'file' => __DIR__ . '/../cron/olt_onu_status.php',
            'title' => 'OLT ONU Status Poller',
            'description' => 'Polls OLT ONU status and alerts on offline ONUs caused by LOS (Onu Los) via webhook / SMS and the in-app alert log.',
            'schedule' => 'Every 5 minutes',
        ],
        'olt_poll' => [
            'file' => __DIR__ . '/../cron/olt_poll.php',
            'title' => 'OLT Auto-Poll',
            'description' => 'Polls all active OLTs and refreshes per-ONU link status. Alerting (webhook/SMS) is handled by the OLT ONU Status job separately.',
            'schedule' => 'Every ' . max(1, min((int) ((onu_alert_config())['poll_interval_minutes'] ?? onu_alert_config_defaults()['poll_interval_minutes'] ?? 3), 60)) . ' minutes',
        ],
        'reminders' => [
            'file' => __DIR__ . '/../cron/reminders.php',
            'title' => 'Reminders',
            'description' => 'Sends payment and subscription reminders to subscribers.',
            'schedule' => 'Daily at 08:00',
        ],
        'expire_suspender' => [
            'file' => __DIR__ . '/../cron/expire_suspender.php',
            'title' => 'Expired Account Suspender',
            'description' => 'Suspends every active account whose expiration day has arrived or passed (day-only compare) and pushes an Auth-Type := Reject check item to FreeRADIUS radcheck. Renewals lift the block automatically.',
            'schedule' => 'Daily at 18:00',
        ],
        'message_queue' => [
            'file' => __DIR__ . '/../cron/process_queue.php',
            'title' => 'Message Queue Processor',
            'description' => 'Processes pending email and SMS messages from the queue for asynchronous delivery.',
            'schedule' => 'Every minute',
        ],
        'soa_cleanup' => [
            'file' => __DIR__ . '/../cron/soa_cleanup.php',
            'title' => 'SOA PDF Cleanup',
            'description' => 'Deletes SOA PDF files older than 30 days from the uploads directory.',
            'schedule' => 'Daily at 02:00',
        ],
    ];
}

function cron_job_get(string $key): ?array
{
    $jobs = cron_jobs_list();

    return $jobs[$key] ?? null;
}

/**
 * User-defined cron jobs from the cron_jobs table (soft-deleted excluded).
 */
function cron_job_custom_list(bool $activeOnly = false): array
{
    $where = 'deleted_at IS NULL';
    $params = [];

    if ($activeOnly) {
        $where .= ' AND is_active = 1';
    }

    return db_fetch_all(
        'SELECT * FROM cron_jobs WHERE ' . $where . ' ORDER BY job_name ASC',
        $params
    );
}

function cron_job_custom_get(int $id): ?array
{
    return db_fetch_one(
        'SELECT * FROM cron_jobs WHERE id = :id AND deleted_at IS NULL',
        ['id' => $id]
    );
}

function cron_job_custom_save(array $data, int $id = 0): int
{
    if ($id > 0) {
        db_update('cron_jobs', audit_update_columns($data), 'id = :id', ['id' => $id]);
        return $id;
    }

    return db_insert('cron_jobs', audit_add_columns($data));
}

function cron_job_custom_delete(int $id, ?string $remarks = null): int
{
    return soft_delete('cron_jobs', $id, $remarks);
}

/**
 * Key used to tie run-log rows back to a custom cron job.
 */
function cron_job_custom_log_key(int $id): string
{
    return 'custom:' . $id;
}

/**
 * Resolve the PHP CLI binary used to spawn cron scripts.
 *
 * PHP_BINARY only points at php.exe under the CLI SAPI. When the web server
 * runs PHP as an Apache module (mod_php) or CGI, PHP_BINARY resolves to the
 * host binary (e.g. httpd.exe / php-cgi.exe), which cannot run our scripts.
 * Fall back to the php.exe sitting next to the loaded php.ini (Laragon layout),
 * then to PATH lookup, then to PHP_BINARY as a last resort.
 */
function cron_php_binary(): string
{
    if (PHP_SAPI === 'cli') {
        return (string) PHP_BINARY;
    }

    $ini = php_ini_loaded_file();
    if (is_string($ini) && $ini !== '') {
        $name = DIRECTORY_SEPARATOR === '\\' ? 'php.exe' : 'php';
        $candidate = rtrim(dirname($ini), '/\\') . DIRECTORY_SEPARATOR . $name;
        if (is_file($candidate)) {
            return $candidate;
        }
    }

    $found = trim((string) shell_exec('command -v php 2>/dev/null || where php 2>NUL'));
    if ($found !== '') {
        $first = explode("\n", $found)[0];
        $first = trim($first);
        if ($first !== '' && is_file($first)) {
            return $first;
        }
    }

    return (string) PHP_BINARY;
}

/**
 * Execute a cron script in a separate PHP CLI process.
 *
 * Daemon-style scripts (e.g. OLT ONU Status Poller) must be dispatched with
 * ['--once'] so the launched process performs a single pass and exits instead
 * of looping forever and blocking the caller.
 *
 * @param string[] $args Extra command-line arguments appended to the script invocation.
 * @return array{success: bool, output: string, error: string, duration_ms: int}
 */
function cron_job_run(string $key, array $args = []): array
{
    $job = cron_job_get($key);

    if ($job === null) {
        return ['success' => false, 'output' => '', 'error' => 'Unknown cron job.', 'duration_ms' => 0];
    }

    if (!is_file($job['file'])) {
        return ['success' => false, 'output' => '', 'error' => 'Cron script file not found.', 'duration_ms' => 0];
    }

    $cmd = escapeshellarg(cron_php_binary()) . ' ' . escapeshellarg($job['file']);
    foreach ($args as $arg) {
        $cmd .= ' ' . escapeshellarg((string) $arg);
    }

    $start = microtime(true);
    $output = [];
    $exit = 0;
    exec($cmd . ' 2>&1', $output, $exit);
    $duration = (int) round((microtime(true) - $start) * 1000);

    $text = implode("\n", $output);

    return [
        'success' => $exit === 0,
        'output' => $text,
        'error' => $exit === 0 ? '' : 'Script exited with code ' . $exit . ($text !== '' ? ': ' . $text : '.'),
        'duration_ms' => $duration,
    ];
}

/**
 * Execute a user-defined cron job's command in a separate CLI process.
 *
 * @return array{success: bool, output: string, error: string, duration_ms: int}
 */
function cron_job_run_custom(int $id): array
{
    $job = cron_job_custom_get($id);

    if ($job === null) {
        return ['success' => false, 'output' => '', 'error' => 'Cron job not found.', 'duration_ms' => 0];
    }

    $command = trim((string) $job['command']);

    if ($command === '') {
        return ['success' => false, 'output' => '', 'error' => 'Cron job has no command.', 'duration_ms' => 0];
    }

    $start = microtime(true);
    $output = [];
    $exit = 0;
    exec($command . ' 2>&1', $output, $exit);
    $duration = (int) round((microtime(true) - $start) * 1000);

    $text = implode("\n", $output);

    return [
        'success' => $exit === 0,
        'output' => $text,
        'error' => $exit === 0 ? '' : 'Command exited with code ' . $exit . ($text !== '' ? ': ' . $text : '.'),
        'duration_ms' => $duration,
    ];
}

/**
 * Record a run result into the cron_job_runs log.
 */
function cron_job_log(array $result, string $key, ?string $scriptName = null): int
{
    if ($scriptName === null) {
        $job = cron_job_get($key);
        $scriptName = $job['title'] ?? $key;
    }

    return db_insert('cron_job_runs', audit_add_columns([
        'script_key' => $key,
        'script_name' => substr($scriptName, 0, 100),
        'status' => $result['success'] ? 'success' : 'failed',
        'output' => $result['output'] !== '' ? $result['output'] : null,
        'error_message' => $result['error'] !== '' ? substr($result['error'], 0, 500) : null,
        'duration_ms' => $result['duration_ms'],
        'ran_by' => auth_user_id(),
    ]));
}

function cron_job_last_run(string $key): ?array
{
    return db_fetch_one(
        'SELECT * FROM cron_job_runs WHERE script_key = :key AND deleted_at IS NULL ORDER BY created_at DESC, id DESC LIMIT 1',
        ['key' => $key]
    );
}

function cron_job_runs_list(int $limit = 100): array
{
    return db_fetch_all(
        'SELECT r.*, u.full_name AS ran_by_name
         FROM cron_job_runs r
         LEFT JOIN users u ON u.id = r.ran_by
         WHERE r.deleted_at IS NULL
         ORDER BY r.created_at DESC, r.id DESC
         LIMIT ' . (int) $limit
    );
}

/**
 * The application's display timezone (from config, default Asia/Manila).
 * MySQL stores CURRENT_TIMESTAMP values in this wall clock (server TZ), so the
 * cron module converts between DB wall time and real epochs via this timezone.
 */
function cron_timezone(): DateTimeZone
{
    static $tz = null;
    if ($tz === null) {
        $config = require __DIR__ . '/../config/config.php';
        $tz = new DateTimeZone((string) ($config['timezone'] ?? 'Asia/Manila'));
    }

    return $tz;
}

/**
 * Convert a MySQL DATETIME string (stored in the application timezone) to a real
 * epoch. strtotime() would interpret it as UTC and skew by the offset.
 */
function cron_db_timestamp_to_epoch(string $value): int
{
    $dt = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $value, cron_timezone());

    return $dt === false ? time() : $dt->getTimestamp();
}

/**
 * Format a real epoch as a wall-clock string in the application timezone.
 */
function cron_format_epoch(int $epoch): string
{
    return (new DateTimeImmutable('@' . $epoch))->setTimezone(cron_timezone())->format('Y-m-d H:i:s');
}

/**
 * Format a MySQL DATETIME string (application timezone) for display.
 */
function cron_format_db_time(?string $value): string
{
    if ($value === null || $value === '') {
        return '—';
    }

    return cron_format_epoch(cron_db_timestamp_to_epoch($value));
}

/**
 * Parse a human schedule string into a machine-usable shape.
 *
 * Supported formats (case-insensitive):
 *   "Every N minutes"
 *   "Every N hours"
 *   "Daily at HH:MM"
 *
 * @return array{type: string, minutes?: int, time?: string}|null
 */
function cron_schedule_parse(string $schedule): ?array
{
    $s = strtolower(trim($schedule));

    if (preg_match('/^every\s+(\d+)\s+minute(s)?$/', $s, $m)) {
        return ['type' => 'interval', 'minutes' => max(1, (int) $m[1])];
    }

    if (preg_match('/^every\s+(\d+)\s+hour(s)?$/', $s, $m)) {
        return ['type' => 'interval', 'minutes' => max(1, (int) $m[1]) * 60];
    }

    if (preg_match('/^daily\s+at\s+(\d{1,2}):(\d{2})$/', $s, $m)) {
        return ['type' => 'daily', 'time' => sprintf('%02d:%02d', (int) $m[1], (int) $m[2])];
    }

    return null;
}

/**
 * Compute the timestamp of the next scheduled run strictly after $from.
 * Unparseable schedules fall back to "5 minutes from $from".
 */
function cron_schedule_next_run(string $schedule, int $from): int
{
    $parsed = cron_schedule_parse($schedule);

    if ($parsed === null) {
        return $from + 300;
    }

    if ($parsed['type'] === 'interval') {
        return $from + $parsed['minutes'] * 60;
    }

    $now = (new DateTimeImmutable('@' . $from))->setTimezone(cron_timezone());
    $target = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $now->format('Y-m-d') . ' ' . $parsed['time'] . ':00', cron_timezone());
    $targetTs = $target === false ? $from + 86400 : $target->getTimestamp();
    if ($targetTs <= $from) {
        $targetTs += 86400;
    }

    return $targetTs;
}

/**
 * Whether a job with the given schedule and last-run timestamp is due at $now.
 * A job that has never run is immediately due (the scheduler picks it up on its
 * first pass).
 */
function cron_job_is_due(string $schedule, ?int $lastRun, int $now): bool
{
    if ($lastRun === null) {
        return true;
    }

    return $now >= cron_schedule_next_run($schedule, $lastRun);
}

/**
 * Run every built-in job whose schedule says it is due (optionally filtered to
 * specific script keys) and record each dispatched run in cron_job_runs.
 *
 * Daemon-style scripts are dispatched with --once so every pass is a single
 * tick. Jobs that are not yet due are reported as "skipped".
 *
 * @param string[] $keys Restrict dispatch to these script keys.
 * @return array<string, string> Map of script key => 'ran'|'skipped'|'failed'.
 */
function cron_run_due(array $keys = []): array
{
    $now = time();
    $summary = [];

    foreach (cron_jobs_list() as $key => $job) {
        if (count($keys) > 0 && !in_array($key, $keys, true)) {
            continue;
        }

        $last = cron_job_last_run($key);
        $lastTs = null;
        if ($last !== null) {
            $lastTs = cron_db_timestamp_to_epoch((string) $last['created_at']);
        }

        if (!cron_job_is_due($job['schedule'], $lastTs, $now)) {
            $summary[$key] = 'skipped';
            continue;
        }

        $result = cron_job_run($key, ['--once']);
        cron_job_log($result, $key);

        $summary[$key] = $result['success'] ? 'ran' : 'failed';
    }

    return $summary;
}
