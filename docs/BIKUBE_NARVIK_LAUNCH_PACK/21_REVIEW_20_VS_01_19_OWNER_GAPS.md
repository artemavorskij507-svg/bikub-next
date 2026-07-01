# Review: 20 Full Launch Pack Against 01-19

Status: review artifact only  
Date: 2026-06-19  
Scope: CMPAAA-151 owner-requested review of `20_BIKUBE_NARVIK_FULL_LAUNCH_PACK.md` against existing `01-19` launch-pack documents

## Constraints Observed

- No code changes.
- No implementation.
- No child tasks.
- No screenshots.
- No payment, payout, evidence, export, provider, migration, package or `.env` mutation.
- No fake payment, payout, GPS, assignment, worker availability, partner availability, reviews or production-readiness claims.

## Review Summary

`20_BIKUBE_NARVIK_FULL_LAUNCH_PACK.md` is a useful owner-facing consolidated master document. It is stronger than the individual docs as a single narrative, but it is not yet precise enough to replace `01-19`.

The main gaps are not missing prose volume. The gaps are unresolved owner decisions, a few inconsistencies between the master pack and the detailed docs, and missing professional-review checkpoints before real launch.

## Consistency Check

| Topic | `20` says | `01-19` says | Gap / required correction |
| --- | --- | --- | --- |
| P0 pilot scope | Grocery/product, ready food, large-item, assistant, classifieds are all launch wedge candidates. | Recommended P0 is Store Delivery, Bulky Delivery and Classifieds Delivery; errands/roadside are P1; car wash/partner work later. | Owner must choose whether ready food and assistant are P0 or roadmap only. |
| Food route | UAT mentions `/food` or food route. | Actual route evidence uses `/services/food`. | Normalize UAT route references to `/services/food` unless a real `/food` route exists. |
| GPS tracking | Operating chain includes real GPS tracking. | GPS is stored/admin-visible only when configured; customer tracking remains blocked until real device/privacy proof. | Add explicit "admin-only until approved" GPS state to `20`. |
| Payment wording | Full pack references checkout/payment readiness. | Payment provider is disabled; manual quote/payment explanation only. | Add stronger statement that checkout must be request/quote only until provider gates pass. |
| P0 services recommendation | Decision table recommends "delivery + assistant only". | Earlier owner-approved planning scope was delivery-first: store, bulky, classifieds. | Owner must resolve this contradiction before implementation. |
| Partner/food readiness | Food direction included. | Partner portal and real food partner network are P2; no real partner claims allowed. | Mark food page as concept/manual route until partner/legal/food compliance review. |
| Screenshot timing | UAT evidence includes screenshots. | Screenshot capture is deferred until copy blockers are fixed and owner approves. | Add "not now" gate to `20` to match current owner direction. |

## Missing Owner Decisions

| Decision | Why it matters | Recommended owner answer format |
| --- | --- | --- |
| Final P0 service scope | Determines public copy, fields, SOPs and UAT routes. | Choose one: A) Store+Bulky+Classifieds only, B) Add assistant, C) Add food, D) hold all public pilot. |
| Manual payment posture | Determines whether request flow can operate without provider. | Choose: manual invoice/quote, no payments during pilot, or wait for provider. |
| Worker operating model | Required before real paid worker tasks. | Choose review path: lawyer/accountant first, or internal draft for review. |
| Payout posture | Prevents fake payout claims and worker misunderstanding. | Choose: no payouts in pilot, manual bank review later, or provider research only. |
| GPS visibility | Determines admin/customer tracking promises. | Choose: admin-only, customer after pickup, or disabled until mobile proof. |
| Food/partner scope | Prevents fake restaurant/partner claims. | Choose: concept page only, signed partner pilot, or defer food. |
| Terms/privacy/legal pages | Needed before real customer/worker data expansion. | Choose required CMS pages and professional reviewer. |
| Insurance/liability review | Critical for bulky/classifieds/damage. | Choose reviewer/owner and whether bulky/classifieds require review before launch. |
| Screenshot/UAT timing | Prevents capturing evidence before copy blockers fixed. | Choose: after copy fix only, or document-only review first. |
| Next implementation permission | Avoids accidental code work. | Explicitly approve one narrow task or keep blocked. |

## Exact Gaps Remaining

### Business / Operations

- P0 scope is inconsistent across documents.
- Unit economics are still hypotheses; no owner-selected price model exists.
- Dispatch SOP is not drafted in operational step-by-step form.
- Manual payment SOP and manual payout hold/release SOP are not drafted.
- Worker onboarding gate policy is not finalized.

### Norway / Legal / Accounting

- AS/entity posture is undecided.
- MVA/VAT treatment is undecided and requires Norwegian accountant review.
- Worker classification requires Norwegian legal/tax review.
- Customer terms, privacy policy, refund/dispute policy and restricted-services policy are not approved.
- Insurance/liability review is not assigned.

### Product / Public Site

- Home page still has documented forbidden claims until a future approved implementation task fixes them.
- Screenshot evidence is not captured and should remain blocked until copy fixes are approved.
- `/services/food` route naming should be used consistently instead of `/food`.
- Ready food and partner claims must stay concept/setup unless signed partner terms and compliance review exist.

### Admin / Worker / Finance

- Admin readiness widget remains a proposal, not approved implementation.
- Dispatch reassignment/checklist remains a proposal, not approved implementation.
- P0 service field gaps remain additive implementation proposals.
- Payment/payout providers remain disabled and must stay fail-closed.
- Worker GPS/customer tracking requires real device/privacy proof before public claim.

## What `20` Should Not Be Used For Yet

`20` should not be treated as:

- production approval;
- legal/tax/accounting advice;
- authorization to implement copy fixes;
- authorization to capture screenshots;
- authorization to contact providers, workers, partners or customers;
- authorization to enable payment, payout, GPS tracking or production launch.

## Recommended Next Owner Review Packet

Owner should review these documents together:

1. `20_BIKUBE_NARVIK_FULL_LAUNCH_PACK.md` for narrative overview.
2. `21_REVIEW_20_VS_01_19_OWNER_GAPS.md` for contradictions, missing decisions and exact gaps.
3. `12_BIKUBE_OWNER_DECISION_PACK.md` for decision tables.
4. `18_BIKUBE_CONSOLIDATED_EVIDENCE_AND_LAUNCH_GATE.md` for consolidated gates.
5. `16_BIKUBE_PUBLIC_SITE_HONESTY_AND_VISUAL_AUDIT.md` for public-copy blockers.

## Recommended Next Action

Keep CMPAAA-151 blocked for owner review. The next useful owner action is not implementation; it is to answer the P0 scope contradiction:

`Is P0 limited to Store Delivery + Bulky Delivery + Classifieds Delivery, or should assistant/food be included in P0 planning?`

After that answer, Поплавок can update the decision pack without creating child tasks or code changes.
