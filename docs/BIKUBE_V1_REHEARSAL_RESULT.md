# BiKuBe V1 Delivery-Bulky Rehearsal Result

**Status:** PASS — controlled UAT rehearsal completed
**Date:** 2026-07-01
**Corridor:** Delivery-bulky Narvik/Ballangen
**Environment:** Production app, Stripe TEST mode, manual capture only

---

## Final status

```text
DEMO READY = YES
REAL PAID CUSTOMER = BLOCKED
STRIPE LIVE = BLOCKED
CAPTURE = BLOCKED
PUBLIC ADS = BLOCKED
```

---

## Rehearsal object references

| Item | Value |
|---|---|
| Order ID | 171 |
| Order number | REHEARSAL-BULKY-20260701-142211 |
| Order source | uat_delivery_bulky_rehearsal |
| Order payment status | reserved |
| UAT label | TEST REHEARSAL — DO NOT CAPTURE / DO NOT DISPATCH REAL CUSTOMER / DO NOT INVOICE |
| PaymentRecord ID | 57 |
| PaymentRecord status | reserved |
| Stripe PaymentIntent | pi_3ToP1jF4v3orClLu1FGG2foH |
| Stripe status | requires_capture |
| Stripe capture method | manual |
| Stripe amount received | 0 |
| Stripe amount capturable | 2500 |
| Assignment ID | 18 |
| Assignment status | accepted |
| Worker | id=2 / keks@admin.no |
| Completion proof ID | 8 |
| Proof status | accepted |
| Customer confirmation | accepted by customer id=3 |

---

## Flow proven

The controlled rehearsal proved the full V1 delivery-bulky operational chain:

```text
request/order
→ manual quote accepted
→ Stripe TEST manual reservation
→ server-side PaymentIntent verify
→ payment_status = reserved
→ dispatch readiness allowed
→ test worker assignment
→ worker accepts
→ rehearsal completion proof
→ customer confirmation
→ finance capture readiness only
```

---

## Safety proof

Money and finance state after rehearsal:

```text
captured_count = 0
refunded_count = 0
billing_issued = 0
settlement_entries = 0
payouts = 0
```

Stripe PaymentIntent remains:

```text
status = requires_capture
capture_method = manual
amount_received = 0
captured = false/null
```

Finance capture readiness still includes:

```text
CAPTURE REQUIRES EXPLICIT OWNER APPROVAL — do not capture without a separate owner decision prompt.
```

---

## Hard rule for this UAT order

Order `171 / REHEARSAL-BULKY-20260701-142211` must remain a test artifact.

Do **not**:

- capture it
- invoice it
- payout it
- settle it
- treat it as a real customer delivery
- use it for public launch claims
- remove the UAT warning without owner approval

---

## Rehearsal conclusion

```text
DEMO / CONTROLLED PILOT FLOW = PASS
REAL PAID CUSTOMER = NOT APPROVED
STRIPE LIVE = NOT APPROVED
CAPTURE = NOT APPROVED
PUBLIC ADS = NOT APPROVED
```
