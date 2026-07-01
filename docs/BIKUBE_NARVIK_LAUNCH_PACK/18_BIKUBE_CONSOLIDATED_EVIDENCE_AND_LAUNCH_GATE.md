# BiKuBe Consolidated Evidence And Launch Gate

Status: consolidated child evidence  
Date: 2026-06-19  
Scope: CMPAAA-151 parent consolidation after CMPAAA-152 and CMPAAA-153 evidence

## Sources Consolidated

| Source | Contributor | Finding |
| --- | --- | --- |
| `15_BIKUBE_CORRIDOR_AUDIT.md` | Валера | Public -> order -> customer/worker/admin/finance corridor exists; payment/payout fail closed; P0 manual pilot is route-ready and code-foundation-ready. |
| `16_BIKUBE_PUBLIC_SITE_HONESTY_AND_VISUAL_AUDIT.md` | Артём | Public site is structurally strong, but home page has two forbidden copy claims that block launch approval. |
| `17_PUBLIC_SITE_SCREENSHOT_CAPTURE_PLAN.md` | Артём/Валера handoff | Screenshot capture plan is ready but should run after copy fixes. |

## Consolidated Verdict

BiKuBe has a credible end-to-end platform foundation for a manual Narvik/Ballangen P0 pilot covering Store Delivery, Bulky Delivery and Classifieds Delivery.

The launch blocker is not missing route continuity. The blockers are owner/legal/accounting decisions, SOPs and two public home-page honesty fixes.

## Accepted Evidence

| Area | Evidence status |
| --- | --- |
| Public service routes | Existing route corridor confirmed. |
| Service scenario/order intake | P0 scenarios are active and request flow exists. |
| Customer account | Own-order, billing, support and completion-proof routes exist with scope guards. |
| Worker cockpit | Approved-worker middleware, assignment/milestone/proof/location/payout routes exist. |
| Admin OS | Filament pages/resources exist for command, orders, dispatch, finance, workforce, support, CMS and security. |
| Payment/payout | Providers remain disabled/fail-closed; no fake paid/payout readiness accepted. |
| Compliance/evidence | Worker, security, audit, retention and evidence models exist. |

## Blocking Public Copy Fixes

These must be fixed before public launch approval:

| Priority | File | Problem | Required outcome |
| --- | --- | --- | --- |
| P0 | `resources/views/public/home.blade.php` | Claims `быстрые выплаты` / quick payouts. | Replace with neutral manual-review or onboarding wording. |
| P0 | `resources/views/public/home.blade.php` | Claims online payment without disabled/coming-soon wording. | Replace with payment-disabled/coming-soon copy. |

These are code/content changes and require a separate owner-approved implementation task. This consolidation does not authorize them.

## P0 Manual Pilot Gaps

| Gap | Type | Gate |
| --- | --- | --- |
| Store delivery fields: substitution preference, max budget, receipt responsibility | Additive implementation | Owner approves field strategy and SOP. |
| Bulky delivery fields: dimensions, access, elevator, two-person crew, evidence photos | Additive implementation | Owner approves operational acceptance criteria. |
| Classifieds fields: seller/buyer role, value band, fragile flag, handover proof | Additive implementation | Owner approves classifieds risk policy. |
| Dispatch reassignment/rejection UI | Implementation | Owner approves dispatch SOP first. |
| Dispatch checklist widget | Implementation/read-only guidance | Owner approves checklist scope. |
| Finance disabled-label consistency | UI/content implementation | Owner approves label-only change; no provider mutation. |
| Screenshot evidence | UAT evidence | Run after copy fixes. |

## Non-Engineering Gates

These remain blockers before real public launch or real money movement:

- worker classification and worker agreement legal review;
- customer terms, privacy policy, refund/dispute policy;
- Norwegian accountant review for tax/MVA, invoicing and settlement;
- payment provider selection and webhook verification;
- payout/manual bank workflow and evidence retention approval;
- insurance/liability decision;
- production hosting, HTTPS, backups, monitoring and incident ownership;
- no external partner/customer/worker contact without owner approval.

## Recommended Next Implementation Scope

Smallest safe next task:

1. Fix only the two home-page forbidden claims.
2. Verify no new payment/payout/GPS/ETA/readiness claims were introduced.
3. Capture screenshots using `17_PUBLIC_SITE_SCREENSHOT_CAPTURE_PLAN.md`.
4. Add screenshot index under `docs/BIKUBE_NARVIK_LAUNCH_PACK/evidence/screenshots/_INDEX.md`.

Explicitly out of scope for that task:

- migrations;
- package/plugin installs;
- `.env` edits;
- provider setup;
- payment/payout/evidence/export mutation;
- fake orders, fake GPS, fake assignment, fake reviews or fake readiness.

## Parent Issue State

CMPAAA-151 can move from delegated-evidence waiting to owner review of this consolidation. It should remain blocked for implementation until the owner approves the next implementation scope.

## Owner Review Update

The owner accepted that the consolidation files are physically present, but declined the next implementation proposal for now. The current approved work is documentation expansion only.

## Production-Grade Review Criteria

| Criterion | Required standard |
| --- | --- |
| Business | Clear P0 wedge, operating model, revenue assumptions and risks. |
| Legal/tax/accounting | All assumptions marked for Norwegian professional review. |
| Product | End-to-end corridor mapped with honest disabled states. |
| Operations | Dispatch, worker, support, finance and evidence workflows identified. |
| Public site | Copy blockers and screenshot requirements documented. |
| Security | Data, evidence, retention, access and incident gates described. |
| Execution | Roadmap separates docs, owner decisions, professional review and implementation. |

## Final Launch Gates

BiKuBe is not public-launch-ready until:

- home-page honesty blockers are fixed;
- screenshot/accessibility evidence is captured;
- dispatch/payment/payout/worker onboarding SOPs are approved;
- Norwegian lawyer/accountant/privacy/insurance reviews are completed where relevant;
- production hosting, HTTPS, backup, monitoring and incident response are proven;
- payment, payout, GPS, partner, worker and review claims have real evidence.
