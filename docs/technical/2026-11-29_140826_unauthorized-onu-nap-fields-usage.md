# Usage guide — 2026-11-29_140826 — Unauthorized ONU NAP box and port

## Open the page

```text
Networks → Unauthorized ONU → View action
```

Direct example:

```text
/pages/networks/unauthorized-onu-view.php?olt_id=1&pon_port=1&onu_index=1&ont_serial=FHTT99D176D0
```

## Before tagging

The **ONU Details** card shows `NAP Box: Not set` and `NAP Port: Not set` until
the ONU is tagged with those values.

## Tag with NAP information

In **Tag to Subscriber**:

1. Select the subscriber.
2. Select the **NAP Box** (required), e.g. `DAL001 (NAP — 8 ports)`.
3. Enter the **NAP Port** (required), e.g. `1` or `2A`.
4. Click **Tag to Subscriber**.

The NAP box and port are stored on the subscriber and appear immediately in
**ONU Details** and **Quick Info** after the page reloads.

## Permissions

| Capability | Permission |
|---|---|
| View the detail page | `networks.view` |
| Tag the ONU to a subscriber | `subscribers.manage` |

The tag request is CSRF-protected.

## Validation

- NAP box must be a node of type `NAP` or `Access Point`, not deleted.
- NAP port must be non-empty and at most 50 characters.
- Port values are text, so values like `2A` are accepted.
- Port is not range-checked against the NAP's configured port count.

## Notes

- The NAP/port belong to the subscriber, not the ONU. One subscriber has one
  NAP/port.
- An already-tagged ONU displays its NAP/port but cannot edit them here; edit
  them in the subscriber profile.
- Values are not range-checked against `nodes.ports`.

## Verification

```powershell
& 'C:\laragon\bin\php\php-8.1.10-Win32-vs16-x64\php-back.exe' tests\test_unauthorized_onu_nap_fields_20261129_140826.php
```

Expected: 48 checks passed, 0 failed.
