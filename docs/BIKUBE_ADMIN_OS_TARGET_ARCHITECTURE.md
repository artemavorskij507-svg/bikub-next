# BiKuBe Admin OS Target Architecture

**Project:** BiKuBe / Bikubi OS  
**Document Type:** Master blueprint package  
**Status:** Draft for Owner Review  
**Last Updated:** 2026-06-19  
**Prepared by:** Hermes with specialist subagents  

## Vision
Admin OS is the operational cockpit for running BiKuBe honestly: every metric is real, every blocker is visible, every sensitive action is permissioned and audited.

## Navigation Groups
| Group | Pages / Capabilities |
|---|---|
| Operations | Command center, launch blockers, readiness, KPIs, exceptions |
| Dispatch | Dispatch center, live map, order board, zones, routes, assignment queue |
| Orders | Orders resource, order hub, trackers, completion proof, disputes |
| People | Customers, worker profiles, worker applications, workforce readiness |
| Partners | Partner portal/admin, partner agreements, catalogs, capacity, payouts |
| Workers | Documents, payout profiles, payout reviews, schedule, eligibility |
| Customers | Accounts, orders, billing, support context |
| Catalog | Service categories, scenarios, fields, pricing rules |
| CMS | Public pages, service pages, SEO, translations, preview/publish |
| Finance | Finance control, billing docs, payment records, refunds, reconciliation |
| Accounting | VAT/accounting export, period close, invoice/credit notes, audit docs |
| Payments | Provider settings, webhooks, payment readiness, disabled/live controls |
| Payouts | Provider settings, settlements, payout reviews, manual bank review |
| Legal & Compliance | Contracts, terms versions, compliance checklists, policies |
| Security | RBAC, 2FA, audit log, file scanner, incidents, access reviews |
| Analytics | Orders, conversion, dispatch SLA, worker reliability, finance, support |
| Support | Support center, tickets, attachments, SLA/escalation |
| System | Platform settings, health, queues, cache, integrations |
| Dev/Debug hidden | Horizon/Pulse/log viewer/dev tools hidden or restricted |

## Page Pattern
Every admin page should show: purpose, posture, KPIs/readiness, queues, selected record context, timelines/evidence, real actions, disabled action explanations, audit trail.

## Role Access Matrix
| Role | Access |
|---|---|
| Owner break-glass | Full but monitored; 2FA/passkey; reason required for high-risk actions |
| Ops admin | Operations/orders/dispatch/support overview |
| Dispatcher | Dispatch/order assignment/live map, no finance/security settings |
| Finance admin | Billing/payments/settlements/payout review, no security override |
| Payout reviewer | Specific identity/tax/compliance review queues |
| Workforce manager | Worker applications/docs/profiles/eligibility |
| Support agent | Tickets/context, limited private attachments |
| Content manager | CMS/service pages/SEO/translations |
| Security admin | Security governance/audit/incidents/RBAC review |
| Read-only auditor | Read-only exports with approval/audit |

## Dashboard KPIs
Orders today, pending dispatch, active workers, assigned tasks, stuck orders, payment blockers, payout blockers, support SLA, open security incidents, service readiness, worker eligibility, failed webhooks, queue backlog.

## Disabled Actions
Actions involving real money, BankID, provider payouts, refunds, route optimization, fake GPS, or unreviewed legal flows must be disabled with explicit explanation until integrations/reviews are complete.


---

## Review Status

**Status:** Draft for owner review.  
**Production Use:** Not approved until owner review and required professional review are complete.  
**Safety:** Documentation-only deliverable; no migrations, DB writes, package installs, system edits, or production code edits are authorized by this blueprint.


**Final Label:** BIKUBE MASTER BLUEPRINT READY FOR OWNER REVIEW
