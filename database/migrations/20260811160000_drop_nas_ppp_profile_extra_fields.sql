-- Migration: 20260811160000_drop_nas_ppp_profile_extra_fields
-- Purpose: Remove the extra MikroTik profile fields from nas_ppp_profiles; a
--          PPP profile on a NAS is now stored by name only.
-- Safe: NO (destructive)
-- Destructive: YES (drops columns) — user approved

ALTER TABLE nas_ppp_profiles
    DROP COLUMN local_address,
    DROP COLUMN remote_address,
    DROP COLUMN dns_server,
    DROP COLUMN only_one,
    DROP COLUMN rate_limit,
    DROP COLUMN protocol,
    DROP COLUMN use_compression,
    DROP COLUMN use_encryption,
    DROP COLUMN use_mpls,
    DROP COLUMN use_vjcomp,
    DROP COLUMN use_upnp,
    DROP COLUMN bridge,
    DROP COLUMN session_timeout,
    DROP COLUMN idle_timeout,
    DROP COLUMN queue_type,
    DROP COLUMN insert_queue_before,
    DROP COLUMN on_up,
    DROP COLUMN on_down;
