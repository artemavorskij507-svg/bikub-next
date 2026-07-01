# BiKuBe Admin OS Spec

Status: planning revision  
Date: 2026-06-19

## Purpose

The Filament admin is the internal operating system for BiKuBe. It must help operators make correct decisions, not decorate CRUD.

## Current Admin Surfaces

Evidence from code:

- `Dashboard`
- `OperationsCommandCenter`
- `OrdersHub`
- `DispatchCenter`
- `LiveOperationsMap`
- `FinanceControl`
- `SupportCenter`
- `PeopleWorkforce`
- `ServicesCatalog`
- `ContentCms`
- `SystemSecurity`
- payment/payout/map/platform/theme/settings pages
- resources for orders, service scenarios, public site pages, CMS, SEO, worker profiles/applications/documents, payout profiles/reviews, billing, payment records, support tickets and security artifacts.

## Operator Workflows

| Role | Primary screens | Required behavior |
| --- | --- | --- |
| Owner/admin | Dashboard, command center, all modules | Sees launch blockers and owner decision queue. |
| Dispatcher | Dispatch, orders, workers, support context | Assigns only eligible workers; no fake ETA/GPS. |
| Workforce manager | People/workforce, worker applications/documents | Reviews onboarding, private docs and approval events. |
| Finance | Finance control, billing, payment records, settlements | Sees fail-closed payment/payout blockers. |
| Support | Support center, linked orders/customer/worker context | Handles issues without leaking private notes. |
| Content manager | CMS/public site/service catalog | Drafts pages without publishing fake readiness claims. |
| Security/compliance | System security, audit, evidence | Reviews incidents, exports and retention. |

## P0 Admin Gaps

- daily pilot board and owner decision queue;
- order lifecycle/event timeline;
- dispatch checklist with reject/reassign path;
- finance disabled-action consistency;
- service scenario publish checklist;
- public content safety flags;
- worker onboarding progress and contract/eID/manual review statuses.

## Acceptance Criteria

- every metric is backed by a model/query or explicitly marked setup/blocked;
- all operational state changes go through domain services/events;
- normal users cannot see dev/debug/security tools;
- disabled states explain the exact blocker;
- no admin action creates fake paid, completed, assigned, GPS or payout state.

## Admin OS Launch Workflows

| Workflow | Operator starts at | Must see | Must not allow |
| --- | --- | --- | --- |
| New request triage | Orders Hub | Service, addresses, intake fields, payment disabled state | Fake payment capture or auto assignment. |
| Dispatch assignment | Dispatch Center | Eligible workers, status, notes, manual checklist | Assignment to unapproved worker. |
| Worker onboarding | People Workforce | Application, documents, reviews, approval blockers | Cockpit access for unapproved worker. |
| Finance review | Finance Control | Quote, invoice, payment/payout blockers | Mark paid/payout without evidence. |
| Support exception | Support Center | Linked order/worker/customer context | Exposure of private notes to public users. |
| Security review | System Security | Incidents, exports, access review | Untracked evidence download. |

## Dashboard Widgets To Consider

| Widget | Purpose | Mutation? |
| --- | --- | --- |
| P0 readiness tracker | Shows copy, field, SOP and provider blockers | No |
| Owner decision queue | Lists unresolved owner/legal/accounting decisions | No |
| Payment/payout blockers | Shows fail-closed provider state | No |
| Worker onboarding queue | Shows applications/documents needing review | Review actions only after approved task |
| Public page honesty checklist | Links to audit evidence | No |

## Risks

- Admin UI can look complete while production gates are still closed.
- Finance users may misread draft invoices or payment records as paid.
- Dispatchers may need extra data for bulky/classifieds jobs.
- Security pages may expose too much to normal admins unless roles stay strict.

## Owner Decisions

1. Approve whether readiness widgets are required before P0 pilot.
2. Approve dispatch SOP before any reassignment/checklist implementation.
3. Approve finance disabled-label wording from `CMPAAA-147`.
4. Confirm dev/debug tools remain hidden from normal users.
