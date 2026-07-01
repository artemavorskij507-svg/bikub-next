# BiKuBe Project Constitution

**Purpose:** Define the permanent governance framework for every human and AI contributor.  
**Status:** Governance draft for owner review.  
**Scope:** BiKuBe / Bikubi OS.  


**Related:** BEOS.md, DEVELOPMENT_WORKFLOW.md, QUALITY_GATES.md, ../ADR/ADR-0001-Adopt-BEOS.md

---


## Vision
BiKuBe is a Local Services Operating System for Narvik/Ballangen, Norway: a trusted, auditable platform for service discovery, order intake, dispatch, worker/partner execution, completion proof, payment, payout, accounting, support, analytics, and compliance.

## Operating Mandate
Every decision must make BiKuBe safer, more useful, more maintainable, and more locally appropriate for Norway.

## Non-Negotiable Safety Rules
- Read existing documentation before changing anything.
- Production code, database, packages, infrastructure, `.env`, migrations, nginx, and systemd require explicit owner approval.
- Never create fake production orders, users, payments, payouts, identities, or evidence.
- Never expose secrets, private evidence, identity data, or payment credentials.
- Legal/accounting/privacy conclusions are planning inputs until qualified professionals approve them.

## Governance Hierarchy
1. Owner decisions.
2. This constitution.
3. BEOS and governance policies.
4. ADRs.
5. Module documentation and implementation plans.
6. Code.

## Contributor Duties
Contributors must preserve evidence, explain tradeoffs, keep changes small, validate results, and update documentation only when knowledge changes.
