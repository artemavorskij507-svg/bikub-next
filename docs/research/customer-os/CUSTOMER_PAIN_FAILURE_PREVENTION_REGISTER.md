# CUSTOMER PAIN & FAILURE PREVENTION REGISTER

**Evidence cut:** 2026-07-11  
**Scope:** public complaint signals and official policy/help corroboration for Oda, Foodora Norway, Wolt, MENY/SPAR/Joker, Coop/REMA/KIWI, Instacart, Uber Eats Grocery, DoorDash Grocery, Deliveroo, Bolt Food/Market, historical Getir and Flink.

## 1. Evidence discipline

Reviews are user allegations, not verified operational facts. This register uses them as failure-discovery input.

| Signal | Meaning |
|---|---|
| SINGLE | One public allegation; useful hypothesis only |
| REPEATED | Similar independent public narratives; no prevalence claim |
| CORROBORATED | Complaint pattern aligns with an official documented mechanism/policy |
| OFFICIAL | Official source confirms capability, limitation or exception—not defect frequency |
| HISTORICAL | Market/service no longer current; architecture lesson only |
| UNKNOWN | Insufficient public evidence |

Trustpilot/Reddit/App Store/Google Play are not incident databases. No rating or anecdote is treated as defect-rate evidence.

## 2. Prioritized failure-prevention matrix

| Priority | Customer pain / anti-pattern | Evidence signal | Required BiKuBe control | Detection | Customer recovery | Acceptance gate |
|---|---|---|---|---|---|---|
| P0 | Payment reserved/captured but Order missing | Repeated Flink/app complaints; structural payment risk | Idempotency key; one payment intent per order; transactional boundary/outbox; reconciliation | Payment without order alert | Auto-release reservation; visible case | Forced failure between payment/order cannot lose money or create duplicate Order |
| P0 | Order marked delivered but customer did not receive it | Repeated Bolt/marketplace signal | Operational completion separate from customer confirmation; proof; immutable events | Completed without proof/customer outcome | One-tap dispute; Support escalation | Worker completion never auto-accepts customer proof |
| P0 | Internal/foreign support data visible | General marketplace privacy risk | Ownership + `customer_visible` at ticket/message query boundary | Access-control audit | 404 without existence disclosure | Foreign/internal ticket and message tests always 404/not returned |
| P0 | Refund approved but money status unknown | Repeated Nordic/international pattern | Refund state machine: requested→review→approved→PSP submitted→confirmed/failed | Aging alert at every transition | Original rail default; case owner; reference | UI never says `refunded` before PSP confirmation |
| P0 | Support bot/template loop with no owner | Repeated across Foodora/Uber/Deliveroo/Bolt/Flink | One case ID, owner, complete order/payment/proof context, disposition, reopen | Handoff count/SLA breach | Human escalation; callback timer | Agent change does not require customer to repeat existing facts |
| P0 | Order accepted without capacity/availability | Repeated late cancel/non-delivery signals | Serviceability + capacity gate before acceptance; circuit breaker | Accepted order without eligible fulfilment path | Rebook/cancel without hidden penalty | No `accepted` status without accountable operational owner/path |
| P0 | Silent cancellation after long wait | Foodora/Oda/MENY signals | Reason, actor, timestamp, payment consequence, proactive notice | Cancellation after window threshold | Wait/rebook/cancel choices where real | Every cancellation produces customer-visible reason and finance state |
| P0 | Substitution without explicit consent | Repeated Instacart/Uber/DoorDash | Per-item preference; approved/declined/no-response; immutable decision | Replacement without consent event | Omit/refund/support | No response is never treated as consent unless bounded preference existed |
| P0 | Dangerous/expensive replacement | Corroborated price/allergy risk | Price ceiling, allergen delta, exact old/new item, explicit approval | Delta above threshold | Reject/omit; issue case | Higher-price or materially different substitute cannot finalize silently |
| P0 | Missing/wrong/damaged/spoiled item | Repeated all grocery platforms | Pick/pack manifest, quantity/barcode checks, item states, item-level claim | Manifest/order mismatch | Item refund/recovery order/manual case | Customer can report exact affected lines without disputing whole Order |
| P1 | Estimated and final total unexplained | MENY/SPAR/Instacart/Uber mechanisms | Estimate/auth ceiling/actual/final delta ledger | Reconciliation mismatch | Clear receipt and dispute | Final total equals fulfilled lines + disclosed fees; every delta explained |
| P1 | Authorization hold perceived as duplicate charge | Official help across grocery platforms | Separate RESERVED/CAPTURED/RELEASE_REQUESTED/RELEASED states | Duplicate intent/capture alerts | Bank/PSP explanation and support | One idempotency key cannot create second capture |
| P1 | Voucher/credit substituted for cash refund | Repeated complaint signal | Original payment rail default; credit only explicit opt-in | Remedy method audit | Customer chooses eligible remedy | Wallet/credit cannot be selected silently; BiKuBe wallet stays disabled |
| P1 | ETA continually moves or looks exact | Repeated delivery pattern | No ETA until engine; later range/confidence/source/updated timestamp | Forecast drift/stale telemetry | Delay notice + Support/cancel rules | V1 contains no personalized ETA claim |
| P1 | Stale/no GPS still rendered LIVE | Structural tracking risk | Active assignment + real coordinates + freshness + consent | Stale-ping alert | Textual unavailable state | No marker/LIVE state without all predicates |
| P1 | Customer/store/worker see different address/pin | Bolt/Flink signals | Canonical address snapshot, pin confirmation, mismatch detection | Address version mismatch | Manual correction with audit | All actors receive same immutable order-address snapshot |
| P1 | Accessibility instructions ignored | Detailed MENY signal; high severity | Structured handoff options; acknowledgement; proof rule | Unacknowledged priority instruction | Escalation/not-received dispute | Hand-to-customer cannot complete without required handoff proof |
| P1 | Login depends on one browser/SDK | Coop/REMA app signals | Standards-based auth; web fallback; multi-browser tests; rollout/rollback | Login error rate by version/browser | Recovery path independent of embedded browser | Chrome/Edge/Firefox/Safari corridor and rollback gate |
| P1 | Form/cart disappears after failure | Flink/app reliability signals | Server draft, autosave, idempotent submit, retry-safe recovery | Abandoned draft/error telemetry | Restore draft | Network/payment failure preserves user-entered data |
| P1 | App creates blank order after charge | Flink signal; same as reconciliation P0 | Payment↔Order correlation ID and watchdog | Blank/unknown order payment | Immediate visible case + release | No payment result can lack customer-visible correlated Order/payment state |
| P1 | Antifraud blocks valid issue/refund without explanation | Uber/Bolt/Deliveroo signals | Reason code, evidence, proportional restrictions, human appeal | Denial/appeal metrics | Appeal without resubmitting evidence | Complaint itself never automatically becomes fraud finding |
| P1 | Promo displayed but fails at checkout | REMA/Getir/Flink patterns | Eligibility before display; immutable terms; applied/not-applied reason | Promo rejection telemetry | Remove/replace with explicit consent | Checkout shows exact eligibility and final discount before submit |
| P2 | Notifications noisy or operational alerts hidden | Coop signal | Separate operational/marketing consent, quiet defaults, channel status | Opt-out and delivery metrics | In-account authoritative inbox | Marketing opt-out never disables required operational account messages |
| P2 | Account lock blocks active order/refund/support | Account/security risk | Step-up only for risky action; emergency support/order view; recovery | Locked account with active case/order | Human security case | Account restriction cannot erase history or prevent lawful refund |
| P2 | Service exits market while orders/refunds remain | Historical Getir lesson | Market registry; stop checkout before capture; sunset runbook | Disabled market with open obligations | Refund/data/support continuity | Market disable blocks new orders but preserves open cases/history |
| P2 | Accessibility becomes post-launch patch | Deliveroo statement and app-review signal | WCAG-oriented release gate, keyboard/AT/zoom tests, known-issues statement | Automated + manual audit | Accessible support channel | Critical corridor passes keyboard, screen reader and 200% zoom |

## 3. Mandatory state machines

### Order acceptance

```text
submitted
→ awaiting_review
→ accepted only after responsible fulfilment path exists
→ assignment_pending / assigned
→ in_progress
→ proof_submitted
→ operationally_completed
→ customer_accepted / disputed
```

No UI may collapse `submitted`, `accepted`, worker completion and customer acceptance.

### Substitution — future grocery engine

```text
not_needed
→ original_unavailable
→ proposed
→ approved / declined / timed_out
→ substituted / omitted
```

`timed_out` follows the pre-recorded customer preference. It is never implicit consent.

### Refund

```text
requested
→ under_review
→ approved / declined / information_required
→ submitted_to_provider
→ provider_confirmed / failed
→ bank_pending where applicable
```

Only `provider_confirmed` may be described as sent/completed according to provider semantics.

### Support

```text
open
→ in_progress
→ pending_customer / pending_internal / escalated
→ resolved
→ closed
```

Each case has one owner, visible status history and resolution summary. Internal content never enters customer queries.

## 4. Customer-facing failure message contract

Every failure state must answer:

1. What happened?
2. What is known with evidence?
3. What remains unknown?
4. What is BiKuBe doing now?
5. Does the customer need to act?
6. When/where will the next update appear?
7. How can the customer open or follow support?
8. What happened to reservation/payment/refund?

Prohibited copy:

- `Everything is fine` when state is unknown;
- `Refunded` when only approved;
- `LIVE` when location is stale/missing;
- precise ETA without an ETA source;
- `Available` before serviceability/capacity check;
- `Replacement approved` without a customer decision event;
- `Delivered` as proof of customer receipt.

## 5. BiKuBe current protections already present

| Protection | Current evidence |
|---|---|
| Worker/admin operational completion separated from customer acceptance | `OrderOperationalCompletionService`, `OrderCompletionService`; commits `5b4728d`, `4776eba` |
| Atomic cancellation and reward cleanup | `OrderEngine` hardening |
| Proof accept/dispute customer UI | `d65bbb5` |
| Owned order linkage in Support | `d65bbb5` |
| Internal/foreign tickets hidden; closed replies enforced | `4f756c1` |
| Fake unconditional LIVE/map removed in tested order state | `d65bbb5` |
| Real profile-name and password controls | `e94d212` |
| Unsupported notification promises removed | `e94d212` |
| Rewards activation/auto/wallet false and read-only hub | `e543a69` + runtime flags |

## 6. Remaining BiKuBe prevention gaps

### Immediate, no migration

1. Accessible ordered lifecycle timeline with `aria-current`.
2. Ensure live CSS requires assignment + fresh verified coordinates.
3. Remove any inferred ETA.
4. Support details remain visible on mobile.
5. Customer-friendly idempotent `already confirmed` message.
6. Localization of all order/support/error states.
7. Responsive browser corridor and access-control regression tests.
8. Admin proof/support/customer-confirmation visibility.
9. Customer-facing cancellation reason/payment consequence.
10. Operational monitoring for stuck orders/support SLA.

### Schema/capability gate

1. Address book and canonical order-address snapshot.
2. Serviceability/capacity engine.
3. Grocery order items and manifest.
4. Substitution preference/decision events.
5. Weighted estimate/actual/final reconciliation.
6. Item-level fulfilment and issue reporting.
7. Refund state and provider references.
8. Support attachments/evidence.
9. Notification channel delivery records.
10. Privacy request workflow and security session controls.

## 7. Release gate checklist

- [ ] Duplicate submit produces one Order.
- [ ] Payment failure cannot create an invisible/blank Order state.
- [ ] Order creation failure releases or exposes reservation safely.
- [ ] Foreign/internal order/ticket/proof returns 404.
- [ ] Worker completion does not equal customer acceptance.
- [ ] Completed-without-proof is blocked or explicitly exceptional with audit.
- [ ] No-response substitution cannot create unauthorized replacement.
- [ ] Every price delta is line-item explainable.
- [ ] Refund status never outruns provider evidence.
- [ ] Closed ticket rejects direct POST reply.
- [ ] Internal message is absent from customer response/query.
- [ ] No live map/ETA without verified source and freshness.
- [ ] Cancellation has reason, actor, timestamp and finance consequence.
- [ ] Network failure preserves draft/form data.
- [ ] Support handoff preserves all context.
- [ ] Mobile support details remain available.
- [ ] Keyboard/screen-reader/200% zoom corridor passes.
- [ ] Disposable UAT data is cleaned.
- [ ] Rewards/wallet/payment gates remain unchanged unless approved.

## 8. Source groups

Full URL-level evidence is retained in the appendices:

- `NORDIC_CUSTOMER_PAIN_EVIDENCE_RU_2026-07-11.md`
- `INTERNATIONAL_CUSTOMER_PAIN_EVIDENCE_RU_2026-07-11.md`
- `BIKUBE_GROCERY_NEGATIVE_REVIEWS_LEDGER_RU_2026-07-11.md`

## Graphify / evidence

- Graph queried: yes (Customer OS/Order/Support baseline)
- Source types: PUBLIC REVIEW SIGNAL / OFFICIAL HELP / OFFICIAL POLICY / PRESS / SERVER / GAP
- Verified competitor incidents: no; complaints remain allegations
- Verified BiKuBe controls: yes where listed; remaining gaps are explicitly separated
- Unknowns: true incident prevalence, private app-only recovery paths, market-specific policies
- No-fake risk: controlled through signal classification and acceptance gates
