# E1 — Delivery Cart to Order Contract
# docs/E1_DELIVERY_CART_TO_ORDER_CONTRACT.md
*Date: 2026-06-23. Status: DRAFT — backend pieces documented for E2.*

---

## Cart Item Payload (what Alpine stores per item after E1)

```js
{
  cartKey:    "7038010035463:products",  // ean:segment — unique key
  name:       "Rislunsj Jordbær 150g Tine",
  subtitle:   "TINE",
  price:      "16.90 NOK",              // display string
  price_raw:  16.90,                    // float for calculations
  image:      "https://...",
  ean:        "7038010035463",          // barcode for D1 worker scanner
  id:         234936,                   // Kassal internal product ID
  store_name: "Joker",
  store_code: "JOKER_NO",
  source:     "kassal",                 // always "kassal" for real products
  qty:        1,
}
```

---

## Current checkout flow (E1 state)

Cart `checkoutUrl` → `services/delivery-groceries/request` → generic order form.

This route creates an Order but does NOT attach cart items as OrderItems.
The cart payload is currently lost at checkout.

---

## What E2 needs to implement

### 1. Cart-aware checkout endpoint

```
POST /delivery/grocery/checkout
```

**Payload:**
```json
{
  "cart": [ ...cart items from Alpine... ],
  "delivery_address": "...",
  "customer_name": "...",
  "customer_phone": "...",
  "notes": "..."
}
```

**What it does:**
1. Creates Order (delivery-groceries scenario)
2. For each cart item → creates `OrderItem`:
   - `title`       = cart item name
   - `quantity`    = qty
   - `unit_price`  = price_raw
   - `total_price` = price_raw * qty
   - `metadata`    = { ean, kassal_id, store_name, store_code, source }
3. Creates PriceQuote (sum of items + service fee + delivery fee)
4. Creates PaymentRecord (Stripe PaymentIntent, capture_method=manual)
5. Returns redirect to Stripe/Vipps payment page OR payment_intent client_secret

### 2. Estimated total calculation

```
items_subtotal    = sum(price_raw * qty)
buffer_5pct       = items_subtotal * 0.05
service_fee       = 49.00 NOK  (fixed for now)
delivery_fee      = 39.00 NOK  (fixed for now)
──────────────────────────────────────────
client_pays       = items_subtotal + buffer_5pct + service_fee + delivery_fee
```

### 3. After payment authorized

- Order status: `pending_dispatch`
- Dispatcher assigns Worker
- Worker gets shopping session at `/worker/orders/{id}/shopping`
- `order.items` contains real EAN items — D1 shopping session uses them

### 4. After delivery completed

- Corporate card receipt reconciled
- If actual_spend < authorized_amount → Stripe partial refund

---

## Status: what is BLOCKED for E2

| Blocker | Why |
|---------|-----|
| Stripe PaymentIntent flow | Needs live Stripe key (sk_live) + real AS account |
| Vipps checkout | Needs org.nr + Vipps Merchant agreement |
| Cart-aware order creation | Backend route not yet created (E2 task) |
| Customer auth at checkout | User must be logged in to create order |
| Delivery address validation | No geocoding integrated yet |

---

## What works NOW (E1)

- Real Kassal products with prices on `/services/delivery` ✅
- Search `GET /api/catalog/products?search=...` returning priced items ✅
- Cart payload includes EAN + store_name + source=kassal ✅
- Cart → checkout URL leads to existing order form (generic, not cart-aware) ✅
- Meals/bulky segments untouched ✅

---

*Next: E2 — cart-aware checkout endpoint + Stripe PaymentIntent*
