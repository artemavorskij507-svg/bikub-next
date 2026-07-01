# Release Policy

**Purpose:** Define safe release and validation expectations.  
**Status:** Governance draft for owner review.  
**Scope:** BiKuBe / Bikubi OS.  


**Related:** CHANGE_MANAGEMENT.md, QUALITY_GATES.md

---


## Release Rules
- Release only from a known git state.
- Document pre-release risk and rollback plan.
- Back up before migrations or irreversible changes.
- Run validation before and after deploy.
- Confirm no new 500s on critical routes.
- Restart queues/workers only when planned.

## Minimum Post-Release Checks
`php artisan about`, route smoke checks, relevant feature tests, logs, queue status, browser checks for changed flows, and owner-facing summary.
