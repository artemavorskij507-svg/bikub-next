# BiKuBe V1 Real Customer Go / No-Go Board

**Status:** Owner decision board — first controlled real delivery-bulky customer
**Corridor:** Delivery-bulky Narvik/Ballangen
**Current result:** Demo / controlled UAT rehearsal passed

---

## Current launch status

```text
DEMO READY = YES
REAL PAID CUSTOMER = BLOCKED
STRIPE LIVE = BLOCKED
CAPTURE = BLOCKED
PUBLIC ADS = BLOCKED
```

---

## GO criteria

BiKuBe may move toward a first controlled real paid customer only when every item below is either approved or explicitly marked not applicable by owner/legal/accountant.

| Area | Requirement | Current status |
|---|---|---|
| Legal operator | Operator type decided: AS / ENK / private person / other | NO-GO — not decided |
| Organisation number | Org.nr inserted if applicable | NO-GO — missing/not confirmed |
| Legal address | Public legal address approved or alternative business address chosen | NO-GO — not approved for publication |
| Support email | Final support email confirmed and monitored | NO-GO — needs confirmation |
| Support phone | Optional public support phone decided | NO-GO — not decided / not published |
| Insurance | Transport / goods-in-transit / liability verified | NO-GO — needs verify |
| Accountant / MVA | Accountant and MVA/VAT status checked | NO-GO — needs verify |
| Worker agreement | Worker agreement accepted/signed | NO-GO — not signed |
| Worker | Real worker selected and briefed | NO-GO — needs owner confirmation |
| Dispatcher | Dispatcher/owner operating role selected | NO-GO — needs owner confirmation |
| Refund / cancellation | Policy approved | NO-GO — needs owner/legal verify |
| Terms | Terms approved for real customer use | NO-GO — draft only |
| Privacy | Privacy approved for real customer use | NO-GO — draft only |
| Stripe live | Stripe live mode decision approved | NO-GO — not approved |
| Capture procedure | First real capture procedure approved | NO-GO — not approved |
| First real order SOP | Owner confirms exact first customer handling SOP | NO-GO — pending |

---

## NO-GO while missing

BiKuBe must remain blocked for real paid customer launch while any of these are missing:

- legal entity/operator data
- organisation number if applicable
- public legal/business address decision
- final monitored support contact
- transport/goods/liability insurance verification
- accountant/MVA verification
- worker agreement
- real worker selection
- final refund/cancellation terms
- final Terms approval
- final Privacy approval
- Stripe live approval
- owner capture approval

---

## What is allowed now

Allowed:

- controlled demo using UAT/test orders
- owner/internal walkthroughs
- legal/accountant/insurance preparation
- worker onboarding preparation
- Terms/Privacy drafts review
- support contact verification
- Stripe test mode only

Not allowed:

- public ads
- real paid customer
- Stripe live mode
- capture
- refund
- payout
- settlement
- invoice issue
- real dispatch
- fake GPS/ETA/payment/legal promises

---

## Owner decision gates

### Gate 1 — Legal identity

Owner must decide:

```text
AS / ENK / private person / other
org.nr if applicable
public legal/business address
final data controller
```

### Gate 2 — Operations

Owner must confirm:

```text
worker selected
worker agreement accepted
support channel monitored
dispatcher role assigned
test delivery SOP understood
```

### Gate 3 — Finance / payment

Owner must confirm:

```text
accountant/MVA checked
Stripe live approved
refund/cancellation policy approved
capture approval procedure approved
```

### Gate 4 — First real customer

Before a first real customer is accepted:

```text
Terms approved
Privacy approved
support contact live
insurance verified
worker ready
owner confirms first customer order manually
```

---

## Current final status

```text
DEMO READY = YES
REAL PAID CUSTOMER = BLOCKED
STRIPE LIVE = BLOCKED
CAPTURE = BLOCKED
PUBLIC ADS = BLOCKED
```
