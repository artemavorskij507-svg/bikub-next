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
| Order payment status | failed after UAT cleanup; was reserved during rehearsal |
| UAT label | TEST REHEARSAL — DO NOT CAPTURE / DO NOT DISPATCH REAL CUSTOMER / DO NOT INVOICE |
| PaymentRecord ID | 57 |
| PaymentRecord status | failed after UAT cleanup; was reserved during rehearsal |
| Stripe PaymentIntent | pi_3ToP1jF4v3orClLu1FGG2foH |
| Stripe status | canceled after UAT cleanup; was requires_capture during rehearsal |
| Stripe capture method | manual |
| Stripe amount received | 0 |
| Stripe amount capturable | 0 after UAT cleanup; was 2500 during rehearsal |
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
→ payment_status = reserved during rehearsal
→ dispatch readiness allowed
→ UAT Stripe PaymentIntent later canceled for safety
→ payment_status = failed after cleanup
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
status = canceled after UAT cleanup
capture_method = manual
amount_received = 0
amount_capturable = 0
captured = false/null
```

Finance capture readiness still includes:

```text
CAPTURE REQUIRES EXPLICIT OWNER APPROVAL — do not capture without a separate owner decision prompt.
```


---

## Post-rehearsal UAT cleanup

After the rehearsal passed, the UAT Stripe PaymentIntent was canceled for safety so it cannot be accidentally captured later.

```text
Stripe PaymentIntent = canceled
PaymentRecord status = failed
Order payment_status = failed
amount_received = 0
captured_count = 0
```

This cleanup does not change the rehearsal result: the flow was proven in test mode, and no capture happened.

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
