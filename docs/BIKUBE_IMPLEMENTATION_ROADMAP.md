# BiKuBe Implementation Roadmap

**Project:** BiKuBe / Bikubi OS  
**Document Type:** Master blueprint package  
**Status:** Draft for Owner Review  
**Last Updated:** 2026-06-19  
**Prepared by:** Hermes with specialist subagents  

## P0 Critical Broken Things
| Task | Likely Files | DB Changes | Risk | Validation | Approval |
|---|---|---|---|---|---|
| Fix `/register` 500 | `app/Providers/FortifyServiceProvider.php`, `resources/views/auth/register.blade.php` | No | Low/med | GET `/register`, feature test | Owner |
| Fix `/forgot-password` 500 | Fortify provider + auth view | No | Low/med | GET `/forgot-password` | Owner |
| Fix payout provider settings permission/menu | `PayoutProviderSettings.php`, role seeder/permissions | Maybe seeder only | Medium | login + `/admin/payout-provider-settings` | Owner/finance |
| Route smoke checks | tests/commands/docs | No | Low | public/admin/worker/account statuses | Owner |

## P1 Pilot Readiness Narvik
- Confirm service scenarios and request forms for groceries, meals, moving, personal-task, tow, social-help.
- Harden OrderEngine state transitions/events.
- Manual dispatch flow with assignment/reassignment and worker acceptance.
- Worker cockpit mobile lifecycle actions and GPS permission states.
- Completion proof checklist/photo policy (only after private media/scanner/retention rules).
- Support flow linked to orders/workers/payments.
- Admin readiness dashboard and exception queues.

## P2 Real Payments / Accounting / BankID
- Vipps/MobilePay sandbox integration, webhook signature, idempotency, capture/refund rules.
- Billing documents, VAT/accounting export, reconciliation.
- Worker/partner settlement and manual-bank payout control.
- BankID/eID worker verification and high-risk admin step-up.
- Contracts/e-sign provider selection and template storage.

## P3 Partner / Worker Scaling
- Partner portal and partner agreements.
- Worker eligibility matrix, expiring docs, training/readiness.
- Partner catalog/menu/capacity for food/groceries.
- SLA/escalation and support analytics.

## P4 Marketplace / Automation
- Classifieds moderation and service tie-ins.
- Automated matching/routing proposals.
- Dynamic pricing, subscriptions, recurring services.
- Advanced analytics and demand forecasting.

## P5 Mobile / App Layer
- Worker PWA hardening or native app wrapper.
- Customer push/tracker experience.
- Offline/retry flows.
- Mobile camera/proof pipeline.

## Acceptance Criteria Pattern
Every implementation task must define: route/status verification, no new 500s, no DB writes unless migration approved, audit events for sensitive actions, role permissions verified, rollback path, and owner approval for production-impacting changes.


---

## Review Status

**Status:** Draft for owner review.  
**Production Use:** Not approved until owner review and required professional review are complete.  
**Safety:** Documentation-only deliverable; no migrations, DB writes, package installs, system edits, or production code edits are authorized by this blueprint.


**Final Label:** BIKUBE MASTER BLUEPRINT READY FOR OWNER REVIEW
