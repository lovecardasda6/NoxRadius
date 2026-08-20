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
require_once __DIR__ . '/freeradius.php';
require_once __DIR__ . '/email_gateway.php';
require_once __DIR__ . '/message_queue.php';
require_once __DIR__ . '/company.php';

if (!function_exists('prepaid_extension')) {
    /**
     * If the subscriber availed a prepaid internet plan with a fixed duration
     * (duration_days), compute the new expiration date: the plan's duration
     * added to max(today, current expiration) so active accounts stack days
     * and expired accounts start fresh from today.
     *
     * The subscriber row must carry plan_category (plan category) and
     * plan_duration_days (plan duration in days). Returns null when the plan
     * is not prepaid or has no duration.
     *
     * @return array{days: int, from: string, to: string}|null
     */
    function prepaid_extension(array $subscriber): ?array
    {
        if (($subscriber['plan_category'] ?? '') !== 'Prepaid') {
            return null;
        }

        $days = (int) ($subscriber['plan_duration_days'] ?? 0);
        if ($days < 1) {
            return null;
        }

        $today = date('Y-m-d');
        $current = trim((string) ($subscriber['expiration_date'] ?? ''));
        $current = $current !== '' ? substr($current, 0, 10) : '';
        $base = $current !== '' && $current >= $today ? $current : $today;

        $to = (new DateTimeImmutable($base))->modify('+' . $days . ' days')->format('Y-m-d');

        return ['days' => $days, 'from' => $base, 'to' => $to];
    }
}

if (!function_exists('prepaid_apply_extension')) {
    /**
     * Apply a prepaid extension to a subscriber: move expiration_date forward
     * by the plan duration (from max(today, current expiry)), set the status
     * back to 'active', re-sync the subscriber to FreeRADIUS (so the new
     * Expiration check item is pushed) and audit the change.
     *
     * @return array{days: int, from: string, to: string}|null null when the
     *         plan is not prepaid (nothing was changed).
     */
    function prepaid_apply_extension(array $subscriber, ?int $actedBy = null): ?array
    {
        $ext = prepaid_extension($subscriber);
        if ($ext === null) {
            return null;
        }

        $id = (int) $subscriber['id'];
        $actor = $actedBy ?? (function_exists('auth_user_id') ? auth_user_id() : null);

        $before = db_fetch_one(
            'SELECT status, expiration_date FROM subscribers WHERE id = :id AND deleted_at IS NULL',
            ['id' => $id]
        );

        $now = date('Y-m-d H:i:s');

        db_update(
            'subscribers',
            [
                'expiration_date' => $ext['to'],
                'status' => 'active',
                'updated_by' => $actor !== null && $actor > 0 ? (int) $actor : null,
                'updated_at' => $now,
            ],
            'id = :id',
            ['id' => $id]
        );

        $after = db_fetch_one('SELECT * FROM subscribers WHERE id = :id', ['id' => $id]);
        if ($after !== null) {
            freeradius_sync_subscriber($after);
        }

        audit_log(
            'subscribers',
            'update',
            'Prepaid extension of ' . $ext['days'] . ' day(s)'
                . ' for ' . $ext['from'] . ' -> ' . $ext['to'] . ' (subscriber #' . $id . ')',
            $before !== null ? audit_encode($before) : null,
            $after !== null ? audit_encode(['expiration_date' => $after['expiration_date'], 'status' => $after['status']]) : null
        );

        return $ext;
    }
}

if (!function_exists('payment_subscriber_search')) {
    /**
     * Subscribers matching a name or account-id term, for the payment modal
     * picker. Includes the availed plan's fee so the amount can auto-fill.
     */
    function payment_subscriber_search(string $term, int $limit = 15, string $category = ''): array
    {
        $term = trim($term);

        $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term);
        $hasTerm = $term !== '';

        $categoryFilter = '';
        $params = [
            'has_term' => $hasTerm ? 1 : 0,
            't' => '%' . $escaped . '%',
            'acc' => '%' . $escaped . '%',
            'exact' => (int) $term,
        ];

        if ($category === 'Prepaid') {
            $categoryFilter = ' AND p.category = :plan_category AND p.duration_days IS NOT NULL AND p.duration_days > 0';
            $params['plan_category'] = 'Prepaid';
        } elseif ($category === 'Postpaid') {
            $categoryFilter = ' AND (p.category = :plan_category OR p.category IS NULL)';
            $params['plan_category'] = 'Postpaid';
        }

        $rows = db_fetch_all(
            'SELECT s.id,
                    CONCAT(s.first_name, " ", s.last_name) AS name,
                    s.plan_id, p.name AS plan_name, p.monthly_fee AS plan_fee,
                    p.category AS plan_category, p.duration_days AS plan_duration_days,
                     s.expiration_date, s.status,
                     s.phone, s.mobile_number, s.secondary_mobile_number,
                     s.email, s.auth_type, s.mac_address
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
               ' . $categoryFilter . '
             ORDER BY s.last_name, s.first_name
             LIMIT ' . (int) $limit,
            $params
        );

        foreach ($rows as $i => $row) {
            $rows[$i]['account_id'] = subscriber_account_id((int) $row['id']);
            $rows[$i]['plan_fee'] = (float) ($row['plan_fee'] ?? 0);
            $rows[$i]['plan_duration_days'] = (int) ($row['plan_duration_days'] ?? 0);
            $rows[$i]['prepaid'] = ($row['plan_category'] ?? '') === 'Prepaid'
                && $rows[$i]['plan_duration_days'] > 0;
            $rows[$i]['email'] = (string) ($row['email'] ?? '');
            $rows[$i]['auth_type'] = (string) ($row['auth_type'] ?? 'pppoe');
            $rows[$i]['mac_address'] = (string) ($row['mac_address'] ?? '');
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
        $core = company_name() . ': Payment received PHP ' . number_format($amount, 2)
            . ' for ' . $planName . ' (Acct ' . $accountId . '). Thank you!';

        if (mb_strlen($prefix . $core) > 160) {
            return mb_substr($core, 0, 160);
        }

        return $prefix . $core;
    }
}

if (!function_exists('payment_send_receipts')) {
    /**
     * Enqueue the receipt SMS to every registered contact number for
     * asynchronous delivery. Never throws; the outcome is reported back.
     *
     * @return array{queued: int, sent: int, failed: int, skipped: bool, failures: array}
     */
    function payment_send_receipts(array $phones, string $message, ?int $sentBy): array
    {
        $config = sms_gateway_config();
        $unconfigured = $config === null;
        $disabled = !$unconfigured && (int) ($config['is_active'] ?? 0) !== 1;

        $queued = 0;
        $failed = 0;
        $failures = [];

        foreach ($phones as $phone) {
            if ($unconfigured || $disabled) {
                $error = $unconfigured
                    ? 'SMS gateway is not configured.'
                    : 'SMS gateway is disabled.';
                try {
                    db_insert('sms_logs', [
                        'recipient' => $phone,
                        'message' => $message,
                        'status' => 'failed',
                        'response' => null,
                        'error_message' => $error,
                        'sent_by' => $sentBy,
                        'created_by' => $sentBy,
                    ]);
                } catch (\Throwable $e) {
                    error_log('SMS log insert failed: ' . $e->getMessage());
                }
                $failed++;
                $failures[] = ['recipient' => $phone, 'error' => $error];
                continue;
            }

            message_queue_push('sms', $phone, $message, null, $sentBy);
            $queued++;
        }

        return [
            'queued'   => $queued,
            'sent'     => 0,
            'failed'   => $failed,
            'skipped'  => count($phones) === 0,
            'failures' => $failures,
        ];
    }
}

if (!function_exists('prepaid_plan_list')) {
    /**
     * Active prepaid internet plans (category 'Prepaid') that carry a fixed
     * duration, for the Prepaid Payment modal's plan selector.
     */
    function prepaid_plan_list(): array
    {
        $rows = db_fetch_all(
            'SELECT p.id, p.name, p.category, p.duration_days, p.speed,
                    p.monthly_fee, p.description
             FROM internet_plans p
             WHERE p.deleted_at IS NULL
               AND p.is_active = 1
               AND p.category = "Prepaid"
               AND p.duration_days IS NOT NULL
               AND p.duration_days > 0
             ORDER BY p.name'
        );

        foreach ($rows as $i => $row) {
            $rows[$i]['price'] = (float) ($row['monthly_fee'] ?? 0);
            $rows[$i]['duration_days'] = (int) ($row['duration_days'] ?? 0);
        }

        return $rows;
    }
}

if (!function_exists('prepaid_normalize_expiration')) {
    /**
     * Normalize a user-supplied expiration value to a MySQL DATETIME string
     * ('Y-m-d H:i:s'). Accepts 'Y-m-d', 'Y-m-d H:i', 'Y-m-d\TH:i' (the HTML
     * datetime-local format) and full 'Y-m-d H:i:s'. A date-only value is
     * interpreted as the end of that day (23:59:59). Returns null when the
     * value is not a recognizable date.
     */
    function prepaid_normalize_expiration(string $raw): ?string
    {
        $raw = trim($raw);
        if ($raw === '') {
            return null;
        }

        $candidates = [
            '/^\d{4}-\d{2}-\d{2}$/' => static fn (string $d): string => $d . ' 23:59:59',
            '/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/' => static fn (string $d): string => $d . ':00',
            '/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/' => static fn (string $d): string => $d,
            '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/' => static fn (string $d): string => str_replace('T', ' ', $d) . ':00',
        ];

        foreach ($candidates as $pattern => $format) {
            if (preg_match($pattern, $raw) === 1) {
                $value = $format($raw);
                $parsed = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $value);

                if ($parsed !== false && $parsed->format('Y-m-d H:i:s') === $value) {
                    return $value;
                }
            }
        }

        return null;
    }
}

if (!function_exists('prepaid_apply_plan_extension')) {
    /**
     * Apply an explicitly chosen prepaid plan to a subscriber: switch the
     * subscriber to the selected plan, store the new expiration date (the
     * operator-supplied value, normally today + plan duration), reactivate
     * the account, re-sync FreeRADIUS (pushing the plan's radcheck/radreply
     * attributes plus the Expiration check under the PPPoE or IPoE username)
     * and audit the change.
     *
     * @return array{days: int, to: string}
     */
    function prepaid_apply_plan_extension(array $subscriber, array $plan, string $expirationTo, ?int $actedBy = null): array
    {
        $id = (int) $subscriber['id'];
        $actor = $actedBy ?? (function_exists('auth_user_id') ? auth_user_id() : null);
        $days = max(1, (int) ($plan['duration_days'] ?? 0));

        $before = db_fetch_one(
            'SELECT plan_id, status, expiration_date FROM subscribers WHERE id = :id AND deleted_at IS NULL',
            ['id' => $id]
        );

        $now = date('Y-m-d H:i:s');
        $to = prepaid_normalize_expiration($expirationTo) ?? date('Y-m-d H:i:s', strtotime($now . ' + ' . $days . ' days'));

        db_update(
            'subscribers',
            [
                'plan_id' => (int) $plan['id'],
                'expiration_date' => $to,
                'status' => 'active',
                'updated_by' => $actor !== null && $actor > 0 ? (int) $actor : null,
                'updated_at' => $now,
            ],
            'id = :id',
            ['id' => $id]
        );

        $after = db_fetch_one('SELECT * FROM subscribers WHERE id = :id', ['id' => $id]);
        if ($after !== null) {
            freeradius_sync_subscriber($after);
        }

        audit_log(
            'subscribers',
            'update',
            'Prepaid load: ' . (string) ($plan['name'] ?? 'plan') . ' (+' . $days . ' day(s))'
                . ' for subscriber #' . $id . ', expires ' . $to,
            $before !== null ? audit_encode($before) : null,
            $after !== null ? audit_encode(['plan_id' => $after['plan_id'], 'expiration_date' => $after['expiration_date'], 'status' => $after['status']]) : null
        );

        return ['days' => $days, 'to' => $to];
    }
}

if (!function_exists('payment_prepaid_receipt_message')) {
    /**
     * Short SMS receipt text (<= 160 chars) sent to the client after a
     * prepaid load so they know the new expiry.
     */
    function payment_prepaid_receipt_message(string $firstName, string $accountId, string $planName, float $amount, string $expiresAt): string
    {
        $expiry = substr($expiresAt, 0, 16);
        $prefix = $firstName !== '' ? 'Hi ' . $firstName . ', ' : '';
        $core = company_name() . ': Prepaid load PHP ' . number_format($amount, 2)
            . ' for ' . $planName . ' (Acct ' . $accountId . '). Active until '
            . $expiry . '. Thank you!';

        if (mb_strlen($prefix . $core) > 160) {
            return mb_substr($core, 0, 160);
        }

        return $prefix . $core;
    }
}

if (!function_exists('payment_prepaid_email_parts')) {
    /**
     * Subject + body for the prepaid receipt email.
     *
     * @return array{subject: string, body: string}
     */
    function payment_prepaid_email_parts(string $firstName, string $accountId, string $planName, float $amount, string $expiresAt): array
    {
        $expiry = date('M j, Y', strtotime($expiresAt));
        $subject = company_name() . ' Prepaid Load Confirmation - ' . $accountId;
        $greeting = $firstName !== '' ? $firstName : 'Valued Subscriber';
        $company = company_name();

        $body = '<!DOCTYPE html><html><head><meta charset="UTF-8"></head><body style="margin:0;padding:0;background:#f8fafc;font-family:Helvetica,Arial,sans-serif;">'
            . '<div style="max-width:560px;margin:24px auto;background:#fff;border-radius:8px;border:1px solid #e2e8f0;overflow:hidden;">'
            . '<div style="background:#2563eb;color:#fff;padding:16px 24px;"><div style="font-size:18px;font-weight:700;">' . htmlspecialchars($company) . '</div><div style="font-size:12px;opacity:0.85;">Prepaid Load Confirmation</div></div>'
            . '<div style="padding:24px;">'
            . '<p style="font-size:14px;color:#1e293b;">Hello ' . htmlspecialchars($greeting) . ',</p>'
            . '<p style="font-size:14px;color:#1e293b;">Your prepaid load has been applied successfully.</p>'
            . '<table style="width:100%;border-collapse:collapse;margin:16px 0;">'
            . '<tr><td style="padding:8px 0;font-size:13px;color:#6b7280;border-bottom:1px solid #f1f5f9;">Account</td><td style="padding:8px 0;font-size:13px;font-weight:600;border-bottom:1px solid #f1f5f9;text-align:right;">' . htmlspecialchars($accountId) . '</td></tr>'
            . '<tr><td style="padding:8px 0;font-size:13px;color:#6b7280;border-bottom:1px solid #f1f5f9;">Plan</td><td style="padding:8px 0;font-size:13px;font-weight:600;border-bottom:1px solid #f1f5f9;text-align:right;">' . htmlspecialchars($planName) . '</td></tr>'
            . '<tr><td style="padding:8px 0;font-size:13px;color:#6b7280;border-bottom:1px solid #f1f5f9;">Amount Paid</td><td style="padding:8px 0;font-size:13px;font-weight:600;border-bottom:1px solid #f1f5f9;text-align:right;">PHP ' . number_format($amount, 2) . '</td></tr>'
            . '<tr><td style="padding:8px 0;font-size:13px;color:#6b7280;">Active Until</td><td style="padding:8px 0;font-size:13px;font-weight:600;text-align:right;">' . $expiry . '</td></tr>'
            . '</table>'
            . '<p style="font-size:14px;color:#1e293b;">Thank you for choosing ' . htmlspecialchars($company) . '!</p>'
            . '</div>'
            . '<div style="padding:12px 24px;background:#f8fafc;border-top:1px solid #e2e8f0;text-align:center;"><span style="font-size:11px;color:#9ca3af;">This is a computer-generated email.</span></div>'
            . '</div></body></html>';

        return ['subject' => $subject, 'body' => $body];
    }
}

if (!function_exists('payment_send_email_receipt')) {
    /**
     * Enqueue the receipt email to the subscriber's registered email address
     * for asynchronous delivery via the message queue. Never throws; the
     * outcome is reported back for the UI.
     *
     * @param string[]|null $attachments Optional file paths to attach.
     * @return array{attempted: bool, success: bool, queued: bool, skipped: bool, error: string}
     */
    function payment_send_email_receipt(array $subscriber, string $subject, string $body, ?array $attachments = null): array
    {
        $email = trim((string) ($subscriber['email'] ?? ''));
        if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            return ['attempted' => false, 'success' => false, 'queued' => false, 'skipped' => true, 'error' => 'No valid email address on file.'];
        }

        $config = email_gateway_config();
        if (!$config || (int) $config['is_active'] !== 1) {
            return ['attempted' => false, 'success' => false, 'queued' => false, 'skipped' => true, 'error' => 'Email gateway is not configured or inactive.'];
        }

        $userId = (int) ($_SESSION['user_id'] ?? 0);
        message_queue_push('email', $email, $body, $subject, $userId > 0 ? $userId : null, 10, $attachments);

        return [
            'attempted' => true,
            'success'   => true,
            'queued'    => true,
            'skipped'   => false,
            'error'     => '',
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
                    t.team_leader_id, t.team_member_ids,
                    CONCAT(s.first_name, " ", s.last_name) AS subscriber_name,
                    p.name AS plan_name
             FROM technician_payments t
             LEFT JOIN subscribers s ON s.id = t.subscriber_id AND s.deleted_at IS NULL
             LEFT JOIN internet_plans p ON p.id = t.plan_id
             WHERE ' . $where . '
             ORDER BY t.payment_date DESC, t.id DESC',
            $params
        );

        // Batch-resolve the tagged team members' names (single lookup).
        $employeeIds = [];
        foreach ($rows as $row) {
            $leaderId = (int) ($row['team_leader_id'] ?? 0);
            if ($leaderId > 0) {
                $employeeIds[$leaderId] = true;
            }
            foreach ((array) json_decode((string) ($row['team_member_ids'] ?? '[]'), true) as $memberId) {
                if ((int) $memberId > 0) {
                    $employeeIds[(int) $memberId] = true;
                }
            }
        }

        $employeeNames = [];
        if ($employeeIds !== []) {
            $ids = implode(',', array_map('intval', array_keys($employeeIds)));
            foreach (db_fetch_all('SELECT id, CONCAT(first_name, " ", last_name) AS name FROM employees WHERE id IN (' . $ids . ') AND deleted_at IS NULL') as $e) {
                $employeeNames[(int) $e['id']] = (string) $e['name'];
            }
        }

        foreach ($rows as $i => $row) {
            $rows[$i]['account_id'] = subscriber_account_id((int) $row['subscriber_id']);
            $rows[$i]['amount'] = (float) $row['amount'];
            $rows[$i]['has_signature'] = trim((string) ($row['signature_data'] ?? '')) !== '';

            $leaderId = (int) ($row['team_leader_id'] ?? 0);
            $memberIds = array_values(array_filter(array_map('intval', (array) json_decode((string) ($row['team_member_ids'] ?? '[]'), true)), static fn (int $id): bool => $id > 0));
            $rows[$i]['team'] = [
                'leader_id' => $leaderId > 0 ? $leaderId : null,
                'leader_name' => $leaderId > 0 ? ($employeeNames[$leaderId] ?? null) : null,
                'members' => array_map(static fn (int $id): array => ['id' => $id, 'name' => $employeeNames[$id] ?? '—'], $memberIds),
            ];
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

if (!function_exists('office_payment_list')) {
    /**
     * Payments taken at the office counter (walk-in clients), with subscriber
     * and plan names, for the Finance dashboard. Each row is tagged with
     * source 'office' and status 'confirmed' (received at the counter).
     * Optionally filtered to a date range (inclusive, YYYY-MM-DD) and/or the
     * handling account (received_by).
     */
    function office_payment_list(?string $from = null, ?string $to = null, ?int $accountId = null): array
    {
        $where = 'o.deleted_at IS NULL';
        $params = [];

        if ($from !== null && $from !== '') {
            $where .= ' AND DATE(o.payment_date) >= :from';
            $params['from'] = $from;
        }
        if ($to !== null && $to !== '') {
            $where .= ' AND DATE(o.payment_date) <= :to';
            $params['to'] = $to;
        }
        if ($accountId !== null && $accountId > 0) {
            $where .= ' AND o.received_by = :acc';
            $params['acc'] = $accountId;
        }

        $rows = db_fetch_all(
            'SELECT o.id, o.subscriber_id, o.plan_id, o.amount, o.payment_date,
                    o.payment_mode, o.payment_reference, o.provider_name,
                    o.card_holder, o.notes, o.received_by, o.created_by, o.status,
                    CONCAT(s.first_name, " ", s.last_name) AS subscriber_name,
                    s.expiration_date AS subscriber_expiration,
                    p.name AS plan_name,
                    p.category AS plan_category,
                    p.duration_days AS plan_duration_days,
                    ru.full_name AS received_by_name,
                    ru.username AS received_by_username
             FROM office_payments o
             LEFT JOIN subscribers s ON s.id = o.subscriber_id AND s.deleted_at IS NULL
             LEFT JOIN internet_plans p ON p.id = o.plan_id
             LEFT JOIN users ru ON ru.id = o.received_by AND ru.deleted_at IS NULL
             WHERE ' . $where . '
             ORDER BY o.payment_date DESC, o.id DESC',
            $params
        );

        $list = [];
        foreach ($rows as $row) {
            $receiverName = trim((string) ($row['received_by_name'] ?? '')) !== ''
                ? $row['received_by_name']
                : (string) ($row['received_by_username'] ?? '—');
            $list[] = [
                'id' => (int) $row['id'],
                'subscriber_id' => (int) $row['subscriber_id'],
                'subscriber_name' => (string) ($row['subscriber_name'] ?? '—'),
                'account_id' => subscriber_account_id((int) $row['subscriber_id']),
                'amount' => round((float) $row['amount'], 2),
                'payment_date' => (string) $row['payment_date'],
                'payment_mode' => (string) ($row['payment_mode'] ?? 'cash'),
                'payment_reference' => (string) ($row['payment_reference'] ?? ''),
                'provider_name' => (string) ($row['provider_name'] ?? ''),
                'card_holder' => (string) ($row['card_holder'] ?? ''),
                'notes' => (string) ($row['notes'] ?? ''),
                'source' => 'office',
                'source_label' => 'In Office',
                'status' => 'confirmed',
                'received_by' => (int) ($row['received_by'] ?? 0),
                'received_by_name' => $receiverName !== '' ? $receiverName : '—',
                'created_by' => (int) ($row['created_by'] ?? 0),
                'subscriber_expiration' => (string) ($row['subscriber_expiration'] ?? ''),
                'plan_category' => (string) ($row['plan_category'] ?? ''),
                'plan_duration_days' => (int) ($row['plan_duration_days'] ?? 0),
            ];
        }

        return $list;
    }
}

if (!function_exists('finance_paid_customers_list')) {
    /**
     * All customer payments for the Finance dashboard, across every payment
     * source (technician-collected cash + office counter payments). Each row
     * is tagged with its source and a display status:
     *   - source 'technician' -> "By Technician"
     *   - source 'office'     -> "In Office" (counter payment)
     *   - status 'pending'    -> technician cash not yet acknowledged
     *   - status 'remitted'   -> technician cash acknowledged by the office
     *   - status 'confirmed'  -> office counter payment received
     */
    function finance_paid_customers_list(?string $from = null, ?string $to = null, ?int $accountId = null): array
    {
        $where = 't.deleted_at IS NULL';
        $params = [];

        if ($from !== null && $from !== '') {
            $where .= ' AND DATE(t.payment_date) >= :from';
            $params['from'] = $from;
        }
        if ($to !== null && $to !== '') {
            $where .= ' AND DATE(t.payment_date) <= :to';
            $params['to'] = $to;
        }
        if ($accountId !== null && $accountId > 0) {
            $where .= ' AND t.collected_by = :acc';
            $params['acc'] = $accountId;
        }

        $rows = db_fetch_all(
            'SELECT t.id, t.subscriber_id, t.amount, t.payment_date, t.status,
                    t.collected_by, t.team_leader_id, t.team_member_ids,
                    t.remitted_by,
                    CONCAT(s.first_name, " ", s.last_name) AS subscriber_name,
                    s.expiration_date AS subscriber_expiration,
                    p.category AS plan_category,
                    p.duration_days AS plan_duration_days,
                    CONCAT(e.first_name, " ", e.last_name) AS collector_name,
                    u.full_name AS collector_user_name,
                    u.username AS collector_username,
                    rb.full_name AS remitted_by_name,
                    rb.username AS remitted_by_username
             FROM technician_payments t
             LEFT JOIN subscribers s ON s.id = t.subscriber_id AND s.deleted_at IS NULL
             LEFT JOIN internet_plans p ON p.id = s.plan_id AND p.deleted_at IS NULL
             LEFT JOIN users u ON u.id = t.collected_by AND u.deleted_at IS NULL
             LEFT JOIN employees e ON e.user_id = t.collected_by AND e.deleted_at IS NULL
             LEFT JOIN users rb ON rb.id = t.remitted_by AND rb.deleted_at IS NULL
             WHERE ' . $where . '
             ORDER BY t.payment_date DESC, t.id DESC',
            $params
        );

        // Batch-resolve the tagged team members' names (single lookup).
        $employeeIds = [];
        foreach ($rows as $row) {
            $leaderId = (int) ($row['team_leader_id'] ?? 0);
            if ($leaderId > 0) {
                $employeeIds[$leaderId] = true;
            }
            foreach ((array) json_decode((string) ($row['team_member_ids'] ?? '[]'), true) as $memberId) {
                if ((int) $memberId > 0) {
                    $employeeIds[(int) $memberId] = true;
                }
            }
        }

        $employeeNames = [];
        if ($employeeIds !== []) {
            $ids = implode(',', array_map('intval', array_keys($employeeIds)));
            foreach (db_fetch_all('SELECT id, CONCAT(first_name, " ", last_name) AS name FROM employees WHERE id IN (' . $ids . ') AND deleted_at IS NULL') as $e) {
                $employeeNames[(int) $e['id']] = (string) $e['name'];
            }
        }

        $list = [];
        foreach ($rows as $row) {
            $collectorId = (int) ($row['collected_by'] ?? 0);
            $collectorName = trim((string) ($row['collector_name'] ?? '')) !== ''
                ? $row['collector_name']
                : (trim((string) ($row['collector_user_name'] ?? '')) !== ''
                    ? $row['collector_user_name']
                    : (string) ($row['collector_username'] ?? '—'));

            $leaderId = (int) ($row['team_leader_id'] ?? 0);
            $memberIds = array_values(array_filter(array_map('intval', (array) json_decode((string) ($row['team_member_ids'] ?? '[]'), true)), static fn (int $id): bool => $id > 0));

            $list[] = [
                'subscriber_id' => (int) $row['subscriber_id'],
                'subscriber_name' => (string) ($row['subscriber_name'] ?? '—'),
                'account_id' => subscriber_account_id((int) $row['subscriber_id']),
                'amount' => round((float) $row['amount'], 2),
                'payment_date' => (string) $row['payment_date'],
                'source' => 'technician',
                'source_label' => 'By Technician',
                'status' => ($row['status'] ?? '') === 'remitted' ? 'remitted' : 'pending',
                'collector_id' => $collectorId,
                'collector_name' => $collectorName,
                'remitted_by' => (int) ($row['remitted_by'] ?? 0),
                'remitted_by_name' => trim((string) ($row['remitted_by_name'] ?? '')) !== ''
                    ? (string) $row['remitted_by_name']
                    : (string) ($row['remitted_by_username'] ?? ''),
                'team' => [
                    'leader_id' => $leaderId > 0 ? $leaderId : null,
                    'leader_name' => $leaderId > 0 ? ($employeeNames[$leaderId] ?? null) : null,
                    'members' => array_map(static fn (int $id): array => ['id' => $id, 'name' => $employeeNames[$id] ?? '—'], $memberIds),
                ],
                'subscriber_expiration' => (string) ($row['subscriber_expiration'] ?? ''),
                'plan_category' => (string) ($row['plan_category'] ?? ''),
                'plan_duration_days' => (int) ($row['plan_duration_days'] ?? 0),
            ];
        }

        // Merge in the office counter payments.
        return array_merge($list, office_payment_list($from, $to, $accountId));
    }
}

if (!function_exists('finance_handling_accounts')) {
    /**
     * Distinct user accounts that handle customer payments: office receivers
     * (received_by) plus field collectors (collected_by), for the Finance
     * dashboard's account filter.
     */
    function finance_handling_accounts(): array
    {
        $ids = [];
        foreach (db_fetch_all('SELECT DISTINCT received_by AS id FROM office_payments WHERE deleted_at IS NULL AND received_by IS NOT NULL') as $r) {
            if ((int) $r['id'] > 0) {
                $ids[(int) $r['id']] = true;
            }
        }
        foreach (db_fetch_all('SELECT DISTINCT collected_by AS id FROM technician_payments WHERE deleted_at IS NULL AND collected_by IS NOT NULL') as $r) {
            if ((int) $r['id'] > 0) {
                $ids[(int) $r['id']] = true;
            }
        }

        $list = [];
        if ($ids !== []) {
            $in = implode(',', array_map('intval', array_keys($ids)));
            foreach (db_fetch_all('SELECT id, full_name, username FROM users WHERE id IN (' . $in . ') AND deleted_at IS NULL ORDER BY full_name, username') as $u) {
                $name = trim((string) ($u['full_name'] ?? '')) !== '' ? (string) $u['full_name'] : (string) ($u['username'] ?? '—');
                $list[] = ['id' => (int) $u['id'], 'name' => $name];
            }
        }

        return $list;
    }
}

if (!function_exists('finance_daily_summary')) {
    /**
     * Amounts collected for a given day (defaults to today), broken down by
     * payment mode: on-cash (technician cash + counter cash), e-cash, card
     * payment and other.
     *
     * @return array{date: string, count: int, total: float, on_cash: float, ecash: float, card: float, other: float}
     */
    function finance_daily_summary(?string $date = null): array
    {
        $date = $date !== null && $date !== '' ? $date : date('Y-m-d');

        $tech = db_fetch_one(
            'SELECT COALESCE(SUM(t.amount), 0) AS total, COUNT(t.id) AS cnt
             FROM technician_payments t
             WHERE t.deleted_at IS NULL AND DATE(t.payment_date) = :d',
            ['d' => $date]
        );

        $modes = db_fetch_all(
            'SELECT o.payment_mode AS mode, COALESCE(SUM(o.amount), 0) AS total, COUNT(o.id) AS cnt
             FROM office_payments o
             WHERE o.deleted_at IS NULL AND DATE(o.payment_date) = :d
             GROUP BY o.payment_mode',
            ['d' => $date]
        );

        $byMode = ['cash' => 0.0, 'ecash' => 0.0, 'card' => 0.0, 'other' => 0.0];
        $count = (int) ($tech['cnt'] ?? 0);

        foreach ($modes as $m) {
            $mode = (string) ($m['mode'] ?? 'other');
            $amount = round((float) $m['total'], 2);
            if (isset($byMode[$mode])) {
                $byMode[$mode] = $amount;
            } else {
                $byMode['other'] = round($byMode['other'] + $amount, 2);
            }
            $count += (int) ($m['cnt'] ?? 0);
        }

        $onCash = round((float) ($tech['total'] ?? 0) + $byMode['cash'], 2);

        return [
            'date' => $date,
            'count' => $count,
            'total' => round($onCash + $byMode['ecash'] + $byMode['card'] + $byMode['other'], 2),
            'on_cash' => $onCash,
            'ecash' => $byMode['ecash'],
            'card' => $byMode['card'],
            'other' => $byMode['other'],
        ];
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

if (!function_exists('postpaid_next_expiration')) {
    /**
     * Compute the next monthly expiration date from a base date. Adds exactly
     * 1 calendar month to the same day-of-month. When the target month has
     * fewer days (e.g. Jan 31 -> Feb 28/29), the last day of the target month
     * is used instead.
     *
     * @return string Y-m-d H:i:s
     */
    function postpaid_next_expiration(string $currentExpiration): string
    {
        $base = new DateTimeImmutable($currentExpiration);
        $next = $base->modify('+1 month');

        // Handle month-end overflow: if adding 1 month rolled over to a
        // different day than requested, clamp to the last day of the target
        // month (e.g. Jan 31 -> Feb 28 instead of Mar 3).
        if ((int) $next->format('j') !== (int) $base->format('j')) {
            $next = new DateTimeImmutable($next->format('Y-m-t') . ' ' . $next->format('H:i:s'));
        }

        return $next->format('Y-m-d H:i:s');
    }
}

if (!function_exists('postpaid_apply_extension')) {
    /**
     * Extend a postpaid subscriber's expiration by exactly 1 calendar month
     * from their current expiration date (or from today when no expiration
     * is set). Reactivates the account, re-syncs FreeRADIUS and audit-logs
     * the change.
     *
     * @return array{from: string, to: string}|null null when the plan is
     *         prepaid (nothing was changed — prepaid has its own flow).
     */
    function postpaid_apply_extension(array $subscriber, ?int $actedBy = null): ?array
    {
        // Prepaid plans use their own extension logic — skip here.
        if (($subscriber['plan_category'] ?? '') === 'Prepaid') {
            return null;
        }

        $id = (int) $subscriber['id'];
        $actor = $actedBy ?? (function_exists('auth_user_id') ? auth_user_id() : null);

        $currentExp = trim((string) ($subscriber['expiration_date'] ?? ''));
        $from = $currentExp !== '' ? $currentExp : date('Y-m-d H:i:s');
        $to = postpaid_next_expiration($from);

        $before = db_fetch_one(
            'SELECT status, expiration_date FROM subscribers WHERE id = :id AND deleted_at IS NULL',
            ['id' => $id]
        );

        $now = date('Y-m-d H:i:s');

        db_update(
            'subscribers',
            [
                'expiration_date' => $to,
                'status' => 'active',
                'updated_by' => $actor !== null && $actor > 0 ? (int) $actor : null,
                'updated_at' => $now,
            ],
            'id = :id',
            ['id' => $id]
        );

        $after = db_fetch_one('SELECT * FROM subscribers WHERE id = :id', ['id' => $id]);
        if ($after !== null) {
            freeradius_sync_subscriber($after);
        }

        audit_log(
            'subscribers',
            'update',
            'Postpaid renewal: ' . substr($from, 0, 10) . ' -> ' . substr($to, 0, 10)
                . ' (subscriber #' . $id . ')',
            $before !== null ? audit_encode($before) : null,
            $after !== null ? audit_encode(['expiration_date' => $after['expiration_date'], 'status' => $after['status']]) : null
        );

        return ['from' => $from, 'to' => $to];
    }
}

if (!function_exists('payment_postpaid_receipt_message')) {
    /**
     * Short SMS receipt text (<= 160 chars) for a postpaid payment.
     */
    function payment_postpaid_receipt_message(string $firstName, string $accountId, string $planName, float $amount, string $expiresAt): string
    {
        $expiry = date('M j, Y', strtotime($expiresAt));
        $prefix = $firstName !== '' ? 'Hi ' . $firstName . ', ' : '';
        $core = company_name() . ': Payment of PHP ' . number_format($amount, 2)
            . ' received for ' . $planName . ' (Acct ' . $accountId . ').'
            . ' Next due: ' . $expiry . '. Thank you!';

        if (mb_strlen($prefix . $core) > 160) {
            return mb_substr($core, 0, 160);
        }

        return $prefix . $core;
    }
}

if (!function_exists('payment_postpaid_email_parts')) {
    /**
     * Subject + body for the postpaid receipt email.
     *
     * @return array{subject: string, body: string}
     */
    function payment_postpaid_email_parts(string $firstName, string $accountId, string $planName, float $amount, string $expiresAt): array
    {
        $expiry = date('M j, Y', strtotime($expiresAt));
        $subject = company_name() . ' Payment Confirmation - ' . $accountId;
        $greeting = $firstName !== '' ? $firstName : 'Valued Subscriber';
        $company = company_name();

        $body = '<!DOCTYPE html><html><head><meta charset="UTF-8"></head><body style="margin:0;padding:0;background:#f8fafc;font-family:Helvetica,Arial,sans-serif;">'
            . '<div style="max-width:560px;margin:24px auto;background:#fff;border-radius:8px;border:1px solid #e2e8f0;overflow:hidden;">'
            . '<div style="background:#2563eb;color:#fff;padding:16px 24px;"><div style="font-size:18px;font-weight:700;">' . htmlspecialchars($company) . '</div><div style="font-size:12px;opacity:0.85;">Payment Confirmation</div></div>'
            . '<div style="padding:24px;">'
            . '<p style="font-size:14px;color:#1e293b;">Hello ' . htmlspecialchars($greeting) . ',</p>'
            . '<p style="font-size:14px;color:#1e293b;">Your payment has been successfully recorded.</p>'
            . '<table style="width:100%;border-collapse:collapse;margin:16px 0;">'
            . '<tr><td style="padding:8px 0;font-size:13px;color:#6b7280;border-bottom:1px solid #f1f5f9;">Account</td><td style="padding:8px 0;font-size:13px;font-weight:600;border-bottom:1px solid #f1f5f9;text-align:right;">' . htmlspecialchars($accountId) . '</td></tr>'
            . '<tr><td style="padding:8px 0;font-size:13px;color:#6b7280;border-bottom:1px solid #f1f5f9;">Plan</td><td style="padding:8px 0;font-size:13px;font-weight:600;border-bottom:1px solid #f1f5f9;text-align:right;">' . htmlspecialchars($planName) . '</td></tr>'
            . '<tr><td style="padding:8px 0;font-size:13px;color:#6b7280;border-bottom:1px solid #f1f5f9;">Amount Paid</td><td style="padding:8px 0;font-size:13px;font-weight:600;border-bottom:1px solid #f1f5f9;text-align:right;">PHP ' . number_format($amount, 2) . '</td></tr>'
            . '<tr><td style="padding:8px 0;font-size:13px;color:#6b7280;">Next Due Date</td><td style="padding:8px 0;font-size:13px;font-weight:600;text-align:right;">' . $expiry . '</td></tr>'
            . '</table>'
            . '<p style="font-size:14px;color:#1e293b;">Please find your Statement of Account attached to this email.</p>'
            . '<p style="font-size:14px;color:#1e293b;">Thank you for choosing ' . htmlspecialchars($company) . '!</p>'
            . '</div>'
            . '<div style="padding:12px 24px;background:#f8fafc;border-top:1px solid #e2e8f0;text-align:center;"><span style="font-size:11px;color:#9ca3af;">This is a computer-generated email.</span></div>'
            . '</div></body></html>';

        return ['subject' => $subject, 'body' => $body];
    }
}

if (!function_exists('soa_data')) {
    /**
     * Build the Statement of Account data for a subscriber. Returns the
     * subscriber info, plan details, current billing period, and payment
     * history (office + technician payments, newest first).
     *
     * When $paymentId and $paymentSource are provided, the SOA is scoped
     * to that single payment only (for per-payment email delivery).
     *
     * @return array{subscriber: array, plan: ?array, billing_period: array, payments: array}|null
     */
    function soa_data(int $subscriberId, ?int $paymentId = null, ?string $paymentSource = null): ?array
    {
        $subscriber = db_fetch_one(
            'SELECT s.*, p.name AS plan_name, p.speed AS plan_speed,
                    p.monthly_fee AS plan_fee, p.category AS plan_category,
                    p.duration_days AS plan_duration_days
             FROM subscribers s
             LEFT JOIN internet_plans p ON p.id = s.plan_id AND p.deleted_at IS NULL
             WHERE s.id = :id AND s.deleted_at IS NULL',
            ['id' => $subscriberId]
        );

        if ($subscriber === null) {
            return null;
        }

        $subscriber['account_id'] = subscriber_account_id($subscriberId);

        $expirationDate = (string) ($subscriber['expiration_date'] ?? '');
        $plan = $subscriber['plan_name'] !== null ? [
            'name' => (string) $subscriber['plan_name'],
            'speed' => (string) ($subscriber['plan_speed'] ?? ''),
            'monthly_fee' => round((float) ($subscriber['plan_fee'] ?? 0), 2),
            'category' => (string) ($subscriber['plan_category'] ?? ''),
            'duration_days' => (int) ($subscriber['plan_duration_days'] ?? 0),
        ] : null;

        $isSinglePayment = $paymentId !== null && $paymentSource !== null;

        if ($isSinglePayment) {
            // Single-payment SOA: scope to the specific payment only
            if ($paymentSource === 'office') {
                $singlePayment = db_fetch_one(
                    'SELECT o.id, o.amount, o.payment_date, o.payment_mode,
                            o.payment_reference, o.provider_name, o.notes, o.status,
                            "office" AS source
                     FROM office_payments o
                     WHERE o.id = :pid AND o.subscriber_id = :sid AND o.deleted_at IS NULL',
                    ['pid' => $paymentId, 'sid' => $subscriberId]
                );
            } else {
                $singlePayment = db_fetch_one(
                    'SELECT t.id, t.amount, t.payment_date, "cash" AS payment_mode,
                            t.remittance_ref AS payment_reference, "" AS provider_name,
                            t.notes, t.status,
                            "technician" AS source
                     FROM technician_payments t
                     WHERE t.id = :pid AND t.subscriber_id = :sid AND t.deleted_at IS NULL',
                    ['pid' => $paymentId, 'sid' => $subscriberId]
                );
            }

            if ($singlePayment === null) {
                return null;
            }

            $paymentDate = (string) $singlePayment['payment_date'];
            $payments = [[
                'id' => (int) $singlePayment['id'],
                'amount' => round((float) $singlePayment['amount'], 2),
                'payment_date' => $paymentDate,
                'payment_mode' => (string) ($singlePayment['payment_mode'] ?? 'cash'),
                'payment_reference' => (string) ($singlePayment['payment_reference'] ?? ''),
                'provider_name' => (string) ($singlePayment['provider_name'] ?? ''),
                'notes' => (string) ($singlePayment['notes'] ?? ''),
                'status' => (string) $singlePayment['status'],
                'source' => $paymentSource,
                'source_label' => $paymentSource === 'office' ? 'In Office' : 'By Technician',
            ]];

            $totalPaid = $payments[0]['amount'];
            $monthlyFee = $plan !== null ? $plan['monthly_fee'] : 0;

            return [
                'subscriber' => $subscriber,
                'plan' => $plan,
                'billing_period' => [
                    'start' => $paymentDate,
                    'end' => $paymentDate,
                    'due_date' => $expirationDate !== '' ? $expirationDate : $paymentDate,
                ],
                'payments' => $payments,
                'summary' => [
                    'monthly_fee' => $monthlyFee,
                    'total_paid' => $totalPaid,
                    'balance' => round($monthlyFee - $totalPaid, 2),
                ],
            ];
        }

        // Full billing-period SOA (original logic)
        $lastPayment = db_fetch_one(
            'SELECT MIN(payment_date) AS period_start
             FROM (
                 SELECT payment_date FROM office_payments
                 WHERE subscriber_id = :id AND deleted_at IS NULL
                 UNION ALL
                 SELECT payment_date FROM technician_payments
                 WHERE subscriber_id = :id AND deleted_at IS NULL
             ) combined
             WHERE DATE(payment_date) >= DATE_SUB(:exp, INTERVAL 1 MONTH)',
            ['id' => $subscriberId, 'exp' => $expirationDate !== '' ? $expirationDate : date('Y-m-d H:i:s')]
        );

        $periodStart = $lastPayment !== null && $lastPayment['period_start'] !== null
            ? (string) $lastPayment['period_start']
            : ($expirationDate !== '' ? date('Y-m-d H:i:s', strtotime($expirationDate . ' -1 month')) : date('Y-m-d H:i:s'));
        $periodEnd = $expirationDate !== '' ? $expirationDate : date('Y-m-d H:i:s');

        $billingPeriod = [
            'start' => $periodStart,
            'end' => $periodEnd,
            'due_date' => $periodEnd,
        ];

        $officePayments = db_fetch_all(
            'SELECT o.id, o.amount, o.payment_date, o.payment_mode,
                    o.payment_reference, o.provider_name, o.notes, o.status,
                    "office" AS source
             FROM office_payments o
             WHERE o.subscriber_id = :id AND o.deleted_at IS NULL
               AND o.payment_date >= :period_start
             ORDER BY o.payment_date DESC',
            ['id' => $subscriberId, 'period_start' => $periodStart]
        );

        $techPayments = db_fetch_all(
            'SELECT t.id, t.amount, t.payment_date, t.status,
                    t.notes, t.remittance_ref,
                    "technician" AS source
             FROM technician_payments t
             WHERE t.subscriber_id = :id AND t.deleted_at IS NULL
               AND t.payment_date >= :period_start
             ORDER BY t.payment_date DESC',
            ['id' => $subscriberId, 'period_start' => $periodStart]
        );

        $payments = [];
        foreach ($officePayments as $p) {
            $payments[] = [
                'id' => (int) $p['id'],
                'amount' => round((float) $p['amount'], 2),
                'payment_date' => (string) $p['payment_date'],
                'payment_mode' => (string) ($p['payment_mode'] ?? 'cash'),
                'payment_reference' => (string) ($p['payment_reference'] ?? ''),
                'provider_name' => (string) ($p['provider_name'] ?? ''),
                'notes' => (string) ($p['notes'] ?? ''),
                'status' => (string) $p['status'],
                'source' => 'office',
                'source_label' => 'In Office',
            ];
        }
        foreach ($techPayments as $p) {
            $payments[] = [
                'id' => (int) $p['id'],
                'amount' => round((float) $p['amount'], 2),
                'payment_date' => (string) $p['payment_date'],
                'payment_mode' => 'cash',
                'payment_reference' => (string) ($p['remittance_ref'] ?? ''),
                'provider_name' => '',
                'notes' => (string) ($p['notes'] ?? ''),
                'status' => (string) $p['status'],
                'source' => 'technician',
                'source_label' => 'By Technician',
            ];
        }

        usort($payments, static fn (array $a, array $b): int => strtotime($b['payment_date']) <=> strtotime($a['payment_date']));

        $totalPaid = round((float) array_sum(array_column($payments, 'amount')), 2);
        $monthlyFee = $plan !== null ? $plan['monthly_fee'] : 0;

        return [
            'subscriber' => $subscriber,
            'plan' => $plan,
            'billing_period' => $billingPeriod,
            'payments' => $payments,
            'summary' => [
                'monthly_fee' => $monthlyFee,
                'total_paid' => $totalPaid,
                'balance' => round($monthlyFee - $totalPaid, 2),
            ],
        ];
    }
}
