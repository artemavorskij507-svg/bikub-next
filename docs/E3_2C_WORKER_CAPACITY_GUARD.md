# E3.2C Worker Capacity + Active Job Guard

Status: implemented and verified read-only against live data. No DispatchAssignment or DispatchEvent rows were created or mutated while producing this document.

## What changed

| File | Change |
|---|---|
| `app/Services/Workers/WorkerEligibilityService.php` | New `hasActiveJob(User $user): bool` — true if the worker holds any `DispatchAssignment` with status `assigned` or `accepted`, on **any** order. Wired into the existing private `userIsEligibleForScenario()` (one early-return check), so it automatically applies to all three public entry points: `userIsEligible()`, `eligibleForScenario()`, `eligibleForOrder()`. No new status values were introduced — reuses the exact `assigned`/`accepted` values `Order::activeDispatchAssignment()` already keys off. |
| `app/Filament/Pages/DispatchCenter.php` | `workerCandidates()` now looks up each candidate's active assignment (if any) and reports the honest reason `"Worker already has an active job (ORDER-NUMBER)."` ahead of the generic capability-mismatch reason, so the dispatcher sees *why*, not just *false*. |
| `resources/views/filament/pages/dispatch-center.blade.php` | No markup change was needed — the reason string above already flows through the existing `{{ $candidate['reason'] }}` line, and the "Assign worker" button was already correctly gated on `$candidate['eligible']`, which now reflects the new rule automatically. |
| `resources/views/worker/dashboard.blade.php` | Status pill now reads "Online · Busy" / "Online · Waiting" / "Offline" instead of just the lifecycle-state title, so presence is legible independent of job state. When an active order exists, a small persistent link to it (`#main-cta`'s order number) is added next to the status pill — visible regardless of scroll position. The bottom-sheet subtitle gains a second line: `Order {number} · order status: {status} · assignment: {status}` when a job is active. |

**`DispatchEngine.php` was not touched** — the fix lives entirely in `WorkerEligibilityService`, which `DispatchEngine::assign()` already calls (`app(WorkerEligibilityService::class)->userIsEligible($worker, $order)`). This means the guard is enforced at the **service layer**, not just hidden in the UI — a dispatcher cannot bypass it by calling `assign()` directly.

## Why `DispatchEngine::eligibleWorkers()` still shows 1

That method calls `User::isEligibleWorker()` directly (approved + online/available only) — it never went through `WorkerEligibilityService` and is used solely for the generic "eligible workers online" KPI count, not for any specific-order assignability decision. It is unaffected by this fix by design; touching it was outside the stated allowed-focus list and not required to close the actual gap (which lived in the order-specific eligibility check, now fixed).

## Live verification (read-only, no mutations)

- `hasActiveJob(keks)` → **true** (worker has assignment id 1 *and* id 2 simultaneously — see note below).
- `userIsEligible(keks, ORD-1782485323-8625)` → **false** (the order they're already on).
- `userIsEligible(keks, ORD-1782487996-6464)` → **false** (a different, unrelated reserved order found live on the server — confirms the rule blocks *new* assignments generally, not just re-assignment to the same order).
- Simulated the exact `DispatchCenter::workerCandidates()` logic against `ORD-1782487996-6464`: `eligible=false`, `reason="Worker already has an active job (BKB-260620-H0DLWH)."` — the admin panel will show this honest message.

**Note on the displayed order number:** `keks` currently holds two simultaneous active assignments — the pre-existing stale one (`id=1`, `BKB-260620-H0DLWH`, from June 20–21) and the one created during E3.2B (`id=2`, `ORD-1782485323-8625`). The query has no explicit `ORDER BY`, so it surfaces the lower id (`id=1`) first in the reason text. This is cosmetic, not a correctness bug — the boolean block is correct regardless of which active job is named. Both assignments are untouched, per the hard rule.

## Confirmed not done

- No new `DispatchAssignment` row created (count for `keks` unchanged at 2: the pre-existing `id=1` and `id=2`).
- No new `DispatchEvent` row created.
- Assignment `id=1` and `id=2` were not mutated, cancelled, or completed.
- No capture, refund, payout, proof, or completion action of any kind.
- No worker presence was faked — `keks`'s online status was already set by the real worker action in E3.2B and was not touched here.
