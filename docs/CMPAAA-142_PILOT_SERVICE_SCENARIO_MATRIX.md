# CMPAAA-142 P0-01 Pilot Service Scenario Matrix

Status: draft for owner review
Date: 2026-06-18
Scope: CMPAAA-010 P0-01

## Purpose

Define the first pilot service scenarios for Narvik / Ballangen without making public readiness claims. This matrix maps each pilot direction to an existing or proposed service scenario key, public slug, required intake fields, disabled states, worker role, admin owner, and approval boundary.

Important: several scenarios are already `active` in the database. For pilot operations, `active in DB` does not mean owner-approved for public launch, paid work, GPS tracking, partner claims, or automatic dispatch.

## Verified Platform Contract

Current route contract:

| Area | Verified route/resource |
| --- | --- |
| Public service page | `GET /services/{serviceSlug}` |
| Public request form | `GET /services/{serviceSlug}/request` |
| Public order submit | `POST /services/{serviceSlug}/request` |
| Admin service scenarios | `/admin/service-scenarios` |
| Admin services catalog | `/admin/services-catalog` |
| Admin orders | `/admin/orders` |
| Admin dispatch | `/admin/dispatch-center`, `/admin/orders-hub` |

Current model contract:

| Model | Relevant fields |
| --- | --- |
| `ServiceScenario` | `scenario_key`, `slug`, `service_type`, `status`, address flags, worker/partner/payment flags, scheduling/tracking flags |
| `ServiceScenarioField` | `field_key`, `label`, `type`, `required`, `is_active`, `sort_order` |
| `Order` | stores `service_scenario_id`, `service_scenario_key`, submitted intake metadata, status and payment state |

## Pilot Matrix

| Pilot | Scenario key | Public slug | Current DB status | Pilot status recommendation | Required intake fields | Disabled states until approved | Worker role | Admin owner |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| Store Delivery | `delivery.groceries` | `delivery-groceries` | active | Keep request flow available only as manual review / setup pilot | pickup address, drop-off address, grocery list, delivery window, contact phone; optional preferred store | no public partner list, no payment capture, no automatic substitutions, no guaranteed ETA, no fake GPS before real pickup | grocery courier / personal shopper | Service Catalog owner + Dispatch lead |
| Bulky Delivery | `delivery.bulky` | `delivery-bulky` | active | Keep as manual quote / dispatcher-confirmed pilot | pickup address, drop-off address, item description, preferred time; optional estimated weight, pickup/drop-off floors, elevator | no instant price promise, no same-day promise, no lift-heavy acceptance before dispatcher review, no payment capture | bulky delivery worker / two-person crew when needed | Dispatch lead |
| Errands | `personal-task.errand` | `personal-task-errand` | active | Keep as manual request pilot with safety screening | task location, task description, preferred time, contact phone | no restricted purchases, no medicines/alcohol/tobacco handling claim, no cash handling promise, no payment capture | errand assistant | Operations lead |
| Car Wash | proposed `auto.car-wash` | proposed `auto-car-wash` | missing | Keep disabled / setup state until scenario exists | service address, vehicle type, wash type, access/water/power notes, preferred date/time, contact phone | no public request route until scenario and fields exist, no partner claim, no mobile wash claim, no environmental compliance claim before local check | auto care worker / partner operator | Service Catalog owner |
| Auto Assistance | use existing `roadside.assistance` first; optional later `auto.assistance` | `roadside-assistance` | active | Keep as dispatcher-reviewed emergency/support intake, not guaranteed rescue | vehicle location, vehicle type, problem description, contact phone; optional destination, urgent flag | no guaranteed arrival time, no towing promise unless tow scenario/partner confirmed, no payment capture, no insurance/legal claim | roadside assistant / tow partner when approved | Dispatch lead |
| Classifieds Delivery | `classifieds.delivery` | `classifieds-delivery` | active | Keep as manual seller/buyer coordination pilot | pickup address, drop-off address, item description, seller contact, preferred time | no escrow, no buyer protection, no fake seller verification, no payment capture, no handover proof claim until evidence workflow exists | classifieds courier | Marketplace owner + Dispatch lead |

## Field Gaps To Add Before Public Pilot Approval

| Scenario | Gap | Why it matters |
| --- | --- | --- |
| `delivery.groceries` | Add substitution preference, max basket budget, store purchase responsibility, receipt handling note | Avoid disputes about unavailable items, spending limits and payment responsibility. |
| `delivery.bulky` | Add item dimensions, photos/evidence placeholder, parking/access notes, two-person lift flag | Dispatcher needs feasibility before accepting heavy/large items. |
| `personal-task.errand` | Add prohibited item acknowledgement, spending limit, purchase/payment method, recipient/contact details when relevant | Prevent unsafe or legally sensitive errands. |
| `auto.car-wash` | Create scenario and fields only after owner approves service scope | No current scenario exists; publishing now would create broken or misleading CTA. |
| `roadside.assistance` | Add safety location details, vehicle registration optional, roadside hazard note, partner/tow escalation flag | Dispatcher needs safer triage. |
| `classifieds.delivery` | Add seller/buyer role, item value band, handover verification plan, fragile item flag | Clarifies who owns pickup approval and proof of handover. |

## Standard Disabled-State Copy

Use these labels until real evidence exists:

| Capability | Honest disabled label |
| --- | --- |
| Payment | Payment coming soon; dispatcher confirms price manually. |
| ETA | ETA after dispatcher confirms. |
| GPS | GPS after pickup when a real worker shares location. |
| Partner availability | Partner setup / manual confirmation. |
| Worker assignment | Assigned after manual review. |
| Proof of completion | Manual confirmation until proof workflow is enabled. |
| Rating/reviews | Rating after launch. |

Forbidden public/admin implication: payment ready, GPS ready, worker assigned, partner confirmed, order completed, payout completed, verified review, guaranteed ETA, or real-time tracking unless backed by real order state/provider evidence.

## Approval Boundary

Owner approval is required before:

- publishing any new public page or CTA as final;
- changing scenario status/fields in production DB;
- enabling payment-required production capture;
- promising GPS, partner availability, ETA, worker assignment or completion proof;
- adding a new `auto.car-wash` scenario via migration/seeder/admin;
- using real partner, customer, worker or vehicle data.

## Recommended Next Task

Owner should approve one of these scopes:

| Option | Scope | Impact |
| --- | --- | --- |
| A | Approve only Store Delivery + Bulky Delivery + Classifieds Delivery for manual pilot | Smallest delivery-first pilot; uses existing scenario routes. |
| B | Approve all existing scenarios in the matrix except Car Wash | Wider manual pilot; more operational risk and dispatcher load. |
| C | Keep all as setup/draft and first patch field gaps in admin/service catalog | Safer product hardening before any public pilot. |

Recommendation: Option A. It matches the current delivery-first product direction and avoids creating a missing Auto scenario before the operating model is approved.

## Evidence Collected

- `php artisan route:list | grep -E "public.orders|services|category|service-scenarios|admin"`
- `php artisan tinker --execute` read-only query for `ServiceScenario`
- `php artisan tinker --execute` read-only query for `ServiceScenarioField`
- Read `app/Models/ServiceScenario.php`
- Read `app/Models/ServiceScenarioField.php`
- Read `database/migrations/2026_06_06_130230_create_service_scenarios_table.php`
- Read `database/migrations/2026_06_06_130231_create_service_scenario_fields_table.php`
- Read `database/seeders/BiKuBeServiceScenarioSeeder.php`
- Read `database/seeders/BiKuBeServiceScenarioFieldSeeder.php`

