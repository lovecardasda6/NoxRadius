-- Migration: 20260823230400_extend_audit_actions_enum_run_close_online_offline
-- Purpose: Extend the audit_logs.action enum with the action values the
--          application logs but the column did not accept yet. Writing an
--          unknown value failed with "Data truncated for column 'action'"
--          (MySQL strict mode, error 1265) — e.g. the System -> CRON Job
--          "Run" button fataled AFTER the job had already executed.
--          Existing values are preserved; only new members are appended
--          (additive, non-destructive).
--          - close          : ticket closing (ajax/tickets/close.php)
--          - tag_subscriber : ONU/subscriber tagging
--                             (ajax/technician/ticket_tag_subscriber.php,
--                              ajax/networks/unauthorized_onu_tag.php)
--          - run            : manual cron job run (ajax/cron-jobs/run.php)
--          - run_failed     : manual cron job run failure (same endpoint)
--          - online         : ping monitor result (ajax/cron-jobs/ping_check.php)
--          - offline        : ping monitor result (same endpoint)
-- Safe: YES
-- Destructive: NO

ALTER TABLE audit_logs
    MODIFY action ENUM('add', 'update', 'delete', 'approve', 'process', 'remit', 'close', 'tag_subscriber', 'run', 'run_failed', 'online', 'offline') NOT NULL;
