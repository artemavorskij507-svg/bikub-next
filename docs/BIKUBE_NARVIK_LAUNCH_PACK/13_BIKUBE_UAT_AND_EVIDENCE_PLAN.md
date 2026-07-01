# BiKuBe UAT And Evidence Plan

Status: planning revision  
Date: 2026-06-19  
Scope: acceptance evidence for Narvik/Ballangen launch work

## Purpose

This plan defines the proof required before Поплавок accepts work from Артём, Валера or future implementation agents.

No UAT item authorizes fake orders, fake payments, fake GPS, fake workers, fake reviews, production provider calls or real external contact.

## Evidence Rules

Every accepted task must include:

- file paths changed or inspected;
- routes checked where routes are involved;
- screenshots for public or visual work;
- logs/test output for code behavior;
- explicit statement of disabled states left in place;
- blockers and owner decisions still required.

## Public Site UAT

| Area | Required proof | Reject if |
| --- | --- | --- |
| Home page | Desktop and mobile screenshots; visible Narvik/local-services positioning. | Text overlaps, broken images, fake counters/reviews or production-ready claims. |
| Delivery category | Screenshot and route check for `/category/delivery`. | CTA implies instant payment, guaranteed ETA or fake partner availability. |
| Service pages | Screenshots for P0 delivery paths and worker application. | CTA points to missing route or claims unapproved services. |
| Accessibility | Basic keyboard/focus/contrast notes. | Main CTA cannot be reached or text is unreadable. |
| Copy honesty | Forbidden-claim scan. | Payment, GPS, payout, partner, worker or legal readiness is overstated. |

## Engineering UAT

| Corridor | Required proof | Reject if |
| --- | --- | --- |
| Public request | Route list and controller/model path evidence. | Public CTA creates broken or fake order state. |
| Order/admin | Order model/resource/event path evidence. | Status mutation lacks event/audit path. |
| Dispatch | Dispatch assignment/event route and UI evidence. | Worker can claim unassigned work or fake ETA/GPS appears. |
| Worker cockpit | Auth/approved-worker route evidence. | Unapproved worker access is possible. |
| Customer account | Own-order/billing/support route evidence. | Cross-customer data exposure is possible. |
| Finance | Disabled payment/payout service evidence. | Capture, refund, payout or mark-paid can run without provider gates. |
| Security | Private evidence/download authorization notes. | Sensitive evidence is public or unaudited. |

## Manual Pilot UAT

Before any controlled real pilot order:

1. Owner approves pilot scope and operating SOP.
2. Worker has approved profile and required manual documents.
3. Public request copy states manual confirmation.
4. Dispatcher confirms service scope and quote.
5. Payment remains manual/disabled unless provider gates are approved.
6. Worker completion proof is submitted.
7. Customer accepts or disputes proof.
8. Finance records blockers; no payout is released without approved gates.

## Acceptance Boundary

Поплавок rejects any work that hides a blocker, invents production readiness, mutates payment/payout state without evidence, contacts external parties without approval or bypasses owner decisions.

## Evidence Received

| Evidence | Status | Required follow-up |
| --- | --- | --- |
| Engineering corridor audit | Received in `15_BIKUBE_CORRIDOR_AUDIT.md`; route/model/admin foundation confirmed. | Owner decides implementation scope for P0 field gaps, dispatch/reassign/checklist and admin readiness. |
| Public honesty/visual audit | Received in `16_BIKUBE_PUBLIC_SITE_HONESTY_AND_VISUAL_AUDIT.md`; two home-page copy blockers found. | Owner approves copy fixes before screenshot sign-off. |
| Screenshot capture plan | Received in `17_PUBLIC_SITE_SCREENSHOT_CAPTURE_PLAN.md`; screenshots not yet captured. | Execute only after copy fixes, then index evidence under `evidence/screenshots/`. |

## UAT Phases

| Phase | Goal | Entry criteria | Exit evidence |
| --- | --- | --- | --- |
| Doc UAT | Owner can review the launch package | Expanded docs exist | Owner approval or revision list. |
| Public copy UAT | No forbidden public claims | Copy-fix task approved | Search results and changed lines. |
| Visual UAT | Pages render desktop/mobile | Copy fixed | Screenshots and index. |
| Corridor UAT | Request-to-admin-to-worker path works | Internal test approval | Route checks and event evidence. |
| Finance UAT | Payment/payout blockers visible | No provider changes | Disabled-state proof. |

## Evidence Quality Bar

- Evidence must be reproducible from route, file, command, screenshot or model.
- Screenshots must not include private customer/worker/payment data.
- Test data must be clearly marked non-production and must not simulate fake payments/GPS/reviews.
- Professional review decisions must be stored as owner/legal/accounting decisions, not inferred by agents.

## Owner Decisions

1. Approve when to start public copy UAT.
2. Approve whether screenshots are enough or accessibility testing must include keyboard/screen-reader notes.
3. Approve whether internal order corridor UAT may use test orders, and under what constraints.
4. Approve evidence retention location and review access.
