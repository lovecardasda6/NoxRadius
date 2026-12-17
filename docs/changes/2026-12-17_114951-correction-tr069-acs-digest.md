# Correction / Addendum - TR-069 ACS Digest Fix

- Timestamp: 2026-12-17_114951
- Change ID: tr069-acs
- Corrects: `docs/walkthroughs/2026-12-17_114306-tr069-acs.md` and
  `docs/feature/changelog/networks/change_log_2026-12-17_114306.md`
  (the originals remain untouched per the append-only documentation policy).

## What was inaccurate

The original walkthrough reported 68 passing checks and did not cover the
Apache-specific form of the digest header.

## What was found

During a live check through Apache (mod_php), HTTP Digest authentication
failed even though the same flow passed on PHP's built-in server. Apache
exposes the digest parameters through `PHP_AUTH_DIGEST` **without** the
`Digest ` prefix:

```
username="acs",realm="NoxRadius ACS",nonce="...",uri="/cwmp.php",...
```

`acs_parse_digest_header()` required the `Digest ` prefix and returned an
empty array, so every CPE request was challenged again.

## Fix

`helpers/tr069.php` - `acs_parse_digest_header()` now strips an optional
`Digest` prefix and still rejects `Basic` headers. Both forms are accepted:

- `Authorization: Digest key=value,...` (full header)
- `key=value,...` (Apache `PHP_AUTH_DIGEST`)

## Verification

- Regression test `tests/test_tr069_acs_20261217_113254.php` now includes an
  unprefixed `PHP_AUTH_DIGEST` case: **69 passed, 0 failed**.
- Through Apache `http://noxradius.test/cwmp.php`:
  - valid credentials: `401` challenge -> `204 No Content`
  - wrong password: `401 Unauthorized`
- Temporary diagnostic endpoint used during debugging was removed.
