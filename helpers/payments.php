<?php

declare(strict_types=1);

/**
 * Payment collection by field technicians (field leaders) and its
 * reconciliation ("Payment Received" acknowledgement) by the office.
 *
 * A payment is recorded with status 'collected'. The admin acknowledges the
 * cash hand-over on the Finance -> Technician Payments page, which flips the
 * filtered pending payments to 'remitted' and stores the actually turned-over
 * amount (remitted_amount) even when it differs from the computed total.
 */

require_once __DIR__ . '/sms_gateway.php';
require_once __DIR__ . '/subscribers.php';

if (!function_exists('payment_subscriber_search')) {
    /**
     * Subscribers matching a name or account-id term, for the payment modal
     * picker. Includes the availed plan's fee so the amount can auto-fill.
     */
    function payment_subscriber_search(string $term, int $limit = 15): array
    {
        $term = trim($term);

        $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term);
        $hasTerm = $term !== '';

        $rows = db_fetch_all(
            'SELECT s.id,
                    CONCAT(s.first_name, " ", s.last_name) AS name,
                    s.plan_id, p.name AS plan_name, p.monthly_fee AS plan_fee,
                    s.phone, s.mobile_number, s.secondary_mobile_number
             FROM subscribers s
             LEFT JOIN internet_plans p ON p.id = s.plan_id AND p.deleted_at IS NULL
             WHERE s.deleted_at IS NULL
               AND (
                   :has_term = 0
                   OR s.first_name LIKE :t ESCAPE "\\\\"
                   OR s.last_name LIKE :t ESCAPE "\\\\"
                   OR s.middle_name LIKE :t ESCAPE "\\\\"
                   OR CONCAT(s.first_name, " ", s.last_name) LIKE :t ESCAPE "\\\\"
                   OR CONCAT("ACCT-", 100000 + s.id) LIKE :acc
                   OR (s.id = :exact)
               )
             ORDER BY s.last_name, s.first_name
             LIMIT ' . (int) $limit,
            [
                'has_term' => $hasTerm ? 1 : 0,
                't' => '%' . $escaped . '%',
                'acc' => '%' . $escaped . '%',
                'exact' => (int) $term,
            ]
        );

        foreach ($rows as $i => $row) {
            $rows[$i]['account_id'] = subscriber_account_id((int) $row['id']);
            $rows[$i]['plan_fee'] = (float) ($row['plan_fee'] ?? 0);
        }

        return $rows;
    }
}

if (!function_exists('payment_recipient_phones')) {
    /**
     * All registered contact numbers of a subscriber row (phone,
     * mobile_number, secondary_mobile_number), normalized + deduplicated.
     */
    function payment_recipient_phones(array $subscriber): array
    {
        $candidates = [
            $subscriber['phone'] ?? '',
            $subscriber['mobile_number'] ?? '',
            $subscriber['secondary_mobile_number'] ?? '',
        ];

        $phones = [];
        foreach ($candidates as $raw) {
            $num = sms_normalize_phone(trim((string) $raw));
            if ($num !== '' && preg_match('/^\+?[0-9]{7,15}$/', $num)) {
                $phones[] = $num;
            }
        }

        return array_values(array_unique($phones));
    }
}

if (!function_exists('payment_receipt_message')) {
    /**
     * Short SMS receipt text (<= 160 chars) sent to the client after a payment.
     */
    function payment_receipt_message(string $firstName, string $accountId, string $planName, float $amount): string
    {
        $prefix = $firstName !== '' ? 'Hi ' . $firstName . ', ' : '';
        $core = 'NoxRadius: Payment received PHP ' . number_format($amount, 2)
            . ' for ' . $planName . ' (Acct ' . $accountId . '). Thank you!';

        if (mb_strlen($prefix . $core) > 160) {
            return mb_substr($core, 0, 160);
        }

        return $prefix . $core;
    }
}

if (!function_exists('payment_send_receipts')) {
    /**
     * Send the receipt SMS to every registered contact number and log each
     * attempt in sms_logs. Never throws; failures are reported back.
     *
     * @return array{sent: int, failed: int, skipped: bool, failures: array}
     */
    function payment_send_receipts(array $phones, string $message, ?int $sentBy): array
    {
        $config = sms_gateway_config();
        $unconfigured = $config === null;
        $disabled = !$unconfigured && (int) ($config['is_active'] ?? 0) !== 1;

        $sent = 0;
        $failed = 0;
        $failures = [];

        foreach ($phones as $phone) {
            if ($unconfigured || $disabled) {
                $error = $unconfigured
                    ? 'SMS gateway is not configured.'
                    : 'SMS gateway is disabled.';
                db_insert('sms_logs', [
                    'recipient' => $phone,
                    'message' => $message,
                    'status' => 'failed',
                    'response' => null,
                    'error_message' => $error,
                    'sent_by' => $sentBy,
                    'created_by' => $sentBy,
                ]);
                $failed++;
                $failures[] = ['recipient' => $phone, 'error' => $error];
                continue;
            }

            $result = sms_gateway_send($config, $phone, $message);
            $status = $result['success'] ? 'sent' : 'failed';

            db_insert('sms_logs', [
                'recipient' => $phone,
                'message' => $message,
                'status' => $status,
                'response' => $result['response'] !== '' ? $result['response'] : null,
                'error_message' => $result['error'] !== '' ? $result['error'] : null,
                'sent_by' => $sentBy,
                'created_by' => $sentBy,
            ]);

            if ($result['success']) {
                $sent++;
            } else {
                $failed++;
                $failures[] = ['recipient' => $phone, 'error' => $result['error']];
            }
        }

        return [
            'sent' => $sent,
            'failed' => $failed,
            'skipped' => count($phones) === 0,
            'failures' => $failures,
        ];
    }
}

if (!function_exists('technician_payment_list')) {
    /**
     * Payments collected by a given field leader (collected_by user id),
     * optionally filtered to a date range (inclusive, YYYY-MM-DD).
     */
    function technician_payment_list(int $userId, ?string $from = null, ?string $to = null): array
    {
        $where = 't.deleted_at IS NULL AND t.collected_by = :uid';
        $params = ['uid' => $userId];

        if ($from !== null && $from !== '') {
            $where .= ' AND DATE(t.payment_date) >= :from';
            $params['from'] = $from;
        }
        if ($to !== null && $to !== '') {
            $where .= ' AND DATE(t.payment_date) <= :to';
            $params['to'] = $to;
        }

        $rows = db_fetch_all(
            'SELECT t.id, t.subscriber_id, t.plan_id, t.amount, t.payment_date,
                    t.collected_by, t.branch_id, t.signature_data, t.notes,
                    t.status, t.remitted_amount, t.remitted_by, t.remitted_at,
                    t.remittance_ref, t.remittance_note,
                    CONCAT(s.first_name, " ", s.last_name) AS subscriber_name,
                    p.name AS plan_name
             FROM technician_payments t
             LEFT JOIN subscribers s ON s.id = t.subscriber_id AND s.deleted_at IS NULL
             LEFT JOIN internet_plans p ON p.id = t.plan_id
             WHERE ' . $where . '
             ORDER BY t.payment_date DESC, t.id DESC',
            $params
        );

        foreach ($rows as $i => $row) {
            $rows[$i]['account_id'] = subscriber_account_id((int) $row['subscriber_id']);
            $rows[$i]['amount'] = (float) $row['amount'];
            $rows[$i]['has_signature'] = trim((string) ($row['signature_data'] ?? '')) !== '';
        }

        return $rows;
    }
}

if (!function_exists('technician_payment_summary')) {
    /**
     * Totals for a field leader: collected (not yet remitted), remitted and
     * the overall total, plus counts, for an optional date range.
     */
    function technician_payment_summary(int $userId, ?string $from = null, ?string $to = null): array
    {
        $where = 't.deleted_at IS NULL AND t.collected_by = :uid';
        $params = ['uid' => $userId];

        if ($from !== null && $from !== '') {
            $where .= ' AND DATE(t.payment_date) >= :from';
            $params['from'] = $from;
        }
        if ($to !== null && $to !== '') {
            $where .= ' AND DATE(t.payment_date) <= :to';
            $params['to'] = $to;
        }

        $row = db_fetch_one(
            'SELECT COUNT(*) AS payment_count,
                    SUM(t.amount) AS total,
                    SUM(CASE WHEN t.status = "collected" THEN t.amount ELSE 0 END) AS collected,
                    SUM(CASE WHEN t.status = "remitted" THEN t.amount ELSE 0 END) AS remitted
             FROM technician_payments t
             WHERE ' . $where,
            $params
        );

        return [
            'count' => (int) ($row['payment_count'] ?? 0),
            'total' => round((float) ($row['total'] ?? 0), 2),
            'collected' => round((float) ($row['collected'] ?? 0), 2),
            'remitted' => round((float) ($row['remitted'] ?? 0), 2),
        ];
    }
}

if (!function_exists('finance_pending_technicians')) {
    /**
     * Technicians with payments still pending collection ("to be received"),
     * with the pending count, total, and the first/last collection dates.
     */
    function finance_pending_technicians(): array
    {
        return db_fetch_all(
            'SELECT t.collected_by AS id,
                    u.username, u.full_name,
                    CONCAT(e.first_name, " ", e.last_name) AS employee_name,
                    COUNT(t.id) AS pending_count,
                    SUM(t.amount) AS pending_total,
                    MIN(DATE(t.payment_date)) AS first_date,
                    MAX(DATE(t.payment_date)) AS last_date
             FROM technician_payments t
             INNER JOIN users u ON u.id = t.collected_by AND u.deleted_at IS NULL
             LEFT JOIN employees e ON e.user_id = t.collected_by AND e.deleted_at IS NULL
             WHERE t.deleted_at IS NULL AND t.status = "collected"
             GROUP BY t.collected_by, u.username, u.full_name, e.first_name, e.last_name
             ORDER BY employee_name, u.full_name, u.username'
        );
    }
}

if (!function_exists('finance_payment_proofs_list')) {
    /**
     * All non-deleted payments across technicians, with subscriber and
     * collector names, for the finance proof viewer page.
     */
    function finance_payment_proofs_list(): array
    {
        $rows = db_fetch_all(
            'SELECT t.id, t.subscriber_id, t.amount, t.payment_date, t.status,
                    t.signature_data,
                    CONCAT(s.first_name, " ", s.last_name) AS subscriber_name,
                    CONCAT(e.first_name, " ", e.last_name) AS collector_name,
                    u.full_name AS collector_user_name
             FROM technician_payments t
             LEFT JOIN subscribers s ON s.id = t.subscriber_id AND s.deleted_at IS NULL
             LEFT JOIN users u ON u.id = t.collected_by AND u.deleted_at IS NULL
             LEFT JOIN employees e ON e.user_id = t.collected_by AND e.deleted_at IS NULL
             WHERE t.deleted_at IS NULL
             ORDER BY t.payment_date DESC, t.id DESC'
        );

        foreach ($rows as $i => $row) {
            $rows[$i]['account_id'] = subscriber_account_id((int) $row['subscriber_id']);
            $rows[$i]['amount'] = (float) $row['amount'];
            $rows[$i]['has_signature'] = trim((string) ($row['signature_data'] ?? '')) !== '';
        }

        return $rows;
    }
}

if (!function_exists('payment_collectors')) {
    /**
     * Field leaders who have collected at least one payment, for the admin
     * technician filter.
     */
    function payment_collectors(): array
    {
        return db_fetch_all(
            'SELECT DISTINCT t.collected_by AS id,
                    u.username, u.full_name,
                    CONCAT(e.first_name, " ", e.last_name) AS employee_name
             FROM technician_payments t
             INNER JOIN users u ON u.id = t.collected_by AND u.deleted_at IS NULL
             LEFT JOIN employees e ON e.user_id = u.id AND e.deleted_at IS NULL
             WHERE t.deleted_at IS NULL AND t.collected_by IS NOT NULL
             ORDER BY employee_name, u.full_name, u.username'
        );
    }
}

if (!function_exists('payment_proofs_for')) {
    /** Proof images attached to a payment (base64 data URIs). */
    function payment_proofs_for(int $paymentId): array
    {
        return db_fetch_all(
            'SELECT id, image_data, file_name, mime_type
             FROM technician_payment_proofs
             WHERE payment_id = :pid
             ORDER BY id ASC',
            ['pid' => $paymentId]
        );
    }
}

if (!function_exists('payment_remit')) {
    /**
     * Acknowledge the cash hand-over ("Payment Received") for all pending
     * 'collected' payments of a field leader within a date range. The
     * actually turned-over amount is stored on remitted_amount even when it
     * differs from the computed total (the office is warned, not blocked).
     *
     * @return array{count: int, total: float, handed_over: float, matched: bool}
     */
    function payment_remit(int $techUserId, string $from, string $to, float $handedOver, int $remittedBy, ?string $note = null, ?string $ref = null): array
    {
        $rows = technician_payment_list($techUserId, $from, $to);

        $pending = array_values(array_filter(
            $rows,
            static fn (array $r): bool => $r['status'] === 'collected'
        ));

        $total = round((float) array_sum(array_column($pending, 'amount')), 2);
        $handedOver = round($handedOver, 2);
        $matched = abs($total - $handedOver) < 0.005;

        $now = date('Y-m-d H:i:s');

        foreach ($pending as $row) {
            db_update(
                'technician_payments',
                [
                    'status' => 'remitted',
                    'remitted_amount' => $handedOver,
                    'remitted_by' => $remittedBy,
                    'remitted_at' => $now,
                    'remittance_ref' => $ref !== null && $ref !== '' ? $ref : null,
                    'remittance_note' => $note !== null && $note !== '' ? $note : null,
                    'updated_by' => $remittedBy,
                ],
                'id = :id AND status = "collected"',
                ['id' => (int) $row['id']]
            );
        }

        return [
            'count' => count($pending),
            'total' => $total,
            'handed_over' => $handedOver,
            'matched' => $matched,
        ];
    }
}
