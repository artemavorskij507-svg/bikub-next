# BiKuBe V1 Delivery-Bulky Pilot — Dispatcher SOP

**Version:** V1 Pilot
**Corridor:** Delivery-Bulky — Narvik/Ballangen only
**Status:** Internal operational guide — not public
**Date:** 2026-07-01
> Controlled pilot operations note: This SOP is for owner-controlled internal pilot operations only. No public recruitment, no real customer dispatch, no payout promise, and no high-risk service expansion without owner approval and required verification.

---

## 1. Before accepting a delivery-bulky order

Read the full order in `/admin/orders/{order}` before anything else.

**Check the Manual Quote Review section:**

- [ ] Pickup address is present and specific (street + number)
- [ ] Drop-off address is present and specific (street + number)
- [ ] Item description is present and readable
- [ ] Dimensions / weight are provided or can be estimated from description
- [ ] Number of items is stated
- [ ] Floor / elevator / stairs info is provided or assumed ground floor
- [ ] Helpers needed field is filled or item is clearly one-person
- [ ] Fragile / disassembly notes are read — if disassembly needed, check worker capacity
- [ ] Customer contact (phone or email) is present
- [ ] Blocked goods confirmation: customer confirmed ✓
- [ ] Manual quote confirmation: customer confirmed ✓

**Hard stop if any of these are missing:**

- No pickup address → contact customer before proceeding
- No item description → contact customer before proceeding
- Blocked item detected → reject order with reason
- Unsafe weight/size without helper → do not assign solo worker

---

## 2. Blocked items — reject immediately

Do NOT accept delivery requests for:

- Alcohol or tobacco
- Medicine, prescriptions, pharmacy goods
- Weapons, ammunition, restricted goods
- Fuel, gas, hazardous chemicals, flammables
- Fireworks
- Live animals
- Cash, banking instruments
- Passenger transport (people)
- Tow / vehicle recovery
- Medical or personal care (social care role)
- Licensed electrical / plumbing / height work
- Illegal goods of any kind

If customer included any of the above: **reject order, add internal note, do not dispatch.**

---

## 3. Preparing the manual quote

Go to `/admin/orders/{order}` → **Prepare manual quote** button.

Fill in:
- Service subtotal (price for vehicle + labour)
- Fees (parking, toll, helper surcharge if needed)
- Tax (0 for small business unless MVA registered — VERIFY with accountant)
- Total (sum)
- Customer-facing note: explain what is included, time estimate, conditions
- Excluded: what is NOT included (e.g. disassembly, floor-by-floor carry if no elevator)
- Internal note: add dispatcher notes for worker

**Do NOT promise:**
- Fixed same-day guarantee
- Exact arrival time
- GPS tracking (not active in V1)
- Automatic price — all quotes are manual

**Copy truth to include:**
> "Price is for the described item only. Final price confirmed when dispatcher verifies pickup. ETA is estimated — dispatcher will message before arrival."

---

## 4. After customer accepts the quote

Check payment status in admin:

- If `payment_status = pending` → customer has not reserved payment yet
- If `payment_status = reserved` → Stripe manual-capture reservation is confirmed

**Do NOT dispatch if payment is not `reserved`.**

Check order in `/admin/dispatch-center`:

- Order appears in dispatch queue only when `payment_status = reserved`
- Assign only workers with known vehicle capacity for the item type
- Do not assign if worker is already on another active job unless confirmed capacity

---

## 5. Before worker assignment — call or message customer

Required checklist:
- [ ] Confirm item is ready at pickup address
- [ ] Confirm customer or another person will be present at pickup (or confirm access)
- [ ] Confirm someone will receive at drop-off (or confirm access method)
- [ ] Confirm any changes to size / weight not mentioned in form
- [ ] Confirm stairs situation is correct
- [ ] Estimate time window and send to customer (do not promise exact time)

---

## 6. After assigning worker

- Worker sees job in `/worker/orders`
- Worker accepts or rejects
- If worker rejects → re-assign manually, message customer with updated ETA
- Worker updates milestones: arrived pickup → picked up → arrived dropoff
- Worker submits completion proof text
- Customer receives notification to confirm or dispute

---

## 7. Do NOT do

- Do not create dispatch assignment if payment is not reserved
- Do not promise GPS location of worker to customer
- Do not promise real-time ETA
- Do not issue invoice automatically
- Do not capture payment automatically
- Do not settle/payout automatically
- Do not share customer address/phone with unassigned workers

---

## 8. Cancellation / problem handling

| Situation | Action |
|-----------|--------|
| Customer cancels before dispatch | Cancel order, add internal note, owner decides refund |
| Worker cannot do the job | Re-assign or cancel, contact customer |
| Item is unsafe / wrong | Reject, add internal note, contact customer |
| Customer disputes proof | Support ticket opened automatically, owner reviews |
| Payment reserved but job cannot be completed | Owner must decide: cancel PI via Stripe or reschedule |

**Owner must approve any refund or capture decision.**

---

## 9. UAT test orders

Orders with `source = uat_manual_quote_test` or `metadata.uat_label` set are test orders.

**Do NOT:**
- Dispatch UAT test orders to real workers
- Capture UAT test PaymentIntents
- Issue invoices for UAT orders
- Assign real customer to UAT order

Current UAT orders to avoid:
- `MQ-STRIPE-UAT-20260701100835` (order 154)
- `STRIPE-UAT-20260630215918` (order 112)
