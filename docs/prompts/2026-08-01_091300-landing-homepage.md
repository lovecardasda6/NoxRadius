# Prompt: Landing/Showcase Homepage

**Timestamp:** 2026-08-01 09:13:00 UTC
**Module:** Homepage / Showcase

## Conversation Summary

User requested a homepage showcasing the project (FreeRadius + Mikrotik + OLT Centralized Management). Initial build was a dashboard; user clarified:

> no, the index.php will be show casing my project. information about my project like this one, i want a home page, not a dashboard

User confirmed proceeding with the showcase/landing structure: hero, overview, features, architecture, tech stack, contact/footer.

## Deliverables

1. `index.php` — public showcase landing page
2. `assets/css/style.css` — tile-UI landing theme stylesheet
3. `assets/js/main.js` — theme toggle + scroll-spy behavior
4. Test script + timestamped documentation

## Constraints Applied

- Tile UI with zero border radius (user requirement)
- Dark/light theme toggle retained
- `htmlspecialchars()` on all dynamic output
- No dashboard widgets (charts/DataTable) on landing page
