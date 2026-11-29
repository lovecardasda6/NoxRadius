# Technical walkthrough — 2026-11-29_150704 — Develop branch workflow

## Summary

Created a shared `develop` branch and pushed it to GitHub. `main` remains the
final/public branch and is unchanged. Future work is routed through Pull
Requests so the owner decides what is merged.

## Branch state

| Branch | Commit | Purpose |
|---|---|---|
| `main` | `64bb061` | Final/public branch; do not push directly |
| `develop` / `origin/develop` | `7d64a5e` | Shared integration branch for new work |

The `develop` branch contains the sanitation and demo-data commit created
earlier in the day.

## Plain-language explanation

Think of the repository as two lanes:

- `main` is the finished lane. Whatever is on `main` is what the public sees.
- `develop` is the review lane. Contributors send changes here first.

Contributors do not push directly to `main`. Each contributor makes their own
small branch from `develop`, pushes it to GitHub, and opens a **Pull Request**
(PR) targeting `develop`. You review the PR, then either merge it or reject it.
When `develop` contains changes you are happy with, you open a PR from
`develop` into `main`. That second PR is the moment you select what becomes
public.

## Recommended contributor flow

```powershell
git fetch origin
git checkout -b feature/my-change origin/develop

# edit files

git add -A
git commit -m "Describe the change"
git push -u origin feature/my-change
```

Then on GitHub:

1. Open the repository.
2. Click **Pull requests** → **New pull request**.
3. Set `base` to `develop`.
4. Set `compare` to `feature/my-change`.
5. Describe the change and submit the PR.

## Owner flow

1. Review the PR diff and comments.
2. Request changes or approve.
3. Merge approved PRs into `develop`.
4. When ready for a public release, open a PR with `base: main` and
   `compare: develop`.
5. Merge that PR to publish the selected changes to `main`.

## Recommended GitHub branch protection

In GitHub, go to **Settings → Branches → Add branch ruleset** and protect both
`main` and `develop`:

- Require a Pull Request before merging.
- Require at least one approval.
- Dismiss stale approvals when new commits are pushed.
- Block force pushes and branch deletion.
- Optionally require status checks to pass.

Protecting `main` is the most important step. Protecting `develop` prevents
accidental direct pushes and keeps the review trail complete.

## Local Git note

Git is installed under Laragon but not on the shell PATH:

```text
C:\laragon\bin\git\cmd\git.exe
```

Commands in this session used that full path. Adding that folder to PATH is
optional but makes plain `git` commands work in PowerShell.

## Verification performed

```powershell
git status --short --branch
git log -2 --oneline --decorate
git ls-remote --heads origin develop main
```

Results:

- Local branch: `develop`, tracking `origin/develop`.
- At verification time the only pending changes were the four workflow
  documentation files and the guidelines section; those were committed in the
  following commit.
- `origin/develop` resolved to `7d64a5e`.
- `origin/main` remains at `64bb061`.

## Files created

- This prompt, walkthrough, change record, and history document.

## Database impact

None. This is a repository workflow change only.
