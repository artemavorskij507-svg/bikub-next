# BiKuBe Hermes Onboarding Summary

**Project:** BiKuBe / Bikubi OS  
**Document Type:** Master blueprint package  
**Status:** Draft for Owner Review  
**Last Updated:** 2026-06-19  
**Prepared by:** Hermes with specialist subagents  

## Purpose
This document lets future Hermes agents onboard quickly and continue safely.

## Project Summary
BiKuBe / Bikubi OS is a Laravel/Filament local services OS for Narvik/Ballangen. It aims to coordinate public service requests, orders, dispatch, workers/partners, tracking, completion proof, payments, payouts, accounting, support, CMS, analytics, legal/compliance, and security governance.

## Current Production Context
- Server app path: `/var/www/bikube-next`.
- Stack: Laravel 13, PHP 8.4, Filament 5, Postgres, Redis, Vite/Tailwind, Horizon/Pulse/Reverb/Sanctum.
- Use SSH pattern provided by owner through WSL/Ubuntu.
- Read-only first. Do not edit production code, DB, packages, nginx, systemd, `.env`, or migrations without explicit owner approval.

## Known Issues
- `/register` returns 500: missing Fortify register view/response binding likely.
- `/forgot-password` returns 500: missing Fortify password reset request view/response binding likely.
- `/admin/payout-provider-settings` has permission/menu mismatch for current admin user.
- Production working tree has many pre-existing uncommitted changes; protect them before implementation.

## Document Map
1. `BIKUBE_MASTER_BLUEPRINT.md` — top-level synthesis.
2. `BIKUBE_NORWAY_LEGAL_COMPLIANCE_RESEARCH.md` — Norway/EU compliance research and caveats.
3. `BIKUBE_FINISHED_PRODUCT_SPEC.md` — target finished product.
4. `BIKUBE_MODULE_MAP.md` — module matrix and gaps.
5. `BIKUBE_PAGE_INVENTORY.md` — public/account/worker/admin page inventory.
6. `BIKUBE_CONTRACTS_AND_ESIGN_PLAN.md` — contract and e-sign matrix.
7. `BIKUBE_INTEGRATION_BLUEPRINT.md` — provider/integration plan.
8. `BIKUBE_ADMIN_OS_TARGET_ARCHITECTURE.md` — Admin OS target IA and roles.
9. `BIKUBE_IMPLEMENTATION_ROADMAP.md` — staged roadmap.
10. `BIKUBE_RISK_REGISTER.md` — risk register.
11. `BIKUBE_HERMES_ONBOARDING_SUMMARY.md` — this handoff.

## How To Work Safely
- Start with `git status --short` and preserve owner changes.
- Use `php artisan about`, `route:list`, `migrate:status` read-only commands only unless owner approves changes.
- Never create fake orders/users/payments in production.
- Do not expose `.env` secrets or private evidence.
- Mark legal/accounting statements as needing professional review.
- For implementation, propose plan first and wait for approval.

## Recommended Next Step
Ask owner approval to implement P0 auth fixes only. Before editing: create backup/branch or patch plan, inspect Fortify provider/views, write minimal change, validate routes, and report real outputs.


---

## Review Status

**Status:** Draft for owner review.  
**Production Use:** Not approved until owner review and required professional review are complete.  
**Safety:** Documentation-only deliverable; no migrations, DB writes, package installs, system edits, or production code edits are authorized by this blueprint.


**Final Label:** BIKUBE MASTER BLUEPRINT READY FOR OWNER REVIEW
