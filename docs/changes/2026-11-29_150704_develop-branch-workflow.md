# Condensed change record — 2026-11-29_150704 — Develop branch workflow

**Change:** Created and pushed a shared `develop` branch so future work can be
reviewed before being merged into `main`.

**Branch state:** `develop` points to commit `7d64a5e` and contains the
public-release sanitation and demo-data work. `main` remains at `64bb061`.

**Workflow:** Contributors branch from `develop`, push their branch, and open a
Pull Request into `develop`. After review, changes are merged into `develop`.
When ready, open a Pull Request from `develop` into `main`.

**Push:** The initial GitHub authentication dialog was cancelled; a retry
completed after the user signed in. `origin/develop` now exists and tracks the
local branch.

**Docs:** New append-only prompt, walkthrough, change record, and history;
guidelines Section 37 appended.
