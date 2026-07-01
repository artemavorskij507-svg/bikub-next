---
Title: BiKuBe Admin OS Architecture Plan
Date: 2026-06-18
Status: PLANNING
Scope: Filament 5 admin structure for BiKuBe OS launch
Audience: Filament Specialist, Backend Architect, Product Manager
---

# BiKuBe Admin OS Architecture Plan

## Philosophy

**The Filament admin is an operating system for internal staff, not a website for customers.**

It must:
- Reduce cognitive load (clear menu, logical grouping)
- Support operator workflows (dispatch, finance, support, HR)
- Prevent human error (confirmations, validations)
- Enable fast decisions (visible data, clear actions)
- Scale with pilot growth (from 3 to 10+ operators)

**Design Principle:** Functional > Beautiful. Operators care about speed & accuracy, not aesthetics.

---

## Current State

**Existing Filament 5 Pages:**
- Dashboard (main overview)
- Dispatch Center (order management)
- Orders Hub (legacy)
- Operations Command Center (strategic view)
- Live Operations Map (GPS tracking)
- Support Center (tickets)
- Finance Control (payments, payouts)
- People Workforce (workers, applications)
- System Security (audit, compliance)
- Service Catalog (service definitions)
- GLF MaT Partner Dashboard (pilot module)
- Various settings pages

**Existing Resources:**
- Orders (list, view, edit)
- Service Scenarios (catalog)
- Service Categories
- Service Pages
- Support Tickets
- Worker Profiles, Applications, Documents
- Payment/Billing records
- CMS Pages
- Pricing Rules

**Problem:** Scattered structure. Menus are cluttered with orphaned items. No clear grouping by operator role.

---

## Target Architecture

### Top-Level Menu Groups (15 max)

```
┌─ 🏠 Dashboard
├─ 📦 COMMAND CENTER
│  ├─ Orders Hub (strategic overview)
│  ├─ Operations Command (live map, zones)
│  ├─ Live Operations Map (GPS tracking)
│  └─ Operational Settings
├─ 📋 ORDERS & DISPATCH
│  ├─ Dispatch Center (active jobs)
│  ├─ Orders (all orders, history)
│  ├─ Order Configuration
│  └─ Order Tracking
├─ 👥 CUSTOMERS
│  ├─ Customer Accounts (CRM-light)
│  ├─ Feedback & Reviews
│  └─ Customer Segments
├─ 🚚 WORKERS & HR
│  ├─ Worker Profiles
│  ├─ Worker Applications
│  ├─ Worker Documents (ID, insurance, etc.)
│  ├─ Worker Onboarding (pipeline)
│  ├─ Payout Profiles
│  ├─ Payout Reviews & Disputes
│  └─ Worker Reporting (performance, earnings)
├─ 🏢 PARTNERS
│  ├─ Partner Profiles (management, contact)
│  ├─ Partner Content (logo, description, hours)
│  ├─ GLF MaT Module (food-specific dashboard)
│  ├─ Grocery Module
│  └─ Auto Services Module
├─ 📚 SERVICE CATALOG
│  ├─ Service Categories
│  ├─ Service Scenarios
│  ├─ Service Pages
│  ├─ Menu Items (for food delivery)
│  ├─ Combo Offers (for food delivery)
│  └─ Pricing Rules & Zones
├─ 🎨 PUBLIC SITE
│  ├─ CMS Pages
│  ├─ Public Site Pages
│  ├─ SEO Metadata
│  ├─ Theme & Brand Settings
│  └─ Public Site Builder (if available)
├─ 💰 FINANCE & PAYMENTS
│  ├─ Payment Records (incoming)
│  ├─ Payment Provider Settings
│  ├─ Worker Payouts
│  ├─ Payout Provider Settings
│  ├─ Revenue Reports
│  └─ Financial Statements
├─ 🎟️ SUPPORT & COMMS
│  ├─ Support Center (tickets)
│  ├─ Support Messages
│  ├─ Bulk Messaging (SMS, email)
│  └─ Support Reports
├─ 📊 ANALYTICS
│  ├─ Order Analytics (volume, cancellation rate, avg order value)
│  ├─ Worker Analytics (utilization, earnings, satisfaction)
│  ├─ Partner Analytics (revenue, orders, rating)
│  ├─ Geographic Analytics (heatmaps, zone performance)
│  └─ Financial Analytics (revenue, costs, margin)
├─ 🔒 COMPLIANCE & SECURITY
│  ├─ Security Governance
│  ├─ System Security
│  ├─ Audit Log
│  ├─ Data Privacy (GDPR requests, retention)
│  ├─ Security File Scanner
│  └─ Compliance Reports
├─ 📱 BILLING & PRODUCTS
│  ├─ Billing Documents (invoices)
│  ├─ Payment Webhooks (logs)
│  └─ Pricing Rules (legacy)
├─ ⚙️ SETTINGS
│  ├─ Platform Settings
│  ├─ Payment Provider Settings
│  ├─ Payout Provider Settings
│  ├─ Map Settings
│  ├─ Theme & Palette
│  ├─ API Keys (if applicable)
│  └─ Integrations
└─ 🐛 DEV / DEBUG (hidden from normal users)
   ├─ Admin Module Page
   ├─ Audit Log (full access)
   └─ System Logs
```

---

## Role-Based Navigation (Future)

As the system grows, operators should see only relevant menus based on their role.

**Dispatcher** sees:
- Dashboard
- Dispatch Center
- Orders (live status)
- Workers (availability)
- Partner contact (if issues)

**Finance** sees:
- Dashboard
- Finance & Payments
- Payouts
- Revenue Reports
- Worker Payment Reports

**Support** sees:
- Dashboard
- Support & Comms
- Orders (customer perspective)
- Customer feedback

**Partner Manager** sees:
- Partner Profiles
- Module-specific dashboards (GLF MaT, Grocery, etc.)
- Partner analytics
- Payments to partner

**HR/Onboarding** sees:
- Worker Profiles
- Applications
- Documents
- Payout Profiles
- Onboarding pipeline

**System Admin** sees:
- All menus
- Settings
- Security
- Compliance
- Audit logs

---

## Resource Organization Rules

### By Model (NOT by namespace)

**❌ WRONG:**
```
Resources/
├── Orders/
├── Dispatch/
├── Support/
└── Workers/
```

**✅ RIGHT:**
```
Resources/
├── Orders/OrderResource.php
├── DispatchCenterPage.php
├── SupportTickets/SupportTicketResource.php
├── WorkerProfiles/WorkerProfileResource.php
├── ... (organized by feature domain, not verb)
```

### By Feature (Modules)

For partner modules (Food, Grocery, Auto), group related resources:

```
Resources/
├── Partners/
│  ├── PartnerResource.php
│  ├── GLFMaT/
│  │  ├── GLFMaTDashboardPage.php
│  │  ├── MenuItemResource.php
│  │  ├── DeliveryOrderResource.php
│  │  └── MenuCategoryResource.php
│  ├── Grocery/
│  │  ├── GroceryDashboardPage.php
│  │  ├── ProductResource.php
│  │  └── StoreResource.php
│  └── AutoServices/
│     ├── AutoServicesDashboardPage.php
│     ├── ServiceRequestResource.php
│     └── ServiceProviderResource.php
```

### Navigation Mapping

**Filament NavGroup** → **Admin OS Section**

```php
// Example: Orders & Dispatch section
NavGroup::make('Orders & Dispatch')
    ->items([
        NavItem::make('Dispatch Center')
            ->url(route('filament.admin.pages.dispatch-center'))
            ->icon('heroicon-o-fire'),
        NavItem::make('Orders')
            ->url(route('filament.admin.resources.orders.index'))
            ->icon('heroicon-o-shopping-cart'),
        // ...
    ])
    ->collapsed(false),
```

---

## Dashboard Redesign

**Current Dashboard:** Mostly stats and widgets. No operator guidance.

**New Dashboard:** Two sections based on role.

### Admin Dashboard (All users)
```
┌─────────────────────────────────────────┐
│ Welcome back, [Operator Name]           │
│ Today is [Day], [Date] — [Time]        │
└─────────────────────────────────────────┘

┌─ OPERATIONAL STATUS ──────────────────────┐
│ Active Orders: 7 | Pending: 3 | Complete: 42
│ Workers Online: 12 | Idle: 3 | Offline: 8
│ Alert: 1 support ticket >2 hours unanswered
└──────────────────────────────────────────┘

┌─ DAILY METRICS ───────────────────────────┐
│ Orders Today: 42 (+15% vs yesterday)       
│ Avg Order Value: 478 kr | Revenue: 20,076
│ Fulfillment Rate: 98% | On-time: 96%
│ Payout Processed: 15,500 kr to 12 workers
└──────────────────────────────────────────┘

┌─ NEXT ACTIONS ────────────────────────────┐
│ ⚠️  1 order pending dispatch (10 min old)
│ ⚠️  1 support ticket waiting response
│ ✅ All workers paid (7:45 AM) — Ready
│ 📅 No scheduled maintenance today
└──────────────────────────────────────────┘

┌─ QUICK JUMP ──────────────────────────────┐
│ [View Dispatch Center] [View Orders]
│ [View Workers] [View Support] [View Reports]
└──────────────────────────────────────────┘
```

### Dispatcher Dashboard (Role-specific)
```
┌─ LIVE DISPATCH STATUS ────────────────────┐
│ Active Orders: 7 | Workers: 12 | Ready: 3
│ Avg Assignment Time: 4 min | Fulfillment: 98%
└──────────────────────────────────────────┘

┌─ PENDING ACTIONS ─────────────────────────┐
│ ⚠️  Order #1203 — Waiting dispatch (10min)
│ ⚠️  Order #1205 — Partner not responding
│ ⚠️  Worker #45 — No delivery in 2 hours
└──────────────────────────────────────────┘

┌─ QUICK ACTIONS ───────────────────────────┐
│ [Dispatch Now] [Reassign] [Cancel Order]
│ [Message Partner] [Contact Worker]
└──────────────────────────────────────────┘
```

---

## Resource Design Principles

### 1. List Views: Show What Operators Need

**❌ WRONG:** All fields visible
```
| ID | Created | Updated | Partner | Order # | Status | Items | Subtotal | Tax | Total | Notes |
```

**✅ RIGHT:** Scannable, actionable
```
| Order # | Partner | Status | ETA | Actions |
| ORD-001 | GLF MaT | 🔴 Pending Dispatch | 2 min | [Assign] [Cancel] |
| ORD-002 | Grocery | 🟡 In Delivery | 15 min | [Track] [Contact] |
| ORD-003 | Food | 🟢 Complete | - | [View] [Review] |
```

**Use:** Sortable columns, filters (status, partner, date), bulk actions (batch assign)

### 2. Detail Views: Clear Workflow

```
┌─ ORDER #ORD-001 ──────────────────────────┐
│ Status: 🔴 PENDING DISPATCH               │
│ Customer: John Doe | Phone: +47 XXX XXXX  │
│ Address: 123 Main St, 8514 Narvik         │
│ Delivery Window: Today, 18:00-19:00       │
├──────────────────────────────────────────┤
│ ITEMS (2)                                 │
│ • Pizza Margherita x1 — 250 kr            │
│ • Combo Set x1 — 180 kr                   │
│ Subtotal: 430 kr | Delivery: 50 kr       │
│ TOTAL: 480 kr                             │
├──────────────────────────────────────────┤
│ NEXT STEP: Assign to available worker    │
│ [Assign Worker] [Reject Order] [Hold]    │
└──────────────────────────────────────────┘
```

### 3. Forms: Validations & Confirmations

**❌ WRONG:** Submit → Generic error

**✅ RIGHT:** Inline validation + explicit confirmation

```
Partner: [GLF MaT ▼]            ✅ Valid
Menu Item: [Pizza ▼]            ✅ Available
Quantity: [1] [units]           ✅ In stock
Date: [2026-06-20]              ✅ Within 30 days
Time: [18:00]                   ✅ Within delivery hours

─────────────────────────────────────
✅ All validations passed
[SUBMIT ORDER] [CANCEL]
```

### 4. Bulk Actions: Confirm Before Massive Changes

```
Select 5 orders?

🔴 CONFIRM
You are about to ASSIGN 5 orders to Worker #12 (John)
This may exceed his daily capacity.

Estimated completion time: 2 hours
Worker has accepted [X] [X] overtime assignments

[PROCEED] [CANCEL] [ASSIGN TO DIFFERENT WORKER]
```

---

## Module-Specific Admin Pages

### GLF MaT Partner Module

**Location:** Partners → GLF MaT Module

**Sections:**
1. **Dashboard** (quick stats for this partner)
   - Orders today
   - Revenue today
   - Avg fulfillment time
   - Partner satisfaction
   - Quick actions (confirm pending orders, manage menu)

2. **Orders** (delivery + booking requests)
   - Filter: delivery / booking
   - Quick actions: confirm, reject, reassign
   - Order details with customer contact info

3. **Menu Management**
   - Categories (edit, reorder)
   - Items (add, edit, prices, availability)
   - Combo offers (seasonal, promotions)

4. **Table Reservations**
   - Calendar view or list
   - Reservation status (pending, confirmed, no-show, completed)
   - Customer details & special requests

5. **Analytics**
   - Orders by date (chart)
   - Popular items (table)
   - Revenue trend (chart)
   - Fulfillment rate (gauge)

---

## Permission / RBAC Structure

**Roles:** Dispatcher, Finance, Support, HR, Partner Manager, System Admin

**Resource-Level Permissions:**
```
Orders:
  - view_list (can see order list)
  - view (can see order details)
  - update_status (can change status)
  - confirm (can confirm pending orders)
  - reject (can reject)
  - cancel (can cancel)

Workers:
  - view_list
  - view (see profile, payment info)
  - update_payout (can modify payout details)
  - suspend (emergency action)

Partners:
  - view_list
  - view
  - update_content (logo, hours, contact)
  - view_revenue (can see partner earnings)
```

**Denied by default:** System Admin must explicitly grant permissions per role.

---

## Performance Considerations

### List View Optimization
- [ ] Paginate tables (50 rows per page max)
- [ ] Lazy-load relationships (don't fetch all worker details on order list)
- [ ] Use database-level filters (WHERE clauses, not PHP filtering)
- [ ] Implement soft pagination (keep first 5 visible, load next 5 on scroll)

### Detail View Optimization
- [ ] N+1 query prevention (use eager loading)
- [ ] Limit relationship counts (show "12 reviews" not all 500)
- [ ] Cache slow aggregations (daily revenue, worker stats)

### Dashboard Optimization
- [ ] Cache widget data (refresh every 1 min)
- [ ] Async load slow widgets (don't block page if 1 widget takes 5s)
- [ ] Limit chart date range (last 30 days default, user can expand)

---

## Error Handling in Admin

**User-Friendly Error Messages:**

```
❌ Order Could Not Be Assigned
Worker #12 (John) has 8 pending deliveries.
Adding this order would exceed 10-order limit.

Option 1: Assign to another worker
Option 2: Increase worker limit (requires manager approval)
Option 3: Hold order and retry in 30 minutes

[ASSIGN TO ANOTHER WORKER] [MANAGER APPROVAL] [HOLD ORDER]
```

**Avoid:** Generic "Error 500" or "Bad Request"

---

## Admin Onboarding

**New operator checklist:**

- [ ] Create Filament account
- [ ] Assign role (Dispatcher, Finance, Support, HR, Admin)
- [ ] Walk through dashboard (2 min tour)
- [ ] Explain menu structure (3 min tour)
- [ ] Do first task with supervisor (assign an order)
- [ ] Do task independently
- [ ] Sign off (confident to use alone)

**SOP Documents:** Each operator role gets a 1-pager guide (how to confirm order, how to reject, etc.)

---

## Filament 5 Plugins to Consider

### Not Necessary for MVP
- Advanced table builders (Filament tables are good)
- Full calendar (can use native table + date filter)
- Translatable fields (not needed for Norwegian pilot)
- Advanced forms (Filament forms are solid)

### Worth Evaluating (if time allows)
- File uploads / media manager (for partner logos, worker docs)
- Map picker (for delivery zones, address validation)
- Notification system (in-app alerts for dispatchers)
- Export/import (bulk upload worker profiles, menu items)

### Will NOT install
- Premium/paid plugins
- Untested/unknown-author plugins
- Plugins requiring major framework changes
- Plugins that create vendor lock-in

**Decision:** No plugins for MVP launch. Build custom if needed.

---

## Success Criteria

- [ ] Operators can confirm 10 orders/min (fast workflow)
- [ ] New operator can onboard in <2 hours
- [ ] Zero accidental data loss (validations work)
- [ ] No permission leakage (users see only their role's data)
- [ ] Page load times <1s (fast enough for busy dispatch)
- [ ] Mobile-friendly admin (in case on-the-go access needed)
- [ ] Clear error messages (operators don't panic)

---

## Next Steps

1. **Audit current Filament structure** (what exists, what's orphaned)
2. **Create NavGroup template** (organize menu per this plan)
3. **Migrate orphaned resources** (move loose items to appropriate groups)
4. **Build role-based nav** (simple first: just show all, then add filters)
5. **Design module-specific dashboards** (start with GLF MaT)
6. **Document operator workflows** (SOP for each role)
7. **Test with real operators** (ask dispatcher: "Can you confirm an order in 30s?")

---

**Document Owner:** Filament Optimization Specialist  
**Review Frequency:** After each major feature add  
**Last Updated:** 2026-06-18  
**Status:** PLANNING — Architecture frozen, awaiting implementation
