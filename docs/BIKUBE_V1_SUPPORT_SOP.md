# BiKuBe V1 Delivery-Bulky Pilot — Support SOP

**Version:** V1 Pilot
**Status:** Internal — owner/support use only

---

## Trigger conditions

Support is needed when:

1. Customer says wrong item / item not matching description
2. Customer says item is damaged
3. Customer says delivery failed / not arrived
4. Worker rejected the job
5. Customer disputed completion proof
6. Payment reserved but job cannot be completed
7. Customer wants to cancel after payment reservation
8. Customer wants a refund

---

## 1. Wrong item / damage reported by customer

**Step 1:** Open the order in `/admin/orders/{order}`
**Step 2:** Read the completion proof submitted by worker
**Step 3:** Read the customer dispute note in the support ticket
**Step 4:** Decide:

- Item clearly matches description + proof is credible → explain to customer, close ticket
- Item does not match + proof is unclear → escalate to owner for capture/refund decision
- Damage present on delivery and documented → escalate to owner

**Owner must approve any refund or partial capture.**
No automatic refund is executed.

---

## 2. Delivery failed / not arrived

**Step 1:** Check worker milestones in the order
**Step 2:** Check completion proof status
**Step 3:** Call worker if still in-progress
**Step 4:** If job is genuinely undeliverable:

- Mark order as needs-review (internal note)
- Do not capture payment
- Escalate to owner for cancel / reschedule decision

---

## 3. Worker rejected the job

**Step 1:** Dispatcher re-assigns
**Step 2:** Message customer: "Your job was reassigned. Updated ETA coming shortly."
**Step 3:** Do not capture payment
**Step 4:** If no worker available:

- Apologise to customer
- Explain: quote remains valid, we will reschedule
- Escalate to owner if customer demands immediate cancellation/refund

---

## 4. Customer disputed completion proof

A support ticket is created automatically when customer presses "Dispute".

**Step 1:** Read the ticket and the proof text
**Step 2:** Read the order timeline
**Step 3:** Contact both customer and worker
**Step 4:** Escalate to owner for final decision:

- Dispute valid → owner approves refund / cancels PaymentIntent
- Dispute invalid → owner approves capture
- Unclear → owner holds, reschedules or offers partial solution

**No capture or refund without explicit owner decision.**

---

## 5. Payment reserved but job cannot be completed

Stripe PaymentIntent has `requires_capture` status.
If job cannot be completed, the PI **will auto-expire** in ~7 days (Stripe default).

For earlier resolution:
- Owner can cancel the PaymentIntent via Stripe dashboard (test) or Stripe API
- This returns the reserved hold to customer card — no charge occurs
- Only owner performs this action

**Do not attempt to refund or cancel PI without owner approval.**

---

## 6. Customer wants to cancel after payment reservation

**Step 1:** Confirm nothing has been dispatched yet
**Step 2:** Add internal note to order
**Step 3:** Escalate to owner
**Step 4:** Owner decides:

- Cancel order + cancel Stripe PI (no charge, hold released)
- Offer reschedule
- Proceed with original quote

**Do not cancel PI or modify order without owner approval.**

---

## 7. Support escalation path

```
Customer contacts support
      ↓
Support reads order/ticket/proof
      ↓
Simple answer available? → Respond directly
      ↓
No clear answer → Escalate to Dispatcher
      ↓
Dispatcher cannot resolve → Escalate to Owner
      ↓
Owner decides capture / refund / cancel / hold
```

---

## 8. What support does NOT do

- Does not capture payment
- Does not issue refund without owner approval
- Does not dispatch workers
- Does not promise refund timeline to customer without owner confirmation
- Does not share other customers' data
- Does not modify quote amounts
