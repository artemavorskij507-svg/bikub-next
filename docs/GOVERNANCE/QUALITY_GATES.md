# Quality Gates

**Purpose:** Define required questions and validation before and after implementation.  
**Status:** Governance draft for owner review.  
**Scope:** BiKuBe / Bikubi OS.  


**Related:** BEOS.md, DEVELOPMENT_WORKFLOW.md

---


## Pre-Implementation Gate
Answer before code: What problem is solved? Which docs were read? Which products/sources were studied? Which alternatives were considered? Why this solution? Risks? Maintainability? Scalability? Security? Compliance? User impact? Operational impact? Validation plan? Approval needed?

## Post-Implementation Gate
Provide: files changed, commands run, test outputs, route/log/browser evidence, screenshots when UI changed, DB/migration/package/infrastructure confirmation, docs updated, known residual risks.

## Failure Rule
If validation fails, stop, report honestly, and propose rollback or next diagnostic step. Never fabricate success.
