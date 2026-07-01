# Change Management

**Purpose:** Define how changes are proposed, approved, tracked, and reviewed.  
**Status:** Governance draft for owner review.  
**Scope:** BiKuBe / Bikubi OS.  


**Related:** DEVELOPMENT_WORKFLOW.md, RELEASE_POLICY.md, ../ADR/INDEX.md

---


## Change Classes
- Documentation-only: may proceed when requested; no production behavior change.
- Low-risk code: owner approval required.
- Database/migration: explicit owner approval and backup plan required.
- Package/integration: ADR and approval required.
- Infrastructure/secrets: explicit approval and rollback plan required.
- Legal/accounting/payment/identity: professional review gate required.

## Change Record
Every material change must record: problem, files, commands, validation, risks, rollback, docs updated, and unresolved questions.
