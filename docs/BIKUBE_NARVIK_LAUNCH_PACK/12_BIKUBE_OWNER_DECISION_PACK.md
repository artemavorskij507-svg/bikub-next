# BiKuBe Owner Decision Pack

Status: awaiting owner decisions  
Date: 2026-06-19

## Immediate Decisions

| Decision | Recommended option | Why |
| --- | --- | --- |
| Pilot scope | Store delivery + bulky delivery + classifieds delivery | Uses existing delivery-first direction and avoids car wash setup risk. |
| Payment posture | Manual quote/payment explanation only | Provider is disabled; avoids fake checkout. |
| Payout posture | No payout release until accounting/provider workflow approved | Current payout provider is disabled. |
| Worker model | Manual application and document review only | eID/e-sign/legal worker classification not approved. |
| Public launch claim | "Manual pilot setup" language | Honest until real orders/workers/providers exist. |

## Consolidated Child Evidence Decisions

| Decision | Recommendation | Source |
| --- | --- | --- |
| Home page payment copy | Approve replacing online-payment readiness copy with `Payment coming soon` / `Payment in development`. | `16_BIKUBE_PUBLIC_SITE_HONESTY_AND_VISUAL_AUDIT.md` |
| Home page payout copy | Approve replacing `быстрые выплаты` with neutral/manual-review wording. | `16_BIKUBE_PUBLIC_SITE_HONESTY_AND_VISUAL_AUDIT.md` |
| Screenshot evidence | Approve executing `17_PUBLIC_SITE_SCREENSHOT_CAPTURE_PLAN.md` after copy fixes. | `17_PUBLIC_SITE_SCREENSHOT_CAPTURE_PLAN.md` |
| P0 field gaps | Approve or defer additive field work for store/bulky/classifieds intake. | `15_BIKUBE_CORRIDOR_AUDIT.md` |
| Dispatch reassignment/checklist | Approve only after dispatch SOP is accepted. | `15_BIKUBE_CORRIDOR_AUDIT.md` |
| Finance disabled labels | Approve UI label consistency only; no provider/payment/payout mutation. | `15_BIKUBE_CORRIDOR_AUDIT.md` |

## Decisions Needed Before Implementation Subtasks

1. Approve the P0 pilot scope.
2. Approve public wording for manual payment/ETA/GPS states.
3. Approve whether service scenario field gaps may be implemented via migration/seeder/admin changes.
4. Approve the admin launch readiness widget scope.
5. Approve worker onboarding sensitive-data limits.

## Decisions Needed Before Production

- legal entity/company posture;
- worker classification and contract;
- customer terms, privacy policy and refund policy;
- MVA/VAT/accounting treatment;
- payment provider;
- payout/bank transfer model;
- insurance/liability model;
- production hosting/domain/HTTPS/backup plan;
- external partner/customer/worker contact policy.

## Proposed Delegation

### Артём

Prepared child task brief:

Title: Narvik Launch Pack public pages visual and honesty evidence

Create evidence pack for public pages:

- desktop/mobile screenshots for home, delivery category, store delivery, bulky delivery, classifieds, worker application;
- accessibility scan notes;
- public copy honesty audit against forbidden claims;
- visual gaps and recommended copy fixes.
- no page publication, production claim or external contact.

### Валера

Prepared child task brief:

Title: Narvik Launch Pack engineering corridor audit and P0 safe plan

Create implementation audit pack:

- route list for public/account/worker/admin corridor;
- model/resource map for service scenarios, orders, dispatch, workers, payment/payout and support;
- smallest safe implementation plan for P0 pilot field gaps and admin readiness widget;
- no migrations or package installs without owner approval.
- no code/business-state mutation unless explicitly approved after the audit.

## Short Owner Decision List

1. Approve or reject P0 manual pilot scope: Store Delivery, Bulky Delivery and Classifieds Delivery.
2. Approve or edit the public disabled-state wording for payment, ETA, GPS, partner availability and completion proof.
3. Approve creating exactly two child tasks now: one for Артём and one for Валера.
4. Decide whether scenario field-gap implementation may be proposed as migrations/seeders or must stay admin/manual.
5. Confirm no provider, payment, payout, legal or production setup should proceed in this issue.

## Exact Next Action

Ask owner to approve the consolidation in `18_BIKUBE_CONSOLIDATED_EVIDENCE_AND_LAUNCH_GATE.md` and choose the next implementation scope. Recommended first implementation scope: fix the two home-page forbidden claims, then capture screenshot evidence. No payment, payout, provider, migration, package or production action is included.

## Current Owner Direction

The owner declined implementation of the home-page copy-fix proposal for now and requested a production-grade documentation expansion pass only.

Current approved scope:

- expand the Narvik Launch Pack documents;
- no code changes;
- no child tasks;
- no implementation;
- no screenshots;
- no payment/payout/evidence/export/provider/migration/package changes.

## Open Decisions After Documentation Expansion

| Decision | Needed before | Options |
| --- | --- | --- |
| Approve launch-pack package | Any implementation | Accept, revise, or request professional review first. |
| Approve home-page copy fix | Screenshot/UAT evidence | Fix now, defer, or rewrite public concept. |
| Approve SOP drafting | Manual pilot | Dispatch/payment/payout/worker onboarding SOPs. |
| Approve professional review | Public launch/payment/payout | Lawyer/accountant/privacy/insurance reviewers. |
| Approve P0 field gaps | Engineering implementation | Implement before pilot, after internal UAT, or defer. |

## Owner Review Checklist

- Do docs clearly separate facts, assumptions and decisions?
- Are public claims honest and supported by evidence?
- Are legal/tax/accounting areas marked for Norwegian professional review?
- Are no-fake payment/payout/GPS/assignment/readiness rules preserved?
- Is the next task narrow enough to avoid uncontrolled implementation?
