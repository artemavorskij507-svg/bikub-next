# UX1 BiKuBe Operations Design Standard

Status: owner/Claude product review standard  
Scope: Admin Dispatch Center, Worker Dashboard, Worker Current Job, Worker Shopping, Customer Tracker  
Primary pilot context: Narvik / Ballangen grocery delivery UAT  
Reference order: `ORD-1782485323-8625` / worker order `23`

---

## 0. Why this document exists

BiKuBe is not a debug Laravel dashboard and not a demo courier app. BiKuBe is a local Operations OS for real services in Narvik / Ballangen.

The current UX1 redesign must move operations screens from “technically functional” to “owner-reviewable product”. Every screen must be understandable by owner, dispatcher, worker, support, and future finance without reading code or database fields.

This document is the acceptance standard for Claude Code while working on:

- `/admin/dispatch-center`
- `/worker/dashboard`
- `/worker/orders/23`
- `/worker/orders/23/shopping`
- `/orders/ORD-1782485323-8625/status`

No UI may fake operational progress, GPS, proof, completion, payment capture, or payout.

---

## 1. Product direction

### 1.1 BiKuBe Operations OS

The UI must feel like a premium local operations command system:

- calm, reliable, and operationally clear;
- mobile-first for workers;
- desktop command-center for dispatcher/admin;
- dark BiKuBe theme;
- large touch targets;
- clear status hierarchy;
- no raw debug internals as primary content;
- no fake GPS / proof / status / ETA / earnings / demand;
- every screen answers two questions immediately:
  1. **What is happening now?**
  2. **What is the next safe action?**

### 1.2 Product feeling

BiKuBe should feel like:

- city service cockpit;
- local dispatch OS;
- trusted premium operations product;
- human-in-the-loop logistics platform.

It must not feel like:

- developer debug panel;
- database status dump;
- test map page;
- generic Filament CRUD;
- “Uber clone” fantasy automation;
- fake live-tracking demo.

### 1.3 Operational hierarchy

Each operational page should have this hierarchy:

1. Current state / primary status.
2. Next safe action.
3. Operational details.
4. Evidence / blockers.
5. Secondary diagnostics.
6. Raw internals only if explicitly needed and visually secondary.

---

## 2. Status language standard

Use these exact phrases or very close variants. Do not mix technical enum names as primary copy.

| Operational condition | Owner/customer/worker copy |
| --- | --- |
| Payment authorized, not captured | **Payment reserved — charged after completed delivery** |
| Admin/finance capture still blocked | **Capture blocked until delivery/proof/completion** |
| No assignment yet | **Waiting for dispatch** |
| Assignment created, worker has not accepted | **Worker assigned — waiting for acceptance** |
| Worker accepted | **Worker accepted** |
| Worker handling grocery shopping | **Shopping in progress** |
| Shopping done but proof/receipt not complete | **Awaiting receipt/proof** |
| Proof uploaded but not reviewed/confirmed | **Completion proof submitted** |
| Customer confirmation not done | **Waiting for customer confirmation** |
| Worker has another active assignment | **Worker busy** |
| Worker not online | **Worker offline** |
| Location permission/signal missing | **GPS not shared yet** |
| Order already has assignment/in progress | **Already dispatched** |
| Accepted + shopping started | **Worker accepted and shopping is in progress** |
| Worker cannot receive more work | **Worker already has an active job** |
| No valid assignable worker | **No eligible worker available** |
| Proof not allowed yet | **Proof available after shopping/receipt is ready** |
| Completion not proven | **Awaiting proof/completion** |

### 2.1 Forbidden primary copy

Do not use these as primary user-facing status for active/reserved orders:

- `Dispatch blocked` when the order is already dispatched or in progress.
- `Payment provider not connected` when order has real Stripe PaymentRecord + provider reference.
- `No real payment` when Stripe PI exists and PaymentRecord is reserved.
- `Completed`, `Delivered`, `Paid`, `Captured`, `Payout ready` before real evidence exists.
- Raw enum names like `payment_reserved`, `assignment_active`, `proof_required` as main headings.

Enums may appear as small secondary technical labels only when useful.

---

## 3. Color rules

Color communicates risk and state. Use it consistently.

| Color family | Meaning | Examples |
| --- | --- | --- |
| Lime / green | safe, ready, reserved, accepted, active success | payment reserved, worker accepted, ready to proceed |
| Amber / yellow | waiting, attention, manual review, next action needed | waiting for acceptance, missing receipt, legacy config debt |
| Red | true danger or hard blocker only | payment failed, unsafe task, no eligible worker, critical support |
| Blue / cyan | navigation, information, route/map/context | open route, contact, tracking, info panels |
| Muted gray | unavailable, disabled, secondary, historical | disabled button, old diagnostics, missing optional data |

### 3.1 Red usage rule

Red must **not** be used for normal in-progress states.

Examples that must not be red:

- shopping in progress;
- worker accepted;
- payment reserved;
- waiting for proof;
- waiting for customer confirmation.

Use amber for waiting/manual states and green/lime for safe accepted/reserved states.

---

## 4. Admin Dispatch Center acceptance criteria

URL:

```text
/admin/dispatch-center
```

### 4.1 Must show

For selected order, the screen must clearly show:

- order number;
- selected order state;
- payment reserved state;
- assigned worker, if any;
- worker busy/free status;
- customer contact/address summary allowed for dispatcher;
- item count and order total/reserved amount;
- active assignment count/status;
- next safe action;
- honest reason when no action is available.

### 4.2 State-specific expected copy

If order is not assigned:

```text
Waiting for dispatch
Next safe action: assign an eligible available worker
```

If assignment exists but not accepted:

```text
Worker assigned — waiting for acceptance
```

If assignment accepted / order in progress:

```text
Already dispatched
Worker accepted and shopping is in progress
```

If worker is busy:

```text
Worker already has an active job
```

If no worker can be assigned:

```text
No eligible worker available
```

### 4.3 Must not show

- Misleading `Dispatch blocked` as primary state when order is already dispatched/in_progress.
- Raw debug internals as main content.
- Assign button for a busy worker.
- Fake route/GPS/progress.
- Any primary CTA that would create duplicate assignment.

### 4.4 Acceptance checklist

Owner should be able to answer in 5 seconds:

- Is the order paid/reserved enough for dispatch?
- Is it already assigned?
- Who has it?
- Is the worker busy/free?
- What is the next safe action?
- Why is a button disabled?

---

## 5. Worker Dashboard acceptance criteria

URL:

```text
/worker/dashboard
```

### 5.1 Must show

- Online/Offline state separate from Busy/Available state.
- Current active job card.
- Order number.
- Primary next safe action.
- `Open current job`.
- `Open shopping list` when grocery shopping is active.
- GPS state honestly.

### 5.2 Online/offline vs busy/available

These are different concepts and must not be mixed.

Examples:

```text
Online · Busy
Online · Available
Offline · Not receiving jobs
```

If worker has active job:

```text
Worker busy
Current job: ORD-...
```

If GPS is unavailable:

```text
GPS not shared yet
```

Do not fake location.

### 5.3 Map rule

Map is supportive, not the entire product.

The dashboard must not look like “a test map with buttons”. It must first show worker state and current job, then map/route info as supporting context.

### 5.4 Must not show

- Fake current location.
- Fake ETA.
- Fake demand/earnings.
- Completion/proof as main CTA before shopping/receipt prerequisites.

---

## 6. Worker Current Job acceptance criteria

URL:

```text
/worker/orders/23
```

### 6.1 Main action depends on lifecycle

Before shopping complete:

```text
Primary CTA: Open shopping list
```

After shopping/receipt is ready:

```text
Primary CTA: Submit completion proof
```

Before proof prerequisites:

```text
Submit completion proof
```

must be disabled or secondary with explanation:

```text
Proof available after shopping/receipt is ready
```

### 6.2 Required stepper

Show lifecycle stepper:

```text
Payment reserved → Assigned → Accepted → Shopping → Receipt/proof → Customer confirmation → Capture later
```

Stepper must be honest:

- current step highlighted;
- future steps muted;
- no `Completed` until actual completion proof/customer confirmation rules pass;
- no `Captured` until payment capture occurs.

### 6.3 Must show

- order number;
- service scenario;
- delivery address / safe customer instructions where allowed;
- payment reserved note;
- worker assignment accepted/in progress state;
- next safe action;
- support contact/escalation.

### 6.4 Must not show

- `Submit completion proof` as the biggest action while shopping is not complete.
- “Delivered”, “Completed”, or “Paid” before proof/completion/capture.
- Fake customer confirmation.

---

## 7. Worker Shopping acceptance criteria

URL:

```text
/worker/orders/23/shopping
```

### 7.1 Must show

- items clearly;
- item name, quantity, expected price;
- expected EAN/barcode where available;
- scanned/actual EAN;
- scanned/actual price;
- remaining budget;
- receipt state;
- item handling status.

### 7.2 Required actions

For each item:

- `Scan`;
- `Found` only after valid scan/rules allow;
- `Missing`;
- `Substitute`;
- price/receipt handling when applicable.

### 7.3 Barcode standard

For barcode-based items:

- camera scan is preferred;
- correct EAN confirms item;
- wrong EAN must not confirm;
- manual fallback may exist only with clear reason and server-side validation;
- do not mark item found if `ean_match=false`.

### 7.4 All Done rule

`All Done` must only be available after item handling rules are satisfied:

- all items found/missing/substituted according to policy;
- receipt/proof prerequisites are ready where required;
- budget/price mismatch handled or flagged.

### 7.5 Must not show

- `All Done` while required item decisions are missing.
- Item found from wrong barcode.
- Fake receipt/proof.

---

## 8. Customer tracker acceptance criteria

URL:

```text
/orders/ORD-1782485323-8625/status
```

### 8.1 Must show

- order number;
- payment reserved copy;
- current operational state;
- assignment/shopping status if active;
- no private worker data;
- no fake GPS;
- no fake delivered/completed.

Expected for current UAT:

```text
Shopping in progress
Payment reserved — charged after completed delivery
Awaiting proof/completion
```

---

## 9. Owner review checklist

### 9.1 `/admin/dispatch-center`

Owner should see:

- command-center style dispatch page;
- selected order status;
- payment reserved state;
- active assignment state;
- worker busy/free state;
- contact/address summary;
- next safe action.

Expected text examples:

```text
Already dispatched
Worker accepted and shopping is in progress
Worker already has an active job
No eligible worker available
Payment reserved
```

Do NOT press yet:

- any button that creates duplicate assignment;
- any unsafe override;
- any action that changes active worker assignment unless explicitly testing.

### 9.2 `/worker/dashboard`

Owner should see:

- Online/Offline separate from Busy/Available;
- current active job card;
- order number;
- open current job;
- open shopping list;
- GPS state.

Expected text examples:

```text
Online · Busy
Current job
Open current job
Open shopping list
GPS not shared yet
```

Do NOT press yet:

- any fake completion/proof action;
- any button that claims job done.

### 9.3 `/worker/orders/23`

Owner should see:

- current job cockpit;
- lifecycle stepper;
- primary action = `Open shopping list` if shopping not complete;
- proof action disabled/secondary until prerequisites.

Expected text:

```text
Payment reserved → Assigned → Accepted → Shopping → Receipt/proof → Customer confirmation → Capture later
Open shopping list
Proof available after shopping/receipt is ready
```

Do NOT press yet:

- `Submit completion proof` unless receipt/shopping is actually ready;
- any completion/delivered action.

### 9.4 `/worker/orders/23/shopping`

Owner should see:

- clear shopping list;
- expected price;
- scanned/actual price;
- barcode scan action;
- Found / Missing / Substitute actions;
- remaining budget;
- no all-done before rules pass.

Expected text:

```text
Scan
Found
Missing
Substitute
Remaining budget
```

Do NOT press yet:

- `All Done` unless items/receipt rules are satisfied;
- manual override without real reason.

### 9.5 `/orders/ORD-1782485323-8625/status`

Owner should see:

- public/customer safe tracker;
- no private worker details;
- no fake location;
- no completed/delivered claim.

Expected text:

```text
Shopping in progress
Payment reserved — charged after completed delivery
Awaiting proof/completion
```

Do NOT press yet:

- no action required; this is view-only.

---

## 10. Safety rules

UX1 must obey:

- no fake status;
- no fake GPS;
- no fake proof;
- no fake completion;
- no fake payment capture;
- no fake refund;
- no fake payout;
- no worker success claim before real action;
- no direct DB status override;
- no duplicate dispatch assignment;
- no hidden auto-capture;
- no “completed” before proof/completion policy is satisfied;
- no “paid” before capture/ledger evidence exists.

Dangerous actions must be disabled or require explicit safe reason.

---

## 11. Top 10 visual/product rules Claude must satisfy

1. Every page must answer: **What is happening now?** and **What is the next safe action?**
2. Payment reserved is a safe green/lime state, not a red error.
3. Red is only for real danger/hard blockers, not normal in-progress work.
4. Worker cockpit must be job/action-first; map is secondary.
5. Current job primary CTA must match lifecycle; do not promote proof too early.
6. Dispatch center must not show `Dispatch blocked` as primary for already dispatched/in_progress orders.
7. Busy worker must not be assignable.
8. GPS missing must say `GPS not shared yet`; never fake coordinates.
9. Legacy/config/debug details must be visually secondary.
10. No UI may claim delivered/completed/captured/paid out without real system evidence.

---

## 12. Definition of UX1 done

UX1 is acceptable only when:

- admin dispatch center looks like an operations command center;
- worker dashboard looks like a worker cockpit, not a test map;
- current job screen guides the worker through the actual lifecycle;
- shopping screen enforces item handling honestly;
- customer tracker remains safe and truthful;
- owner can understand the flow without reading code;
- every disabled action explains why;
- no screen lies about GPS, proof, completion, capture, refund, or payout.
