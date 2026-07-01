# BiKuBe Security And Compliance Baseline

Status: planning revision  
Date: 2026-06-19

## Principles

- Human-in-command for legal, finance, provider and production decisions.
- Fail closed for payment and payout.
- Private evidence stays private.
- No fake production readiness.
- Every sensitive action must be auditable.

## Current Foundations

Evidence in models/docs includes:

- worker documents and payout review evidence;
- order completion proof and events;
- security incidents, corrective actions, playbooks and postmortems;
- security audit exports and retention jobs;
- evidence retention policy docs;
- audit/activity tooling;
- role/permission package foundations.

## GDPR And Privacy Baseline

Before pilot:

- define data controller/processor roles for customers, workers and partners;
- approve privacy notice;
- approve retention periods for order, support, payment, payout, worker and evidence data;
- document access controls for private evidence downloads;
- avoid public exposure of personal data, addresses, documents and payment details.

## Security Launch Gates

| Gate | Required evidence |
| --- | --- |
| Auth/RBAC | Normal users cannot access admin/debug/security tools. |
| Sensitive files | Worker/evidence files use private storage and authorized downloads. |
| Payment webhooks | Signature verification and replay handling tested before mutation. |
| Production debug | Debug/dev tools not publicly exposed. |
| Backups | Restore test completed. |
| Logs | Retention and sensitive-data handling approved. |
| Incident response | Owner and escalation roles assigned. |

## Forbidden

No secrets in docs, no `.env` edits in launch pack work, no fake customer/worker/payment evidence, no external contact and no production launch claim without proof.

## Compliance Domains

| Domain | Current posture | Professional review |
| --- | --- | --- |
| GDPR/privacy | Models and retention concepts exist | Norwegian/EU privacy review required. |
| Worker documents | Private evidence foundation exists | Legal basis and minimum data set required. |
| Payment data | Provider disabled; no card data claim | Provider/security review before setup. |
| Payout/bank data | Review workflow exists; provider disabled | Accountant/legal review before collection/transfer. |
| Audit exports | Security export models exist | Retention/access policy review required. |
| Incident response | Incident models exist | Owner assigns escalation and production runbook. |

## Security Controls Required Before Real Pilot

| Control | Evidence |
| --- | --- |
| Admin role review | Filament Shield roles verified and documented. |
| Private storage review | Worker/evidence downloads guarded and logged. |
| Production debug review | Debug tools hidden from public/normal users. |
| Backup restore test | Restore result and owner sign-off. |
| Log retention | Sensitive-data policy and retention duration. |
| Incident owner | Named owner and escalation path. |

## Owner Decisions

1. Approve privacy/legal review owner.
2. Approve worker evidence categories before collection expansion.
3. Approve incident response owner.
4. Approve whether security export/download evidence can be used in UAT.

## Risks

- Collecting more worker identity/bank data than necessary.
- Treating audit export existence as GDPR compliance.
- Publishing screenshots that expose private data.
- Allowing admin convenience to bypass evidence retention.
