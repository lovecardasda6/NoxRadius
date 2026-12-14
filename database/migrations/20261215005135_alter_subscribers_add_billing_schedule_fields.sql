-- Migration: 20261215005135_alter_subscribers_add_billing_schedule_fields
-- Purpose: Subscriber billing schedule shown/set in the Billing tab:
--          billing_start_date = first/start billing date;
--          billing_day_of_month = recurring billing day (1-31, every nth
--          day of the month the bill is due). Both optional/nullable.
-- Safe: YES
-- Destructive: NO

ALTER TABLE subscribers
    ADD COLUMN billing_start_date DATE NULL AFTER expiration_date,
    ADD COLUMN billing_day_of_month TINYINT UNSIGNED NULL AFTER billing_start_date;
