-- Migration: 20260814170000_add_team_composition_to_technician_payments
-- Purpose: Tag each collected payment with the on-duty team composition
--          recorded by the collecting field leader for that day. The team
--          leader's employee id is stored directly; the member employee ids
--          are stored as a JSON array. This keeps a snapshot of WHO collected
--          the payment together, independent of later composition changes.
-- Safe: YES
-- Destructive: NO

ALTER TABLE technician_payments
    ADD COLUMN team_leader_id INT UNSIGNED NULL AFTER signature_data,
    ADD COLUMN team_member_ids TEXT NULL AFTER team_leader_id;
