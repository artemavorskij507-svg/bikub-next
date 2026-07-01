# BiKuBe Platform Product Spec

Status: planning revision  
Date: 2026-06-19

## End-To-End Corridor

Target corridor:

Public website -> service scenario -> checkout/order request -> payment readiness -> dispatcher assignment -> worker/courier execution -> real GPS/tracking when configured -> completion proof -> customer confirmation -> payout/accounting -> analytics.

## Current Implemented Foundations

| Layer | Evidence |
| --- | --- |
| Public website | `/`, `/category/delivery`, `/services/{serviceSlug}`, `/services/{serviceSlug}/request`, static service routes. |
| Order intake | `PublicOrderRequestController`, `Order`, `OrderItem`, `OrderEvent`, `OrderPriceQuote`, service scenario models. |
| Admin OS | Filament dashboard, orders hub, dispatch center, finance control, support center, people/workforce, service catalog, security pages. |
| Worker execution | `/worker/dashboard`, `/worker/orders`, milestone POST routes, location ping route, completion proof upload route. |
| Customer portal | `/account`, account orders, billing, support, completion proof accept/dispute routes. |
| Payment/payout | Payment and payout models exist; providers are intentionally disabled/fail-closed. |
| Compliance | Worker documents, payout reviews, security/audit/evidence models and policies exist. |

## Required Product States

| State | Meaning | Public promise allowed |
| --- | --- | --- |
| Setup | Service exists internally but not ready for public commitment | "Setup" or no CTA. |
| Manual request | Customer can submit a request for dispatcher review | "Request review" / "Dispatcher confirms". |
| Dispatcher confirmed | Human operator accepted scope and quote | Confirmation after actual admin action. |
| Worker assigned | Real approved worker assigned | Only after persisted assignment. |
| In progress | Worker accepted/started real job | Only after worker event. |
| Completed pending customer | Worker submitted completion proof | "Awaiting customer confirmation." |
| Customer accepted | Customer accepted proof or dispute window passed per policy | Can unlock finance review. |
| Finance ready | Payment, invoice, settlement and payout gates pass | Internal only until provider approved. |

## Disabled Until Evidence

- card/Vipps checkout;
- payment capture/refund;
- automatic payout or mark-paid;
- public real-time GPS;
- guaranteed ETA;
- verified partner availability;
- worker identity/eID automation;
- public ratings/reviews/order counters.

## Acceptance Criteria For Launch Candidate

- every public CTA maps to an active service scenario or honest setup state;
- every order lifecycle mutation writes an event;
- worker cannot access cockpit before approval;
- customer can only see own account data;
- payment/payout actions fail closed until provider gates are approved;
- completion proof and customer confirmation are separated;
- no public page claims production readiness without evidence.

## Consolidated Evidence Update

Child evidence from `15_BIKUBE_CORRIDOR_AUDIT.md` confirms the end-to-end corridor exists for public service pages, order intake, customer account, worker cockpit, admin dispatch, finance and support. The P0 manual pilot is route-ready and code-foundation-ready for Store Delivery, Bulky Delivery and Classifieds Delivery.

The launch-candidate blocker is not corridor continuity. Current blockers are:

- public home copy must remove payout-speed and online-payment readiness claims;
- screenshot/accessibility evidence must be captured and indexed;
- owner/legal/accounting must approve SOPs, worker model, payment, payout, tax/MVA, privacy and production gates;
- any P0 field additions, dispatch reassignment UI or admin readiness widget require separate implementation approval.

## Functional Requirements By Corridor Stage

| Stage | Requirement | Evidence source | Launch gate |
| --- | --- | --- | --- |
| Public page | Shows honest service status and no fake readiness | `07`, `16` | Copy blockers fixed. |
| Scenario request | Maps CTA to active service scenario or setup state | `15` | Owner approves P0 services. |
| Order record | Stores submitted intake and writes event | `15` | Route smoke test. |
| Dispatch | Manual dispatcher assigns approved worker | `15` | Dispatch SOP approved. |
| Worker execution | Worker milestones and proof are real events | `15` | Approved worker gate remains enforced. |
| Customer confirmation | Customer accept/dispute is separate from completion | `15` | Support/dispute SOP approved. |
| Finance | Payment/payout remain fail-closed | `15`, `18` | Provider/accounting approval before enablement. |

## Non-Functional Requirements

- Traceability: every launch claim must link to file, route, model, screenshot or owner decision.
- Reversibility: disabled payment/payout states must be easy to keep or restore.
- Data minimization: collect only fields required for the manual pilot and approved compliance workflow.
- Operator clarity: admin UI should show blockers instead of hidden disabled behavior.
- Public honesty: customers and workers should see setup/manual-review states clearly.

## Risks And Controls

| Risk | Control |
| --- | --- |
| Public route works but copy over-promises | Pre-launch copy audit and screenshot evidence. |
| Order status can be misunderstood as paid/completed | Finance and completion labels must be explicit. |
| Dispatcher lacks enough field data | Add P0 field gaps only after owner approval. |
| GPS pings are confused with public tracking | Keep customer-facing tracking disabled until privacy/mobile proof. |
| Payout profile is confused with payout approval | Label payout reviews as blockers, not payment release. |

## Owner Decisions

1. Approve copy fixes as a first narrow implementation task or request revision.
2. Approve dispatch/payment/payout SOP drafting.
3. Decide whether P0 field additions are required before any manual pilot.
4. Decide whether admin readiness widget is needed before pilot or after first internal UAT.
