# E1.5 — Order #4 Integrity Audit
*Date: 2026-06-23. Read-only. No data changed.*

---

## 1. Order #4 Summary

| Field | Value |
|-------|-------|
| `order_number` | BKB-260623-B3REUE |
| `status` | **submitted** |
| `payment_status` | **pending** |
| `scenario_key` | `delivery.groceries` ✅ |
| `scenario slug` | `delivery-groceries` ✅ |
| `customer_id` | **NULL** ❌ (guest order — no user account) |
| `customer_name` | Dmitro Yavorskiy |
| `customer_email` | elegant1k271@gmail.com |
| `currency` | NOK |
| `estimated_total` | 149.00 NOK |
| `final_total` | NULL |
| `source` | public |
| `submitted_at` | 2026-06-23 21:06:44 |

**Что произошло:** Дима оформил заказ через старую форму `/services/delivery-groceries/request`.
Форма создала Order с intake-метаданными (адрес + список покупок текстом) — но **без OrderItems** и **без авторизации**.

---

## 2. Order Items

| Итог | Значение |
|------|---------|
| Кол-во items | **0** ❌ |
| EAN | отсутствует |
| Kassal source | отсутствует |
| D1 совместимость | **НУЛЬ** — нечего сканировать |

Заказ создан через старую текстовую форму с полем `grocery_list: "івафіва"` — не через корзину E1.
E1 корзина (Alpine.js → checkout) ещё не подключена к созданию OrderItems.

---

## 3. Intake Metadata (что пришло из формы)

```
pickup_address:   Øvre Langåsen
dropoff_address:  3
grocery_list:     івафіва  ← свободный текст, не структурированные items
delivery_window:  2026-06-11T04:10
contact_phone:    +479****3204  (маскировано)
```

**Проблема:** `grocery_list` — это просто строка. Не массив товаров с EAN.
D1 Worker Shopping Session ожидает `order.items` как строки в БД — их нет.

---

## 4. Kassal Fields — статус

| Поле | Ожидается D1 | Есть в order #4 |
|------|-------------|-----------------|
| `ean` | ✅ обязательно | ❌ нет items |
| `source = kassal` | ✅ | ❌ |
| `store_name` | ✅ | ❌ |
| `store_code` | ✅ | ❌ |
| `price_raw` | ✅ | ❌ |
| `kassal_id` | желательно | ❌ |
| `scan_status = pending` | D1 starter | ❌ |

**Вывод:** E1 корзина строит правильный payload, но checkout его не сохраняет в OrderItems. Это главный gap.

---

## 5. Cart Totals

| Поле | Значение |
|------|---------|
| `estimated_total` | 149.00 NOK |
| PriceQuote | `initial-deliverygroceries: 149 NOK` — статический fallback |
| `final_total` | NULL |
| Breakdown | нет: service_fee, delivery_fee, items_subtotal, buffer |

PricingEngine назначил 149 NOK как дефолтную оценку сценария — не из реальных цен Kassal.

---

## 6. Payment Fields

| Поле | Статус |
|------|-------|
| PaymentRecord | **0 записей** ❌ |
| provider_reference | нет |
| Stripe PaymentIntent | нет |
| Vipps reference | нет |

Платёж не был инициирован — форма не подключена к Stripe/Vipps.

---

## 7. Worker Shopping Compatibility

| Проверка | Статус |
|----------|-------|
| Route `worker/orders/{order}/shopping` | ✅ существует (D1) |
| Worker user | ✅ `user#2 keks` существует |
| DispatchAssignment для order #4 | ❌ **0 назначений** |
| `assertGroceryOrder()` в D1 | Проверяет `dispatchAssignments where assigned_user_id = worker AND status IN (assigned, accepted)` |
| Результат открытия `/worker/orders/4/shopping` | ❌ **403 Forbidden** — нет assignment |

**Безопасность работает правильно.** Курьер не может открыть чужой/неназначенный заказ.
Для теста D1 нужно:
1. Назначить worker#2 на order#4 через admin dispatch
2. OrderItems должны существовать (иначе экран покажет "No items yet")

---

## 8. Что нужно исправить перед Stripe Authorization (E2)

### Блокеры E2 (по приоритету)

**1. Cart-aware checkout endpoint (ГЛАВНЫЙ GAP)**
Нужен новый маршрут:
```
POST /delivery/grocery/checkout
```
Принимает cart JSON → создаёт Order + OrderItems с EAN/kassal metadata + PriceQuote с реальной суммой.

**2. Customer авторизация**
`customer_id = NULL` — заказ гостевой. Stripe Connect требует customer.
Решение: обязательный login перед checkout, или guest checkout с email.

**3. PriceQuote реальная сумма**
Сейчас: static 149 NOK.
Нужно: `items_subtotal + buffer_5% + service_fee + delivery_fee` из реальных Kassal цен.

**4. PaymentRecord + Stripe PaymentIntent**
Нет записи PaymentRecord для order #4.
E2: `PaymentService::createDraftPaymentForOrder()` → `requestPaymentIntent()` → Stripe.

**5. DispatchAssignment для теста D1**
Нужно назначить worker вручную через admin чтобы проверить D1 поток.

---

## 9. Все заказы в системе

| Order | Status | Items | Назначен курьер |
|-------|--------|-------|-----------------|
| #2 BKB-260619-5ITTGM | submitted | 0 | нет |
| #3 BKB-260620-H0DLWH | in_progress | 0 | ? |
| #4 BKB-260623-B3REUE | submitted | 0 | нет |

Ни один заказ не имеет OrderItems. Это нормально — все созданы через старую форму до E1.

---

## 10. Recommended Next Tasks

```
TASK E2.1 (CRITICAL):
  POST /delivery/grocery/checkout
  → принимает cart[] → создаёт Order + OrderItems (EAN, kassal) + PriceQuote
  → создаёт PaymentRecord → Stripe PaymentIntent (capture_method=manual)
  → redirect на Stripe Checkout или вернуть client_secret для Stripe Elements

TASK E2.2:
  Обязательный login перед checkout (или guest flow с email confirm)

TASK E2.3 (для теста D1):
  Назначить worker#2 (keks) на order#4 через admin dispatch
  Добавить тестовые OrderItems вручную через admin
  Открыть /worker/orders/4/shopping — проверить D1 flow end-to-end

TASK E2.4:
  PricingEngine: реальный расчёт из cart items вместо static estimate
```

---

## Validation

```
php artisan optimize:clear   ✅
Routes shopping/catalog:
  GET  worker/orders/{order}/shopping  worker.shopping.session   ✅
  POST worker/orders/{order}/shopping/scan                        ✅
  POST worker/orders/{order}/shopping/items/{item}                ✅
  GET  api/catalog/products                                       ✅

git diff --stat: 0 (read-only, no changes)
No secrets in report: CONFIRMED
```

---

```
E1.5 ORDER #4 INTEGRITY AUDIT — READY FOR OWNER REVIEW

Order #4: submitted, payment pending, 0 items, no dispatch, no payment record.
Root cause: old text form → no OrderItems, no cart payload, no Stripe.
D1 blocked: needs dispatch assignment + OrderItems.
E2 path: cart-aware checkout endpoint is the critical missing piece.
```

*Поплавок — 2026-06-23*
