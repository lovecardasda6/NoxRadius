-- Migration: 20260813130000_add_pin_hash_to_users
-- Purpose: Add a PIN hash column to users so field leaders can sign in to the
--          dedicated technician portal (pages/technician/login.php) with a
--          short PIN/passcode instead of their full password.
-- Safe: YES
-- Destructive: NO

ALTER TABLE users ADD COLUMN pin_hash VARCHAR(255) NULL DEFAULT NULL AFTER password_hash;
