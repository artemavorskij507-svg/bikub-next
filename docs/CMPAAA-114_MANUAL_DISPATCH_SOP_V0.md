# CMPAAA-114 Manual Dispatch SOP v0

Status: draft for owner/operator review.
Scope: Narvik/Ballangen pilot manual dispatch using the current BiKuBe Admin OS.
Last inspected: 2026-06-18 UTC.

## Purpose

This SOP defines the honest manual dispatch process for real submitted orders before payment provider, automated customer tracking, and full field operations are production-ready.

The central object is the Order. Dispatch decisions must be recorded against the order through persisted dispatch events, support tickets, worker assignments, GPS pings, completion proof, and customer confirmation where those modules already exist.

## Current System Surfaces

- Admin Dispatch Center: `/admin/dispatch-center`
- Orders Hub: `/admin/orders-hub`
- Order detail resource: `/admin/orders`
- LiveOps Matrix: `/admin/live-operations-map`
- Support Center: `/admin/support-center`
- Worker cockpit: `/worker/dashboard` and `/worker/orders/{order}`
- Customer account order page: `/account/orders/{order}`

## Current Code-Backed Capabilities

- Submitted or accepted orders can be reviewed for dispatch.
- Dispatcher can mark an order `dispatch.ready`.
- Dispatcher can assign one eligible worker manually.
- Dispatcher can unassign the active worker only with a required reason.
- Dispatcher can add an internal dispatch note.
- Dispatcher can create a support ticket from dispatch context.
- Worker eligibility is based on approved worker status, availability, and service capability.
- Real GPS pings are recorded only from worker location ping flows; no fake GPS should be entered.
- Completion proof and customer acceptance/dispute are separate from dispatch assignment and payout.

## Hard Rules

- Do not mark an order ready unless a human operator reviewed customer request details, service scenario, location feasibility, customer contact availability, and obvious safety blockers.
- Do not assign a worker unless the worker is approved, available/online, and capability-matched by the system.
- Do not fake worker acceptance, GPS, arrival, pickup, delivery, completion proof, payment, payout, customer confirmation, ratings, or reviews.
- Do not use dispatch notes to store passwords, payment card data, bank details, private IDs, or unnecessary sensitive customer details.
- Do not treat `dispatch.ready` as payment readiness, customer confirmation, or worker completion.
- Do not publish public claims that imply automated ETA, payment readiness, GPS readiness, or completed delivery unless real persisted evidence exists.

## Roles

- Owner: final business approver and escalation owner.
- Dispatcher/Admin: reviews orders, marks dispatch-ready, assigns/unassigns workers, records notes, opens support issues.
- Worker: accepts assigned work and progresses operational lifecycle in worker cockpit.
- Support: handles customer/worker problems and duplicate/escalated tickets.
- Finance: reviews quotes, invoices, payment blockers, completion proof, and settlement readiness.

## Manual Dispatch Flow

### 1. Intake Triage

Open Dispatch Center and check queues:

- `Unassigned`: submitted/accepted orders without active assignment.
- `Waiting`: unassigned orders already marked dispatch-ready.
- `Payment issues`: orders with pending/failed payment status.
- `Support issues` and `Operational risk`: open support or escalated signals.

For each selected order, inspect:

- order number and service scenario;
- customer ownership/contact state;
- current order status;
- latest quote state;
- payment status;
- support tickets;
- GPS status;
- dispatch timeline.

Expected decision:

- continue review;
- mark ready;
- create support ticket;
- defer until missing details are resolved.

### 2. Readiness Review

Before pressing `Mark ready for dispatch`, confirm:

- order status is `submitted` or `accepted`;
- service scenario is present and matches the requested work;
- pickup/dropoff or task location details are sufficient for a manual operator;
- customer can be contacted manually if needed;
- no unresolved urgent support blocker exists;
- quote/payment state is understood and not falsely represented as paid;
- the job appears feasible for current local operations.

When ready, use:

- Dispatch Center: `Mark ready for dispatch`

System effect:

- creates a `dispatch.ready` event on the order.
- does not assign a worker.
- does not charge payment.
- does not start delivery.

### 3. Worker Selection

Inspect `Worker eligibility` in Dispatch Center.

Eligible means:

- worker has an approved worker profile;
- worker availability is `online` or `available`;
- worker capability matches the order scenario, for example delivery, moving, eco, handyman, tow, or errands;
- worker user account exists.

Before assigning, manually consider:

- distance and practical route;
- workload/active assignments count;
- latest real GPS ping if present;
- support or safety context;
- whether the work requires special vehicle/equipment.

Use:

- `Assign worker` on an eligible candidate.

System effect:

- creates a manual dispatch assignment with status `assigned`;
- records `dispatch.assigned`;
- blocks a second active assignment for the same order.

### 4. Worker Execution Monitoring

After assignment:

- monitor worker cockpit progress and dispatch timeline;
- watch for real GPS pings in Dispatch Center / LiveOps Matrix;
- open support if customer, worker, address, capacity, safety, or payment issues appear;
- do not manually claim worker progress unless the worker workflow recorded it.

If no GPS ping appears:

- treat it as a telemetry blocker, not as proof of no movement;
- ask worker to use the worker cockpit on mobile HTTPS where available;
- record only factual dispatch notes.

### 5. Support Escalation

Create or open a support ticket when:

- customer details are missing or contradictory;
- worker cannot reach customer;
- pickup/dropoff problem appears;
- worker rejects or cannot continue;
- urgent safety issue exists;
- payment/quote/invoice confusion blocks the job;
- customer disputes completion.

If an open support ticket already exists, review it before creating another ticket. Duplicate tickets are allowed only when there is a clear separate issue.

### 6. Unassignment

Use unassignment only when:

- worker is unavailable or cannot perform the job;
- wrong worker was selected;
- safety/equipment/capability issue appears;
- customer/order changed materially;
- support escalation requires reassignment.

Required:

- enter a factual reason.

System effect:

- active assignment is cancelled;
- `dispatch.unassigned` is recorded with reason;
- order can be assigned again if still dispatchable.

### 7. Completion Handoff

Completion is not a dispatcher-only decision.

Expected evidence chain:

- worker lifecycle progression;
- worker completion proof;
- customer acceptance or dispute;
- support resolution if needed;
- finance review for invoice/settlement/payout readiness.

Dispatch may add a factual note, but must not mark payment captured, payout paid, or customer-confirmed unless the dedicated system flow and evidence exists.

## Stop Conditions

Stop dispatch and escalate to owner/admin when:

- customer cannot be contacted and order details are insufficient;
- worker safety issue exists;
- customer personal data or payment data appears in the wrong field;
- order requires legal/compliance review;
- payment/payout state is unclear and customer expects a charge/refund;
- no eligible worker exists for the scenario;
- GPS, support, or completion evidence is being requested in a way that would require fake data;
- production system behavior contradicts this SOP.

## Honest Customer Language

Allowed:

- "Your request is received and will be manually confirmed by operations."
- "ETA is confirmed after dispatcher review."
- "Online payment is not connected yet."
- "Worker GPS appears after pickup when the worker cockpit sends a real ping."
- "Completion is reviewed after worker proof and customer confirmation."

Forbidden:

- "Paid" without captured payment evidence.
- "Worker assigned" before a real assignment exists.
- "Live GPS ready" without real ping infrastructure and permission.
- "Completed" before completion proof and required confirmation.
- "Payout ready/paid" before finance readiness and evidence.

## Minimum Daily Operator Checklist

- Check unassigned and waiting queues.
- Review active assignments for stale GPS/support issues.
- Review payment issue queue without claiming provider readiness.
- Review support issues connected to active orders.
- Confirm every unassignment has a reason.
- Confirm every dispatch-ready mark has a clear operational basis.
- Escalate missing worker capacity for Narvik/Ballangen pilot.

## Evidence To Capture In Notes/Tickets

Use concise factual notes:

- customer contacted/not contacted;
- missing address detail;
- worker capacity reason;
- safety/equipment blocker;
- manual ETA given by operator;
- customer requested change;
- support escalation reason.

Do not capture:

- full payment cards;
- bank account numbers;
- passwords or login links;
- private IDs unless a dedicated secure workflow exists;
- unnecessary health/family/private details.

## Open Gaps Before Production SOP v1

- Owner-approved dispatch policy for cancellation/refund/customer no-show.
- Norway launch policy for worker safety, insurance, and vehicle/equipment requirements.
- Production payment provider readiness and customer payment wording.
- Mobile HTTPS GPS UAT and privacy notice.
- Clear customer notification templates.
- Dispatcher permission review for least privilege.
- Metrics definition for response time, assignment time, completion time, and dispute rate.

## Rollback / Correction Path

If a dispatch action was wrong:

- do not edit database state manually;
- add a factual dispatch note;
- unassign with reason if assignment is wrong;
- open a support ticket if customer/worker impact exists;
- escalate to owner/admin for lifecycle, payment, completion, or payout correction.

