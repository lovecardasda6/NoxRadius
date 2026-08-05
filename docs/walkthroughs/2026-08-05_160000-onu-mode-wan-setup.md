# Walkthrough — ONU Mode selector & WAN setup

- **Timestamp:** 2026-08-05 16:00:00 UTC
- **Change ID:** NXR-20260805-160000
- **Author/Agent:** AI assistant (opencode)
- **References:** NXR-20260805-150000

## Summary

Added a Router/Bridge ONU-mode selector plus a full WAN setup block (WAN mode, VLAN, PPPoE credentials) to the ONU Information page, so an operator can configure and push the ONU operating mode together with the rest of the configuration.

## What was done

1. **Migration `20260805160000_add_wan_setup_to_onu_config.sql`** — added `wan_mode VARCHAR(20)`, `wan_vlan INT UNSIGNED`, `wan_username VARCHAR(64)`, `wan_password VARCHAR(128)` to `onu_config`.
2. **`helpers/onu_config.php`**:
   - Added the four new columns to the `onu_get_config()` default-keys array (fixes the `Undefined array key "rx_signal"` / `"olt_rx_signal"` / `"onu_type"` warnings when no config row exists, since the page accesses these keys directly).
   - Extended `onu_config_save()` to persist `wan_mode`, `wan_vlan`, `wan_username`, `wan_password` (empty strings stored as NULL, `wan_vlan` only when > 0).
   - Fixed a pre-existing binding bug: the `SELECT id FROM onu_config ...` in `onu_config_save()` and `onu_config_mark_pushed()` used `:olt/:pon/:onu` placeholders but passed a `$key` array keyed `olt_id/pon_port/onu_index` (HY093 at runtime).
3. **`pages/networks/onu-info.php`**:
   - Replaced the free-text `cfgOnuMode` input with a `Router`/`Bridge` select.
   - Replaced the static "WAN setup mode" row with editable WAN setup controls (WAN mode select PPPoE/DHCP/Static, WAN VLAN number, PPPoE username, PPPoE password). Non-managers see a read-only summary.
   - `collectPayload()` now sends `onu_mode`, `wan_mode`, `wan_vlan`, `wan_username`, `wan_password`.
4. Applied migration via `php migration.php` (1 new migration).

## Verification

- `php -l` clean on `onu_config.php` and `onu-info.php`.
- Round-trip check: saved `onu_mode=Router`, `wan_mode=PPPoE`, `wan_vlan=500`, `wan_username`, `wan_password`; retrieved identical values; clearing them stores NULL; switching mode to `Bridge` persisted.
- Test rows cleaned up afterwards.

## Notes

- PPPoE credentials are stored in the database as given (consistent with `olt_devices.ssh_password`); the push endpoint records the last push time — actual device provisioning still requires the future Telnet/SSH driver.
