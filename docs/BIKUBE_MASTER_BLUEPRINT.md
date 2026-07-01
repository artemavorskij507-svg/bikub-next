# BiKuBe Master Blueprint

**Project:** BiKuBe / Bikubi OS  
**Document Type:** Master blueprint package  
**Status:** Draft for Owner Review  
**Last Updated:** 2026-06-19  
**Prepared by:** Hermes with specialist subagents  

## Executive Summary
BiKuBe / Bikubi OS is a local services operating system for Narvik/Ballangen, Norway. It should operate as a trust-first platform that connects customers, local workers, partners, dispatchers, finance, support, and compliance in one auditable flow:

`Landing → Service Scenario → Checkout/Form → Order Engine → Payment/Reservation → Dispatcher → Worker/Partner Assignment → Tracker → Completion Proof → Client Confirmation → Payout → Accounting → Analytics`.

The current Laravel/Filament application already contains substantial foundations: service scenarios, orders, pricing, dispatch, worker cockpit, payment/payout readiness, support, CMS, security governance, completion proof, and Admin OS pages. The next major implementation work should not start until owner approves this blueprint and the legal/accounting unknowns are reviewed.

## What Was Inspected
- `routes/web.php`, `routes/api.php` via `php artisan route:list` and file inventory.
- `app/Models`, `app/Http/Controllers`, `app/Services`, `app/Filament`.
- `resources/views`, public pages, admin pages, worker cockpit pages, account/customer routes.
- `database/migrations`, `config`, `docs`, runtime logs.
- Safe production commands: `git status --short`, `git log --oneline -20`, `php artisan about`, `php artisan route:list`, `php artisan migrate:status`, `find docs -maxdepth 2 -type f`, `tail -n 200 storage/logs/laravel.log`.
- Browser/runtime checks for public, admin, worker pages.

## Subagents Used
Real subagents were used for: Product Manager, Norwegian Market Research, Software Architect, Backend Architect, Workflow Architect, Legal Compliance Checker, Compliance Auditor, Data Privacy Officer, UX Architect, UI Designer, Security Architect, Agentic Identity & Trust Architect, Accounts Payable, Bookkeeper/Controller, Pricing Analyst, Filament Optimization Specialist, SRE, Evidence Collector, Reality Checker, Technical Writer.

## Biggest Current Facts
- App path: `/var/www/bikube-next`.
- Stack: Laravel 13.14, PHP 8.4.22, Filament 5.6, Livewire 4.3, Postgres, Redis, database queue, nginx/PHP-FPM.
- Environment: production, debug off.
- Migrations: all listed migrations are `Ran`.
- Git: branch `main` is ahead of origin and working tree has many pre-existing uncommitted changes.
- Routes: 234 routes.
- Known issues: `/register` 500, `/forgot-password` 500, `/admin/payout-provider-settings` authenticated permission/menu mismatch.

## Strategic Product Position
BiKuBe should launch as a manually operated, evidence-backed local-services OS before becoming a heavily automated marketplace. Best Narvik/Ballangen pilot categories: grocery delivery, prepared meals, moving/helping hands, personal errands, handyman-light, eco/waste transport with restrictions, roadside/towing with partner verification, worker/partner onboarding, support, billing, and completion proof.

## Immediate P0 Tasks
1. Fix Fortify `/register` response/view binding or intentionally disable public registration routes.
2. Fix Fortify `/forgot-password` response/view binding or intentionally disable password reset route.
3. Resolve `/admin/payout-provider-settings` permission mismatch (`admin.payouts.provider_settings` vs finance-provider permission naming).
4. Add route smoke checks for public/auth/admin/worker/account core pages.
5. Confirm no real payments/payouts are enabled until provider/webhook/reconciliation/legal/accounting gates are approved.

## Recommended First Implementation Task
After owner approval: fix public auth reliability (`/register`, `/forgot-password`) with a minimal, reversible Fortify view binding patch and route smoke tests. This is lower-risk than payment/dispatch changes and removes public 500s.

## Supporting Documents
- `BIKUBE_NORWAY_LEGAL_COMPLIANCE_RESEARCH.md`
- `BIKUBE_FINISHED_PRODUCT_SPEC.md`
- `BIKUBE_MODULE_MAP.md`
- `BIKUBE_PAGE_INVENTORY.md`
- `BIKUBE_CONTRACTS_AND_ESIGN_PLAN.md`
- `BIKUBE_INTEGRATION_BLUEPRINT.md`
- `BIKUBE_ADMIN_OS_TARGET_ARCHITECTURE.md`
- `BIKUBE_IMPLEMENTATION_ROADMAP.md`
- `BIKUBE_RISK_REGISTER.md`
- `BIKUBE_HERMES_ONBOARDING_SUMMARY.md`


---

## Review Status

**Status:** Draft for owner review.  
**Production Use:** Not approved until owner review and required professional review are complete.  
**Safety:** Documentation-only deliverable; no migrations, DB writes, package installs, system edits, or production code edits are authorized by this blueprint.


**Final Label:** BIKUBE MASTER BLUEPRINT READY FOR OWNER REVIEW
