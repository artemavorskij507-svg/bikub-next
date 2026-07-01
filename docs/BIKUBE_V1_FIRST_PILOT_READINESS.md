# BiKuBe V1 First Pilot Readiness Report

**Date:** 2026-07-01
**Corridor:** Delivery-Bulky — Narvik/Ballangen
**Status:** DEMO-READY. Real-customer readiness: conditional (see blockers below).

---

## 1. Demo-ready status: ✅

The following flow is proven end-to-end in Stripe test mode:

```
Customer request form
→ Admin manual quote preparation
→ Customer quote acceptance
→ Stripe test reservation (manual capture, no charge)
→ Dispatch readiness shown in admin
→ Worker acceptance / rejection
→ Worker delivery milestones
→ Worker completion proof
→ Customer confirmation or dispute
→ Capture readiness gate (shows blockers, requires owner approval)
```

**No money has been captured. No invoice has been issued. No payout or settlement.**

---

## 2. Real-customer blockers

These must be resolved before accepting the first real paying customer:

### MUST VERIFY before first real customer

| # | Item | Status | Action needed |
|---|------|--------|---------------|
| 1 | **Stripe live mode keys** | ❌ Test mode only | Switch `STRIPE_KEY` and `STRIPE_SECRET` to live keys when ready — requires owner decision |
| 2 | **Vehicle / transport insurance** | ❌ Not verified | Verify with Norwegian insurance broker that delivery vehicle and goods-in-transit are covered |
| 3 | **MVA / VAT registration** | ❌ Not verified | Confirm with accountant if BiKuBe must charge MVA on delivery services at current revenue level |
| 4 | **Worker contract / agreement** | ❌ Not confirmed | Freelance or employment agreement must be in place before worker carries goods for pay |
| 5 | **Terms of service / customer agreement** | ❌ Not published | Customer-facing terms must be live before first paid order |
| 6 | **Privacy policy** | ❌ Not verified live | GDPR-compliant privacy policy must be accessible from public site |
| 7 | **Real payment capture path** | ❌ Not approved | Owner must explicitly approve first capture after first real delivery + proof + customer confirmation |
| 8 | **Cancellation/refund policy** | ❌ Not defined publicly | Customer must know cancellation terms before payment reservation |
| 9 | **Support channel** | ⚠️ Not public | A real phone number or email for customer support must be visible before launch |
| 10 | **Weight/size limits** | ⚠️ Not published | Explicit max weight/size per order must be stated on delivery page |

### SHOULD HAVE for smooth pilot

| # | Item | Status | Notes |
|---|------|--------|-------|
| 11 | Real worker trained on SOP | ⚠️ Pending | At least one worker must read and confirm the Worker SOP |
| 12 | Dispatcher trained on SOP | ⚠️ Pending | Owner or dispatcher must read and confirm the Dispatcher SOP |
| 13 | First 3-5 pilot customers identified | ⚠️ Pending | Controlled known customers reduce risk |
| 14 | npm assets built and deployed | ✅ Done | Build verified 2026-07-01 |
| 15 | Admin pilot checklist in OrderResource | ✅ Done | Delivery-bulky pilot section added |

---

## 3. Exact first pilot flow

### Customer steps

1. Goes to `https://bikube.no/services/delivery` → clicks **Bulky delivery**
2. Clicks CTA → lands on `/services/delivery-bulky/request`
3. Fills in:
   - Name, phone, email
   - Pickup address (Narvik/Ballangen)
   - Drop-off address (Narvik/Ballangen)
   - Item description, dimensions, weight
   - Stairs/elevator/helper notes
   - Confirms blocked goods
   - Confirms manual quote
4. Submits → lands on `/order-requests/{orderNumber}/received`
5. Page says: **"Your request is received. BiKuBe will contact you to confirm the quote."**

### Admin steps (dispatcher)

1. Opens `/admin/orders/{order}`
2. Reads Manual Quote Review section — verifies all checklist fields
3. Calls or messages customer to verify details
4. Clicks **Prepare manual quote** — enters NOK amount, included/excluded, conditions
5. Quote status → `quote_prepared`
6. Customer gets notification (if email configured) or is contacted manually

### Customer quote acceptance

1. Customer opens `/account/orders/{order}`
2. Sees quote amount, included/excluded, conditions
3. Clicks **Accept quote** → quote status → `quote_accepted`
4. Account page shows **"Continue to card reservation"**
5. Customer goes to `/account/orders/{order}/manual-quote/payment`
6. Enters card details (Stripe Elements)
7. Card is authorized (NOT charged) → payment status → `reserved`

### Dispatcher dispatch

1. Opens `/admin/dispatch-center` — order appears in dispatch queue
2. Verifies: payment reserved + contact confirmed + item verified
3. Assigns worker
4. Worker gets notification → opens `/worker/orders/{order}`
5. Worker accepts or rejects

### Worker execution

1. Travels to pickup address
2. Updates milestones in `/worker/orders/{order}`:
   - Arrived at pickup
   - Picked up
   - Arrived at drop-off
3. Submits completion proof text
4. Customer receives notification

### Customer confirmation

1. Customer opens `/account/orders/{order}`
2. Sees completion proof
3. Confirms or disputes

### Owner capture decision (SEPARATE APPROVAL REQUIRED)

1. Owner reviews completed order in `/admin/finance-control`
2. Reads capture readiness (all blockers must be cleared)
3. Sends explicit capture approval prompt
4. Only then: PaymentIntent is captured → customer card is charged

---

## 4. Exact pages involved

| Page | Role | Purpose |
|------|------|---------|
| `/services/delivery` | Public | Corridor selection |
| `/services/delivery-bulky/request` | Public | Order request form |
| `/order-requests/{orderNumber}/received` | Public | Confirmation |
| `/account/orders/{order}` | Customer | Quote view, accept/decline, proof confirm |
| `/account/orders/{order}/manual-quote/payment` | Customer | Card reservation |
| `/admin/orders/{order}` | Admin | Full order review, quote preparation |
| `/admin/dispatch-center` | Admin | Dispatch assignment |
| `/worker/orders` | Worker | Job list |
| `/worker/orders/{order}` | Worker | Milestone updates, proof submission |
| `/admin/finance-control` | Admin | Capture readiness, finance review |
| `/admin/support-tickets` | Admin | Dispute/support management |

---

## 5. Legal / insurance NEEDS VERIFY list

```
1. Transport insurance for goods-in-transit (NO law)
2. MVA/VAT on delivery services
3. Worker classification (freelance vs employed)
4. Data retention / GDPR for customer addresses
5. Terms of service compliant with Norwegian consumer law
6. Distance selling / right of withdrawal rules
7. Liability for damaged goods during delivery
8. Maximum weight/size that can legally be carried in planned vehicle
```

**None of these are verified by BiKuBe platform code. Owner must consult accountant and lawyer.**

---

## 6. What owner must do manually before first real customer

```
□ 1. Review and approve this readiness report
□ 2. Verify vehicle/goods insurance with broker
□ 3. Confirm accountant on MVA / invoicing rules
□ 4. Have worker read and sign/confirm Worker SOP
□ 5. Publish Terms of Service page with cancellation/refund policy
□ 6. Publish Privacy Policy page
□ 7. Add visible support contact (phone/email) to public site
□ 8. Decide and publish weight/size limits for bulky delivery
□ 9. Run 1-2 controlled test deliveries with known person (not public)
□ 10. When first real order completes: give explicit capture approval
□ 11. Switch Stripe to live mode when ready (separate owner decision)
```

---

## 7. Money state at pilot readiness

```
captured:            0   ✅
refunded:            0   ✅
invoiced:            0   ✅
settlement_entries:  0   ✅
payouts:             0   ✅
Stripe mode:         TEST only
```

**No real money movement until owner explicitly approves capture.**
