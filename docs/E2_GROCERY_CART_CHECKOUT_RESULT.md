# E2 — Grocery Cart Checkout Endpoint
*Date: 2026-06-24. Status: READY FOR OWNER REVIEW*

## Overview

E2 implements `POST /api/delivery/grocery/checkout` — the critical bridge from customer catalog (E1) to Order creation and payment authorization. No fake payments. Live Kassal price verification. Stripe PaymentIntent with manual capture.

## Payload Contract

### Request: `/api/delivery/grocery/checkout`

```json
{
  "cart": [
    {
      "name": "Tine Lettmelk 1L",
      "quantity": 1,
      "price": 16.90,
      "ean": "7038010012000",
      "id": "kassal_product_123",
      "store_name": "Rema 1000 Narvik",
      "store_code": "REMA-001",
      "source": "kassal"
    }
  ],
  "delivery_address": "Strandgata 42, Narvik",
  "delivery_notes": "Ring på dørklokken",
  "customer_name": "optional name",
  "customer_email": "optional@email.com",
  "customer_phone": "+47 123 45 678"
}
```

### Response: 201 Created

```json
{
  "success": true,
  "order": {
    "id": 4,
    "number": "ORD-1719242064-8172",
    "status": "submitted",
    "payment_status": "pending_payment",
    "authorized_total": 129.45,
    "items_count": 2
  },
  "payment": {
    "id": 5,
    "number": "PAY-1719242064",
    "provider_reference": "pi_1234567890ABCDEF",
    "status": "intent_created",
    "amount": 129.45,
    "currency": "NOK",
    "client_secret": "pi_1234567890ABCDEF_secret_aBcDeFgHiJkLmNoPqRsTuVwX"
  },
  "next_step": "confirm_payment",
  "admin_url": "/admin/orders/4"
}
```

## Implementation Details

### 1. Request Validation

- `GroceryCheckoutRequest` — Laravel form request
- Validates:
  - `cart` required array min 1 item, max 50
  - Each item: name, quantity (int), price (numeric), ean (optional), source (kassal/static)
  - Optional: delivery_address, delivery_notes, customer name/email/phone

### 2. Price Verification (Server-Side Safety)

For each cart item:
1. If source=kassal + EAN exists → **lookup live price from Kassal.app**
2. Compare frontend price vs server price
3. Use server price for OrderItem (never trust frontend)
4. Mark in metadata: `price_verified: true/false`, `price_source`

**Fallback:** If Kassal lookup fails:
- Do not block checkout
- Mark `price_unverified` in metadata
- Use frontend price with warning
- Log error for manual review

### 3. Totals Calculation

```
products_subtotal = SUM(item.server_price * item.quantity)
buffer = products_subtotal × 5%   // variance for substitutions/weight-based items
delivery_fee = 39.00 NOK          // fixed for MVP
service_fee = 0.00 NOK
───────────────────────────────
authorized_total = products_subtotal + buffer + delivery_fee + service_fee
```

All stored in:
- `Order.estimated_total`
- `Order.metadata.products_subtotal`, `buffer_amount`, `delivery_fee`, `service_fee`, `authorized_total`

### 4. Order Creation

**Model:** `App\Models\Order`

```
order_number:          ORD-{timestamp}-{random}
customer_id:           auth()->id() (nullable for guest, reserved for auth)
service_scenario_key:  'delivery.groceries'
status:                'submitted'
payment_status:        'pending_payment'
source:                'e2_checkout'
locale:                app()->getLocale()
currency:              'NOK'
estimated_total:       authorized_total (from calculation)
metadata:              {
  cart_source: 'kassal',
  products_subtotal,
  buffer_amount,
  delivery_fee,
  service_fee,
  authorized_total,
  delivery_address,
  delivery_notes,
  price_verification_at: ISO8601 timestamp
}
```

### 5. OrderItems Creation

For every cart item, create `OrderItem`:

```
title:       item.name
description: store_name (optional)
quantity:    item.quantity
unit_price:  item.server_price  (verified)
total_price: unit_price × quantity
metadata:    {
  ean,
  provider_id,
  store_id,
  store_name,
  source: 'kassal' | 'static',
  price_verified: bool,
  price_source: 'kassal_verified' | 'kassal_lookup_failed' | 'static',
  frontend_price,
  server_price,
  scan_status: 'pending',
  shopping_status: 'pending',
  verification_checked_at: ISO8601 timestamp
}
```

**D1 Compatibility:** Worker shopping session will read `scan_status`, `shopping_status`, and EAN from metadata.

### 6. PaymentRecord + Stripe PaymentIntent

**Create `PaymentRecord`:**

```
payment_number:      PAY-{timestamp}
order_id:            (link to order)
customer_id:         auth()->id()
provider:            'stripe'
status:              'intent_created'
currency:            'nok'
amount:              authorized_total
idempotency_key:     SHA256(order_id:timestamp)
metadata:            {
  scenario: 'delivery.groceries',
  source: 'e2_checkout',
  payment_intent_status: null initially
}
```

**Stripe PaymentIntent:**

Via `StripePaymentProvider.createPaymentIntent()`:

```
amount:              authorized_total in øre (multiply by 100)
currency:            'nok'
capture_method:      'manual'  // capture only after delivery confirmation
metadata:            {
  order_id,
  order_number,
  scenario: 'delivery.groceries',
  source: 'e2_checkout'
}
```

**Response stored in PaymentRecord.metadata:**
- `stripe_client_secret` — for frontend Stripe.js confirmation
- `stripe_status` — from PaymentIntent status (requires_payment_method, requires_confirmation, etc.)

### 7. Frontend Integration

The cart submit button in `/services/delivery` calls:

```js
submitCheckout() {
  POST /api/delivery/grocery/checkout
  with cart payload
  
  if success:
    redirect to /orders/{order.number}/payment?client_secret={payment.client_secret}
  else:
    show error message (no fake success)
}
```

**E2.1 (Next Step):** Implement `/orders/{number}/payment` to:
1. Receive `client_secret` in URL
2. Render Stripe.js confirmation form
3. Call `stripe.confirmPayment()`
4. Update PaymentRecord status based on Stripe response
5. Show payment success/failure page

**For now (E2):** E2 returns `client_secret`, but payment confirmation is not wired. Checkout stops after order creation.

### 8. Error Handling

**422 Validation Error:**
```json
{
  "message": "The given data was invalid.",
  "errors": {"cart.0.price": ["The cart.0.price must be numeric."]}
}
```

**503 Payment Provider Unavailable:**
```json
{
  "error": "Payment provider not configured",
  "order_id": 4
}
```

**500 Fatal Error:**
```json
{
  "error": "Checkout failed: {error message}"
}
```

All errors logged with full trace. No secrets exposed.

### 9. Database Schema Compatibility

**No new migrations required.**

Uses existing tables:
- `orders` — all fields already exist
- `order_items` — all fields already exist; `metadata` JSON holds shopping data
- `payment_records` — all fields already exist

### 10. Admin Order View

After E2 checkout, `/admin/orders/{id}` should show:
- Order details
- OrderItems (title, qty, unit_price, metadata)
- PaymentRecords (provider, status, amount, provider_reference)
- Metadata (total breakdown, delivery address, price verification state)

If admin view does not display items yet, add read-only section showing:
```
Items:
  1. Tine Lettmelk 1L — 16.90 NOK × 1 (EAN: 7038010012000, Kassal verified)
  2. Rema Brød — 18.90 NOK × 2 (Kassal verified)

Payment:
  Status: intent_created
  Amount: 129.45 NOK
  Provider: Stripe (pi_1234567890ABCDEF)
  Client Secret: pi_..._secret_... (shown for debugging only)
```

## Testing Checklist

- ✅ POST `/api/delivery/grocery/checkout` with valid cart
- ✅ Kassal price lookup works (EAN verification)
- ✅ Order created with correct order_number
- ✅ OrderItems created with metadata
- ✅ PaymentRecord created
- ✅ Stripe PaymentIntent created (test mode)
- ✅ Response includes client_secret
- ✅ `/admin/orders/{id}` shows OrderItems
- ✅ No fake payment authorization
- ⚠️ E2.1: Frontend Stripe confirmation not wired yet

## Known Gaps (E2.1, E3)

1. **Frontend Stripe confirmation** — E2.1 will implement `/orders/{number}/payment` with `stripe.confirmPayment()`
2. **Payment capture** — Only authorized; actual capture happens after worker delivery completion (E3/F2)
3. **Refund flow** — Not in E2 (future: E4 or F3)
4. **Idempotency** — Payment idempotency key generated but Stripe retry logic not full-tested
5. **Guest checkout UX** — Currently supported but minimal; E3+ will add proper guest form

## Files Changed

- `app/Http/Requests/GroceryCheckoutRequest.php` — NEW
- `app/Http/Controllers/Api/GroceryCheckoutController.php` — NEW
- `routes/api.php` — +1 route
- `resources/views/public/categories/delivery.blade.php` — cart submit → AJAX checkout button

## Route Added

```php
POST /api/delivery/grocery/checkout
Route::post('/delivery/grocery/checkout', [GroceryCheckoutController::class, 'store'])
  ->middleware('throttle:20,1')
  ->name('api.delivery.grocery.checkout');
```

Rate limit: 20 requests/minute per IP (prevents checkout spam).

## Deployment Notes

1. Clear route cache: `php artisan optimize:clear`
2. No database migrations needed
3. Stripe keys already in `.env` from C1
4. Kassal API already working from E1

## What's Next

**E2.1 — Stripe Payment Confirmation (Web UI)**
- Implement `/orders/{number}/payment` page with Stripe.js
- `stripe.confirmPayment()` call
- Handle payment success/failure
- Update PaymentRecord status to `authorized` only on real Stripe confirmation

**E3 — Dispatch Assignment + Worker Notification**
- When payment confirmed, create DispatchAssignment
- Notify available workers in Narvik
- Worker accepts → flow continues to D1 shopping

**F2 — Order Fulfillment + Payment Capture**
- Worker scans items, uploads receipt
- On completion proof, capture Stripe payment
- Mark Order as completed
- Settlement entry for worker

---

**Status:** E2 READY FOR OWNER UAT

**No fake payments. No fake authorization. All price verifications live (with graceful fallback).**
