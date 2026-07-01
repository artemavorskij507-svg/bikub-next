# BiKuBe Public Site And Pages Spec

Status: planning revision  
Date: 2026-06-19

## Purpose

The public site must generate honest local service requests without claiming unproven production capability.

## Current Routes

Evidence from `routes/web.php`:

- `/`
- `/category/delivery`
- `/p/{slug}`
- `/services/social-help`
- `/classifieds`
- `/services/food`
- `/services/tow`
- `/services/personal-task`
- `/services/moving`
- `/services/{serviceSlug}`
- `/services/{serviceSlug}/request`
- `/order-requests/{orderNumber}/received`
- `/become-worker`

## Required Page Set

| Page | Launch posture | CTA |
| --- | --- | --- |
| Home | Narvik local services overview | Choose service / request review. |
| Delivery category | P0 delivery wedge | Store, bulky, classifieds delivery request paths. |
| Store delivery | Manual pilot | Submit request for dispatcher confirmation. |
| Bulky delivery | Manual quote | Request quote/review. |
| Classifieds delivery | Manual coordination | Request pickup/dropoff review. |
| Errands | Narrow manual pilot | Request non-regulated task review. |
| Roadside/tow | Setup/manual assistance | Ask for support; no guaranteed rescue. |
| Moving | Manual quote | Request review. |
| Worker application | Recruiting | Apply; manual review only. |

## Forbidden Public Claims

Do not claim:

- payment ready;
- Vipps/card ready;
- real-time GPS ready;
- guaranteed ETA;
- assigned worker before assignment;
- verified partner availability;
- completed order count;
- fake reviews or ratings;
- payout speed;
- legal/insurance certainty.

## Required Honest Copy

Use:

- `Dispatcher confirms price manually`
- `Payment coming soon`
- `ETA after dispatcher confirms`
- `GPS after pickup when real worker sharing is enabled`
- `Manual confirmation until proof workflow is enabled`
- `Partner setup / manual confirmation`

## Acceptance Criteria

Every CTA either opens a real request route for an active scenario or shows setup/manual review. Every page must survive mobile and desktop screenshot review before publication.

## Child Evidence Consolidation

`16_BIKUBE_PUBLIC_SITE_HONESTY_AND_VISUAL_AUDIT.md` found that delivery category and worker application copy are compliant, but the home page has two launch-blocking honesty issues:

| File | Issue | Required correction |
| --- | --- | --- |
| `resources/views/public/home.blade.php` | Worker-facing copy claims `быстрые выплаты` / quick payouts. | Replace with manual verification or neutral worker-onboarding wording. |
| `resources/views/public/home.blade.php` | Benefit card claims online payment without `coming soon` / disabled-state wording. | Replace with `Payment coming soon`, `Payment in development`, or equivalent manual-payment copy. |

High-priority non-blocking visual checks:

- verify green-on-dark benefit icon contrast;
- test mobile CTA wrapping below 375px;
- add a visible dispatcher-confirmed-price message near delivery category product prices;
- verify service-specific CMS terms/disclaimer pages before public launch.

## Page Acceptance Matrix

| Page | Required message | Evidence required |
| --- | --- | --- |
| Home | BiKuBe local services; manual review; no fake payment/payout | Copy audit and desktop/mobile screenshots. |
| Delivery category | Dispatcher confirms price/time; payment coming soon | Screenshot showing disabled-state copy. |
| Store delivery request | Grocery list and manual confirmation | Route check and form evidence. |
| Bulky delivery request | Manual quote; access/weight caveat | Form/field evidence. |
| Classifieds | No escrow or fake buyer protection | Copy audit. |
| Worker application | Application does not approve worker | Screenshot and form evidence. |
| Terms/privacy CMS | Legal/privacy review required | Owner/legal approval before public launch. |

## Public Copy Risk Register

| Forbidden claim | Current status | Control |
| --- | --- | --- |
| Quick payouts | Found on home page | Replace before launch. |
| Online payment ready | Found on home page | Replace with coming-soon/disabled wording. |
| Guaranteed ETA | Not accepted | Use dispatcher-confirmed time only. |
| GPS ready | Not accepted | Use after-pickup/real-worker condition only. |
| Fake reviews/counters | Not accepted | Disable until real sampled data and owner approval. |

## Owner Decisions

1. Approve exact replacement copy for the two home-page blockers.
2. Decide whether screenshots are required before any public review.
3. Approve required CMS legal/terms/privacy page list for professional review.
