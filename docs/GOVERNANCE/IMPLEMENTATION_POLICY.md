# Implementation Policy

**Purpose:** Define safe rules for introducing code changes, modules, and integrations.  
**Status:** Governance draft for owner review.  
**Scope:** BiKuBe / Bikubi OS.  


**Related:** DEVELOPMENT_WORKFLOW.md, QUALITY_GATES.md, CHANGE_MANAGEMENT.md

---


## Implementation Rules
- No production code change without owner approval.
- No migrations, package installs, infrastructure edits, or `.env` changes without explicit approval.
- Preserve dirty working tree state before editing.
- Prefer additive, reversible changes.
- Use feature flags or disabled states for unfinished real-money, identity, legal, or operational features.

## New Modules
A new module requires: business problem, target users, data ownership, state lifecycle, permissions, audit needs, integration needs, risks, validation plan, and ADR if architectural.

## New Integrations
A new integration requires: provider comparison, data exchanged, credentials handling, webhook/security model, failure modes, sandbox plan, privacy review, and rollback plan.
