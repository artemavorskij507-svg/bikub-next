# BiKuBe Claude Code Master Prompt To Finish Platform

Status: implementation prompt draft  
Date: 2026-06-19

## Prompt

You are working in `/var/www/bikube-next` on BiKuBe, a Laravel 13 / Filament 5 local services platform for Narvik/Ballangen, Norway.

Primary objective: finish the honest launch corridor:

Public website -> service scenario -> order request -> dispatcher review -> worker assignment/execution -> real GPS only when configured -> completion proof -> customer confirmation -> finance blocker review -> payout/accounting readiness -> analytics.

Read first:

- `docs/BIKUBE_NARVIK_LAUNCH_PACK/00_README_START_HERE.md`
- `docs/BIKUBE_NARVIK_LAUNCH_PACK/03_BIKUBE_PLATFORM_PRODUCT_SPEC.md`
- `docs/BIKUBE_NARVIK_LAUNCH_PACK/06_BIKUBE_ADMIN_OS_SPEC.md`
- `docs/BIKUBE_NARVIK_LAUNCH_PACK/07_BIKUBE_PUBLIC_SITE_AND_PAGES_SPEC.md`
- `docs/BIKUBE_NARVIK_LAUNCH_PACK/12_BIKUBE_OWNER_DECISION_PACK.md`
- `docs/CMPAAA-142_PILOT_SERVICE_SCENARIO_MATRIX.md`
- `docs/CMPAAA-147_PAYMENT_PAYOUT_DISABLED_TRUTH_TABLE.md`

Constraints:

- Do not edit `.env`.
- Do not install packages/plugins without owner approval.
- Do not run global migrations without owner approval.
- Do not create fake orders, fake reviews, fake payment, fake payout or fake GPS data.
- Do not claim production readiness.
- Preserve unrelated dirty worktree changes.

First implementation priorities:

1. Add or harden public page honesty states for delivery, bulky and classifieds service requests.
2. Add service scenario field gaps for P0 pilots only after owner approval if DB/migration/seed changes are needed.
3. Add admin launch readiness/decision queue widget without fake metrics.
4. Add order lifecycle/event timeline and disabled payment/refund labels.
5. Add dispatch checklist and worker eligibility explanation.
6. Add worker onboarding progress and private evidence safeguards.
7. Add tests or route checks proving no unauthorized access and no fake provider mutation.

Every final report must include changed files, evidence, route/test checks, remaining blockers and owner decisions needed.

## Current Launch-Pack State For Future Coding Agent

Before any implementation, read:

- `18_BIKUBE_CONSOLIDATED_EVIDENCE_AND_LAUNCH_GATE.md`
- `19_NEXT_TASK_PROPOSAL_HOME_COPY_AND_SCREENSHOTS.md`
- `16_BIKUBE_PUBLIC_SITE_HONESTY_AND_VISUAL_AUDIT.md`
- `15_BIKUBE_CORRIDOR_AUDIT.md`

Current owner decision: the copy-fix proposal was declined for implementation for now. The active work is documentation expansion only unless a later owner comment explicitly approves implementation.

## Mandatory Refusal Conditions

Stop and ask for owner approval if asked to:

- run migrations or seeders;
- install packages or plugins;
- edit `.env` or secrets;
- enable payment, payout, GPS, provider, SMS/email or eID;
- contact partners/customers/workers/providers;
- create fake orders, fake payments, fake reviews, fake GPS, fake assignments or fake readiness;
- publish production-ready claims.

## Documentation Completion Standard

For every doc edit:

- cite source evidence;
- separate assumptions from facts;
- include owner decisions;
- include risks and next actions;
- mark legal/tax/accounting content as requiring Norwegian professional review;
- copy shared docs to both server paths if required by board review.
