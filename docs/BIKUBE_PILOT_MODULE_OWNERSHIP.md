---
Title: BiKuBe Pilot Module Ownership Map
Date: 2026-06-18
Status: PLANNING
Scope: Clear accountability for each service module in pilot phase
Audience: Founder, Engineering Lead, Product Manager
---

# BiKuBe Pilot Module Ownership Map

## Overview

Each service module (partner type) is owned by a **Module Lead** responsible for:
- Product requirements (what customers can do)
- Admin workflows (partner management)
- Partner onboarding & success
- Public page/landing (visual + forms)
- Worker assignment logic
- Go-to-market strategy (pitch, pricing, SLA)

**Module Lead** ≠ code owner. Code is owned by engineering team, but Module Lead sets requirements and validates delivery.

---

## Pilot Modules for Narvik/Ballangen Launch

### Module 1: Food Delivery / Restaurant Partnerships (GLF MaT)

**Business Case:**  
Restaurant with existing customer base wants BiKuBe to bring online delivery, table booking, and customer reach without managing their own platform.

**Module Lead:** [Assign TBD]

**Target Partner:** GLF MaT (Ukrainian/Azerbaijani restaurant in Narvik)

**Customer Flows:**
- [ ] View menu (categories, items, combos)
- [ ] Request delivery (address, phone, items, time)
- [ ] Reserve table (date, time, guests, special requests)
- [ ] View order status (pending, confirmed, in-delivery, delivered)
- [ ] Contact restaurant (phone, chat)
- [ ] Leave review/rating (post-delivery, only if real review system)

**Partner (Admin) Flows:**
- [ ] Login to partner portal / Filament
- [ ] View incoming delivery orders
- [ ] View incoming table reservations
- [ ] Confirm/reject orders
- [ ] Manage menu (categories, items, prices, availability)
- [ ] Manage combo offers & promotions
- [ ] View delivery/booking analytics (daily volume, cancellation rate)
- [ ] Manage partner profile (photo, description, hours, location)
- [ ] Payment reconciliation (weekly/monthly)

**Worker Flows:**
- [ ] Receive delivery job assignment
- [ ] Accept/reject job
- [ ] Navigate to pickup location
- [ ] Get items from restaurant
- [ ] Navigate to customer address
- [ ] Get proof-of-delivery (photo, signature)
- [ ] Mark complete

**Payment Model:**
- [ ] Vipps payment ready (manual confirmation for MVP)
- [ ] Commission: [X]% to BiKuBe per delivery
- [ ] Cash payment: restaurant collects from customer (manual)
- [ ] Partner payout: weekly to restaurant bank account

**Public Page:**
- Route: `/category/food` or `/partners/glf-mat`
- Status: PRODUCTION (live with CSS art food images)
- Features: Hero, menu cards, delivery form, booking form, reviews (sample), gallery
- Mobile: Responsive, tested

**Admin Resources:**
- [ ] GLFMaTDashboard page (exists)
- [ ] Menu management (create, edit, delete items)
- [ ] Delivery orders list with filters
- [ ] Booking requests list
- [ ] Analytics dashboard
- [ ] Promotions/combo manager

**Go-to-Market:**
- [ ] Demo ready (screenshot + walkthrough)
- [ ] Partner pitch deck (Russian version)
- [ ] SLA/contract drafted (what BiKuBe guarantees)
- [ ] Pricing model documented
- [ ] Success metrics (orders/day, satisfaction)

**Launch SLA (Expected):**
- Order confirmation: < 10 minutes
- Worker assignment: < 5 minutes
- Delivery time: 40-60 minutes (by agreement with partner)
- Payment reconciliation: weekly

**Success Metrics:**
- [ ] 5+ orders/day by week 4 of pilot
- [ ] Partner satisfaction > 8/10
- [ ] Customer NPS > 60
- [ ] Zero missing orders (100% fulfillment)

**Dependencies:**
- Menu database (Filament resource)
- Order workflow (already exists)
- Worker assignment (already exists)
- Partner portal (Filament admin)
- Vipps payment (wired, manual mode)

**Blockers / Known Issues:**
- [ ] Real menu data (partner must provide)
- [ ] Payment integration testing (Vipps sandbox)
- [ ] Photo/gallery assets (partner provides or we use placeholder CSS art)

**Status:** READY FOR PILOT (code foundation complete, waiting for partner sign-up)

**Owner Contact:** [Name] / [Email] / [Phone]

---

### Module 2: Grocery & Retail Delivery (Local Shop Pickup)

**Business Case:**  
Grocery stores & retail shops reach new customers via BiKuBe without setting up e-commerce platform. Customers order online, pick specific items, pay, get delivered.

**Module Lead:** [Assign TBD]

**Target Partners:** Local grocery store (Coop/Rema 1000), pharmacy, hardware store

**Customer Flows:**
- [ ] Browse store catalog (search, filter by category)
- [ ] Add items to cart (quantity, options)
- [ ] Request delivery (address, phone, delivery time)
- [ ] View order status
- [ ] Track delivery in real-time
- [ ] Leave feedback/rating

**Partner (Admin) Flows:**
- [ ] Manage product catalog (add, edit, disable out-of-stock items)
- [ ] Set product prices & discounts
- [ ] View incoming orders (confirming available items)
- [ ] Mark items as out-of-stock
- [ ] View order fulfillment rate
- [ ] Payment & commission tracking

**Worker Flows:**
- [ ] Receive delivery job (go to store, pick items, deliver to customer)
- [ ] Get order manifest (item list, store location)
- [ ] Navigate to store
- [ ] Collect items from shelf / cashier
- [ ] Navigate to customer address
- [ ] Delivery proof

**Payment Model:**
- [ ] Customer pays through BiKuBe (Vipps)
- [ ] BiKuBe takes commission (e.g., 15%)
- [ ] Store receives net payment weekly
- [ ] Delivery fee: fixed ($4-6) or percentage (5%)

**Public Page:**
- Route: `/category/groceries` or `/services/grocery-delivery`
- Status: TEMPLATE READY (needs partner data)
- Features: Store selection, product catalog, search, filters, cart, checkout
- Mobile: Responsive design

**Admin Resources:**
- [ ] Store management (add store location, hours, contact)
- [ ] Product/inventory manager (bulk upload, sync with POS if available)
- [ ] Order list with fulfillment status
- [ ] Store analytics (orders, popular items, revenue)

**Go-to-Market:**
- [ ] Pitch: "Reach customers who want home delivery without building website"
- [ ] SLA: Delivery within 2 hours of order confirmation
- [ ] Pricing: 15% commission + $5/delivery
- [ ] Success: 20+ orders/day by week 4

**Launch SLA:**
- Order confirmation: < 10 minutes (store staff)
- Delivery: < 2 hours from confirmation
- Item accuracy: 99%+ (critical for grocery)
- Refund process: 24 hours if out-of-stock item

**Success Metrics:**
- [ ] 20+ orders/day by week 4
- [ ] Item fulfillment accuracy > 98%
- [ ] Customer satisfaction > 8/10
- [ ] Partner onboarding < 4 hours

**Dependencies:**
- Product catalog management (Filament resource)
- Inventory/stock tracking (database extension?)
- POS integration (future, optional for MVP)
- Order-to-delivery workflow

**Blockers / Known Issues:**
- [ ] Product data import (manual or CSV?)
- [ ] Store location setup (address, hours, contact)
- [ ] Item accuracy handling (what if out-of-stock after order?)

**Status:** DESIGN PHASE (needs admin resource build + partner)

**Owner Contact:** [Name] / [Email] / [Phone]

---

### Module 3: Bulky Delivery (Furniture, Appliances, Classifieds)

**Business Case:**  
High-ticket items (furniture, appliances, classifieds items) need reliable, trackable delivery. Customers pay through BiKuBe, seller gets paid, BiKuBe handles logistics.

**Module Lead:** [Assign TBD]

**Target Partners:** Furniture stores, appliance dealers, classifieds sellers (Finn.no users), big-box retailers

**Customer Flows:**
- [ ] Browse items (furniture store catalog or Finn listing)
- [ ] Request delivery (check delivery areas, select date/time)
- [ ] Pay through BiKuBe (Vipps)
- [ ] Track delivery status (SMS/app updates)
- [ ] Receive delivery (with assembly offer if applicable)
- [ ] Proof of receipt (photo/signature)

**Partner (Admin) Flows:**
- [ ] Manage delivery zones & rates (flat fee or km-based)
- [ ] Set delivery time slots (next day, weekend, specific dates)
- [ ] View order status (pending confirmation, in-transit, delivered)
- [ ] Manage delivery requests (approve area/date or request customer reschedule)
- [ ] View driver assignments & tracking
- [ ] Assembly/installation service management (if applicable)

**Worker Flows:**
- [ ] Receive bulky delivery job (high-value, may require 2 workers)
- [ ] Get delivery details (item, weight, dimensions, customer address, special handling)
- [ ] Navigate to pickup location (store or warehouse)
- [ ] Coordinate with partner staff for item prep/wrapping
- [ ] Load item into vehicle
- [ ] Drive to customer address
- [ ] Get help from customer or schedule second worker if needed
- [ ] Place item in customer home (careful, may require damage agreement)
- [ ] Get signature or photo proof
- [ ] Mark complete

**Payment Model:**
- [ ] Partner sets delivery fee (or BiKuBe suggests)
- [ ] Customer pays through BiKuBe (Vipps)
- [ ] BiKuBe takes 20-25% commission
- [ ] Partner pays delivery cost to BiKuBe (worker payment + incentive)
- [ ] Partner receives net after commission + delivery cost

**Public Page:**
- Route: `/category/bulky-delivery` or `/services/delivery-large-items`
- Status: TEMPLATE (customized per partner)
- Features: Item weight/size calculator, delivery area map, time slot picker, rate calculator
- Mobile: Responsive

**Admin Resources:**
- [ ] Delivery zone manager (map with zones, rates per zone)
- [ ] Time slot management (availability calendar)
- [ ] Order list with delivery proof images
- [ ] Driver assignment history
- [ ] Revenue & cost tracking per delivery

**Go-to-Market:**
- [ ] Pitch: "Premium delivery for high-value items, customers trust BiKuBe tracking"
- [ ] SLA: Next-day delivery in Narvik, weekend options available
- [ ] Insurance: Liability coverage for damaged items (TBD)
- [ ] Success: 10+ bulky deliveries/week by month 2

**Launch SLA:**
- Delivery confirmation: same day
- Delivery window: within 2-hour window
- Damage claim: processed within 48 hours
- Refund: within 7 days if item refused

**Success Metrics:**
- [ ] 10+ bulky deliveries/week by month 2
- [ ] Delivery on-time rate > 95%
- [ ] Damage rate < 1%
- [ ] Customer satisfaction > 8.5/10 (high-value sensitive)

**Dependencies:**
- Delivery zone mapping (geo functionality)
- Time slot management (calendar/inventory system)
- Order history with proof images
- Insurance provider integration (TBD)

**Blockers / Known Issues:**
- [ ] Delivery insurance (legal requirement for high-value items?)
- [ ] Two-worker jobs (how to assign, coordinate, pay?)
- [ ] Item weight/dimension verification (fraud prevention)
- [ ] Customer damage claims (dispute handling)

**Status:** RESEARCH PHASE (needs legal review on liability + business model)

**Owner Contact:** [Name] / [Email] / [Phone]

---

### Module 4: Personal Assistant / Errands (Buy, Pick Up, Deliver)

**Business Case:**  
Busy customers hire BiKuBe worker to run errands (buy groceries, pick up packages, deliver to recipient, etc.). High-trust, flexible service.

**Module Lead:** [Assign TBD]

**Target Segment:** Busy professionals, elderly, families with young kids

**Customer Flows:**
- [ ] Create errand request (describe what you need, when, any special instructions)
- [ ] Propose budget (how much you'll pay)
- [ ] Worker accepts (worker proposes counter-budget if needed)
- [ ] Both confirm (agreement locked, payment reserved)
- [ ] Worker completes (photos, notes on what was bought/picked up)
- [ ] Customer confirms receipt
- [ ] Payment processed
- [ ] Leave feedback

**Partner: Not Applicable** (service is worker-to-customer, no partner/business owner)

**Worker Flows:**
- [ ] View available errand requests (customer needs, budgets, locations)
- [ ] Apply for errand (propose price, confirm timing)
- [ ] Customer accepts or counter-offers
- [ ] Once locked, worker executes errand
- [ ] Takes photos/notes of what was done
- [ ] Customer confirms, releases payment
- [ ] Earn commission (payment - platform fee)

**Payment Model:**
- [ ] Customer proposes budget (e.g., "Buy groceries, max $50 + $10 fee")
- [ ] Worker accepts or counters
- [ ] Once both agree, customer's card is charged $60 immediately
- [ ] Worker completes, gets paid (minus 10-15% platform fee)
- [ ] Any excess (receipts < budget) refunded to customer

**Public Page:**
- Route: `/category/errands` or `/services/personal-assistant`
- Status: LANDING PAGE ONLY (no direct ordering for pilot)
- Features: How it works, example tasks, worker testimonials, pricing info, CTA "Submit errand request"
- Mobile: Responsive

**Admin Resources:**
- [ ] Errand request management (view, match with workers)
- [ ] Worker performance (completion rate, customer rating)
- [ ] Dispute/refund handling
- [ ] Errand analytics (popular tasks, avg budget, conversion rate)

**Go-to-Market:**
- [ ] Pitch: "Get errands done faster, at fair prices, without commitment of hiring someone"
- [ ] Worker acquisition: "Flexible side income, set your own rates"
- [ ] SLA: Errand completed within agreed timeframe or refund

**Launch SLA:**
- Request confirmation: < 30 minutes
- Errand completion: within agreed timeframe (typically same day)
- Payment processing: instant to worker account

**Success Metrics:**
- [ ] 30+ errand requests/week by month 2
- [ ] Worker participation: 20+ registered workers
- [ ] Customer satisfaction > 8/10
- [ ] Completion rate > 95%

**Dependencies:**
- Flexible request/offer system (not standard order)
- Customer-to-worker messaging (or phone)
- Photo/proof submission
- Dispute resolution process

**Blockers / Known Issues:**
- [ ] Business classification: is this employment or gig work?
- [ ] Insurance: what if worker damages something during errand?
- [ ] Tax: how to handle 1099-like income for workers?
- [ ] Verification: background check for trust-based service?

**Status:** LEGAL REVIEW NEEDED (employment status + insurance)

**Owner Contact:** [Name] / [Email] / [Phone]

---

### Module 5: Auto Services (Tow, Inspection, Mobile Wash, Transport)

**Business Case:**  
Vehicle owners need mobile car services (emergency tow, pre-purchase inspection, mobile wash, car pickup/delivery for transport). Consolidate under BiKuBe dispatch.

**Module Lead:** [Assign TBD]

**Target Partners:** Tow companies, car inspection services, mobile wash services, car transport services

**Services Offered:**
1. **Emergency Tow** (24/7, GPS dispatch)
2. **Pre-Purchase Inspection** (visit buyer's location, inspect vehicle)
3. **Mobile Car Wash** (come to customer, wash vehicle on-site)
4. **Car Pickup/Delivery** (e.g., seller in another city, BiKuBe arranges transport)
5. **Car Import Assistance** (help navigate customs, transport)

**Customer Flows (per service):**
- [ ] Request service (location, vehicle type, urgency, preferred time)
- [ ] View available providers (tow company, wash service, inspector)
- [ ] Confirm booking (price, ETA, worker details)
- [ ] Track worker location (GPS in real-time)
- [ ] Service performed (photos, notes)
- [ ] Payment (Vipps or cash)
- [ ] Feedback/rating

**Partner (Admin) Flows:**
- [ ] View incoming service requests (tow calls, wash bookings, inspections)
- [ ] Accept/reject based on availability
- [ ] Assign to worker/technician
- [ ] Track completion
- [ ] View revenue & worker performance
- [ ] Manage pricing (base rate + extras for distance, car size)

**Worker Flows:**
- [ ] Receive service job assignment
- [ ] Navigate to customer location
- [ ] Perform service (tow, wash, inspect, etc.)
- [ ] Document with photos/notes (especially for inspections)
- [ ] Collect payment (if applicable)
- [ ] Mark complete

**Payment Model (varies by service):**
- [ ] Tow: Partner quotes price, customer pays through BiKuBe
- [ ] Wash: Fixed price (e.g., $50/wash), BiKuBe takes 20% commission
- [ ] Inspection: Fixed price + mileage, customer pays through BiKuBe
- [ ] Transport: Km-based pricing, partner sets rate

**Public Page:**
- Route: `/category/auto-services` or `/services/car-services`
- Status: TEMPLATE (needs service-specific pages)
- Features: Service selector, price calculator (km + type), booking form, service guarantee
- Mobile: Responsive

**Admin Resources:**
- [ ] Auto service partner dashboard (all services overview)
- [ ] Service-specific request lists (separate views for tow/wash/inspection)
- [ ] Pricing manager (flat fee, km-based, car-size multiplier)
- [ ] Worker/technician assignment (load balancing)
- [ ] Service history & analytics (completed, cancelled, revenue)

**Go-to-Market:**
- [ ] Target existing tow/wash/inspection companies: "Expand to new customers via BiKuBe"
- [ ] SLA: Tow within 30 minutes, wash within 24 hours, inspection within 48 hours
- [ ] Pricing: Transparent quotes, no surprises
- [ ] Success: 50+ auto service requests/week by month 2

**Launch SLA:**
- Tow call: Dispatch within 5 minutes, arrival within 30 minutes
- Wash: Confirmation within 1 hour, completion within 24 hours
- Inspection: Confirmation within 4 hours, scheduled within 48 hours
- Payment: Processed immediately, no cash handling disputes

**Success Metrics:**
- [ ] 50+ auto service requests/week
- [ ] Provider satisfaction > 8/10
- [ ] Customer satisfaction > 8.5/10 (high-value service)
- [ ] On-time arrival > 95%

**Dependencies:**
- Service-specific pricing models
- Km-based routing (GPS distance calculation)
- Service guarantees & SLA management
- Insurance (liability for tow, inspection, wash)

**Blockers / Known Issues:**
- [ ] Insurance: what's covered if worker damages car during wash/tow?
- [ ] Certification: are inspection workers certified?
- [ ] Liability: what if tow company causes damage to customer vehicle?
- [ ] Regulatory: towing permits, safety standards (Norway-specific)

**Status:** SCOPING PHASE (needs legal + business model finalization)

**Owner Contact:** [Name] / [Email] / [Phone]

---

## Module Prioritization Matrix

| Module | Priority | Launch | MVP Scope | Owner Assigned |
|--------|----------|--------|-----------|-----------------|
| Food Delivery (GLF MaT) | 🔴 P0 | Week 7 | Landing, orders, booking | TBD |
| Grocery Delivery | 🟠 P1 | Week 8 | Catalog, orders, tracking | TBD |
| Bulky Delivery | 🟠 P1 | Week 9-10 | Zones, pricing, tracking | TBD |
| Personal Assistant | 🟡 P2 | Week 11+ | Landing page, FAQ, contact | TBD |
| Auto Services | 🟡 P2 | Week 12+ | Service selector, booking | TBD |

---

## Module Handoff Checklist (Before Partner Launch)

For each module, confirm:

- [ ] **Public page ready** (landing, forms, mobile responsive)
- [ ] **Admin resources ready** (partner can see/manage orders)
- [ ] **Worker integration tested** (jobs appear in worker app)
- [ ] **Payment wired** (Vipps accepts transactions)
- [ ] **Tracking ready** (real-time GPS, order status)
- [ ] **SOP documented** (customer journey, partner workflow, worker SOP)
- [ ] **Legal reviewed** (contracts, liability, insurance)
- [ ] **Partner onboarded** (account created, data imported, staff trained)
- [ ] **UAT passed** (end-to-end test with real data)
- [ ] **Support ready** (contact info, escalation process, SLA)
- [ ] **Success metrics defined** (KPIs, reporting dashboard)
- [ ] **Launch date confirmed** (go-live announcement, PR)

---

## Module Owner Responsibilities Checklist

### Weekly
- [ ] Review incoming orders/requests (customer satisfaction)
- [ ] Check partner feedback (any issues or feature requests)
- [ ] Monitor success metrics (orders, fulfillment rate, NPS)
- [ ] Escalate blockers (legal, business, technical)

### Monthly
- [ ] Partner business review (revenue, SLA performance, roadmap)
- [ ] Customer feedback synthesis (common complaints, requests)
- [ ] Worker feedback (job quality, pay fairness, safety)
- [ ] Next month roadmap (features, improvements, risks)

### Before New Partner Onboarding
- [ ] Create partner agreement (legal review)
- [ ] Prepare onboarding materials (user guides, training)
- [ ] Set up admin account & data import
- [ ] Schedule launch date & marketing
- [ ] Brief support team on module specifics

---

## Next Steps

1. **Assign Module Leads** for each of 5 modules
2. **Schedule kickoff meeting** per module (clarify requirements, dependencies)
3. **Define MVP acceptance criteria** per module (what counts as "ready to launch")
4. **Identify blockers** (legal, data, partner readiness)
5. **Create module roadmap** (phases, timelines, dependencies)
6. **Set success metrics** (KPI dashboard per module)

---

**Document Owner:** Product Manager  
**Review Frequency:** After each partner onboarding  
**Last Updated:** 2026-06-18  
**Status:** PLANNING — Awaiting Module Lead assignments
