# BiKuBe Narvik Launch Pack

Status: first complete planning revision  
Date: 2026-06-19  
Issue: CMPAAA-151  
Scope: Narvik/Ballangen local services launch operating pack

## Purpose

This folder is the owner-facing and operator-facing launch pack for turning BiKuBe into a real local services operating system in Narvik/Ballangen.

It maps the platform from public service pages to order intake, dispatch, worker execution, completion proof, customer confirmation, payment/payout readiness, accounting gates and analytics.

## Current Truth

BiKuBe has meaningful platform foundations in code:

- public routes for home, service pages, delivery category and order request forms;
- customer account routes for orders, billing, support and completion proof decisions;
- worker cockpit routes for assignments, milestones, location pings, payout profile and support;
- Filament admin pages/resources for command center, service catalog, orders, dispatch, finance, support, workforce, public site, security and CMS;
- payment/payout models and provider-disabled services;
- worker onboarding, documents and evidence policy documents.

BiKuBe is not production-ready until the owner approves legal, accounting, provider, operations and production gates listed in this pack.

## Document Index

| File | Purpose |
| --- | --- |
| `01_BIKUBE_NARVIK_BUSINESS_PLAN.md` | Business model, launch wedge, operating assumptions and KPI map. |
| `02_OFFICIAL_NORWAY_STARTUP_CHECKLIST.md` | Norway launch checklist and human approval gates. |
| `03_BIKUBE_PLATFORM_PRODUCT_SPEC.md` | End-to-end product contract from public page to payout/accounting. |
| `04_BIKUBE_MODULE_MAP.md` | Modules, current code evidence and status. |
| `05_BIKUBE_INTEGRATIONS_ROADMAP.md` | Provider/integration roadmap with disabled states. |
| `06_BIKUBE_ADMIN_OS_SPEC.md` | Filament Admin OS operator spec. |
| `07_BIKUBE_PUBLIC_SITE_AND_PAGES_SPEC.md` | Public pages, CTAs and honesty rules. |
| `08_BIKUBE_ACCOUNTS_AND_PORTALS_SPEC.md` | Customer, worker and future partner portal spec. |
| `09_BIKUBE_FILAMENT_PLUGIN_AND_WIDGET_MATRIX.md` | Filament plugin/widget decision matrix. |
| `10_BIKUBE_SECURITY_AND_COMPLIANCE_BASELINE.md` | Security, evidence, GDPR and audit baseline. |
| `11_BIKUBE_CLAUDE_CODE_MASTER_PROMPT_TO_FINISH_PLATFORM.md` | Implementation prompt for the next coding agent. |
| `12_BIKUBE_OWNER_DECISION_PACK.md` | Decisions the owner must make before launch work proceeds. |
| `13_BIKUBE_UAT_AND_EVIDENCE_PLAN.md` | What must be proven before accepting launch work. |
| `14_BIKUBE_EXECUTION_ROADMAP.md` | Sequenced owner, visual and engineering work plan. |
| `15_BIKUBE_CORRIDOR_AUDIT.md` | Валера engineering corridor audit and route/model evidence. |
| `16_BIKUBE_PUBLIC_SITE_HONESTY_AND_VISUAL_AUDIT.md` | Артём public-site honesty, visual and accessibility audit. |
| `17_PUBLIC_SITE_SCREENSHOT_CAPTURE_PLAN.md` | Screenshot capture plan for public UAT evidence. |
| `18_BIKUBE_CONSOLIDATED_EVIDENCE_AND_LAUNCH_GATE.md` | Поплавок consolidation of child evidence and launch gates. |
| `19_NEXT_TASK_PROPOSAL_HOME_COPY_AND_SCREENSHOTS.md` | Declined narrow next-task proposal retained for history. |
| `20_BIKUBE_NARVIK_FULL_LAUNCH_PACK.md` | Owner-facing consolidated master launch pack. |
| `21_REVIEW_20_VS_01_19_OWNER_GAPS.md` | Поплавок review of `20` against `01-19`, owner decisions and exact gaps. |

## Evidence Used

Inspected in this heartbeat:

- `routes/web.php`
- `docs/runtime/BIKUBE_NEXT_RUNTIME_INVENTORY.md`
- `docs/CMPAAA_010_PILOT_IMPLEMENTATION_BACKLOG.md`
- `docs/CMPAAA-142_PILOT_SERVICE_SCENARIO_MATRIX.md`
- `docs/CMPAAA-147_PAYMENT_PAYOUT_DISABLED_TRUTH_TABLE.md`
- `docs/BIKUBE_ADMIN_OS_ARCHITECTURE.md`
- `docs/BIKUBE_LEGAL_COMPLIANCE_FRAMEWORK.md`
- `app/Models/*`
- `app/Filament/Pages/*`
- `app/Filament/Resources/*`

## Operating Rule

No document in this pack authorizes `.env` edits, package/plugin installs, migrations, production provider setup, real partner/customer/worker contact, fake orders, fake reviews, fake payments, fake GPS, fake payout state or production-ready claims.

## Current Next Gate

Child evidence has been received and consolidated. The owner declined implementation/copy-fix/screenshot work for now and approved only production-grade documentation expansion. No implementation is authorized from this document.
