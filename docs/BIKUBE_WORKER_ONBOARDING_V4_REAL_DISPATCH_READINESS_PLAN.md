# BiKuBe Worker Onboarding V4 — Real Dispatch Readiness Plan

Status: **not enabled**. This plan does not enable real customer dispatch, online availability, automatic assignment, payment capture, payout, or public launch.

## Objective

Define the gates required before a controlled pilot worker can become eligible for real dispatch.

## Current worker #2 truth

- WorkerProfile #2 exists for controlled internal no-vehicle pilot.
- Worker dashboard renders.
- Availability is absent/offline.
- `dispatch_eligibility_intended=false`.
- `isEligibleWorker()=false`.
- DispatchEngine eligible list does not include this worker.
- Payout profile does not exist.

## Dispatch readiness gates

A worker must not enter real dispatch until all gates pass:

1. Owner explicitly approves dispatch readiness for a defined service scope.
2. Worker profile scope matches the service type.
3. Availability can be set online only after controlled-pilot guard is lifted.
4. No payout/finance blocker prevents future settlement review.
5. Support/escalation path is active.
6. Worker SOP for the exact service is accepted.
7. Insurance/coverage/legal/accounting decisions are resolved for the service type.
8. DispatchEngine guard confirms payment/order readiness before assignment.
9. Real customer order corridor has been UAT-tested end to end.
10. Rollback/suspension procedure is tested.

## Allowed first real-dispatch candidate scope

Lowest-risk future scope, after owner/legal/accounting approval:

- no-vehicle personal errand only;
- Narvik / Ballangen only;
- manual dispatcher assignment only;
- no food, tow, moving, bulky, eco, regulated handyman, passenger, pharmacy, alcohol/tobacco;
- no payout execution until V3 is approved.

## Required implementation phases

### V4-A — read-only dispatch readiness cockpit

Admin sees exact blockers for each worker. No eligibility changes.

### V4-B — owner dispatch approval action

Owner can set `dispatch_eligibility_intended=true` only if all blockers pass. No online state yet.

### V4-C — controlled online test

Worker can go online in test/internal corridor only. No real customer order assignment yet.

### V4-D — manual assignment rehearsal

Dispatcher manually assigns a UAT/internal order. No payout/capture side effects.

### V4-E — first real customer preflight

Recheck legal, accounting, insurance, payment, support, and rollback gates immediately before first real customer dispatch.

## Current V4 verdict

- Real dispatch readiness: **not ready**.
- Worker #2 dispatch eligibility: **false**.
- Money touched by this plan: **no**.
