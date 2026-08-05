# Change — ONU Mode selector & WAN setup

- **Date:** 2026-08-05
- **Change ID:** NXR-20260805-160000
- **Type:** Feature (Networks)
- **References:** NXR-20260805-150000

## Summary

Added a Router/Bridge ONU-mode selector and a full WAN setup block (WAN mode, VLAN, PPPoE username/password) to the ONU Information page. Also fixed the `Undefined array key` warnings on that page and a pre-existing SQL binding bug in `onu_config_save()` / `onu_config_mark_pushed()`.

## Files

- **Created:** `database/migrations/20260805160000_add_wan_setup_to_onu_config.sql`
- **Modified:** `helpers/onu_config.php`, `pages/networks/onu-info.php`

## Details

- New migration adds `wan_mode`, `wan_vlan`, `wan_username`, `wan_password` to `onu_config` (applied).
- `onu_get_config()` now merges defaults for all display keys so the page no longer triggers `Undefined array key` warnings when no config row exists.
- Page: ONU mode is now a Router/Bridge select; the WAN setup row is editable for managers; `collectPayload()` includes the new fields.
- Fixed `:olt/:pon/:onu` vs `olt_id/pon_port/onu_index` placeholder mismatch in the existing-row lookups.

## Verification

- `php -l` clean on changed PHP files.
- Round-trip save/retrieve of Router mode + PPPoE WAN setup returned identical values; clearing stored NULL.
- Test rows cleaned up.

## Docs

- `docs/walkthroughs/2026-08-05_160000-onu-mode-wan-setup.md`
- `docs/feature/changelog/networks/change_log_2026-08-05_160000.md`