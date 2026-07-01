# E3 Dispatch Readiness Audit — Read Only

Status: read-only audit artifact. No code, config, migration, or data changes were made while producing this document.
Date: 2026-06-26
Scope: BiKuBe / bikube-next, grocery delivery (E1 cart → E2/E2.1 checkout+payment → E3 dispatch → D1 worker shopping) chain.
Author note: produced in parallel with `P1 ORDER PAYMENT PAGE UI/UX REDESIGN + E2.1 REGRESSION UAT`. The files that task owns were not opened for editing here and are not referenced as edit targets anywhere below.

## 1. Current dispatch implementation

**Models (exist, mature):**
- `Order` — has `status` (`App\Enums\OrderStatus`), `payment_status` (`App\Enums\PaymentStatus`), `activeDispatchAssignment()`, `dispatchAssignments()`, `dispatchEvents()`, `isDispatchReady()` (checks for a `dispatch.ready` `DispatchEvent`), `canTransitionTo()`.
- `DispatchAssignment` — `order_id`, `assigned_user_id`, `assigned_by_user_id`, `status` (`assigned|accepted|rejected|cancelled`, free-text string, not an enum), `assignment_type` (`manual` used today), timestamps, `notes`, `metadata`.
- `DispatchEvent` — append-only (`UPDATED_AT = null`), `event_type`, `from_status`/`to_status`, `payload`, linked to an assignment optionally.
- `WorkerProfile` — `status` (`approved` gate), capability booleans: `can_deliver`, `can_move`, `can_handle_eco`, `can_do_handyman`, `can_tow`, `can_run_errands`. **No dedicated grocery-shopping capability** — grocery delivery is covered by the generic `can_deliver` flag (scenario keys starting `delivery.` map to `can_deliver`).
- `WorkerAvailability` — `status` (`online|available|offline`, free-text), `last_seen_at`.
- `OrderItem` — has `metadata` used for grocery scan state (`scan_status`, `scanned_price`, `scanned_ean`, `ean_match`, `scanned_at`).

**Services (exist, mature):**
- `App\Services\Dispatch\DispatchEngine` — `listUnassignedOrders()`, `markReadyForDispatch()`, `assign()` (eligibility check + duplicate-active-assignment guard), `unassign()` (requires reason), `recordDispatchEvent()`, `eligibleWorkers()`.
- `App\Services\Workers\WorkerEligibilityService` — maps `ServiceScenario.scenario_key` prefix → required capability flag; checks `User::isEligibleWorker()` (worker profile approved + availability online/available).
- `App\Services\Workers\WorkerOrderWorkflowService` — generic accept/start/arrived-pickup/picked-up/arrived-dropoff/complete state machine for delivery-style orders, ownership-gated via `activeDispatchAssignment()->assigned_user_id`.
- `App\Services\Orders\OrderEngine` — `transitionTo()` enforces `OrderStatus::canTransitionTo()` and writes an `OrderEvent`.
- `App\Http\Controllers\WorkerShoppingController` (D1) — session/scan/updateItem. Gate is **only**: an active `DispatchAssignment` (`assigned`/`accepted`) owned by the requesting worker. It does **not** check `Order.status`, `Order.payment_status`, or that the worker has called `startOrder()` first.

**Routes (confirmed via `route:list`):**
- Admin: `admin/dispatch-center`, `admin/orders-hub`, `admin/orders`, `admin/orders/{record}`.
- Worker cockpit: `worker/dashboard`, `worker/orders`, `worker/orders/{order}`, `.../accept`, `.../start`, `.../arrived-pickup`, `.../picked-up`, `.../arrived-dropoff`, `.../complete`, `.../completion-proof`, `worker/presence/online|offline`, `worker/location-pings`, `worker/notifications*`.
- D1 shopping (already routed): `GET worker/orders/{order}/shopping`, `POST worker/orders/{order}/shopping/scan`, `POST worker/orders/{order}/shopping/items/{item}`.
- No standalone `/api/dispatch/*` JSON API — all dispatch mutation today happens through the Filament `DispatchCenter` Livewire page, not a REST endpoint.

**Filament/admin screens:** `DispatchCenter` (full queue UI: filters `waiting|unassigned|assigned|active|risk|payment|support|completed`; metrics including `payment_not_ready`; per-order panel with worker candidates, assign/unassign, dispatch notes, support-ticket creation, live GPS ping, dispatch event timeline). `OrdersHub`, `OrderBoard`, `OrderTracking`, `LiveOperationsMap`, `FinanceControl` also reference order/payment state but were not the focus of this audit.

**Worker screens:** Worker cockpit dashboard/orders list/order detail drive the generic delivery workflow; D1 shopping session view (`worker.shopping.session`) exists separately and is reachable the moment a `DispatchAssignment` exists, independent of the cockpit workflow state.

**Notification mechanism:** Laravel database notifications are wired for workers (`worker/notifications`, `unreadNotifications()/readNotifications()`, used today by the Support module's `SupportDatabaseNotification`). **No notification class exists for dispatch assignment.** No `Events`/`Listeners`/`Jobs` directory contains anything matching dispatch/assignment/order. Assigning a worker today produces a `DispatchEvent` row and a Filament toast for the dispatcher — the assigned worker is not pushed anything; they would only see the new order by visiting their cockpit.

## 2. Current payment → dispatch gap

`Order.payment_status` (`App\Enums\PaymentStatus`: `not_required|pending|reserved|paid|failed|refunded`) is updated correctly by the E2.1 Stripe flow confirmed working today: `OrderPaymentController::updateStatus()` sets it to `reserved` when the client reports a Stripe `requires_capture`/`succeeded` PaymentIntent status (manual-capture flow, so "succeeded" here means authorized-not-captured).

**The gap:** `DispatchEngine::assertDispatchable()` — the single gate used by both `markReadyForDispatch()` and `assign()` — checks **only** `Order.status ∈ {Submitted, Accepted}`. It does not read `payment_status` at all. Consequences:
- A dispatcher can click "Assign worker" on an order with `payment_status = pending` or `failed` from any queue filter that isn't `payment` (e.g. `unassigned` shows all submitted/accepted orders with no active assignment, regardless of payment state).
- `DispatchCenter` does surface a `payment_not_ready` **counter** and a `payment` **filter** (both query `Order.payment_status` directly, not through the stale `PaymentReadinessService`), so the information is visible to a careful dispatcher — but nothing in code blocks the action.
- The existing manual SOP (`docs/CMPAAA-114_MANUAL_DISPATCH_SOP_V0.md`) already states this as a **human rule**: *"Do not treat `dispatch.ready` as payment readiness."* Today that rule is enforced by operator discipline only, not by code.

**Separate, older subsystem still says "disabled":** `app/Services/Finance/PaymentReadinessService::getProviderStatus()` hardcodes `'connected' => false` unconditionally, and `config/payment_providers.php` still has `'selected' => 'disabled'` (Vipps-oriented config). This predates the E2/E2.1 Stripe wiring and is **not** read by `DispatchEngine` or `DispatchCenter`'s payment metric (those read `Order.payment_status` directly) — but it likely **is** read by Finance Control / public-page copy per `docs/CMPAAA-147_PAYMENT_PAYOUT_DISABLED_TRUTH_TABLE.md` (dated 2026-06-18, before today's Stripe fixes). This is a doc/reality and possibly UI-copy mismatch, not a dispatch-blocking bug — flagged in Section 9.

## 3. Safe E3 trigger rule (proposed — not implemented)

An order should become dispatch-assignable only when **all** of the following hold. None of these are currently enforced together in one place:

1. `order.payment_status === PaymentStatus::Reserved` (manual-capture authorized; do not accept `Paid` as a substitute trigger — `Paid` implies captured funds, which should happen after delivery, not before dispatch).
2. The latest `PaymentRecord` for the order has `provider === 'stripe'` and a non-null `provider_reference` (PaymentIntent id) — i.e. there is a real provider-side authorization, not just a locally-flipped status flag.
3. `order.items()->exists()` — no empty-cart orders enter dispatch.
4. `order.scenario.scenario_key` starts with `delivery.groceries` (or whatever the agreed grocery scenario prefix is) for the grocery-specific D1 hand-off; non-grocery scenarios should keep using the existing generic `WorkerOrderWorkflowService` path unchanged.
5. `order.activeDispatchAssignment() === null` — already enforced by `DispatchEngine::assign()`, must be preserved.
6. `order.status` is **not** `Cancelled` and `payment_status` is **not** `Failed`/`Refunded` — already partially covered by `assertDispatchable()`'s status check, but should be made explicit and combined with the payment check in one guard rather than two separate, easy-to-bypass checks.
7. Customer/account state is honest: `customer_id` present **or** a guest order with a non-null `delivery_address` in `order.metadata`. Today `customer_email`/`customer_name` may legitimately be null for guests (by design, per the E2.1 null-email fix) — that must not block dispatch, but a **missing delivery address** should, since the worker cannot shop/deliver without one. Currently nothing checks this before assignment.

## 4. DispatchAssignment creation plan

- **When:** only after the Section 3 rule passes, evaluated synchronously inside `DispatchEngine::assign()` (and ideally also inside `markReadyForDispatch()`, since "ready" should imply "assignable").
- **Who creates it:** for the Narvik MVP, manual-only — a human dispatcher via `DispatchCenter::assignWorker()`. No automatic/algorithmic assignment exists or is recommended yet (no capacity/routing engine present).
- **Manual-first MVP behavior:** matches today's reality — `assignment_type` is hardcoded `'manual'` in `DispatchEngine::assign()`. This should stay manual through at least E3.1; automatic assignment is out of scope here.
- **Fields that must be set:** `order_id`, `assigned_user_id`, `assigned_by_user_id`, `status = 'assigned'`, `assignment_type = 'manual'`, `assigned_at = now()` — all already set correctly by the existing `assign()` method. No field changes are needed; only the **precondition check** is missing.
- **Duplicate prevention:** already implemented — `assign()` throws if `order->activeDispatchAssignment()` is non-null. This is sound and should be kept exactly as-is.
- **Order status change:** `assign()` today does **not** change `Order.status`. Status only moves `Submitted → Accepted` when the **worker** calls `acceptAssignment()` (via `WorkerOrderWorkflowService`), which also flips `DispatchAssignment.status` to `accepted`. This two-step (dispatcher assigns → worker accepts) is consistent with `OrderStatus::allowedTransitions()` and should not be changed. D1 shopping, however, is reachable as soon as the assignment exists in `assigned` state — before the worker has explicitly "accepted" in the cockpit sense — which is a behavioral seam worth a deliberate decision in E3.1 (see Section 9).

## 5. Worker eligibility/readiness

- Workers are `User` records with a `WorkerProfile` (capabilities, `status = approved` gate) and a `WorkerAvailability` (online/available/offline + `last_seen_at`).
- `User::isEligibleWorker()` = profile approved AND availability status in `{online, available}`. No staleness check on `last_seen_at` is applied here (a worker who went stale without explicitly going offline would still read as eligible) — `DispatchCenter` separately tracks `stale_gps` as a metric, but that is about GPS pings, not availability staleness.
- Grocery-specific capability: none dedicated; relies on `can_deliver`, shared with all other `delivery.*` scenarios. A worker capable of e.g. furniture delivery but unfamiliar with in-store grocery shopping/scanning would still show as eligible.
- Assigned-orders visibility: `WorkerCockpitController::orders()` filters by `dispatchAssignments` ownership — already correct and scoped.
- Worker account auth: standard Laravel auth (`User` model), no separate worker guard observed; cockpit routes presumably sit behind `auth` + role/permission middleware (not traced in depth here — out of audit scope, no changes implied).
- **D1 shopping session does *not* require assignment to be in `accepted` state** — `assigned` is sufficient (`WorkerShoppingController::assertGroceryOrder()` checks `whereIn('status', ['assigned', 'accepted'])`). This means a worker could, in principle, open the shopping screen before formally "accepting" the job in the cockpit sense. Whether that is desired (fast-path for grocery) or an oversight is a product decision for E3.1, not something this audit resolves.

## 6. Worker notification readiness (audit only — nothing sent)

- **Channel available:** Laravel `database` notifications, already used for Support (`SupportDatabaseNotification`), already surfaced at `worker/notifications`.
- **Missing:** no `DispatchAssignmentCreated` (or similar) notification class. No event (`OrderAssignedToWorker`), no listener, no queued job. `DispatchEngine::assign()` writes a `DispatchEvent` row and shows the **dispatcher** a Filament toast — the **worker** receives nothing today, proactively. They would only learn about a new order by opening their cockpit.
- No SMS/push/email channel was found wired for workers in the files inspected; only the database/in-app channel exists.
- Building this is in scope for **Phase E3.3** per the task's own phase plan — not before.

## 7. D1 integration (how E3 should unlock it)

The good news: D1 (`WorkerShoppingController`) is already built and already gated on `DispatchAssignment` ownership — it requires **no new code to "unlock"** once an assignment exists. The chain today, if the Section 3 gate were added, would be:

1. Dispatcher sees order in `DispatchCenter` only once `payment_status = reserved` (after the new gate) — *worker offer*: dispatcher manually picks an eligible worker from `workerCandidates()` and clicks assign.
2. *Worker accept*: worker opens `worker/orders/{order}`, calls `acceptAssignment()` → `DispatchAssignment.status = accepted`, `Order.status = Accepted`.
3. *Worker shopping page*: `worker/orders/{order}/shopping` is already reachable (assignment `assigned` or `accepted` both pass today) — no change needed.
4. *Item scan/status flow*: `scan()` (EAN lookup via Kassal) and `updateItem()` (manual found/missing/substituted) already persist into `OrderItem.metadata` — already functional.
5. *Receipt/proof later*: `OrderCompletionProof` model/tables already exist (used by the generic delivery completion flow) but were not traced for grocery-specific receipt upload in this audit — flagged as unverified, not as broken.

## 8. Admin/Dispatcher UX (what should be visible)

Already present in `DispatchCenter`:
- `unassigned`/`waiting` queue counts and lists.
- `payment_not_ready` metric and a dedicated `payment` filter (orders with `pending`/`failed` payment status) — **visibility exists, enforcement does not** (Section 2).
- Manual "assign worker" action with an eligible-worker candidate list (`workerCandidates()`), "mark ready," "unassign" (reason required), dispatch notes, support-ticket creation, live GPS ping, dispatch event timeline.
- `stale_gps` and `orders_with_ping` metrics for field visibility.

Not present / recommended for E3.0–E3.1:
- No visual distinction in the `unassigned`/`waiting` queues today between "payment ready, truly assignable" and "payment not ready, should not be assignable" — both sit in the same list, differentiated only by switching to the separate `payment` filter.
- No "stuck order" warning (e.g. `reserved` for > N hours with no assignment) — would need a new computed metric, not present today.

## 9. Risks / blockers

- **No code-level payment gate on assignment** (Section 2) — the single highest-priority gap; currently relies entirely on dispatcher discipline plus the SOP doc.
- **Stale `PaymentReadinessService`/`config/payment_providers.php`** still describe payments as globally disabled (Vipps-era config), while the E2/E2.1 Stripe path is now functionally live in test mode. If any Finance Control or public-facing copy reads from `PaymentReadinessService` rather than `Order.payment_status` directly, customers/dispatchers could see contradictory "payment disabled" messaging next to a genuinely reserved order. Needs reconciliation before E3 ships, owned by whoever owns Finance Control — not attempted here.
- **No dedicated grocery-shopping worker capability** — `can_deliver` is shared across all delivery scenario types; a worker eligible for grocery dispatch is only as eligible as the generic delivery flag, with no scan/shopping-specific vetting.
- **No duplicate-assignment race condition guard beyond the application-level check** — `activeDispatchAssignment()` check + `DB::transaction()` in `assign()` reduces but does not eliminate a race if two dispatchers act on the same order simultaneously (no unique DB constraint observed on `(order_id)` for active-status assignments). Not exercised or proven exploitable here — flagged as a theoretical risk only.
- **No notification queue/jobs exist** — a newly assigned worker is not proactively informed (Section 6). Today's UX depends on the worker proactively checking their cockpit.
- **D1 reachable on `assigned`, not just `accepted`** — a worker can technically open the shopping screen before "accepting" in the cockpit-visible sense (Section 5). Decide intentionally in E3.1 rather than carrying it forward unexamined.
- **Worker availability staleness is not cross-checked against eligibility** — an inactive-but-not-explicitly-offline worker still reads as eligible for assignment (Section 5).
- **Guest delivery-address completeness is not verified before assignment** — nothing in `DispatchEngine::assign()` checks that a deliverable address exists; a worker could be assigned an order with no usable destination.
- **No "production-ready" status is claimed anywhere in this document or implied by it.** Everything described above is partially built and explicitly gated by missing pieces.

## 10. Recommended E3 implementation phases

- **Phase E3.0 — read-only admin visibility.** Add a clear, non-mutating visual split in `DispatchCenter`'s `unassigned`/`waiting` queues between payment-reserved and payment-not-ready orders (reuse the existing `payment_status` query, no new tables). No behavior change to `assign()` yet.
- **Phase E3.1 — manual dispatch assignment only.** Add the Section 3 precondition check inside `DispatchEngine::assertDispatchable()` (or a new explicit `assertPaymentReadyForDispatch()` called alongside it), so `assign()`/`markReadyForDispatch()` hard-fail with a clear `ValidationException` if `payment_status !== Reserved` or no delivery address exists. Keep assignment fully manual, no new UI beyond surfacing the new error message. This is the smallest change that closes the Section 2 gap.
- **Phase E3.2 — worker offer/accept flow.** Decide deliberately whether D1 shopping should require `accepted` (tighten `WorkerShoppingController::assertGroceryOrder()`) or stay reachable at `assigned` (explicit product decision, not a default). No new infrastructure required either way — purely a one-line gate change once decided.
- **Phase E3.3 — notification.** Build the missing `DispatchAssignmentCreated`-style database notification (reusing the existing worker notification channel/UI) so an assigned worker is proactively informed rather than relying on them checking their cockpit.
- **Phase E3.4 — D1 shopping session UAT.** Once E3.1–E3.3 land, run an honest end-to-end UAT: real reserved-payment order → manual assignment → worker accept → shopping session → item scan → (proof flow, pending separate verification per Section 7).

---

Validation commands run (read-only, output reviewed, not pasted in full here — see chat transcript): `php artisan route:list | grep -Ei "dispatch|worker|orders|shopping|assignment"`, `php artisan migrate:status` (filtered), `grep -RlE "DispatchAssignment|WorkerShopping|payment_status|requires_capture|reserved|authorized" app routes docs`. No `docs/02_PLATFORM_ARCHITECTURE.md` exists in this repository (checked, absent) — architecture context was instead drawn from `docs/CMPAAA-114_MANUAL_DISPATCH_SOP_V0.md` and `docs/CMPAAA-147_PAYMENT_PAYOUT_DISABLED_TRUTH_TABLE.md`, which were the closest equivalents found.
