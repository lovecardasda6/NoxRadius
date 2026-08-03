-- 20260803140915_add_expiration_date_to_subscribers.sql
-- Add expiration_date to subscribers for header "Change Expiration Date" quick action.

ALTER TABLE subscribers
    ADD COLUMN expiration_date DATE NULL DEFAULT NULL AFTER plan_id;
