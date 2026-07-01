# BiKuBe V1 Owner Launch Checklist

**Date:** 2026-07-01
**Corridor:** Delivery-Bulky — Narvik/Ballangen pilot
**Status:** Owner review and sign-off required before first real paying customer

---

## SECTION A — Legal and compliance (BEFORE first real customer)

- [ ] **A0. Real company data inserted**
  Add verified legal name, organisation number, registered address, support email and optional real monitored phone to Terms, Privacy and footer. Do not launch real paid customer flow with placeholders.


- [ ] **A1. Legal entity verified**
  Confirm company name, organisation number and registered address.
  Add to Terms of Service and Privacy Policy.

- [ ] **A2. Norwegian lawyer review**
  Have a Norwegian lawyer review the Terms of Service draft
  (`docs/BIKUBE_V1_TERMS_DRAFT.md` → `legal/terms` page).
  Special attention: cancellation/refund rights, distance selling rules, consumer law.

- [ ] **A3. Accountant / MVA verification**
  Confirm with Norwegian accountant:
  - Is MVA (VAT) applicable to delivery services at current revenue level?
  - How must invoices be structured?
  - What is the correct accounting treatment for held/reserved payments?

- [ ] **A4. Transport and goods-in-transit insurance**
  Contact Norwegian insurance broker and confirm:
  - Vehicle insurance covers commercial delivery use
  - Goods-in-transit insurance covers items during worker transport
  - Liability limits are acceptable for the item types offered

- [ ] **A5. Privacy Policy legal review**
  Have a Norwegian lawyer or Data Protection Officer review
  (`docs/BIKUBE_V1_PRIVACY_DRAFT.md` → `legal/privacy` page).
  Confirm GDPR obligations and data retention periods.

---

## SECTION B — Platform readiness (BEFORE first real customer)

- [ ] **B1. Stripe live mode decision**
  Decide: switch Stripe keys to live mode when ready.
  This is a separate explicit action — do not switch in code without owner decision.
  Current state: test mode only.

- [ ] **B2. Support contact published**
  Verify `support@bikube.no` is active, monitored and responds within agreed SLA.
  No public phone number is currently verified. If owner wants phone support, add only a real monitored number. Do not publish placeholder phone numbers.

- [ ] **B3. Weight and size limits published**
  Define and publish maximum weight (e.g. 100 kg) and maximum dimensions
  per order on the delivery page. Add to Terms of Service.

- [ ] **B4. Cancellation policy approved**
  Define and confirm cancellation/refund terms and add to Terms of Service.
  Must be visible to customer before payment reservation.

- [ ] **B5. Capture procedure confirmed**
  Confirm the owner-approved capture procedure:
  - After delivery + proof + customer confirmation, owner reviews in `/admin/finance-control`
  - Owner sends explicit capture approval via admin or separate command
  - No automatic capture

---

## SECTION C — Operational readiness (BEFORE first real customer)

- [ ] **C1. Dispatcher confirmed**
  At least one person assigned as dispatcher with:
  - Admin access to `/admin/dispatch-center` and `/admin/orders`
  - Read and confirmed Dispatcher SOP (`docs/BIKUBE_V1_DELIVERY_BULKY_PILOT_SOP.md`)
  - Access to customer contact channel

- [ ] **C2. Worker confirmed**
  At least one worker:
  - Read and confirmed Worker SOP (`docs/BIKUBE_V1_WORKER_SOP.md`)
  - Read and confirmed Worker Agreement (`docs/BIKUBE_V1_WORKER_AGREEMENT_DRAFT.md`)
  - Has appropriate vehicle for bulky delivery
  - Vehicle insurance confirmed (see A4)
  - Has worker account in BiKuBe system with worker profile

- [ ] **C3. Test delivery completed**
  Complete at least 1–2 controlled test deliveries with a known person (not public advertising):
  - Request form submitted
  - Manual quote prepared and accepted
  - Card reservation confirmed (Stripe test mode)
  - Worker assigned and accepts
  - Delivery milestones updated
  - Completion proof submitted
  - Customer confirmation received
  - Capture readiness verified (no blockers except owner approval)

- [ ] **C4. Support channel verified**
  A real support response path tested:
  - Customer sends email to support@bikube.no
  - Dispatcher or owner receives and responds
  - Escalation path to owner is clear

---

## SECTION D — First real paying customer (WHEN READY)

- [ ] **D1. All A + B + C sections above are complete**
- [ ] **D2. Stripe switched to live mode (explicit owner decision)**
- [ ] **D3. First real customer is a known, low-risk pilot customer**
- [ ] **D4. Dispatcher actively monitors during first job**
- [ ] **D5. After completion: owner gives explicit capture approval**

---

## SECTION E — What is NOT needed for pilot launch (can wait)

```
× Full GDPR technical compliance audit
× Automated data deletion/export
× Automated payout
× Automated invoice sending
× GPS live tracking
× Restaurant food delivery
× Tow / eco / classifieds
× Three.js bundle optimisation
× App store mobile app
× Public advertising / mass launch
```

---

## Current money state (at this checklist creation)

```
captured:            0   ✅
refunded:            0   ✅
invoiced (issued):   0   ✅
settlement:          0   ✅
payouts:             0   ✅
Stripe mode:         TEST only
```

---

## Next decisions for owner

```
1. Approve Stripe live mode switch
   → Separate explicit command when ready

2. Approve first capture
   → Only after: completed delivery + proof + customer confirmation + owner review
   → Explicit command: "BIKUBE OWNER CAPTURE APPROVAL — [PaymentIntent ID]"

3. Approve Terms/Privacy for public
   → After legal review and sign-off

4. Approve mass public launch
   → Only after all sections A + B + C are complete and verified
```
