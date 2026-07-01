# Next Task Proposal: Home Copy Honesty Fixes And Screenshot Evidence

Status: declined/deferred by owner; retained for history  
Date: 2026-06-19  
Parent issue: CMPAAA-151

## Purpose

Prepare the smallest safe next task after launch-pack consolidation. This proposal does not authorize code changes, screenshot capture, migrations, package installs, provider work, payment/payout changes, evidence/export mutation, production claims or external contact.

## Proposed Task Title

Fix BiKuBe home-page honesty copy and capture public screenshot evidence

## Recommended Assignee

Валера for the two Blade copy fixes and screenshot capture execution, with Артём available to review visual/accessibility evidence after screenshots are produced.

This should be one controlled child task, not multiple parallel tasks, because the approved scope is narrow and should avoid reopening broad implementation work.

## Scope

### 1. Fix two home-page honesty copy blockers

Source evidence: `16_BIKUBE_PUBLIC_SITE_HONESTY_AND_VISUAL_AUDIT.md`.

| File | Current issue | Required outcome |
| --- | --- | --- |
| `resources/views/public/home.blade.php` | Worker-facing copy claims `быстрые выплаты` / quick payouts. | Replace with neutral wording such as manual verification, compliance review or onboarding review. |
| `resources/views/public/home.blade.php` | Benefit card claims online payment without disabled/coming-soon wording. | Replace with `Payment coming soon`, `Payment in development`, or equivalent manual-payment wording. |

The implementation must not add any new claims about payment readiness, payout speed, guaranteed ETA, GPS readiness, worker assignment, partner availability, fake reviews, fake counters or production launch readiness.

### 2. Verify the changed copy

Minimum verification:

- inspect the changed lines in `resources/views/public/home.blade.php`;
- run a route smoke check for `/`;
- search public Blade files for the forbidden phrases fixed in this task;
- confirm no `.env`, migration, package, provider, payment, payout, evidence/export or business-state changes occurred.

### 3. Capture public screenshot evidence

Use `17_PUBLIC_SITE_SCREENSHOT_CAPTURE_PLAN.md` after the copy fixes pass.

Required screenshot evidence:

- desktop and mobile home page;
- desktop and mobile delivery category;
- desktop and mobile classifieds;
- desktop and mobile food service page;
- desktop and mobile worker application page;
- desktop service request form if route data is available without fake order creation.

Store evidence under:

`docs/BIKUBE_NARVIK_LAUNCH_PACK/evidence/screenshots/`

Create:

`docs/BIKUBE_NARVIK_LAUNCH_PACK/evidence/screenshots/_INDEX.md`

The screenshot index must list viewport, route, filename, capture date and any visible issues.

## Explicitly Out Of Scope

- migrations;
- seeders;
- package/plugin installs;
- `.env` edits;
- payment provider setup;
- payout provider setup;
- payment, payout, evidence or export mutation;
- fake orders;
- fake GPS pings;
- fake worker assignment;
- fake payment or payout state;
- public launch claims;
- external partner/customer/worker contact;
- service scenario field additions;
- dispatch reassignment/checklist implementation;
- admin readiness widget implementation.

## Acceptance Criteria

- The two home-page forbidden claims are removed or replaced with honest disabled/manual-review wording.
- No new forbidden claim is introduced.
- Screenshot evidence is captured and indexed, or capture blockers are documented with exact commands/errors.
- Final report includes changed files, route checks, search checks, screenshot paths and remaining launch blockers.

## Owner Approval Needed

Owner declined this proposed implementation scope for now and requested documentation expansion only. A new owner approval is required before any copy fix, screenshot capture or child task begins.
