# Prompt record — 2026-11-29_150704 — Develop branch workflow

## User request

> please create a branch, i want where users can push new changes and i can select which one will be push to the main repo. i do not know how it works.

## Confirmed setup

- Create a shared `develop` branch from the current `main`.
- Commit the pending public-release sanitation work on `develop`.
- Push `develop` to GitHub.
- Keep `main` unchanged as the final/public branch.
- Use Pull Requests so the repository owner reviews changes before they reach
  `main`.

## Notes

The user explicitly stated they are new to branching, so the documentation
includes a plain-language explanation of the workflow and copyable commands for
contributors and the repository owner.
