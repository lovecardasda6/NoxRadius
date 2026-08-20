<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/db_helper.php';

if (!function_exists('message_queue_push')) {
    /**
     * Enqueue an email or SMS message for asynchronous delivery.
     *
     * @param string[]|null $attachments Optional array of relative file paths to attach (email only).
     * @return int The queue entry ID.
     */
    function message_queue_push(string $type, string $recipient, string $body, ?string $subject = null, ?int $userId = null, int $priority = 10, ?array $attachments = null): int
    {
        return (int) db_insert('message_queue', [
            'type'        => $type,
            'recipient'   => $recipient,
            'subject'     => $subject,
            'body'        => $body,
            'attachments' => $attachments !== null ? json_encode($attachments) : null,
            'priority'    => $priority,
            'created_by'  => $userId,
        ]);
    }
}

if (!function_exists('message_queue_push_batch')) {
    /**
     * Enqueue multiple messages in a single call (for payment receipts sent
     * to multiple phone numbers). Returns the count of entries created.
     *
     * @param array<int, array{type: string, recipient: string, body: string, subject?: string|null}> $items
     */
    function message_queue_push_batch(array $items, ?int $userId = null, int $priority = 10): int
    {
        $count = 0;
        foreach ($items as $item) {
            message_queue_push(
                $item['type'],
                $item['recipient'],
                $item['body'],
                $item['subject'] ?? null,
                $userId,
                $priority
            );
            $count++;
        }
        return $count;
    }
}

if (!function_exists('message_queue_process')) {
    /**
     * Process a batch of pending queue entries: send each via the
     * appropriate gateway and update the status. Returns a summary.
     *
     * @return array{processed: int, sent: int, failed: int, skipped: int}
     */
    function message_queue_process(int $batchSize = 20): array
    {
        require_once __DIR__ . '/email_gateway.php';
        require_once __DIR__ . '/sms_gateway.php';

        $rows = db_fetch_all(
            'SELECT id, type, recipient, subject, body, attachments, retry_count, max_retries
             FROM message_queue
             WHERE deleted_at IS NULL
               AND status = "pending"
               AND (next_retry_at IS NULL OR next_retry_at <= NOW())
             ORDER BY priority ASC, id ASC
             LIMIT ' . (int) $batchSize
        );

        $processed = 0;
        $sent = 0;
        $failed = 0;
        $skipped = 0;

        foreach ($rows as $row) {
            $id = (int) $row['id'];
            $type = (string) $row['type'];
            $recipient = (string) $row['recipient'];
            $subject = (string) ($row['subject'] ?? '');
            $body = (string) $row['body'];
            $retryCount = (int) $row['retry_count'];
            $maxRetries = (int) $row['max_retries'];

            $result = ['success' => false, 'error' => 'Unknown gateway type.'];

            if ($type === 'email') {
                if ($recipient === '' || filter_var($recipient, FILTER_VALIDATE_EMAIL) === false) {
                    $result = ['success' => false, 'error' => 'Invalid email address.'];
                } else {
                    $fileAttachments = !empty($row['attachments']) ? json_decode($row['attachments'], true) : [];
                    $result = email_gateway_send($recipient, $subject, $body, null, is_array($fileAttachments) ? $fileAttachments : []);
                }
            } elseif ($type === 'sms') {
                $config = sms_gateway_config();
                if ($config === null || (int) ($config['is_active'] ?? 0) !== 1) {
                    $result = ['success' => false, 'error' => 'SMS gateway is not configured or inactive.'];
                } else {
                    $result = sms_gateway_send($config, $recipient, $body);
                }
            }

            $processed++;

            if ($result['success']) {
                db_update('message_queue', [
                    'status'  => 'sent',
                    'sent_at' => date('Y-m-d H:i:s'),
                ], 'id = :id', ['id' => $id]);
                $sent++;
            } else {
                $nextCount = $retryCount + 1;
                $newStatus = $nextCount >= $maxRetries ? 'failed' : 'pending';
                $nextRetry = $newStatus === 'pending'
                    ? date('Y-m-d H:i:s', time() + (int) pow(2, $nextCount) * 60)
                    : null;

                db_update('message_queue', [
                    'status'        => $newStatus,
                    'retry_count'   => $nextCount,
                    'next_retry_at' => $nextRetry,
                    'last_error'    => mb_substr((string) ($result['error'] ?? ''), 0, 500),
                ], 'id = :id', ['id' => $id]);

                $failed++;
            }

            // Also log to email_logs / sms_logs for visibility.
            if ($type === 'email') {
                _email_gateway_log($recipient, $subject, $body, $result['success'] ? 'sent' : 'failed', null, null, $result['error'] ?? null);
            } else {
                try {
                    db_insert('sms_logs', [
                        'recipient'    => $recipient,
                        'message'      => $body,
                        'status'       => $result['success'] ? 'sent' : 'failed',
                        'response'     => null,
                        'error_message' => $result['error'] ?? null,
                        'sent_by'      => null,
                        'created_by'   => null,
                    ]);
                } catch (\Throwable $e) {
                    error_log('SMS log insert failed: ' . $e->getMessage());
                }
            }
        }

        return [
            'processed' => $processed,
            'sent'      => $sent,
            'failed'    => $failed,
            'skipped'   => $skipped,
        ];
    }
}

if (!function_exists('message_queue_stats')) {
    /**
     * Queue health: counts by status.
     */
    function message_queue_stats(): array
    {
        $row = db_fetch_one(
            'SELECT
                COUNT(*) AS total,
                SUM(CASE WHEN status = "pending" THEN 1 ELSE 0 END) AS pending,
                SUM(CASE WHEN status = "sent" THEN 1 ELSE 0 END) AS sent,
                SUM(CASE WHEN status = "failed" THEN 1 ELSE 0 END) AS failed
             FROM message_queue
             WHERE deleted_at IS NULL'
        );

        return [
            'total'   => (int) ($row['total'] ?? 0),
            'pending' => (int) ($row['pending'] ?? 0),
            'sent'    => (int) ($row['sent'] ?? 0),
            'failed'  => (int) ($row['failed'] ?? 0),
        ];
    }
}

if (!function_exists('message_queue_list')) {
    /**
     * List queue entries for the management page.
     */
    function message_queue_list(?string $status = null, ?string $type = null, int $limit = 100, int $offset = 0): array
    {
        $where = 'deleted_at IS NULL';
        $params = [];

        if ($status !== null && $status !== '') {
            $where .= ' AND status = :status';
            $params['status'] = $status;
        }
        if ($type !== null && $type !== '') {
            $where .= ' AND type = :type';
            $params['type'] = $type;
        }

        return db_fetch_all(
            'SELECT id, type, recipient, subject, status, priority,
                    retry_count, max_retries, last_error, sent_at, created_at
             FROM message_queue
             WHERE ' . $where . '
             ORDER BY created_at DESC
             LIMIT ' . (int) $limit . ' OFFSET ' . (int) $offset,
            $params
        );
    }
}
