# BiKuBe Narvik Full Launch Pack

Status: owner-facing working pack.

Purpose: turn BiKuBe from a technical foundation into a real Narvik-first local services operating system.

This document consolidates business, product, operations, compliance, integration, admin, portal, UAT and implementation planning. It is not legal, tax or accounting advice. Anything about company registration, MVA, worker classification, food handling, accounting, insurance or consumer law must be reviewed by qualified Norwegian professionals before production reliance.

## 1. Executive Summary

BiKuBe is a local services operating system for Narvik. The platform should connect customers, dispatchers, workers, partners and admins through one honest operational chain:

Customer public page -> service scenario -> checkout/order request -> payment readiness -> dispatcher assignment -> worker execution -> real GPS tracking -> completion proof -> customer confirmation -> settlement/accounting -> support and analytics.

The first production-quality target is a controlled Narvik pilot, not a broad Norway launch. The pilot must prove a small number of real flows with real data and honest blockers.

Primary launch wedge:

| Wedge | Scope | Production claim allowed now | Production claim blocked until |
| --- | --- | --- | --- |
| Grocery/product delivery | Customer requests local product/grocery delivery | Manual request and dispatch readiness | Payment provider, worker GPS, support SOP |
| Ready food delivery | Food ordering corridor and partner dashboard direction | Food page and partner concept | Partner onboarding, menu/payment/food compliance review |
| Large-item delivery | Bulky items/local transport request | Manual quote/request intake | Insurance/liability and dispatch SOP |
| Individual assistant | Errands and practical help | Local errands and concierge support | Legal review for regulated-care boundaries |
| Classifieds | Local customer listings | Marketplace direction and listing UX | Moderation, fraud policy, payments if monetized |

BiKuBe must not claim fake payments, fake GPS, fake payout readiness, fake worker availability, fake delivery success or fake production readiness.

## 2. Narvik Market Thesis

Narvik is a strong first market because it is geographically contained, operationally understandable and suitable for manual-first local logistics. The goal is not to copy Wolt at national scale. The goal is to prove that local service coordination can work in a smaller Norwegian city with clear trust, support and dispatch control.

Customer segments:

| Segment | Need | First service fit | Risk |
| --- | --- | --- | --- |
| Busy households | Groceries/products, errands, large items | Delivery and assistant tasks | Price sensitivity |
| Older residents/families helping relatives | Practical errands | Assistant tasks | Avoid regulated care claims |
| Small shops/restaurants | Local delivery channel | Partner/food delivery | Operational onboarding |
| Students/workers | Convenience orders | Ready food/product delivery | Demand concentration |
| People without car | Large item/product transport | Bulky delivery | Liability/insurance |

Competitive references:

- Wolt/Bolt/Foodora: operational UX quality and courier discipline.
- Finn.no/OLX: classifieds listing expectations.
- Local taxi/courier options: local service trust and availability.
- Municipal/health services: boundary to avoid unless legally reviewed.

BiKuBe's wedge is local operator trust plus one operational system across customer, dispatcher, worker and finance.

## 3. Business Model

Initial revenue options:

| Revenue path | Launch readiness | Notes |
| --- | --- | --- |
| Service fee per order | Best first option | Customer pays fixed/variable fee after quote/payment readiness |
| Partner commission | Later | Requires partner onboarding and accounting clarity |
| Priority handling fee | Later | Must be transparent |
| Business account subscription | Later | Requires recurring value for local businesses |
| Classifieds listing boost | Later | Requires moderation and consumer-policy rules |

Unit economics to model before pilot:

| Metric | Needed decision |
| --- | --- |
| Average delivery fee | Owner pricing decision |
| Worker payout per task | Worker economics and tax review |
| Dispatcher/admin time per order | Manual pilot staffing |
| Payment provider fee | Vipps/MobilePay/Stripe comparison |
| Refund/support cost | Support SOP |
| Insurance/liability buffer | Professional review |

Pilot success should be measured by completed real workflows and support clarity, not only revenue.

## 4. Norway Company and Compliance Checklist

Preferred commercial direction: Norwegian AS.

Checklist:

| Area | Action | Owner decision | Professional review |
| --- | --- | --- | --- |
| Company form | Decide AS vs other structure | Required | Accountant/legal |
| Registration | Bronnoysund registration flow | Required | Accountant/legal |
| Bank | Business bank account | Required | Bank/accountant |
| MVA/VAT | Threshold and registration timing | Required | Accountant |
| Accounting | Choose accounting system and chart needs | Required | Accountant |
| Insurance | Delivery, liability, worker, goods | Required | Insurance/legal |
| Worker model | Employee/contractor/partner | Required | Legal/tax |
| Terms | Customer terms, worker terms, partner terms | Required | Legal |
| Privacy | GDPR/privacy/cookie policy | Required | Legal/privacy |
| Food delivery | Food handling/partner responsibility | Required | Legal/Mattilsynet-oriented review |

Forbidden until reviewed:

- medical, health or care claims
- NAV/municipality replacement claims
- BankID/e-sign claims without integration
- tax/identity approval claims without reviewer process

## 5. Product Operating Chain

The target system chain:

| Step | User | System module | Required proof |
| --- | --- | --- | --- |
| Service discovery | Customer | Public page/service scenario | Route works, honest copy |
| Request/checkout | Customer | Checkout/order form | Order/request created or blocker shown |
| Payment readiness | Customer/admin | Payment records/provider settings | No fake capture |
| Dispatch | Admin/dispatcher | Orders Hub/Dispatch Center | Assignment action or blocker |
| Worker execution | Worker | Worker cockpit | Approved worker, assignment, GPS permission |
| Live tracking | Admin/customer | Live map/tracking | Real GPS only |
| Completion | Worker/customer | Completion proof | Proof and customer confirmation |
| Finance | Finance/admin | Invoice/payment/settlement | No fake paid state |
| Support | Customer/admin | Support Center | Ticket/problem workflow |

Every visible button in this chain must be real, disabled with a reason, or linked to a real route.

## 6. Module Map

| Module | Purpose | Current priority | Key blockers |
| --- | --- | --- | --- |
| Public site | Customer acquisition and service entry | P0 | Copy honesty, route consistency |
| Checkout/order | Intake and order creation | P0 | Payment readiness, scenario fields |
| Orders Hub | Admin order overview | P0 | Polished workflow/actions |
| Dispatch Center | Assign and monitor jobs | P0 | Worker readiness/GPS |
| Live Operations Map | Real-time operations | P0 | Real GPS only |
| Worker cockpit | Worker execution | P0 | Approval and GPS model |
| Customer account | Orders/support/billing | P1 | UX and ownership scope |
| Finance Control | Payment/payout readiness | P0 | Provider disabled honestly |
| Support Center | Problem handling | P0 | Ticket SOP |
| Translation Manager | 4-language ops | P1 | Coverage/missing strings |
| Security readiness | Technical trust controls | P1 | Must be secondary in UX |
| Classifieds | Marketplace expansion | P2 | Moderation/business model |
| Partner portal | Restaurant/shop operations | P2 | Menu/order/payment flow |

## 7. Admin OS Specification

The admin must feel like BiKuBe Operations OS, not a random CRUD collection.

Top admin areas:

1. Operations Command Center.
2. Orders Hub.
3. Dispatch Center.
4. Live Operations Map.
5. Workers and workforce.
6. Customers.
7. Finance Control.
8. Support Center.
9. Services.
10. Content/Translation.
11. System Readiness.

First fold of `/admin` should answer:

- How many orders exist today?
- What is waiting dispatch?
- Which workers are ready or blocked?
- What payments/payouts are blocked?
- What customers need support?
- What launch blockers remain?

System/security modules should be accessible but not visually dominant.

Admin readiness cards:

| Area | Status meaning | High-level blocker text |
| --- | --- | --- |
| Orders | Can intake/show orders | Checkout/order corridor incomplete |
| Dispatch | Can assign/manual dispatch | Worker readiness or assignment UI incomplete |
| Live map | Can show real operations | Real GPS required |
| Workers | Can approve/monitor workers | Profile/tax/identity review required |
| Finance | Can show records/blockers | Payment/payout providers disabled |
| Support | Can handle issues | Notification provider may be disabled |
| System | Can reveal launch blockers | Technical readiness incomplete |

## 8. Public Pages and Service Scenarios

Required public pages:

| Page | Purpose | Must be honest about |
| --- | --- | --- |
| Home | Explain BiKuBe OS and local services | Launch status, payments, geography |
| Delivery category | Delivery wedge | Payment coming soon if provider disabled |
| Food page | Ready food direction | Partner/payment readiness |
| Classifieds | Local listings | Moderation/payment state |
| Become worker | Worker recruiting | Approval, GPS, payout review |
| Checkout/request | Real request intake | What is submitted and what is not guaranteed |

Scenario template:

- customer problem
- required fields
- quote/pricing behavior
- payment state
- dispatch requirements
- worker requirements
- tracking rules
- completion proof
- support path
- legal/compliance notes

## 9. Worker Cockpit and GPS Contract

Worker product contract:

- approved worker only
- online state only after real location permission
- GPS stored as worker presence, not only order tracking
- update approximately every 10 seconds during active work where technically possible
- inaccurate/denied GPS shown honestly
- no fake markers

Worker cockpit sections:

| Section | Purpose |
| --- | --- |
| Dashboard | readiness and current work |
| Assignments | accepted/active orders |
| GPS/online | real location permission and status |
| Payout profile | masked payout readiness |
| Tax/identity reviews | review status only |
| Support | worker help |

Customer-visible courier location only after pickup/active delivery rules allow it.

## 10. Customer Account

Customer account must provide:

- order history
- current order state
- billing/payment status
- support requests
- tracking link where allowed
- no access to private worker evidence/documents

Do not show:

- worker private documents
- payout details
- internal security incidents
- raw admin blockers

## 11. Partner Portal Direction

Partner portal is P2, after delivery corridor stabilizes.

Potential partner modules:

- onboarding profile
- menu/service catalog
- availability
- order queue
- finance/readiness
- support

Do not claim active restaurant network until real partners exist.

## 12. Integrations Roadmap

| Integration | Purpose | Phase | Rule |
| --- | --- | --- | --- |
| Vipps/MobilePay | Norwegian payment | P0/P1 research | No fake capture |
| Stripe | Card fallback | P1 | Only if configured |
| Maps/GPS | worker/admin/customer tracking | P0 | Real GPS only |
| Email | notifications | P1 | No fake sent status |
| SMS | urgent notifications | P1/P2 | No fake sent status |
| WebPush | worker/customer alerts | P2 | Permission based |
| Accounting | finance export | P1 | Accountant reviewed |
| Storage/backups | evidence/export safety | P0 | Private, audited |
| BankID | identity later | P3 | No fake BankID |

## 13. Security and Compliance Baseline

Security modules are important but should not be the product front page.

Baseline:

- private worker evidence
- protected downloads
- malware scan gate
- audit export privacy
- retention approval
- reviewer lifecycle
- incident workflow
- no raw private paths in UI

Launch blocker examples:

- scanner unavailable
- external notifications disabled
- backup not verified
- HTTPS not production configured
- payment provider disabled
- payout provider disabled

## 14. UAT Evidence Plan

Minimum route proof:

| Route | Expected |
| --- | --- |
| `/` | 200, honest public copy |
| `/category/delivery` | 200, no fake payment claim |
| `/food` or food route | 200, no broken layout |
| `/account` | login or account page |
| `/worker` | worker cockpit or safe redirect |
| `/admin` | admin OS dashboard |
| `/admin/orders-hub` | auth/admin route |
| `/admin/dispatch-center` | auth/admin route |
| `/admin/live-operations-map` | auth/admin route |
| `/admin/finance-control` | auth/admin route |
| `/admin/system-security` | business readiness first |

Evidence must include:

- route status
- screenshot or first-fold note
- no 404 from main actions
- no fresh 500
- log tail
- safety state proof

## 15. P0 Launch Roadmap

### Phase 0: Documentation and owner decisions

- owner reads launch pack
- decide P0 services
- decide company/compliance review path
- decide no-go language

### Phase 1: Public route honesty

- fix forbidden payment/payout claims
- ensure `/category/delivery`, `/food`, `/worker` routes behave
- capture screenshot evidence

### Phase 2: Admin OS readiness

- polish `/admin`
- polish `/admin/system-security`
- verify dispatch/order/finance/support quick links

### Phase 3: Worker GPS proof

- real device GPS permission
- worker presence storage
- admin map marker from real GPS only

### Phase 4: Manual order-to-dispatch pilot

- customer request
- dispatcher assignment
- worker view
- support/problem handling
- finance blockers

### Phase 5: Payment readiness research

- Vipps/MobilePay path
- accounting review
- no capture until configured

## 16. Owner Decision Register

| Decision | Status | Notes |
| --- | --- | --- |
| AS direction | pending | Professional review needed |
| P0 services | pending | Recommend delivery + assistant only |
| Payment provider | pending | Vipps/MobilePay research |
| Worker model | pending | Legal/tax review |
| Food delivery boundaries | pending | Partner responsibility and food compliance |
| Insurance | pending | Delivery/liability |
| GPS privacy rules | pending | Customer visibility after pickup |
| Homepage copy fixes | pending | Must remove forbidden claims |
| First UAT phone/device | pending | Needed for real GPS |

## 17. Final Claude Code Implementation Prompt

```text
You are working on BiKuBe Next, a Laravel + Filament local services operating system for Narvik, Norway.

Work only in the active BiKuBe project path.

Goal:
Move BiKuBe toward a real Narvik pilot for delivery and local assistant services.

Rules:
- no fake GPS
- no fake payment
- no fake payout
- no fake worker online status
- no fake assignment
- no fake production readiness
- no migrations, package installs, .env, nginx or systemd changes without explicit approval
- no payment/payout/evidence/export/provider mutation from UI work
- every visible action must work, be disabled with exact reason, or link to a real route

Priority:
1. Verify and fix public route reliability.
2. Remove forbidden payment/payout claims from public copy.
3. Make /admin business-first.
4. Make /worker route real or safely redirected.
5. Prepare worker GPS proof using real device/location only.

Validation:
- php -l changed PHP files
- php artisan route:list
- relevant curl/browser checks
- php artisan view:clear if Blade changed
- tail Laravel logs

Report:
- files inspected
- files changed
- validation result
- safety proof
- remaining blockers
- exact next task
```

## 18. Final Readiness Statement

BiKuBe is not ready for production launch until:

- public copy is honest
- no visible route leads to 404
- payment and payout blockers are clear
- worker GPS is real
- customer tracking rules are implemented
- support SOP exists
- legal/accounting/insurance review is done
- owner approves P0 scope

BiKuBe can proceed toward a controlled local UAT pilot when the above blockers are tracked and visible, not hidden.

