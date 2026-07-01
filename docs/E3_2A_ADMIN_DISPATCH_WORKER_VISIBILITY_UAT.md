# E3.2A Admin Dispatch + Worker Visibility UAT

Status: implementation complete, live end-to-end assignment UAT partially blocked by an honest, non-code condition (zero online-eligible workers). No fake worker presence was created to work around this.

## What changed

| File | Change |
|---|---|
| `app/Filament/Pages/DispatchCenter.php` | Eager-loads `items`/`paymentRecords` on the selected order. Adds `dispatchBlockerMessage(Order $order): ?string` — calls the real, private `DispatchEngine::assertDispatchable()` via reflection (read-only; the guard only throws or returns void on every branch, never writes) and surfaces the exact honest blocker message. Exposes `dispatchBlocker` and `selectedPayment` to the view. |
| `resources/views/filament/pages/dispatch-center.blade.php` | New facts: provider reference presence, contact (phone/email) presence, delivery address, item count, order total. New `dc-blocker` banner showing the real guard message when present. "Mark ready" and "Assign worker" buttons are disabled with an explanatory `title` when `dispatchBlocker` is set — UI now warns *before* the click instead of only after. Queue row payment signal gets a distinct "reserved" (green) tone. |
| `app/Http/Controllers/WorkerCockpitController.php` | Adds `items` to the eager-loads in `orders()` and `show()` so item counts render without N+1 queries. |
| `resources/views/worker/orders/partials/order-card.blade.php` | Grocery-scenario orders (`delivery.groceries*`) now show a single "DELIVER TO" row (from `order.metadata.delivery_address`) instead of the irrelevant pickup/drop-off pair built for moving/courier jobs, plus an item count and honest contact-on-file indicator. Non-grocery orders are unchanged. |
| `resources/views/worker/current-job/action-sheet.blade.php` | Adds a clearly visible "Open shopping list" link to `worker.shopping.session` when the order is a grocery scenario **and** the worker has an active assignment (`assigned` or `accepted`) — the same condition `WorkerShoppingController::assertGroceryOrder()` already enforces server-side, so the link only appears when it will actually work. |

No changes to `DispatchEngine.php`, checkout/payment files, Finance Control, migrations, `.env`, or package files.

## Manual assignment mechanism

Unchanged — still exactly one path: `DispatchCenter::assignWorker()` → `DispatchEngine::assign()`. No second assignment mechanism was introduced.

## Live verification performed (read-only probes unless noted)

- `php -l` on all 5 changed files: clean.
- `php artisan optimize:clear`: clean.
- `php artisan route:list | grep -E "dispatch|worker|shopping|assignment"`: all existing routes intact, nothing removed or renamed.
- Located current reserved orders (`payment_status = reserved`) and ran the real `assertDispatchable()` guard via reflection (no DB writes — confirmed empirically in the prior E3.1 QA pass that this is a pure validation call) against the most recent one, `ORD-1782485323-8625`: **eligible** (payment reserved, provider reference present, delivery address present).
- Checked `WorkerProfile` table directly: exactly one worker profile exists (`keks`, `can_deliver = true`, `status = approved`), but their `WorkerAvailability.status = offline`. `eligibleWorkers()` therefore returns zero candidates system-wide right now — not a bug, an honest live-data state.
- Confirmed (via the same `WorkerEligibilityService` call the admin panel uses) that the worker-candidate panel will render this worker with `eligible = false`, reason *"Worker is not online or available."* — proving the new UI's blocker/candidate logic produces the correct, honest message for this exact case.

## Why steps 6–11 of the validation checklist were not completed live

Creating a real `DispatchAssignment` requires `DispatchEngine::assign()` to find at least one eligible worker. The only worker account in the system is currently offline. Per the hard rules ("no fake worker," "no fake dispatch success"), I did not toggle this worker's presence to manufacture a passing test. The assignment path itself was verified as far as it honestly can be without a live online worker:

- `dispatchBlockerMessage()` returns `null` for `ORD-1782485323-8625` → the order itself is not the blocking factor.
- The worker-candidate panel correctly reports the real reason no assignment can proceed.
- `DispatchEngine::assign()`'s duplicate-assignment guard and eligibility check are unchanged — not touched by this work.

**To complete steps 6–11, the worker needs to go online for real** (via `worker/presence/online`, a genuine action by that account), after which a dispatcher can click "Assign worker" in the now-improved UI and the rest of the chain (worker sees order → accept → shopping session) can be exercised end to end without further code changes — all of it already exists and was not modified beyond the visibility improvements above.

## Confirmed not done

No capture, refund, payout, proof/completion, or automatic dispatch. No worker notification was sent or added (none exists in the codebase for dispatch assignment, unchanged from the E3 audit's finding — still a documented gap, not addressed in E3.2A by design).
