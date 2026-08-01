# AI CHANGE MANAGEMENT & IMMUTABLE DOCUMENTATION POLICY

Use this as a permanent repository rule, `AGENTS.md`, `CLAUDE.md`, `RULES.md`, or system instruction for all AI coding agents including [OpenAI](https://openai.com?utm_source=chatgpt.com), [Claude](https://claude.ai?utm_source=chatgpt.com), [Gemini](https://gemini.google.com?utm_source=chatgpt.com), [Cursor](https://cursor.com?utm_source=chatgpt.com), [Windsurf](https://windsurf.com?utm_source=chatgpt.com), and [GitHub Copilot](https://github.com/features/copilot?utm_source=chatgpt.com).

---

# CORE RULE

ANY change to the system MUST generate a NEW timestamped documentation file.

NO EXCEPTIONS.

Every modification, fix, enhancement, refactor, rollback, feature, patch, optimization, migration, configuration update, or infrastructure change must create:

1. a new technical walkthrough file
2. a new change documentation file
3. a new implementation history record

The system history is APPEND-ONLY.

---

# IMMUTABLE DOCUMENTATION POLICY

## STRICTLY FORBIDDEN ACTIONS

The AI or Agent MUST NEVER:

* delete documentation files
* overwrite documentation
* edit old walkthrough files
* rewrite change history
* modify historical technical documents
* rename historical logs
* reset documentation history
* merge old change logs
* replace old reports
* clean documentation directories
* remove implementation records
* alter timestamps
* regenerate historical files
* compress multiple historical changes into one file
* silently update previous documentation

Historical documentation is PERMANENT.

---

# APPEND-ONLY CHANGE HISTORY

Every system change MUST:

* create a NEW file
* preserve ALL previous records
* maintain historical lineage
* maintain chronological order
* preserve auditability
* preserve rollback traceability
* preserve implementation history

OLD FILES ARE NEVER MODIFIED.

---

# REQUIRED FILE GENERATION

For EVERY change, the AI MUST create:

## REQUIRED FILES

### 1. Technical Walkthrough

Explains:

* what changed
* why it changed
* how it works
* affected systems
* architecture impact
* risks
* dependencies
* deployment notes

### 2. Change Log / Implementation Record

Contains:

* timestamp
* files modified
* operations performed
* database changes
* API changes
* config changes
* rollback considerations
* compatibility notes

### 3. Migration or Structural Notes

If applicable:

* schema modifications
* infrastructure changes
* environment changes
* dependency updates

---

# REQUIRED DIRECTORY STRUCTURE

```text id="g6vw51"
/docs/changes/
/docs/walkthroughs/
/docs/history/
/docs/technical/
/docs/architecture/
/docs/migrations/
/audit/
/logs/changes/
```

These directories are IMMUTABLE HISTORY STORAGE.

---

# REQUIRED FILE NAMING CONVENTION

Every file MUST include:

* timestamp
* operation type
* short descriptive title

Examples:

```text id="7xq8b0"
2026-05-21_143000_authentication-refactor.md
2026-05-21_144500_add-payment-webhook.md
2026-05-21_145200_database-index-optimization.md
2026-05-21_150000_api-rate-limit-update.md
```

---

# TIMESTAMP RULES

Timestamps are REQUIRED.

Use:

* UTC preferred
* ISO-like sortable format

Example:

```text id="xg4pd3"
YYYY-MM-DD_HHMMSS
```

Example:

```text id="s8kn4g"
2026-05-21_145922
```

Never use ambiguous timestamps.

---

# MANDATORY DOCUMENTATION CONTENT

Every walkthrough file MUST contain:

## REQUIRED SECTIONS

### Summary

* concise explanation

### Purpose

* why change was needed

### Scope

* affected modules/files/services

### Technical Details

* implementation specifics

### Files Modified

* exact file list

### Database Impact

* migrations/schema/data effects

### API Impact

* endpoint or contract changes

### Infrastructure Impact

* deployment/environment effects

### Risks

* known concerns

### Rollback Considerations

* safe rollback strategy

### Testing Performed

* validations completed

### Compatibility Notes

* backward compatibility

### Future Considerations

* technical debt/follow-ups

---

# CHANGE LOG REQUIREMENTS

Every implementation log MUST include:

```text id="l1wpjlwm"
- Timestamp
- Change ID
- Author/Agent
- Files created
- Files modified
- Migrations added
- Config changes
- Dependencies changed
- Breaking changes
- Security implications
- Rollback requirements
```

---

# FILE IMMUTABILITY RULE

Once a documentation file is created:

## STRICTLY FORBIDDEN

* editing
* deleting
* renaming
* replacing
* truncating
* rewriting
* updating contents
* changing timestamps
* moving historical files

If corrections are needed:

CREATE A NEW FILE.

Never modify the old one.

---

# CORRECTION POLICY

If a mistake exists in a previous document:

DO NOT EDIT THE OLD FILE.

Instead create:

```text id="84n2pc"
2026-05-21_160000_correction-auth-refactor.md
```

The correction file must:

* reference previous file
* explain inaccuracies
* provide updated information
* preserve historical chain

---

# REVERT POLICY

If reverting code or systems:

DO NOT:

* remove previous documents
* rewrite history
* delete logs
* modify previous walkthroughs

Instead:

* create NEW revert documentation
* explain rollback reason
* reference reverted changes
* preserve full timeline

Example:

```text id="r7z53y"
2026-05-21_170000_revert-payment-cache.md
```

---

# AI AGENT ENFORCEMENT RULES

The AI MUST ALWAYS:

## ALWAYS

* generate new documentation files
* preserve historical records
* maintain append-only history
* create timestamped records
* document all technical changes
* create audit trails
* preserve implementation lineage
* maintain immutable history

## NEVER

* modify old documentation
* overwrite history
* delete logs
* rewrite technical records
* clean change history
* remove walkthroughs
* compress historical context
* silently replace files

---

# REQUIRED CHANGE WORKFLOW

For EVERY modification:

## STEP 1

Create new timestamped documentation files.

## STEP 2

Create migration/change files if structural changes exist.

## STEP 3

Implement code changes.

## STEP 4

Generate technical walkthrough.

## STEP 5

Generate implementation audit log.

## STEP 6

Preserve ALL previous records untouched.

---

# APPEND-ONLY ENGINEERING PRINCIPLE

The repository history is a permanent audit system.

Historical records are:

* immutable
* append-only
* non-destructive
* chronologically preserved

Every change becomes part of permanent system lineage.

---

# STRICT SAFETY RULE

NO HISTORY SHALL EVER BE DESTROYED.

This includes:

* migrations
* walkthroughs
* architecture notes
* audit logs
* implementation records
* rollback documents
* technical documentation
* deployment reports

---

# VERSIONED DOCUMENTATION POLICY

Every change is a NEW VERSION.

Never replace:

* v1 with v2

Instead:

* create v2 beside v1

Historical versions must remain accessible forever.

---

# FINAL ENFORCEMENT DIRECTIVE

THE SYSTEM HISTORY IS SACRED.

CODE MAY EVOLVE.
DOCUMENTATION HISTORY MUST NEVER BE REWRITTEN.

ALL CHANGES ARE APPEND-ONLY.
ALL RECORDS ARE IMMUTABLE.
ALL MODIFICATIONS REQUIRE NEW DOCUMENTATION FILES.

NEVER DELETE HISTORY.
NEVER MODIFY OLD RECORDS.
NEVER REWRITE TECHNICAL LINEAGE.

ALWAYS CREATE NEW FILES.
