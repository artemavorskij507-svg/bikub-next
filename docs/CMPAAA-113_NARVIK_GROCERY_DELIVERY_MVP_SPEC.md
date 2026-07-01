# CMPAAA-113 — Narvik Grocery Delivery MVP Spec

Status: draft for owner/product review  
Issue: CMPAAA-113  
Scope: Narvik / Ballangen grocery delivery pilot  
Last inspected: 2026-06-18

## 1. Objective

Build the smallest honest grocery delivery workflow that turns a public request into a real BiKuBe order that an operator can review, price, dispatch, track, complete, and close without fake payment, fake GPS, fake partners, fake reviews, or fake readiness claims.

The central object is `Order`. Grocery delivery must use the existing Service Scenario Engine and Order Engine instead of becoming a separate one-off form.

## 2. MVP Promise

Customer promise:

- Customer submits a grocery delivery request for Narvik / Ballangen.
- BiKuBe operations reviews the request and confirms feasibility manually.
- Initial price is shown as an estimate, not a final paid checkout.
- Delivery is assigned only to a real approved worker.
- GPS appears only after a real worker location ping exists.
- Completion is accepted only through worker proof and customer/admin confirmation flow.

Operator promise:

- Every request becomes an auditable `Order`.
- Dispatch and support work from Admin OS queues.
- Payment/payout remain visibly blocked or manual until provider and accounting checks are approved.

## 3. Current Code Baseline

Observed current implementation:

- Public route exists for `/services/delivery-groceries/request`.
- `PublicOrderRequestController@store` validates scenario fields and calls `OrderEngine`.
- `OrderEngine` creates draft order, assigns order number, stores scenario key, records events, then submits it.
- `PricingEngine` creates an initial quote from active pricing rules.
- Seeded scenario key is `delivery.groceries`; public slug is `delivery-groceries`.
- Seeded fields for grocery delivery:
  - `pickup_address`
  - `dropoff_address`
  - `grocery_list`
  - `preferred_store`
  - `delivery_window`
  - `contact_phone`
- Seeded initial pricing rule is base `149 NOK`.
- Admin OS has Orders Hub, Dispatch Center, Live Operations Map, Finance Control, support ticket integration, worker assignment, worker GPS pings, completion proof, billing/payment records, and worker settlement surfaces.

Important caveats:

- Payment provider is not production-ready.
- Grocery partner catalog/store integration is not implemented.
- Live GPS needs HTTPS and mobile UAT before being advertised as available to customers.
- Price is an estimate, not a guaranteed checkout amount.

## 4. MVP User Flow

1. Customer opens delivery category or direct grocery request page.
2. Customer enters contact details, pickup/store, drop-off address, grocery list, preferred delivery window, and notes.
3. System creates `Order` with `service_scenario_key = delivery.groceries`.
4. System creates an initial quote.
5. Customer sees received confirmation with honest next-step wording: operations will review and confirm.
6. Admin reviews order in Orders Hub.
7. Admin checks blockers: missing customer ownership, missing quote, payment provider blocked, no worker assigned, no GPS yet.
8. Admin marks dispatch-ready only when manually verified.
9. Dispatcher assigns an approved worker.
10. Worker accepts and progresses through pickup/dropoff lifecycle.
11. Worker submits completion proof.
12. Customer or admin confirms or disputes completion.
13. Finance keeps invoice/payment/payout manual or blocked until approved provider/accounting setup exists.

## 5. Required MVP Fields

Customer fields:

- Name: required.
- Email or phone: at least one required.
- Phone: required for grocery delivery operations.
- Pickup address or preferred store: required operationally; current seeded `pickup_address` is required.
- Drop-off address: required.
- Grocery list: required.
- Preferred delivery window: required.
- Notes: optional.

Recommended field refinement before launch:

- Split `pickup_address` label for grocery delivery into "Store or pickup address" to match grocery use.
- Add optional substitution policy: "call me", "choose closest alternative", "skip unavailable item".
- Add optional budget cap for groceries, because grocery item cost is separate from delivery fee.
- Add consent checkbox for manual confirmation/contact.

## 6. Pricing MVP

Current seeded estimate:

- Delivery service fee estimate: `149 NOK`.
- Grocery goods cost: not included in estimate unless manually confirmed.
- Final total: manual review until purchasing/payment model is approved.

Customer-facing wording must say:

- "Delivery estimate from 149 NOK."
- "Grocery item cost is confirmed manually before purchase."
- "Payment coming soon" or "Manual confirmation" only.

Do not claim:

- Instant final price.
- Online payment ready.
- Automatic store checkout.
- Partner discount.

## 7. Operations MVP

Minimum operating checklist per order:

- Verify service area: Narvik / Ballangen.
- Verify store/pickup feasibility.
- Verify grocery list clarity and budget.
- Contact customer if substitutions or payment flow are unclear.
- Confirm worker availability.
- Mark dispatch-ready only after manual verification.
- Assign approved worker.
- Monitor lifecycle and support tickets.
- Require completion proof before closure.

Blockers that must stay visible:

- No approved worker.
- No real GPS ping.
- Payment provider not connected.
- Missing customer ownership.
- Missing or manual-review quote.
- Completion proof pending or disputed.

## 8. Public Site Copy Guardrails

Allowed:

- "Narvik / Ballangen pilot"
- "Manual confirmation"
- "ETA after dispatcher confirms"
- "Payment coming soon"
- "GPS after pickup when worker tracking is active"
- "Rating after launch"

Forbidden:

- Fake ETA.
- Fake completed order count.
- Fake ratings/reviews.
- Fake partner count.
- "Payment ready" before provider approval.
- "Live GPS ready" before HTTPS/mobile UAT evidence.

## 9. Launch Readiness Checklist

Technical:

- Confirm `/services/delivery-groceries/request` renders and submits in production-like environment.
- Confirm active scenario and fields exist in DB.
- Confirm quote is created and visible in admin.
- Confirm Orders Hub and Dispatch Center show the submitted order.
- Confirm worker assignment path works with approved worker account.
- Confirm GPS ping path works on HTTPS/mobile before customer claims.
- Confirm completion proof and customer/admin confirmation flow.

Business:

- Decide grocery purchase model: customer prepays goods, worker pays and reimburses, partner invoice, or manual operator purchase.
- Decide substitution and unavailable item policy.
- Decide service area boundaries and exception handling.
- Decide cancellation/refund policy.
- Decide support escalation route.

Compliance and finance:

- Verify MVA/tax handling with Norwegian accountant/authority.
- Verify employment/contractor model with Norwegian lawyer/accountant/authority.
- Verify grocery/food handling boundary if BiKuBe or worker handles fresh food.
- Verify insurance coverage for delivery work.
- Verify privacy/GDPR handling for addresses, phone numbers, GPS, and completion proof.

All legal/tax/accounting points require verification with Norwegian lawyer/accountant/authority.

## 10. Recommended Child Issues

1. Verify current grocery order request smoke path end-to-end without DB writes beyond a controlled test order approved by owner.
2. Refine grocery intake fields: substitution policy, budget cap, store label, manual confirmation consent.
3. Draft Norwegian customer-facing grocery delivery copy with honest readiness language.
4. Define grocery operations SOP for dispatcher and worker.
5. Define payment/purchase model options and approval checklist.
6. Verify GPS/customer tracking readiness under HTTPS/mobile UAT.

## 11. Acceptance Criteria

MVP is acceptable when:

- A real grocery request becomes a structured `Order`.
- Admin can see and triage the order.
- Dispatcher can assign a real approved worker.
- Worker can progress the lifecycle and submit proof.
- Customer/admin can confirm or dispute completion.
- Payment and payout states are honest and not faked.
- Public copy does not overclaim readiness.
- Launch blockers are visible in Admin OS.

## 12. Open Owner Decisions

- Which grocery purchase model should pilot use?
- Should BiKuBe start with one preferred store or allow free-form store requests?
- Should the first pilot be invitation/manual-only before public launch?
- What exact launch area is approved: Narvik only, Narvik + Ballangen, or wider Ofoten?
- What customer support channel is approved for live pilot?
