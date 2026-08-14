-- Migration: 20260814170000_extend_audit_actions_enum
-- Purpose: Extend the audit_logs.action enum with the additional action
--          values the application actually logs, including the Finance
--          billing hand-over ("remit"). Existing values are preserved;
--          only new enum members are appended (additive, non-destructive).
--          - approve : nodes approval (ajax/networks/node_approve.php)
--          - process : ticket processing (ajax/tickets/process.php)
--          - remit   : technician cash hand-over acknowledgement
--                      (ajax/finance/payment_remit.php)
-- Safe: YES
-- Destructive: NO

ALTER TABLE audit_logs
    MODIFY action ENUM('add', 'update', 'delete', 'approve', 'process', 'remit') NOT NULL;
