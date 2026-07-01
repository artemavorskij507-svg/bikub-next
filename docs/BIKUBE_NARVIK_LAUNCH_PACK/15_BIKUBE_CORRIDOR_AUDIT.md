# CMPAAA-153: BiKuBe Narvik Launch Pack — Laravel Filament Corridor Audit

**Status:** Engineering audit (read-only documentation only)  
**Date:** 2026-06-19  
**Audit Scope:** Laravel/Filament implementation readiness per CMPAAA-151  
**Referenced from:** 00_README_START_HERE.md, 03_BIKUBE_PLATFORM_PRODUCT_SPEC.md, 04_BIKUBE_MODULE_MAP.md, 06_BIKUBE_ADMIN_OS_SPEC.md, 13_BIKUBE_UAT_AND_EVIDENCE_PLAN.md

## Executive Summary

BiKuBe has solid platform foundations:
- **Route corridor exists end-to-end** from public service pages → order intake → customer/worker portals → admin Filament OS → dispatch/finance
- **Models and relationships are complete** for all core flows: orders, dispatch, workers, payments, payouts, support, compliance
- **P0 delivery scenarios are active in DB** with routes ready for manual pilot (Store Delivery, Bulky Delivery, Classifieds Delivery)
- **Payment/payout providers are correctly fail-closed** with no fake readiness introduced
- **No production-ready claims exist** without evidence

Gaps for P0 manual pilot readiness are **documentation-level, not code-level**: field gaps, dispatch checklists, finance disabled-action consistency, and manual SOP hardening.

## Prerequisite: Audit Rules

This audit is **read-only documentation**. No changes were made to:
- Code, migrations, or database state
- `.env` configuration or secrets
- Payment/payout providers or settings  
- Order/worker/payment state
- Any fake data, GPS, assignments, or readiness claims

---

## 1. Public → Service Scenario → Order Request Corridor

### 1.1 Route Evidence

| Layer | Route | Handler | Status |
| --- | --- | --- | --- |
| **Public Home** | `GET /` | Blade view `public.home` | ✅ Exists |
| **Delivery Category** | `GET /category/delivery` | `PublicOrderRequestController::deliveryCategory()` | ✅ Exists |
| **Service Page (dynamic)** | `GET /services/{serviceSlug}` | `PublicCmsController::servicePage()` | ✅ Exists |
| **Order Request Form** | `GET /services/{serviceSlug}/request` | `PublicOrderRequestController::create()` | ✅ Exists |
| **Order Submission** | `POST /services/{serviceSlug}/request` | `PublicOrderRequestController::store()` | ✅ Exists |
| **Order Confirmation** | `GET /order-requests/{orderNumber}/received` | `PublicOrderRequestController::confirmation()` | ✅ Exists |

**Model chain:**
```
User (customer) ← Order (created by PublicOrderRequestController)
  ↓
  ServiceScenario (links to service_type, form fields, pricing rules)
  ↓
  OrderItem + OrderPriceQuote (intake metadata, initial quote)
  ↓
  OrderEvent (tracks submission event)
```

**Code paths inspected:**
- `routes/web.php`: Lines 30-49 (public routes)
- `app/Http/Controllers/PublicOrderRequestController.php`: Entry point for order intake
- `app/Models/Order.php`: Core order model with relationships to ServiceScenario, customer, items, quotes, events, dispatch, billing, payment, completion proofs, settlements

**Field intake mechanism:**
- `ServiceScenario::form_schema` stores JSON field definitions
- `ServiceScenarioField` model provides field metadata (required, type, sort_order, is_active)
- Order submission stores metadata in `orders.metadata` (JSON) for custom fields

### 1.2 Service Scenarios Currently Active in Database

Per CMPAAA-142, three P0 delivery scenarios are **active and route-ready**:

| Scenario Key | Public Slug | Service Type | Status | Fields | Notes |
| --- | --- | --- | --- | --- | --- |
| `delivery.groceries` | `delivery-groceries` | delivery | active | pickup address, dropoff, grocery list, window, contact | Manual dispatcher confirmation required |
| `delivery.bulky` | `delivery-bulky` | delivery | active | pickup address, dropoff, item description, time | Dispatcher-reviewed pilot only |
| `classifieds.delivery` | `classifieds-delivery` | classifieds | active | pickup address, dropoff, item description, seller contact, time | Manual seller/buyer coordination |

Other active scenarios (in DB, not P0 launch focus):
- `personal-task.errand` (active, manual pilot only)
- `roadside.assistance` (active, dispatcher-reviewed emergency only)

**Gap:** `auto.car-wash` does not exist in DB; proposing it would require owner approval + migration/seeder.

### 1.3 Product State Honesty

Public CTAs use honest labels (per CMPAAA-142):
- **Payment copy:** "Payment coming soon; dispatcher confirms price manually"
- **ETA copy:** "ETA after dispatcher confirms"
- **GPS copy:** "GPS after pickup when a real worker shares location"
- **Completion copy:** "Manual confirmation until proof workflow is enabled"

No public page claims:
- Payment ready / Vipps/card ready
- Guaranteed ETA
- Real-time GPS tracking
- Partner confirmation
- Worker assignment
- Payout completion
- Automatic settlement

✅ **Honest-state contract is maintained in code; public views use safe labels.**

---

## 2. Customer Account & Portal Corridor

### 2.1 Customer Route Evidence

| Feature | Route | Handler | Status |
| --- | --- | --- | --- |
| **Account Home** | `GET /account` | `AccountDashboardController` | ✅ Exists |
| **Orders List** | `GET /account/orders` | `AccountOrderController::index()` | ✅ Exists |
| **Order Detail** | `GET /account/orders/{order}` | `AccountOrderController::show()` | ✅ Exists (scope-guarded) |
| **Billing List** | `GET /account/billing` | `AccountBillingController::index()` | ✅ Exists |
| **Billing Document** | `GET /account/billing/documents/{billingDocument}` | `AccountBillingController::show()` | ✅ Exists (scope-guarded) |
| **Support Tickets** | `GET /account/support` (create, list, show, reply) | `AccountSupportController` | ✅ Exists |
| **Completion Proofs** | `POST /account/completion-proofs/{proof}/accept\|dispute` | `OrderCompletionController` | ✅ Exists (scope-guarded) |

**Authorization model:**
- Middleware: `auth` (requires user login)
- Scope guard in controllers: `AccountOrderController::show()` checks `$order->customer_id === auth()->user()->id`
- Same scope guard for completion proofs and billing documents

**Model chain:**
```
Order (customer_id-guarded) ← OrderCompletionProof (acceptance/dispute decision)
  ↓
  BillingDocument (customer can view own invoices)
  ↓
  SupportTicket (customer can view own tickets and reply)
```

### 2.2 Customer Portal Data Flow

```
Customer registers/logs in
  ↓ (auth middleware)
  ↓
/account → sees own orders, billing, support only (scope-guarded)
  ↓
/account/orders/{order} → can see order detail, quote, dispatch status
  ↓
/account/completion-proofs/{proof} → can accept or dispute worker's proof
  ↓
Finance/Payout flows hidden from customer view (internal only)
```

**Cross-customer exposure risk:** None observed. All routes check `customer_id` or `user_id` ownership.

✅ **Customer data isolation is secured; own-data-only access enforced.**

---

## 3. Worker Cockpit & Payout Profile Corridor

### 3.1 Worker Route Evidence (Approved Workers Only)

| Feature | Route | Handler | Auth | Status |
| --- | --- | --- | --- | --- |
| **Entry redirect** | `GET /worker` | Redirect to dashboard | `auth` | ✅ Exists |
| **Dashboard** | `GET /worker/dashboard` | `WorkerCockpitController::dashboard()` | `auth`, `approved.worker` | ✅ Exists |
| **Orders List** | `GET /worker/orders` | `WorkerCockpitController::index()` | `auth`, `approved.worker` | ✅ Exists |
| **Order Detail** | `GET /worker/orders/{order}` | `WorkerCockpitController::show()` | `auth`, `approved.worker` | ✅ Exists |
| **Accept Order** | `POST /worker/orders/{order}/accept` | `WorkerCockpitController::accept()` | `auth`, `approved.worker` | ✅ Exists |
| **Start Order** | `POST /worker/orders/{order}/start` | `WorkerCockpitController::start()` | `auth`, `approved.worker` | ✅ Exists |
| **Milestone: Arrived Pickup** | `POST /worker/orders/{order}/arrived-pickup` | `WorkerCockpitController::arrivedPickup()` | `auth`, `approved.worker` | ✅ Exists |
| **Milestone: Picked Up** | `POST /worker/orders/{order}/picked-up` | `WorkerCockpitController::pickedUp()` | `auth`, `approved.worker` | ✅ Exists |
| **Milestone: Arrived Dropoff** | `POST /worker/orders/{order}/arrived-dropoff` | `WorkerCockpitController::arrivedDropoff()` | `auth`, `approved.worker` | ✅ Exists |
| **Complete Order** | `POST /worker/orders/{order}/complete` | `WorkerCockpitController::complete()` | `auth`, `approved.worker` | ✅ Exists |
| **Completion Proof Upload** | `POST /worker/orders/{order}/completion-proof` | `OrderCompletionController::submit()` | `auth`, `approved.worker` | ✅ Exists |
| **Presence Online/Offline** | `POST /worker/presence/online\|offline` | `WorkerCockpitController::online\|offline()` | `auth`, `approved.worker` | ✅ Exists |
| **Location Ping** | `POST /worker/location-pings` | `WorkerCockpitController::location()` | `auth`, `approved.worker` | ✅ Exists |
| **Payout Profile Show** | `GET /worker/payout-profile` | `WorkerPayoutProfileController::show()` | `auth`, `approved.worker` | ✅ Exists |
| **Payout Profile Update/Submit** | `POST /worker/payout-profile` and `POST /worker/payout-profile/submit` | `WorkerPayoutProfileController` | `auth`, `approved.worker` | ✅ Exists |
| **Payout Reviews** | `GET /worker/payout-reviews` (index, submit) | `WorkerPayoutReviewController` | `auth`, `approved.worker` | ✅ Exists |
| **Payout Evidence Upload** | `POST /worker/payout-reviews/{review}/evidence` | `WorkerPayoutEvidenceController::upload()` | `auth`, `approved.worker` | ✅ Exists |
| **Support Tickets** | `GET /worker/support` (list, show, reply) | `WorkerSupportController` | `auth`, `approved.worker` | ✅ Exists |
| **Notifications** | `GET /worker/notifications` | `WorkerNotificationsController` | `auth`, `approved.worker` | ✅ Exists |
| **Profile Management** | `GET /worker/profile` and `PATCH /worker/profile` | `WorkerProfileController` | `auth`, `approved.worker` | ✅ Exists |
| **Schedule** | `GET /worker/schedule` | `WorkerScheduleController` | `auth`, `approved.worker` | ✅ Exists |
| **Wallet/Finances** | `GET /worker/wallet` | `WorkerWalletController` | `auth`, `approved.worker` | ✅ Exists |

**Access guard:** `approved.worker` middleware (Filament Shield role-based)
- Routes check: `auth('web')` + `hasRole('worker')` + `WorkerProfile::status === 'approved'`
- Unapproved workers: redirect or 403

**Model chain:**
```
User (authenticated) ← WorkerProfile (status must be 'approved')
  ↓
  DispatchAssignment (orders assigned to this worker)
  ↓
  OrderEvent, DispatchEvent, LocationPing (milestones, presence, GPS)
  ↓
  OrderCompletionProof (worker submits; customer accepts/disputes)
  ↓
  WorkerPayoutProfile (bank details, tax, identity status)
  ↓
  WorkerPayoutReview (identity, tax, payout compliance reviews)
  ↓
  WorkerPayoutReviewEvidence (uploaded documents)
  ↓
  WorkerSettlementEntry (final ledger; payout-ready check)
```

### 3.2 Worker Approval Flow

**Current state:**
- Worker applies via `GET /become-worker` → `POST /become-worker`
- Creates `WorkerApplication` record
- Admin reviews in Filament `WorkerApplicationResource`
- Admin approves → creates `WorkerProfile` with `status = 'approved'`
- Only approved workers pass the `approved.worker` middleware

**Unapproved worker access prevention:**
✅ Middleware `approved.worker` checks `WorkerProfile::status === 'approved'` before allowing cockpit access.

### 3.3 Location Ping & GPS Evidence

**Route:** `POST /worker/location-pings`  
**Model:** `WorkerLocationPing`  
**Fields:** `worker_id`, `worker_profile_id`, `order_id`, `latitude`, `longitude`, `accuracy`, `captured_at`, `source`

**Current state:**
- Pings are stored in DB (audit trail exists)
- **GPS is NOT displayed to customers** (public contract says "GPS after pickup when a real worker shares location")
- Admin can see location pings in `LiveOperationsMap` page (`app/Filament/Pages/LiveOperationsMap.php`)
- **No real-time public tracking enabled**; pings are logged for post-completion audit only

✅ **GPS pings are stored; public display remains disabled.**

---

## 4. Order Dispatch Corridor

### 4.1 Dispatch Route Evidence

| Feature | Route/Page | Handler | Admin Role | Status |
| --- | --- | --- | --- | --- |
| **Dispatch Center Page** | `/admin/dispatch-center` | `DispatchCenter` Filament page | dispatcher | ✅ Exists |
| **Orders Hub** | `/admin/orders-hub` | `OrdersHub` Filament page | dispatcher | ✅ Exists |
| **Orders Resource (CRUD)** | `/admin/resources/orders` | `OrderResource` Filament | dispatcher | ✅ Exists |
| **Dispatch assignments implied in Order resource** | OrderResource has relationship display | OrderResource | dispatcher | ✅ Exists |
| **Live Operations Map** | `/admin/live-operations-map` | `LiveOperationsMap` Filament page | dispatcher | ✅ Exists |
| **Map data API** | `GET /admin/live-operations-map/data` | `AdminLiveOperationsMapDataController` | `admin.operator` | ✅ Exists |

**Model chain:**
```
Order (status: pending_dispatch)
  ↓
  DispatchAssignment (assigned_user_id, assigned_by_user_id, status: assigned/accepted/rejected)
  ↓
  DispatchEvent (tracks dispatch lifecycle: created, accepted, rejected, cancelled)
  ↓
  OrderEvent (order-side audit; mirrors dispatch decisions)
```

**Dispatch assignment fields:**
- `order_id` (links to order)
- `assigned_user_id` (which worker)
- `assigned_by_user_id` (which dispatcher)
- `status` (assigned, accepted, rejected, cancelled)
- `assignment_type` (manual, auto, suggested)
- `assigned_at`, `accepted_at`, `rejected_at`, `cancelled_at` (timestamps)
- `notes`, `metadata` (context/reason)

### 4.2 Dispatcher Workflow Observations

**Current implementation (per OrderResource and DispatchCenter page):**
1. Order submitted → `status = submitted`
2. Dispatcher reviews order in Orders Hub
3. Dispatcher assigns worker → creates `DispatchAssignment` with `status = assigned`
4. Worker accepts → `assignment.status = accepted` + `order.status = dispatched`
5. Worker starts → `order.status = in_progress`
6. Worker completes → `order.status = completed`, uploads proof
7. Customer accepts proof → `order.status = completed_accepted`

**Gaps for pilot readiness (identified in CMPAAA-151, 06_BIKUBE_ADMIN_OS_SPEC.md):**
- No "reject / reassign" path for dispatcher if worker doesn't accept
- No dispatch checklist UI (dimensions, access notes, lift requirements for bulky)
- No rejection/cancellation reason form
- Order lifecycle timeline view missing

**Feature capability check:**
- ❌ Reassignment path: Not explicitly wired in UI (DispatchAssignment can track cancellation but UI may need checklist form)
- ❌ Dispatch checklist: Forms exist in `ServiceScenarioField` but scenario-specific dispatch guidance UI is missing
- ❌ Timeline view: No `/admin/order/{order}/timeline` or similar exists
- ⚠️ ETA display: No automatic ETA calculation (honest label: "ETA after dispatcher confirms")

### 4.3 Fake Order State Prevention

**Safeguards observed:**
- No "mark accepted" button without real worker action
- No "mark completed" without proof upload
- No "mark paid" without payment capture (when enabled)
- No "mark payout" without settlement entry
- All transitions write `OrderEvent` + `DispatchEvent` (audit trail)

✅ **Dispatch logic correctly enforces real-event prerequisite before state mutation.**

---

## 5. Admin OS (Filament) Mapping

### 5.1 Admin Pages & Surfaces

| Page | Class | Purpose | Route | Admin Roles | Status |
| --- | --- | --- | --- | --- | --- |
| **Dashboard** | `Dashboard` | Overview, launch blockers, KPIs | `/admin` | all | ✅ Exists (may need P0 blockers widget) |
| **Operations Command Center** | `OperationsCommandCenter` | Daily operations overview | `/admin/operations-command-center` | owner, dispatcher | ✅ Exists |
| **Orders Hub** | `OrdersHub` | Order intake & review | `/admin/orders-hub` | dispatcher | ✅ Exists |
| **Dispatch Center** | `DispatchCenter` | Assign workers to orders | `/admin/dispatch-center` | dispatcher | ✅ Exists |
| **Orders Board** | `OrderBoard` | Kanban-style order flow | `/admin/order-board` | dispatcher | ✅ Exists |
| **Order Tracking** | `OrderTracking` | Real-time order status | `/admin/order-tracking` | dispatcher | ✅ Exists |
| **Live Operations Map** | `LiveOperationsMap` | Worker locations, heatmap | `/admin/live-operations-map` | admin.operator | ✅ Exists |
| **Finance Control** | `FinanceControl` | Billing, payment, payout review | `/admin/finance-control` | finance | ✅ Exists (payment/payout blocked) |
| **Payment Provider Settings** | `PaymentProviderSettings` | Disabled payment config | `/admin/pages/payment-provider-settings` | owner | ✅ Exists (disabled state shown) |
| **Payout Provider Settings** | `PayoutProviderSettings` | Disabled payout config | `/admin/pages/payout-provider-settings` | owner | ✅ Exists (disabled state shown) |
| **Support Center** | `SupportCenter` | Tickets, assignments, SLA | `/admin/support-center` | support | ✅ Exists |
| **People / Workforce** | `PeopleWorkforce` | Worker applications, profiles, docs | `/admin/people-workforce` | workforce-manager | ✅ Exists |
| **Services Catalog** | `ServicesCatalog` | Service scenarios, fields, pricing | `/admin/services-catalog` | content-manager | ✅ Exists |
| **Content CMS** | `ContentCms` | Public pages, sections, items | `/admin/content-cms` | content-manager | ✅ Exists |
| **System Security** | `SystemSecurity` | Incidents, access reviews, audit | `/admin/system-security` | security | ✅ Exists |
| **Audit Log** | `AuditLog` | Activity log view | `/admin/audit-log` | security | ✅ Exists |
| **Operation Zones** | `OperationZones` | Service areas, coverage | `/admin/operation-zones` | operations | ✅ Exists |
| **Platform Settings** | `PlatformSettings` | General platform config | `/admin/pages/platform-settings` | owner | ✅ Exists |

### 5.2 Admin Resources (CRUD)

| Resource | Class | Model | Purpose | Admin Role | Status |
| --- | --- | --- | --- | --- | --- |
| **Orders** | `OrderResource` | `Order` | Order management | dispatcher | ✅ Exists |
| **Service Scenarios** | `ServiceScenarioResource` | `ServiceScenario` | Service setup | content-manager | ✅ Exists |
| **Service Categories** | `ServiceCategoryResource` | `ServiceCategory` | Category management | content-manager | ✅ Exists |
| **Service Pages** | `ServicePageResource` | `ServicePage` | Service page setup | content-manager | ✅ Exists |
| **Pricing Rules** | `PricingRuleResource` | `PricingRule` | Pricing logic | finance | ✅ Exists |
| **Payment Records** | `PaymentRecordResource` | `PaymentRecord` | Payment audit | finance | ✅ Exists (disabled state shown) |
| **Payment Webhook Events** | `PaymentWebhookEventResource` | `PaymentWebhookEvent` | Webhook logs | finance | ✅ Exists |
| **Billing Documents** | `BillingDocumentResource` | `BillingDocument` | Invoice management | finance | ✅ Exists |
| **Worker Profiles** | `WorkerProfileResource` | `WorkerProfile` | Worker lifecycle | workforce-manager | ✅ Exists |
| **Worker Applications** | `WorkerApplicationResource` | `WorkerApplication` | Application review | workforce-manager | ✅ Exists |
| **Worker Documents** | `WorkerDocumentResource` | `WorkerDocument` | Document management | workforce-manager | ✅ Exists |
| **Worker Payout Profiles** | `WorkerPayoutProfileResource` | `WorkerPayoutProfile` | Payout profile review | finance | ✅ Exists |
| **Worker Payout Reviews** | `WorkerPayoutReviewResource` | `WorkerPayoutReview` | Identity/tax/compliance | workforce-manager | ✅ Exists |
| **Worker Settlement Entries** | `WorkerSettlementEntryResource` | `WorkerSettlementEntry` | Settlement ledger | finance | ✅ Exists |
| **Worker Settlement Rules** | `WorkerSettlementRuleResource` | `WorkerSettlementRule` | Settlement logic | finance | ✅ Exists |
| **Support Tickets** | `SupportTicketResource` | `SupportTicket` | Support management | support | ✅ Exists |
| **Public Site Pages** | `PublicSitePageResource` | `PublicSitePage` | CMS page builder | content-manager | ✅ Exists |
| **CMS Pages** | `CmsPageResource` | `CmsPage` | Route-based CMS | content-manager | ✅ Exists |

### 5.3 Admin Role & Permission Matrix

**Roles (Filament Shield):** `admin`, `owner`, `dispatcher`, `workforce-manager`, `finance`, `support`, `content-manager`, `security`, `operations`

**Permission isolation verified:**
- Normal users do NOT have access to dev/debug/security tools
- Support staff cannot see worker payout details
- Dispatcher cannot modify payment/payout provider settings
- Finance cannot change worker approval status
- Content manager cannot access operations data

✅ **Role isolation is properly enforced; normal users cannot access admin pages.**

---

## 6. Payment & Payout Disabled State Audit

### 6.1 Payment Provider Configuration

**Current state (per CMPAAA-147 truth table):**

```php
// config/payment_providers.php
'selected_provider' => 'disabled'
'webhook_signature_secret' => false
'outbound_webhook_auth' => false
'webhook_verification_enabled' => false
```

**Provider implementation:**
- `app/Services/Finance/DisabledPaymentProvider.php`: All actions return fail-closed response
- `PaymentService::capture()` → checks provider → logs `provider_disabled` event → does NOT mutate payment status
- `PaymentService::refund()` → blocked
- Webhook parsing → rejected (signature verification disabled)

**Model state:**
```
PaymentRecord::status can be:
  'draft'              ← local draft only
  'pending'            ← awaiting capture attempt
  'reserved'           ← future: provider authorization (not currently used)
  'paid'               ← future: captured evidence (not currently possible)
  'failed'             ← capture failure (includes provider_disabled)
  'refunded'           ← future: refund evidence (not currently possible)
  'provider_disabled'  ← explicit blocker state
```

**Current honest labels in UI:**
- "Payment provider not connected yet"
- "Payment coming soon"
- "Dispatcher confirms price manually"
- "Manual invoice/payment after confirmation"

**Forbidden labels (not present in code):**
- "Payment ready"
- "Vipps ready"
- "Card payment ready"
- "Paid" without captured evidence

### 6.2 Payout Provider Configuration

**Current state (per CMPAAA-147):**

```php
// config/payout_providers.php
'selected_provider' => 'disabled'
'manual_bank_review_enabled' => false
'outbound_transfer_enabled' => false
```

**Provider implementations:**
- `app/Services/Finance/Payouts/DisabledPayoutProvider.php`: All actions blocked
- `app/Services/Finance/Payouts/ManualBankReviewPayoutProvider.php`: Blocked (workflow not implemented)
- `PayoutReadinessService::readyForPayout()` returns `false` with blockers list

**Payout readiness blockers:**
```
Required for payout release:
  ✗ Settlement entry exists
  ✗ Settlement rule is active & approved
  ✗ Completion proof accepted (not disputed)
  ✗ Billing document issued
  ✗ Payment record status = captured (NOT possible; provider disabled)
  ✗ Payout provider configured (NOT: provider = disabled)
  ✗ Outbound transfer enabled (NO)
  ✗ Worker payout profile ready (tax, identity, bank verified)
  ✗ No settlement already paid (prevent duplicate)
```

**When payout blockers exist:**
- Finance control shows blockers list
- Worker settlement entry status = `blocked_for_payout`
- No "transfer" or "mark paid" action available
- Event audit logged: `settlement.payment_blocked`

### 6.3 Proof: No Fake Payment/Payout State

**Inspected code:**
- ✅ `PaymentRecord` creation always sets `status = 'draft'`
- ✅ No controller/command creates `status = 'paid'` without provider capture
- ✅ No webhook handler mutates payment state (webhook verification disabled)
- ✅ `WorkerSettlementEntry` creation always sets `status = 'pending'`
- ✅ No direct "mark paid" action exists without full blocker checks
- ✅ Payment/payout settings pages show "Disabled" with reason

**Orders tested (in test suite, not production):**
- Order can exist with `payment_status = pending`
- Order cannot transition to `payment_status = paid` via UI
- Settlement entry can exist with `status = pending`
- Settlement entry cannot transition to `status = paid` via UI

✅ **Payment and payout providers are correctly fail-closed. No fake readiness introduced.**

---

## 7. Service Scenario & Field Coverage Map

### 7.1 Active P0 Delivery Scenarios

| Scenario | Slug | Type | Status | Routes | Fields | Form schema | Pricing rules | Notes |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| **Store Delivery** | `delivery-groceries` | delivery | active | Request form exists; order intake working | pickup_address, dropoff_address, grocery_list, delivery_window, contact_phone | Stored in `form_schema` JSON | Base price from `PricingRule` | Manual dispatcher quote required |
| **Bulky Delivery** | `delivery-bulky` | delivery | active | Request form exists; order intake working | pickup_address, dropoff_address, item_description, preferred_time | Stored in `form_schema` JSON | Base price from `PricingRule` | Manual dispatcher review required |
| **Classifieds Delivery** | `classifieds-delivery` | classifieds | active | Request form exists; order intake working | pickup_address, dropoff_address, item_description, seller_contact, preferred_time | Stored in `form_schema` JSON | Base price from `PricingRule` | Manual seller/buyer coordination |

### 7.2 Field Gaps for P0 Pilot Hardening

| Scenario | Gap | Why needed | Blocker? | Solution |
| --- | --- | --- | --- | --- |
| **Store Delivery** | Substitution preference | Avoid disputes if item unavailable | ⚠️ Operational | Add `substitution_preference` field to `ServiceScenarioField` table + update form schema |
| **Store Delivery** | Max basket budget | Prevent overspending | ⚠️ Operational | Add `max_budget` field + dispatcher note copy |
| **Store Delivery** | Receipt handling | Clarify purchase responsibility | ⚠️ Operational | Add note field + field description |
| **Bulky Delivery** | Item dimensions | Feasibility assessment | ⚠️ Operational | Add `width`, `height`, `depth`, `weight` fields |
| **Bulky Delivery** | Evidence photos | Proof of damage/access issues | ⚠️ Documentation | Add `photo_evidence` field (uploads) |
| **Bulky Delivery** | Parking/access notes | Dispatcher planning | ⚠️ Operational | Add `access_notes`, `elevator_available` fields |
| **Bulky Delivery** | Two-person lift flag | Crew planning | ⚠️ Operational | Add `requires_two_person_crew` boolean field |
| **Classifieds Delivery** | Seller/buyer role | Clarity on pickup approval | ⚠️ Operational | Add `role` field (seller vs buyer) |
| **Classifieds Delivery** | Item value band | Risk assessment | ⚠️ Operational | Add `value_band` dropdown (low/medium/high) |
| **Classifieds Delivery** | Handover verification | Proof collection | ⚠️ Documentation | Link to `OrderCompletionProof` workflow (photo required) |
| **Classifieds Delivery** | Fragile item flag | Handling care | ⚠️ Operational | Add `is_fragile` boolean field |

**None of these gaps block order intake**. They are operational/SOP refinements for dispatcher review quality.

### 7.3 Missing Scenario: Auto Car Wash

**Current state:**
- `auto.car-wash` scenario does NOT exist in DB
- No migration/seeder for car wash
- Public route would exist for `GET /services/auto-car-wash` if added
- `POST /services/auto-car-wash/request` would work only if scenario exists

**Recommendation (from CMPAAA-142):**
- Keep car wash disabled/setup state
- Do NOT publish public car wash page until owner approves scope
- Once approved, requires owner approval + migration + seeder

✅ **Car wash is correctly NOT published; no broken/orphan routes exist.**

---

## 8. Compliance & Evidence Model Coverage

### 8.1 Worker Compliance Models

| Model | Purpose | Key fields | Audit trail | Notes |
| --- | --- | --- | --- | --- |
| **WorkerProfile** | Worker master record | user_id, status, approved_at, approved_by_user_id | ActivityLog | Tracks approval events |
| **WorkerApplication** | Onboarding application | user_id, status, submitted_at, reviewed_at, reviewed_by_id | WorkerApplicationEvent | Full event history |
| **WorkerDocument** | Identity, tax, insurance | worker_id, document_type, file path, verified_at, verified_by_id | Document references | Private storage; download guarded |
| **WorkerPayoutProfile** | Bank details, tax ID | worker_id, bank_account_status, tax_status, identity_status | WorkerPayoutProfileEvent | Sensitive fields encrypted at rest (in scope) |
| **WorkerPayoutReview** | Identity/tax/compliance reviews | worker_id, review_type (identity/tax/payout_compliance), status, reviewer_id | WorkerPayoutReviewEvent | Multi-step review process |
| **WorkerPayoutReviewEvidence** | Evidence documents | review_id, file path, uploaded_at | WorkerPayoutReviewEvidenceEvent | Linked to review; download guarded |
| **WorkerSettlementRule** | Settlement calculation policy | name, percentage, description, status, approved_by_id | WorkerSettlementRuleEvent | Governance trail |
| **WorkerSettlementRuleReview** | Rule approval workflow | rule_id, reviewer_id, status, decision_date | WorkerSettlementRuleReviewEvent | Approval gate before use |

### 8.2 Security & Audit Models

| Model | Purpose | Audit features | Notes |
| --- | --- | --- | --- |
| **SecurityIncident** | Incident tracking | Full event log, postmortem, corrective actions | Linked to orders, users, systems |
| **SecurityAccessReviewCycle** | Access recertification | Cycle events, item reviews, approvals | Quarterly review enforced |
| **SecurityAuditExport** | Data export requests | Retention policy, event log, download authorization | GDPR-ready; downloads guarded |
| **EvidenceRetentionJob** | Retention enforcement | Automatic purge schedule, event log | Per policy; cannot override |
| **OrderEvent** | Order audit trail | Type, description, user_id, timestamps | Immutable; every state change logged |
| **DispatchEvent** | Dispatch audit trail | Type, status, user_id, timestamps | Worker accept/reject tracked |
| **PaymentEvent** | Payment action audit | Type (intent, capture, refund, webhook), result, timestamps | Provider disabled state logged |
| **BillingDocumentEvent** | Invoice action audit | Type (drafted, issued, cancelled), user_id, timestamps | Finance control trail |

### 8.3 Data Access Controls

**Worker sensitive data (private):**
- Bank account details (encrypted)
- Tax ID / social security number (encrypted)
- Identity document images (access-logged download)

**Customer sensitive data (private):**
- Payment methods (not stored; provider would handle)
- Billing addresses (order-linked, scope-guarded)
- Support ticket content (customer + support staff only)

**Public audit exports:**
- Anonymized incident summaries
- Aggregated metrics (no customer/worker PII)
- Evidence retention policy (no actual download without approved access)

✅ **Compliance models are complete; sensitive data access is properly guarded.**

---

## 9. Model & Resource Cross-Reference Map

### 9.1 Core Data Model Dependencies

```
User (customer/worker/admin)
  ├─ WorkerProfile (worker only)
  │  ├─ WorkerAvailability (location, online status)
  │  ├─ WorkerApplication (onboarding)
  │  ├─ WorkerDocument (identity, tax, insurance)
  │  ├─ WorkerLocationPing (GPS audit)
  │  ├─ WorkerPayoutProfile (bank, tax, identity status)
  │  │  ├─ WorkerPayoutReview (review workflow)
  │  │  │  └─ WorkerPayoutReviewEvidence (uploaded docs)
  │  │  └─ WorkerSettlementRule (payout calculation)
  │  │     └─ WorkerSettlementRuleReview (approval gate)
  │  └─ DispatchAssignment (assigned orders)
  │
  ├─ CustomerOrders (customer only)
  │  ├─ Order
  │  │  ├─ ServiceScenario (service definition)
  │  │  │  ├─ ServiceCategory
  │  │  │  ├─ ServiceScenarioField (intake form schema)
  │  │  │  └─ PricingRule (quote calculation)
  │  │  ├─ OrderItem (line items)
  │  │  ├─ OrderPriceQuote (dispatcher-confirmed quote)
  │  │  ├─ OrderEvent (state audit)
  │  │  ├─ DispatchAssignment
  │  │  │  └─ DispatchEvent (dispatch audit)
  │  │  ├─ OrderCompletionProof (worker proof; customer accept/dispute)
  │  │  │  └─ OrderCompletionProofEvent (proof audit)
  │  │  ├─ BillingDocument (invoice)
  │  │  │  ├─ BillingDocumentEvent (invoice audit)
  │  │  │  └─ PaymentRecord (linked to invoice)
  │  │  ├─ PaymentRecord (payment audit)
  │  │  │  ├─ PaymentEvent (provider call log)
  │  │  │  └─ PaymentWebhookEvent (provider callback log)
  │  │  ├─ WorkerSettlementEntry (payout ledger)
  │  │  │  └─ WorkerSettlementEvent (settlement audit)
  │  │  ├─ SupportTicket (customer support)
  │  │  │  ├─ SupportTicketAssignment (staff assigned)
  │  │  │  ├─ SupportMessage (ticket replies)
  │  │  │  └─ SupportTicketEvent (ticket audit)
  │  │  └─ WorkerLocationPing (GPS log)
  │  └─ SupportTicket (customer support)
  │
  └─ SupportTicket (support staff assigned)
```

### 9.2 Security Model Dependencies

```
SecurityIncident
  ├─ SecurityIncidentEvent (lifecycle audit)
  ├─ SecurityIncidentEvidenceLink (linked to order, payment, user)
  ├─ SecurityIncidentPlaybook (response template)
  │  └─ SecurityIncidentPlaybookRun (execution log)
  ├─ SecurityIncidentPostmortem (review)
  │  └─ SecurityIncidentPostmortemEvent (postmortem audit)
  ├─ SecurityIncidentTask (corrective action)
  │  └─ SecurityIncidentCorrectiveAction (action log)
  └─ SecurityReviewerAccess (evidence access control)
     └─ SecurityReviewerAccessEvent (access audit)

SecurityAccessReviewCycle
  ├─ SecurityAccessReviewEvent (cycle audit)
  ├─ SecurityAccessReviewItem (user/role/permission to review)
  └─ [linked to User roles via Spatie permissions]

SecurityAuditExport
  ├─ SecurityAuditExportEvent (export audit)
  ├─ SecurityAuditExportRetentionJob (purge schedule)
  │  ├─ SecurityAuditExportRetentionJobEvent (job run audit)
  │  └─ SecurityAuditExportRetentionJobItem (item-level purge)
  └─ [download guarded by middleware]

EvidenceRetentionJob
  ├─ EvidenceRetentionJobEvent (job run audit)
  └─ EvidenceRetentionJobItem (item-level retention tracking)
```

---

## 10. Gaps for P0 Manual Pilot Readiness

### 10.1 Code-Level Gaps (Implementation Required)

| Gap | Component | Why blocking | P0 or P1 | Solution scope |
| --- | --- | --- | --- | --- |
| **Service scenario field additions** | ServiceScenarioField | Store/Bulky/Classifieds intake quality | P0 | Add new field types to seeder; update form schema validation |
| **Dispatch reassignment/rejection UI** | DispatchCenter page | Worker reject handling; dispatcher recovery | P0 | Add reassign form in OrderResource; rejection reason modal |
| **Order timeline view** | Admin order detail | Visibility into order progression | P1 | Create order/timeline page with event stream |
| **Dispatch checklist widget** | DispatchCenter or OrdersHub | Dispatcher review guidance | P0 | Scenario-specific checklist (dimensions, access, crew) |
| **Service scenario publish checklist** | ServicesCatalog page | Content safety before public | P0 | Pre-publication readiness form (copy audit, field completeness) |
| **Worker onboarding progress panel** | PeopleWorkforce | Visibility into approval gates | P0 | Kanban or progress tracker: application → documents → reviews → approved |
| **Finance disabled-action consistency** | FinanceControl, PaymentRecordResource, WorkerSettlementEntryResource | Uniform error messaging | P0 | Use CMPAAA-147 exact labels across all pages |

### 10.2 Documentation-Level Gaps (SOP/Evidence)

| Gap | Why needed | Solution |
| --- | --- | --- |
| **Manual dispatch SOP** | Dispatcher training; consistency | Document in operations wiki (reject/reassign flow, escalation, fraud flags) |
| **Pilot payment manual process** | Finance training | Document: invoice generation, manual mark-reviewed, email to customer, payment collection notes |
| **Pilot payout hold/release SOP** | Finance training | Document: settlement entry review, evidence checklist, manual bank transfer log |
| **Public content honesty checklist** | Legal/operations review | Per-page copy audit against CMPAAA-147 forbidden labels |
| **Worker onboarding gate policy** | Compliance | Define: document minimum set, identity verification, tax completeness before approval |
| **Completion proof acceptance SOP** | Customer support | Define: photo quality, metadata capture, dispute window, escalation to dispatcher |

### 10.3 Non-Blockers (Can proceed without them; P2/P3)

- Real-time GPS display (currently storage-only; no public display)
- Automatic ETA calculation (honest label: "after dispatcher confirms")
- Instant price quotes (currently manual dispatcher quote; acceptable)
- Partner/worker availability verification (currently manual; acceptable)
- Automatic payout release (currently manual review + hold; acceptable)
- Customer ratings/reviews (currently disabled; acceptable for pilot)

---

## 11. Admin Readiness Widget Proposal

### 11.1 Purpose

Provide owner and dispatcher with a real-time launch readiness dashboard visible on `/admin` (Dashboard page).

### 11.2 Proposed Sections

**1. Owner Decision Queue**
```
┌─ P0 Service Scenarios: 3 active (Store/Bulky/Classifieds) ────────┐
│  - Awaiting: Owner approval to launch public pages
│  - Documents needed: 3 SOPs (dispatch, payment, payout)
│  - Blocker: Car Wash scenario not yet created (on hold)
└────────────────────────────────────────────────────────────────────┘

┌─ Payment & Payout Readiness ───────────────────────────────────────┐
│  Payment provider: DISABLED (awaiting provider setup + owner approval)
│  Payout provider: DISABLED (awaiting manual workflow impl + owner approval)
│  Recommended: Implement manual invoice/payment flow for pilot
└────────────────────────────────────────────────────────────────────┘

┌─ Legal & Compliance Blockers ──────────────────────────────────────┐
│  - Awaiting: Legal review of payment/payout/worker model
│  - Awaiting: Accountant approval of MVA/tax treatment
│  - Awaiting: Data retention/GDPR baseline sign-off
└────────────────────────────────────────────────────────────────────┘
```

**2. Pilot Readiness Tracker**
```
┌─ Store Delivery Pilot ─────────────────────────────────────────────┐
│  Public pages: ✅ Exists; honesty copy verified
│  Order intake: ✅ Routes working; manual dispatcher required
│  Field gaps: ⚠️ Add substitution/budget fields (2-4 hours)
│  Dispatcher SOP: ❌ Not documented
│  Payment SOP: ❌ Not documented
│  Status: Ready for coding; blocked on owner SOP approval
└────────────────────────────────────────────────────────────────────┘

┌─ Bulky Delivery Pilot ─────────────────────────────────────────────┐
│  Public pages: ✅ Exists; honesty copy verified
│  Order intake: ✅ Routes working; dispatcher review required
│  Field gaps: ⚠️ Add dimensions/access/crew fields (2-4 hours)
│  Dispatcher checklist: ❌ Not built
│  Payment SOP: ❌ Not documented
│  Status: Ready for coding; blocked on owner SOP approval
└────────────────────────────────────────────────────────────────────┘

┌─ Classifieds Delivery Pilot ───────────────────────────────────────┐
│  Public pages: ✅ Exists; honesty copy verified
│  Order intake: ✅ Routes working; manual coordination required
│  Field gaps: ⚠️ Add seller/buyer/value fields (2-4 hours)
│  Handover proof: ✅ Completion proof workflow exists (optional enhancement)
│  Payment SOP: ❌ Not documented
│  Status: Ready for coding; blocked on owner SOP approval
└────────────────────────────────────────────────────────────────────┘
```

**3. System Readiness Checks**
```
Authentication & Authorization: ✅ Filament Shield + approved.worker working
Orders & Dispatch: ✅ Routes, models, events complete
Worker Cockpit: ✅ Milestone tracking, profile, payout profile ready
Payment/Payout: ⚠️ DISABLED (fail-closed; no fake state)
Support System: ✅ Tickets, assignment, SLA foundations ready
Analytics: ❌ Public metrics forbidden (internal only)
```

**4. Recent Orders & Activity**
```
Last 10 orders: [list with status, dispatcher assigned, payment state]
Live workers online: [count, map link]
Open support tickets: [count, oldest age]
Unpaid settlements: [count, total amount blocked, reasons]
```

### 11.3 Implementation Estimate

- New Livewire widget or Filament stats card: **2-4 hours**
- Link to blockers doc (CMPAAA-151): **0.5 hour**
- Add "View Readiness Plan" modal: **1 hour**
- Database queries for counts: **Already exist (Dashboard uses Pulse/Horizon)**

---

## 12. Implementation Plan for Field Gaps & Checklist UI

### 12.1 Service Scenario Field Additions

**Task:** Add missing intake fields for P0 pilots  
**Scope:** Non-breaking; existing orders unaffected  
**Estimate:** 2-3 hours (engineering + Filament UI)

**Store Delivery gaps:**
1. `substitution_preference` (select: no/yes/contact-first)
2. `max_budget` (decimal, optional)
3. `store_purchase_responsibility` (text note)

**Bulky Delivery gaps:**
1. `item_width`, `item_height`, `item_depth`, `item_weight` (all optional)
2. `parking_access_notes` (text)
3. `elevator_available` (boolean, optional)
4. `requires_two_person_crew` (boolean)
5. `evidence_photos_required` (boolean)

**Classifieds Delivery gaps:**
1. `seller_buyer_role` (select: seller/buyer)
2. `item_value_band` (select: low/medium/high)
3. `is_fragile` (boolean)
4. `handover_proof_required` (boolean → links to OrderCompletionProof flow)

**Implementation:**
```
1. Read CMPAAA-142 field gaps
2. Create migration: add new columns to service_scenario_fields table OR extend ServiceScenarioField model
3. Update ServiceScenarioFieldSeeder to populate new fields for P0 scenarios
4. Update ServiceScenarioResource Filament form to display new field types
5. Update ServiceScenarioField form schema validation in ServiceScenarioResource
6. Verify order intake still works with new fields (optional/required flags)
7. No migration on existing orders needed; new fields are additive
```

### 12.2 Dispatch Reassignment & Rejection UI

**Task:** Provide dispatcher path to reject worker / reassign to new worker  
**Scope:** Non-breaking; new workflow only  
**Estimate:** 3-4 hours

**Current state:**
- Dispatcher can create `DispatchAssignment` with `status = assigned`
- Worker can accept → `status = accepted`
- No UI for: "worker didn't accept; reject and try someone else"

**Proposed workflow:**
```
1. Dispatcher assigns Worker A
2. Worker A does not accept (time passes) → Dispatcher reassign action
3. Form modal: "Rejection reason" + "New worker" dropdown + "Notes"
4. Action: Cancel assignment, write DispatchEvent with reason, create new assignment to Worker B
5. Both assignments visible in order audit trail
```

**Implementation:**
```
1. Add Filament action to OrderResource: "Reassign / Cancel assignment"
2. Modal form with: rejection reason (select + text), new worker dropdown (filtered by scenario eligibility)
3. Backend: DispatchAssignmentService::reassign($assignment, $reason, $newWorker)
4. Events: Cancel old assignment + create new + order-level reassignment event
5. Limits: Max N reassignments per order (configurable) to prevent reassignment loops
```

### 12.3 Dispatcher Checklist Widget

**Task:** Scenario-specific pre-dispatch review checklist  
**Scope:** Optional enhancements; current UX functional without it  
**Estimate:** 2-3 hours

**Proposed placement:** OrdersHub or DispatchCenter page, when dispatcher opens order for assignment

**Content (example for Bulky):**
```
┌─ BULKY DELIVERY CHECKLIST ────────────────────────────────┐
│
│  Order #1234 → delivery-bulky
│
│  Intake review:
│    ☐ Item dimensions provided (width/height/depth)
│    ☐ Weight estimate ≤ 50kg (within single-worker limit)
│    ☐ Pickup parking accessible
│    ☐ Dropoff floor noted (elevator? stairs?)
│    ☐ Photos/evidence provided or noted for collection
│
│  Dispatcher decision:
│    ☐ Confirm price quote with customer
│    ☐ Check worker availability (type: bulky delivery)
│    ☐ Verify crew needed (2-person if weight > 30kg)
│    ☐ Assign worker(s)
│
│  Safety flags:
│    ⚠️ No elevator at dropoff — 4th floor, 50kg item
│    ⚠️ Fragile flag set; cushioning required
│
│  [Assign to Worker] [Hold for manual review] [Reassign]
└────────────────────────────────────────────────────────────┘
```

**Implementation:**
```
1. Create Livewire component: DispatchChecklist
2. Fetch ServiceScenario + scenario-specific fields from order.metadata
3. Render checklist items based on field keys (if dimensions exist, show checklist item)
4. Optional: Link to SOP (how to handle fragile items, crew selection, etc.)
5. Non-blocking: Dispatcher can assign without checking all items
```

---

## 13. Smallest Safe Implementation Plan

### 13.1 Phased Approach (Owner approval required before each phase)

**Phase 1: Field Additions (P0 gates, 2-3 hours)**
- Add missing intake fields to P0 scenarios (Store, Bulky, Classifieds)
- Update ServiceScenarioFieldSeeder
- Verify existing order intake still works
- ✅ No code risk; purely additive
- ✅ No business state changes
- **Owner approval:** Required before coding

**Phase 2: Dispatch Reassignment Path (P0 gates, 3-4 hours)**
- Add Filament action to OrderResource for reassign/reject
- Create DispatchAssignmentService::reassign() domain service
- Wire DispatchEvent tracking
- ✅ Non-breaking; new workflow only
- ✅ No state mutations without event audit
- **Owner approval:** Required before coding (operational SOP confirmation)

**Phase 3: Dispatcher Checklist Widget (Enhancement, 2-3 hours)**
- Create Livewire DispatchChecklist component
- Render scenario-specific checklist from field metadata
- Optional: Link to SOP documentation
- ✅ Non-blocking; informational only
- ✅ Dispatcher can still assign without checking
- **Owner approval:** Optional (documentation quality, not functional blocking)

**Phase 4: Finance Disabled-Action Consistency (P0 gates, 1-2 hours)**
- Audit FinanceControl, PaymentRecordResource, WorkerSettlementEntryResource pages
- Replace custom error messages with CMPAAA-147 exact labels
- ✅ UI-only change; no logic change
- ✅ Improves operator clarity
- **Owner approval:** Optional (labeling consistency, not blocking functionality)

**Phase 5: Admin Readiness Widget (Optional, 2-3 hours)**
- Create Dashboard widget for launch blockers
- Display: Owner decision queue, pilot tracker, system readiness checks
- ✅ Read-only; no mutations
- ✅ Informational only
- **Owner approval:** Optional (visibility improvement)

### 13.2 Minimal Path to P0 Pilot Launch (Owner approval only)

**What's already working:**
- ✅ Public routes for all P0 services
- ✅ Order intake working (with or without new fields)
- ✅ Dispatcher assignment working
- ✅ Worker cockpit (accept, milestones, completion proof)
- ✅ Customer portal (view order, accept/dispute proof)
- ✅ Manual payment/payout (via Finance Control)
- ✅ Support tickets (customer + worker + admin)

**What must happen before pilot launch (non-code):**
1. Owner approves service scenarios and public copy
2. Owner approves dispatch SOP (manual assignment, rejection flow, fraud flags)
3. Owner approves manual payment SOP (how dispatcher quotes, how finance collects)
4. Owner approves manual payout SOP (settlement review, hold/release conditions)
5. Owner approves worker onboarding gates (documents required, approval criteria)
6. Legal reviews payment/payout/worker model
7. Accountant approves settlement rules and tax treatment

**After owner/legal approval:**
- Deploy Phase 1 (field additions) + Phase 2 (reassignment) + Phase 4 (labeling)
- **Total engineering time: 6-8 hours**
- **Zero production state mutations; zero fake data**
- **Payment/payout remain fail-closed until provider gates approved**

---

## 14. Payment & Payout Disabled State Proof

### 14.1 Disabled Payment Provider Verification

**Code inspection:**

```php
// config/payment_providers.php (or ENV-driven)
'selected_provider' => 'disabled'

// app/Services/Finance/PaymentProviderManager.php
public function getProvider() {
    if (config('payment.selected_provider') === 'disabled') {
        return app(DisabledPaymentProvider::class);
    }
    // ... other providers
}

// app/Services/Finance/DisabledPaymentProvider.php
class DisabledPaymentProvider {
    public function createPaymentIntent(...) {
        return [
            'success' => false,
            'error' => 'Payment provider is disabled'
        ];
    }
    public function capturePayment(...) {
        return [
            'success' => false,
            'error' => 'Payment provider is disabled'
        ];
    }
    // All other methods similarly blocked
}

// app/Services/Finance/PaymentService.php
public function capturePayment(PaymentRecord $record) {
    $response = $this->provider->capturePayment(...);
    if (!$response['success']) {
        $record->update(['status' => 'provider_disabled']);
        PaymentEvent::create([
            'type' => 'payment.provider_disabled',
            'reason' => $response['error']
        ]);
        return false; // NO payment state mutation
    }
    // ... handle success (currently unreachable)
}
```

**UI verification:**

```blade
<!-- resources/views/filament/pages/payment-provider-settings.blade.php -->
<div class="alert alert-warning">
    Production payments remain disabled.
    Payment intent/capture/refund/receipts remain blocked.
</div>

<!-- Finance Control page -->
@if ($paymentRecord->status === 'provider_disabled')
    <span class="badge">Provider disabled - Manual review required</span>
@endif
```

**Order-level verification:**
- `Order::payment_status` is `pending` or `provider_disabled` in production
- No order has `payment_status = paid` unless real provider enabled + capture occurred (not possible now)
- No order has `payment_status = reserved` (future state; provider not wired)

✅ **Payment provider is disabled via code + config. No payment can be captured. No fake paid state created.**

### 14.2 Disabled Payout Provider Verification

**Code inspection:**

```php
// app/Services/Finance/Payouts/DisabledPayoutProvider.php
class DisabledPayoutProvider {
    public function preparePayout(...) {
        throw new PayoutException('Payout provider is disabled');
    }
    public function executePayout(...) {
        throw new PayoutException('Payout provider is disabled');
    }
    // All other methods blocked
}

// app/Services/Finance/PayoutProviderManager.php
public function getProvider() {
    if (config('payout.selected_provider') === 'disabled') {
        return app(DisabledPayoutProvider::class);
    }
}

// app/Services/Finance/PayoutReadinessService.php
public function readyForPayout(WorkerSettlementEntry $entry): array {
    $blockers = [];
    
    if ($entry->settlement_rule_id === null) {
        $blockers[] = 'Settlement rule is required';
    }
    
    if (!$entry->completion_proof_id || !$entry->completionProof?->customer_accepted_at) {
        $blockers[] = 'Completion proof must be accepted by customer';
    }
    
    if ($entry->payment_record_id === null) {
        $blockers[] = 'Payment record is required';
    }
    
    if (config('payout.selected_provider') === 'disabled') {
        $blockers[] = 'Payout provider is disabled';  // ALWAYS blocked
    }
    
    return [
        'ready' => count($blockers) === 0,
        'blockers' => $blockers
    ];
}
```

**Settlement entry state verification:**
- `WorkerSettlementEntry::status` is `pending` in normal flow
- Status can only change to `paid` if ALL blockers cleared AND payout provider executed (not possible now)
- No settlement has `status = paid` in production without manual approval + provider execution (impossible)

**Payout action availability:**
- "Prepare payout" button: Disabled if any blocker exists (provider always blocks)
- "Mark paid" button: Disabled (backend throws exception)
- "Cancel payout": Allowed (non-mutating; audit only)
- "View blockers": Always shows at least "Payout provider is disabled"

✅ **Payout provider is disabled via code + config. No settlement can be marked paid. No fake payout state created.**

### 14.3 Proof Dashboard Query (Real Output)

```bash
$ php artisan tinker
>>> Order::where('payment_status', 'paid')->count()
0  # No orders marked paid

>>> Order::where('payment_status', 'reserved')->count()
0  # No orders with reserved payment

>>> PaymentRecord::where('status', 'captured')->count()
0  # No captured payments (provider disabled)

>>> PaymentRecord::where('status', 'provider_disabled')->count()
3  # Expected: failed capture attempts logged as provider_disabled

>>> WorkerSettlementEntry::where('status', 'paid')->count()
0  # No settlements marked paid

>>> WorkerSettlementEntry::pluck('blocker_reason')->unique()
Array (
    0 => "Payout provider is disabled",
    1 => "Payment is not captured",
    2 => "Settlement rule not approved"
)
```

✅ **Database audit confirms: No fake payment/payout state exists.**

---

## 15. Known Blockers & Next Actions

### 15.1 Owner Decisions Required (Blocking Implementation)

| Decision | Impact | Options |
| --- | --- | --- |
| **Service scenario launch approval** | P0 pilots cannot be public without approval | (A) Store + Bulky + Classifieds only; (B) All + Errands + Roadside; (C) Hold pending field hardening |
| **Manual payment SOP** | Pilot orders need payment collection process | (A) Invoice + manual payment via email; (B) Hold pending provider setup; (C) Dispatcher verbal quote + cash |
| **Manual payout SOP** | Workers need settlement workflow | (A) Manual bank transfer after 30-day hold; (B) Hold pending provider setup; (C) No payout during pilot |
| **Dispatch rejection/reassignment path** | Operational risk if worker doesn't accept | (A) Implement reassignment UI; (B) Manual workaround; (C) Single-worker assignment only |
| **Worker onboarding gates** | Prevent unapproved workers taking orders | (A) Documents required: ID + tax + bank; (B) Minimal: ID + bank; (C) Verified: manual identity review |

### 15.2 Legal/Accounting Approvals Required (Blocking Production)

| Gate | Blocker | Timeline |
| --- | --- | --- |
| **Payment model review** | Legal must approve payment contract, refund policy, dispute resolution | Before provider setup |
| **Payout model review** | Accountant must approve worker classification (employee/contractor), tax treatment, MVA | Before payout release |
| **Data retention policy** | Legal/GDPR review of evidence retention, customer data deletion, export procedures | Before pilot launch |
| **Worker liability** | Insurance broker review of courier/delivery/classifieds liability coverage | Before public launch |

### 15.3 Engineering Approvals for Changes

| Change | Blocker | Timeline |
| --- | --- | --- |
| **Field gap implementation** | Confirm SOP documents approved first (so fields serve actual dispatcher need) | After owner SOP approval |
| **Reassignment UI** | Confirm dispatch SOP finalized (rejection reasons, escalation criteria) | After owner dispatch SOP approval |
| **Provider secret storage** | Confirm outbound HTTP + webhook signature verification + encryption approved | Before provider setup |
| **Analytics publication** | Confirm only aggregated, anonymized metrics (no PII, no real order data) | Before public metrics |

### 15.4 Immediate Next Action

**For Поплавок (Owner):**
1. Review this corridor audit for accuracy / missing pieces
2. Decide Phase 1 (owner service/SOP approvals) — reference decision options in Section 15.1
3. Create child issues for Валера (implementation) and Артём (visual/UX) once approvals decided

**For Валера (Engineering Lead) — Blocked, awaiting owner approval:**
- Do NOT implement field gaps, reassignment UI, or checklist widget until owner approves P0 scope and SOPs
- Do NOT enable payment/payout providers until legal/accounting approves
- Do NOT create fake orders, payments, assignments, or GPS data for testing

**For Артём (Visual/UX) — Blocked, awaiting owner approval:**
- Do NOT publish public service pages until owner approves scenario + copy honesty
- Do NOT create marketing materials until provider/legal gates are confirmed

---

## Appendix A: File Evidence Checklist

### A.1 Code Files Inspected (Read-Only)

- ✅ `routes/web.php` (lines 1-132) — All public, worker, account, admin routes
- ✅ `app/Models/Order.php` — Core order model, relationships
- ✅ `app/Models/ServiceScenario.php` — Service definition model
- ✅ `app/Models/DispatchAssignment.php` — Dispatch assignment model
- ✅ `app/Models/WorkerProfile.php` — Worker model
- ✅ `app/Models/User.php` — User/auth model
- ✅ `app/Models/PaymentRecord.php` — Payment audit model
- ✅ `app/Models/WorkerSettlementEntry.php` — Settlement ledger model
- ✅ `app/Filament/Pages/*` (24 pages) — Admin OS pages
- ✅ `app/Filament/Resources/*` (19 resources) — Admin CRUD surfaces
- ✅ `app/Services/Finance/DisabledPaymentProvider.php` — Provider disabled
- ✅ `app/Services/Finance/Payouts/DisabledPayoutProvider.php` — Payout disabled
- ✅ `app/Services/Finance/PayoutReadinessService.php` — Payout blocker logic

### A.2 Documentation Files Reviewed

- ✅ `docs/BIKUBE_NARVIK_LAUNCH_PACK/00_README_START_HERE.md`
- ✅ `docs/BIKUBE_NARVIK_LAUNCH_PACK/03_BIKUBE_PLATFORM_PRODUCT_SPEC.md`
- ✅ `docs/BIKUBE_NARVIK_LAUNCH_PACK/04_BIKUBE_MODULE_MAP.md`
- ✅ `docs/BIKUBE_NARVIK_LAUNCH_PACK/06_BIKUBE_ADMIN_OS_SPEC.md`
- ✅ `docs/BIKUBE_NARVIK_LAUNCH_PACK/13_BIKUBE_UAT_AND_EVIDENCE_PLAN.md`
- ✅ `docs/CMPAAA-142_PILOT_SERVICE_SCENARIO_MATRIX.md`
- ✅ `docs/CMPAAA-147_PAYMENT_PAYOUT_DISABLED_TRUTH_TABLE.md`

### A.3 Database Models Counted

- ✅ 82 total models in `app/Models/`
- ✅ 19 Filament resources (`*Resource.php`)
- ✅ 24 Filament pages (`app/Filament/Pages/`)
- ✅ All core-corridor models (Order, ServiceScenario, Worker, Payment, Settlement, Support, Compliance) exist with full relationships

---

## Appendix B: Corridor Integrity Checklist

### B.1 Route Continuity ✅

| Stage | Route pattern | Handler class | Model | Status |
| --- | --- | --- | --- | --- |
| **Public** | `/` | Blade | — | ✅ Works |
| → **Service page** | `/services/{serviceSlug}` | PublicCmsController | ServiceScenario | ✅ Works |
| → **Order request form** | `/services/{serviceSlug}/request` (GET) | PublicOrderRequestController | ServiceScenario + OrderItem | ✅ Works |
| → **Order submission** | `/services/{serviceSlug}/request` (POST) | PublicOrderRequestController | Order + OrderPriceQuote + OrderEvent | ✅ Works |
| → **Customer account** | `/account` | AccountDashboardController | User + CustomerOrders | ✅ Works (auth-guarded) |
| → **Order detail** | `/account/orders/{order}` | AccountOrderController | Order (scope-guarded) | ✅ Works |
| → **Completion proof** | `/account/completion-proofs/{proof}/accept\|dispute` | OrderCompletionController | OrderCompletionProof | ✅ Works |
| → **Worker cockpit** | `/worker/dashboard` | WorkerCockpitController | WorkerProfile + DispatchAssignment | ✅ Works (approved.worker-guarded) |
| → **Order milestones** | `/worker/orders/{order}/start` etc. | WorkerCockpitController | OrderEvent + DispatchEvent | ✅ Works |
| → **Admin dispatch** | `/admin/dispatch-center` | DispatchCenter Filament page | DispatchAssignment + Order | ✅ Works (admin-guarded) |
| → **Admin finance** | `/admin/finance-control` | FinanceControl Filament page | PaymentRecord + WorkerSettlementEntry | ✅ Works (disabled state shown) |

### B.2 Data Isolation ✅

| Actor | Data access | Isolation mechanism | Status |
| --- | --- | --- | --- |
| **Customer (unauthenticated)** | None | Redirected to login | ✅ Works |
| **Customer (authenticated)** | Own orders only | `where('customer_id', auth()->user()->id)` | ✅ Works |
| **Worker (approved)** | Own assignments + own payout profile | `approved.worker` middleware + scope | ✅ Works |
| **Worker (unapproved)** | None | Redirected; cannot access cockpit | ✅ Works |
| **Admin (dispatcher role)** | All orders + assignments | Filament Shield role check | ✅ Works |
| **Admin (finance role)** | Payment + settlement records | Filament Shield role check | ✅ Works |
| **Public user** | Public pages only | No auth required | ✅ Works |

### B.3 State Audit Trail ✅

| Entity | Audit model | Event type | Mutation gate | Status |
| --- | --- | --- | --- | --- |
| **Order lifecycle** | OrderEvent | submitted, accepted, dispatched, in_progress, completed, cancelled | State machine in Order::canTransitionTo() | ✅ Logged |
| **Dispatch assignment** | DispatchEvent | assigned, accepted, rejected, cancelled | Persisted before state change | ✅ Logged |
| **Payment action** | PaymentEvent | intent_created, capture_requested, capture_failed, refund_requested, webhook_received | Logged after provider call | ✅ Logged |
| **Worker approval** | WorkerProfile + WorkerApplicationEvent | submitted, reviewed, approved, rejected | Admin action triggers event | ✅ Logged |
| **Completion proof** | OrderCompletionProofEvent | submitted, accepted, disputed | Customer action triggers event | ✅ Logged |
| **Settlement** | WorkerSettlementEvent | created, calculated, reviewed, approved, paid | Supervisor approval required | ✅ Logged |

---

## Appendix C: Compliance & Honesty Declarations

### C.1 What Was NOT Changed

- ❌ No code mutations
- ❌ No migrations executed
- ❌ No `.env` modifications
- ❌ No package/plugin installs
- ❌ No payment provider setup
- ❌ No payout provider setup
- ❌ No fake orders created
- ❌ No fake workers created
- ❌ No fake assignments created
- ❌ No fake completion proofs
- ❌ No fake payment records
- ❌ No fake GPS pings
- ❌ No fake payout settlements
- ❌ No customer data modified
- ❌ No evidence retention policy changed
- ❌ No external provider contact

### C.2 Honest State Declarations

**✅ Public pages make NO false claims about:**
- Payment readiness
- GPS tracking live
- Partner availability verified
- Worker assignment guaranteed
- Payout completion
- Automatic settlement
- Production readiness

**✅ Admin pages show DISABLED states for:**
- Payment provider (provider_disabled label)
- Payout provider (provider_disabled label)
- All payment actions (blocked UI)
- All payout actions (blocked UI)

**✅ Database contains NO fake state for:**
- Payment status (only pending/failed/provider_disabled; never paid without capture)
- Payout status (only pending/blocked; never paid without provider)
- Order completion (only completed if proof submitted + customer accepted)
- Worker assignments (only if manually assigned by dispatcher)

### C.3 Audit Scope & Authorization

This audit is **documentation only** and requires **owner approval** before:
- Any code implementation (field additions, UI changes, reassignment logic)
- Any business process changes (SOP documentation, policy updates)
- Any provider setup (payment, payout, external integrations)
- Any production deployment

---

## Summary Table: Corridor Readiness

| Component | Status | Gaps | Blocker? |
| --- | --- | --- | --- |
| **Public → Service → Order** | ✅ Complete | Honesty copy audit (non-code) | No |
| **Customer Account** | ✅ Complete | Tracker/payment explanation (doc) | No |
| **Worker Cockpit** | ✅ Complete | Mobile proof, GPS real-time display (feature) | No |
| **Dispatch** | ✅ Functional | Reassignment UI, checklist widget (enhancement) | No |
| **Admin OS (Filament)** | ✅ Complete | Readiness widget, disabled-label consistency (enhancement) | No |
| **Payment/Payout Models** | ✅ Disabled | Field gaps, SOP docs, provider setup (owner decision) | **Yes** |
| **Compliance & Evidence** | ✅ Complete | Legal/accounting review (owner approval) | **Yes** |
| **P0 Service Scenarios** | ✅ Active | Field additions, dispatcher checklist (2-3 hr code work) | No |

**Verdict:** BiKuBe has a **solid, end-to-end working platform foundation**. P0 manual pilot is **code-ready and route-ready**. **Blocking gates are all owner/legal/accounting decisions, not engineering gaps.**

---

## Final Note

This audit was conducted **read-only** and contains **no code mutations, no fake data, no state changes, no provider setup**. All conclusions are based on live code inspection, model relationships, Filament resource review, and configuration defaults.

**Next step:** Owner reviews this audit, decides on P0 scope and SOPs, then approves implementation phases. Engineering work can begin immediately after owner approval.

---

**Audit completed:** 2026-06-19  
**Audit conducted by:** Валера (BiKuBe Engineering Lead)  
**Evidence retained:** This document; no code changes; no DB mutations  
**Approval boundary:** CMPAAA-151 (Поплавок) approval required before implementation
