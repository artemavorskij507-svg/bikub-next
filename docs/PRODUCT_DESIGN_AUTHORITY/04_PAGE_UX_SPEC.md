# Page UX Specification

**Purpose:** Define target page-level UX across public, customer, worker, partner, and admin surfaces.  
**Date:** 2026-06-20  
**Project:** BiKuBe / Bikubi OS  


---

## Page Spec Format
Each page must specify URL, purpose, layout, components, sections, cards/widgets, forms, validation, buttons, dialogs, empty/loading/error/success states, role visibility, and responsive behavior.

## Public Pages
| URL | Purpose | Layout / Components | Forms / Actions | States | Responsive |
|---|---|---|---|---|---|
| `/` | Local trust landing | Hero, service grid, how-it-works, trust, regions, worker CTA, support, legal footer | Request service, sign in, become worker | Empty catalog explains pilot scope; errors never hide launch status | Desktop marketing grid; tablet 2-col; mobile single CTA stack |
| `/services/{slug}` | Service landing | Hero, scope, included/excluded, requirements, pricing readiness, FAQ, proof/support | Start request | Disabled if not launched with reason | Mobile sticky request CTA |
| `/request/{scenario}` | Guided intake | Stepper, address/time/details/photos/notes/add-ons, review, next steps | Submit request, save if logged in | Validation inline; loading submit; success confirmation | Mobile one step per screen |
| `/become-worker` | Worker onboarding | Benefits, requirements, documents, BankID future, application form | Apply | Explain review/payout blockers | Mobile-friendly form |
| `/partner/apply` | Partner onboarding | Business value, requirements, service categories, contact/application | Apply/contact | Disabled if partner program closed | Tablet/desktop comparison cards |
| `/legal/*` | Policies | Readable legal pages, version, owner, review status | Accept/download | Review caveats | Mobile text optimized |

## Customer Account
| URL | Purpose | Layout / Components | Forms / Actions | States | Responsive |
|---|---|---|---|---|---|
| `/account` | Customer command center | Active order card, timeline, billing, support, addresses, favorites | Track, pay, support, reorder | No orders gives first-service CTA | Mobile cards; desktop dashboard |
| `/account/orders` | Order history | Filter tabs, order cards/table, status badges | View/reorder/support | Empty/history states | Mobile cards, desktop table |
| `/account/orders/{id}` | Order detail | Timeline, map if real GPS, worker/partner card, proof, invoice, support | Confirm/dispute proof, request help | GPS missing/stale explicit | Mobile timeline first |
| `/account/payments` | Payment methods/status | Payment records, methods if provider ready, refunds | Pay, remove method, request refund | Provider disabled explanation | Mobile list |
| `/account/invoices` | Billing docs | Invoices/receipts/credit notes | Download, support | No docs explanation | Desktop table |
| `/account/support` | Support center | Ticket list/create/thread | New ticket, attach, reply | Attachment scan/pending | Mobile thread UX |

## Worker Cockpit
| URL | Purpose | Layout / Components | Forms / Actions | States | Responsive |
|---|---|---|---|---|---|
| `/worker/dashboard` | Today cockpit | Online toggle, current job, next action, GPS/network/battery, earnings blockers | Go online/offline, open job, support | Offline/network/GPS denied states | Mobile primary; desktop secondary |
| `/worker/orders` | Assignments | Queue, filters, status, earnings estimate if allowed | Accept/reject/open | No assignments useful state | Mobile cards |
| `/worker/orders/{id}` | Current job | Big lifecycle button, route, address, notes, checklist, proof upload, chat | Arrived/start/complete/proof/support | Loading location, proof upload fail, stale GPS | Sticky bottom action |
| `/worker/wallet` | Earnings/payout readiness | Settlement states, blocked reasons, paid history | Open payout profile, support | No wallet balance unless real | Mobile summary cards |
| `/worker/payout-profile` | Payout setup | Identity/tax/bank/compliance checklist | Submit/update evidence | Pending/rejected reasons | Stepper |
| `/worker/calendar` | Availability | Calendar/slots | Set availability | Conflicts | Mobile day list |
| `/worker/support` | Worker support | Tickets/chat | Contact dispatcher/support | Emergency/urgent path | Mobile chat |

## Partner Portal
| URL | Purpose | Layout / Components | Forms / Actions | States | Responsive |
|---|---|---|---|---|---|
| `/partner` | Partner dashboard | Orders, capacity, settlement, docs, support | Accept orders, update capacity | Onboarding incomplete blockers | Desktop/tablet first |
| `/partner/catalog` | Services/menu | Catalog table/cards | Add/edit item, pause item | Moderation/pending | Mobile editable cards |
| `/partner/orders/{id}` | Order context | Customer/order details, pickup/delivery, notes, proof | Accept/prepare/ready/support | Cancellation/late states | Tablet kitchen mode |
| `/partner/settlements` | Partner finance | Settlement entries/docs | Download/request support | Pending/reconciled | Desktop table |

## Admin OS
| URL | Purpose | KPIs / Widgets | Tables / Actions | Permissions | Workflow |
|---|---|---|---|---|---|
| `/admin` | Operations command center | Launch blockers, active orders, dispatch, finance, support, security | Drilldowns, run checks | owner/ops | Monitor → investigate |
| `/admin/dispatch-center` | Assignment control | Pending dispatch, available workers, SLA risk | Assign/reassign/escalate | dispatch.* | Triage → assign → monitor |
| `/admin/orders-hub` | Order lifecycle | Stuck orders, proof pending, disputes | Change state only via valid actions | orders.manage | Investigate → action |
| `/admin/workers` | Workforce | Eligibility, docs, online status, performance | Review/suspend/contact | workforce.* | Onboard → monitor |
| `/admin/partners` | Partner ops | Capacity, acceptance, docs, settlements | Approve/pause/catalog | partner.manage | Onboard → operate |
| `/admin/customers` | Customer ops | Orders, support, risk | View/support/restrict | customer.manage | Support safely |
| `/admin/catalog` | Services/scenarios | Readiness by scenario | Publish/pause/edit | catalog.manage | Govern offerings |
| `/admin/payments` | Payment control | Auth/capture/refund/webhook failures | Capture/refund/reconcile | finance.* | Money ops with audit |
| `/admin/payouts` | Payout control | Ready/blocked/reviewed | Approve/batch/export | payouts.* | Maker-checker |
| `/admin/accounting` | Accounting | Invoice/export/reconciliation | Export/close | accounting.* | Period close |
| `/admin/compliance` | Legal/compliance | Open reviews, docs, incidents | Review/assign/export | compliance.* | Evidence trail |
| `/admin/security` | Security | RBAC, 2FA, audit, scanner | Role/access/incident actions | security.* | Least privilege |
| `/admin/analytics` | Business intelligence | Revenue/order/SLA/quality metrics | Filter/export | analytics.view | Learn and improve |
| `/admin/support-center` | Support ops | SLA, queue, priority, reopen | Assign/reply/escalate | support.* | Resolve cases |
| `/admin/ai` | AI control | Suggestions, confidence, human approvals | Approve/reject suggestion | ai.approve | Human-in-loop |


---
**Status:** Draft product design authority for owner review.  
**Scope:** Documentation only; no production behavior change.  
**Caveat:** Legal/accounting/privacy items are planning guidance and require qualified Norwegian/EU professional review.
