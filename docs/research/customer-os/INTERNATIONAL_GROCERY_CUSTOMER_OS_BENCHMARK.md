# INTERNATIONAL GROCERY CUSTOMER OS BENCHMARK

**Дата evidence cut:** 2026-07-11  
**Назначение:** ограниченный публичный benchmark для BiKuBe Customer OS.  
**Метод:** только публичные official help/FAQ/terms/privacy/accessibility/product/app-store pages; без обхода login и реконструкции закрытых экранов.

## 1. Evidence rules

| Код | Значение |
|---|---|
| **Y** | Конкретный flow прямо подтверждён публичным источником |
| **P** | Подтверждена часть flow, другой рынок, merchant/developer layer или marketing claim |
| **U** | В просмотренных публичных источниках не подтверждено; это не означает отсутствия |
| **NA** | Неприменимо к продукту/рынку |

Product decision:

- **NOW** — REAL AND USEFUL FOR BIKUBE NOW
- **LATER** — USEFUL LATER
- **NA** — NOT APPLICABLE
- **BLOCK** — PROHIBITED / WOULD BE FAKE TODAY

> Marketplace capabilities зависят от страны, города, merchant и версии приложения. Marketing phrase `in minutes` не считается персональным ETA. Merchant/developer документация доказывает модель или интеграцию, но не обязательно customer UI.

## 2. Official source ledger

### Norway / Nordics

| ID | Сервис | Источник | Прямо подтверждает |
|---|---|---|---|
| N1 | MENY | https://meny.no/faq/slik-handler-du-i-nettbutikken | Login, delivery/pickup and slot, search/categories, cart/checkout, substitutions, weighted products, communications, status/change flow, lists/Trumf |
| N2 | MENY | https://meny.no/personvern/bruker-og-salgsbetingelser | Cutoff/cancellation, actual weight total, authorization/reservation, privacy/consent |
| N3 | MENY | https://meny.no/info/fornoydgaranti | Satisfaction/reclamation guarantee; not proof of automatic refund |
| N4 | SPAR | https://spar.no/bruker-og-salgsbetingelser-i-spar-nettbutikk | Delivery/pickup, substitutions, weighted goods, reservation/final charge, change/cancel, Trumf, email/SMS, privacy |
| N5 | Joker | https://joker.no/hvordan-fungerer-nettbutikken | Delivery/pickup and order change before stated cutoff |
| N6 | Coop | https://www.coop.no/medlem/fordeler/coop-appen | Membership app and shared shopping list; not delivery checkout evidence |
| N7 | REMA | https://www.rema.no/rema-appen/ | Loyalty/savings app |
| N8 | REMA | https://www.rema.no/rema-appen/delbar-handleliste/ | Shared shopping list |
| N9 | REMA | https://www.rema.no/skann-og-betal/ | In-store scan/pay and visible running total; not delivery checkout |
| N10 | REMA | https://www.rema.no/kundeservice/ofte-stilte-sporsmal/ | Profile/privacy/data-copy support facts |
| N11 | KIWI | https://kiwi.no/fordeler/kiwi-pluss-appen | Digital Trumf card, receipts, bonus/news |
| N12 | Oda | https://apps.apple.com/at/app/oda-online-grocery-store/id1079537578 | Public product listing: online grocery, large catalog, lists; closed flows remain U |
| N13 | foodora Norway | https://www.foodora.no/contents/contact.htm | Public support/contact and help-center scope; detailed grocery account UI remains U |
| N14 | Wolt | https://play.google.com/store/apps/details?id=com.wolt.android&hl=en_US | Discovery/order, notifications/tracking/support at product-description level |
| N15 | Wolt Norway | https://explore.wolt.com/en/nor/help | Public help entry; detailed app-only grocery screens not inferred |

### International

| ID | Сервис | Источник | Прямо подтверждает |
|---|---|---|---|
| I1 | Instacart | https://www.instacart.com/help/section/2114054412 | Order changes, replacements/refunds and shopper progress |
| I2 | Instacart | https://www.instacart.com/help/section/2516384192/1408209144 | Order/delivery tracking and change context |
| I3 | Instacart | https://www.instacart.com/help/section/2516384192 | Shopper chat during fulfilment |
| I4 | Instacart | https://www.instacart.com/help/section/3252458959 | Missing/wrong/damaged/spoiled issue and eligible credit/refund |
| I5 | Instacart | https://www.instacart.com/help/section/3252458959/4103669891 | Cancel/reschedule and possible fee boundary |
| I6 | Instacart | https://www.instacart.com/help/section/3698914653 | Weighted adjustment evidence in EBT context |
| I7 | Instacart | https://www.instacart.com/help/section/866017999 | Receipt/charges and refund request from account |
| U1 | Uber Eats | https://help.uber.com/ubereats/stores/article/change-items-in-my-order?nodeId=efca19f9-501c-418a-9e20-a4a84ff20489 | OOS replacement preference and approval |
| U2 | Uber Eats | https://help.uber.com/ubereats/restaurants/article/issue-with-grocery-order?nodeId=bcd8321e-51f3-4135-8975-33886f611a56 | Grocery item issue flow |
| U3 | Uber Eats | https://help.uber.com/ubereats/stores/article/i-have-a-price-adjustment-issue?nodeId=64868650-8bd0-4de0-9e59-adee1734dafb | Final receipt adjustment |
| U4 | Uber Eats | https://help.uber.com/ubereats/stores/article/cancel-my-order?nodeId=400ed8fb-e51f-485d-a9e0-62dd64641cc2 | Active order cancellation path and stage dependency |
| U5 | Uber Eats | https://help.uber.com/ubereats/stores/article/check-the-status-of-my-order-?nodeId=14ad371a-cc67-408c-8d62-34bf738dc8c6 | Mobile current-order/status entry |
| D1 | DoorDash | https://help.doordash.com/en-us/consumers/article/what-are-customer-substitution-preferences | Similar/preselected replacement or refund preference |
| D2 | DoorDash | https://about.doordash.com/en-us/news/doordash-announces-new-retail-partnerships-and-shopping-features-to-help-consumers-get-what-they-need-now | US rollout announcement for retail/grocery and Dasher communication; not global guarantee |
| D3 | DoorDash | https://help.doordash.com/en-us/consumers/article/my-order-was-missing-an-item-incorrect-order | Orders → Help → item issue |
| R1 | Deliveroo | https://deliveroo.co.uk/faq | Address, ordering, fees/payment, status/history/help, selected scheduling and legal/accessibility links in UK |
| R2 | Deliveroo | https://help.deliveroo.com/en/articles/6404744-faqs-item-substitutions-grocery-partners-only | Grocery substitutions and post-delivery rejection/support flow |
| B1 | Bolt | https://bolt.eu/en/support/categories/360001224900/ | Payment method, order status/history support taxonomy |
| B2 | Bolt | https://bolt.eu/en/support/articles/360016241760/ | Order history and information |
| B3 | Bolt | https://bolt.eu/en/privacy/eater-data-export/ | Personal data download with order/payment records |
| B4 | Bolt | https://bolt.eu/en/privacy/delivery/privacy-for-eaters/ | Account/order/payment data and privacy rights |
| Q1 | Getir historical | https://getir.com/us/ | Historical US no-substitution/real-time-inventory marketing; not current international flow |
| Q2 | Getir exit | https://www.reuters.com/business/retail-consumer/turkish-grocery-delivery-company-getir-pulls-out-europe-us-2024-04-29/ | Exit from Europe/US; focus on Turkey |
| F1 | Flink | https://www.goflink.com/en | Current quick-commerce substitute, address-dependent availability and `in minutes` marketing |
| F2 | Flink | https://www.goflink.com/en-DE/agb | Account/shop/delivery legal flow; not full UI evidence |

## 3. Required comparative matrix

| Feature | Wolt | Foodora | Oda | Instacart | Uber Eats | DoorDash | Deliveroo | Bolt | BiKuBe current capability | BiKuBe decision |
|---|---:|---:|---:|---:|---:|---:|---:|---:|---|---|
| 1 Registration/onboarding | P N14 | P N13 | P N12 | P | P | P | P R1 | P B4 | Registration/login exists | **NOW:** keep simple auth; no fake phone OTP |
| 2 Area/address selection | P | P | U | P | P | P | Y R1 | P | Launch-area copy only; no address book | **LATER:** owned addresses + serviceability; migration gate |
| 3 Home/dashboard | P | P | P | P | P | P | P | P | `/account` dashboard exists | **NOW:** next action + active/history summary; no fake offers |
| 4 Store discovery | Y N14 | P | P N12 | Y | Y | P D2 | Y R1 | No retailer catalog | **BLOCK** until real partners/catalog |
| 5 Search/categories | P | P | U | P | U | U | P | U | No product search | **LATER**, catalog prerequisite |
| 6 Product catalog | Y N14 | P | Y N12 | Y | Y | P D2 | Y R1 | Scenario catalog, not grocery SKU catalog | **LATER:** only real retailer data |
| 7 Cart | P | P | P | Y | Y U1 | P D2 | Y R1 | No grocery cart | **LATER:** Order items/cart engine required |
| 8 Checkout | P | P | P | Y | Y | P | Y R1 | Scenario forms + gated reservation paths | **NOW:** honest scenario checkout; payment changes blocked |
| 9 Delivery scheduling | U | U | U | Y I5 | U | U | P R1 | Not implemented | **LATER:** availability/dispatch prerequisite |
| 10 Substitutions/OOS | P | U | U | Y I1 | Y U1 | Y D1 | Y R2 | Not implemented | **LATER:** item-level policy; manual support in V1 |
| 11 Weighted products | U | U | U | Y I6 | P U3 | U | U | U | Not implemented | **LATER:** estimate/actual + reconciliation engine |
| 12 Shopper/customer communication | P | P | U | Y I3 | U | P D2 | P | U | Support ticket only | **BLOCK:** no live shopper chat today |
| 13 Order tracking | P N14 | P | U | Y I2 | Y U5 | P | Y R1 | Honest lifecycle; location endpoint but no guaranteed live GPS | **NOW:** states only; **BLOCK** live ETA/GPS |
| 14 Receipt/final total | U | U | U | Y I7 | Y U3 | P | P | P B2 | Order totals/payment summary partial | **NOW:** improve factual summary; no capture claim |
| 15 Partial fulfilment | U | U | U | Y I1 | Y U1/U2 | Y D1 | P R2 | No item-level fulfilment | **LATER:** item states + reconciliation |
| 16 Cancellation | P | P | U | Y I5 | Y U4 | U | P R1 | Atomic cancellation backend exists | **NOW:** show consequences; refund remains manual/gated |
| 17 Refund/compensation | P | P | U | Y I4/I7 | P U2/U3 | P D3 | P R1/R2 | Support case only; no automatic refund | **NOW:** request/review state; **BLOCK** auto-refund |
| 18 Support | Y N15 | Y N13 | U | Y I4 | Y U2 | Y D3 | Y R1 | Order-linked customer-visible tickets exist | **NOW:** keep order context and 404 privacy |
| 19 Ratings/reviews | P | P | U | U | U | U | U | U | Not implemented | **LATER:** after lifecycle/proof stability |
| 20 Repeat order | U | U | P N12 | P | U | U | U | U | Not implemented | **LATER:** real order items/catalog prerequisite |
| 21 Saved lists/favorites | P | P | Y N12 | P | U | U | U | U | Not implemented | **LATER:** catalog prerequisite; REMA/Coop useful reference |
| 22 Promo codes | P | P | U | P | P | P | P | P | Coupons/rewards read-only surfaces; flags false | **BLOCK activation** until owner gate |
| 23 Referrals/rewards | P | P | U | P | P | P | P | P | Rewards hub; activation/auto/wallet false | **NOW:** honest paused view only |
| 24 Profile | P | P | P | P | U | U | Y R1 | Name update, email/support boundary | **NOW:** keep scoped validated fields |
| 25 Addresses | P | P | U | P | P | P | Y R1 | Missing | **LATER:** explicit Address model/CRUD/default |
| 26 Notifications | P N14 | P | U | P | P | P | P R1 | Notification center exists; external channel unknown | **NOW:** in-account truth; no email/SMS promise |
| 27 Privacy/security | P | P | P N10 | P | P | P | Y R1 | Password change + privacy/support links; 2FA/session/export unavailable | **NOW:** honest state; **LATER:** request workflow/2FA |
| 28 Accessibility | U | U | U | U | U | U | P R1 | Partial semantic/accessibility work | **NOW:** accessibility UAT; do not claim WCAG conformance |
| 29 Mobile navigation | P | P | P | P | Y U5 | P | P | P | Mobile bottom nav exists | **NOW:** 4–5 primary jobs, safe-area and 44px targets |
| 30 Desktop account | P | P | P | P | U | U | Y R1 | Unified account shell exists | **NOW:** maintain parity and history/support access |

### Nordic supporting patterns outside requested matrix

- **MENY/SPAR:** strongest public Norwegian evidence for slot, substitutions, weighted estimate/final total and cutoff semantics [N1,N2,N4].
- **Joker:** delivery/pickup + change-before-cutoff pattern [N5].
- **Coop/REMA/KIWI:** loyalty/in-store OS, not proof of delivery checkout. Useful for receipts, lists, digital membership and privacy, but not for dispatch/tracking [N6–N11].
- **Getir:** historical anti-pattern only. Its old `no substitutions` claim relied on asserted real-time inventory; international market exit means it must not be presented as current UK/EU flow [Q1,Q2].
- **Flink:** current quick-commerce reference, but `in minutes` is marketing, not evidence of personalized ETA [F1].

## 4. Decision classification

### REAL AND USEFUL FOR BIKUBE NOW

1. Unified dashboard focused on active order and next action.
2. Order list/history and one order-detail truth center.
3. Lifecycle timeline based on authoritative Order/Proof states.
4. Order-linked support ticket with customer visibility enforcement.
5. Cancellation consequences shown before confirmation.
6. Receipt-like factual summary of scenario, amounts, payment state and events.
7. Profile name update and password change with current-password validation.
8. Honest paused Rewards overview.
9. In-account notifications without unverified external-delivery promise.
10. Accessible errors, semantic timelines and responsive navigation.

### USEFUL LATER

1. Address book/default address/service-area checker.
2. Retailer/store catalog and search.
3. Cart/order items and reorder.
4. Delivery slot selection backed by capacity.
5. Item-level substitution preferences.
6. Weighted estimate/final reconciliation.
7. Partial-fulfilment item states.
8. Lists/favorites.
9. Ratings/reviews.
10. Privacy export/delete request workflow and 2FA/session management.

### NOT APPLICABLE

1. Getir-style ten-minute promise.
2. DashPass/Uber One/Instacart+ membership in V1.
3. Dark-store real-time inventory claim.
4. Generic grocery storefront for non-grocery service scenarios.
5. Store loyalty integration without signed retailer/API relationship.

### PROHIBITED / WOULD BE FAKE TODAY

1. Live ETA.
2. Live shopper chat.
3. Automatic refunds.
4. Retailer inventory.
5. Real-time substitutions.
6. Store loyalty integration.
7. GPS tracking/map.
8. Instant service availability.
9. Automatic Rewards/wallet accrual.
10. Automated privacy export/delete presented as working.

## A. Complete Customer OS screen map

### Existing verified V1

```text
/auth
  /login
  /register
/account
  /account                         Dashboard
  /account/orders                  Active + history
  /account/orders/{order}          Truth center: state, proof, summary, support
  /account/orders/{order}/location Read-only location endpoint, no live guarantee
  /account/support                 Customer-visible tickets
  /account/support/create          General or owned-order-linked ticket
  /account/support/{ticket}        Public customer thread only
  /account/notifications           In-account notification center
  /account/billing                 Billing documents
  /account/rewards                 Paused/read-only overview
  /account/rewards/*               Benefits/coupons/loyalty/referrals surfaces
  /account/profile                 Name/profile boundary
  /account/settings                Locale and honest notification state
  /account/security                Password + honest unavailable controls
/legal
  /legal/privacy
  /legal/terms
  /privacy/cookies
```

### Separate approved-schema wave

```text
/account/addresses
/account/addresses/create
/account/addresses/{address}/edit
/account/service-area
```

### Grocery engine later

```text
/grocery/stores
/grocery/stores/{store}
/grocery/search
/grocery/cart
/grocery/checkout
/account/orders/{order}/items
/account/orders/{order}/substitutions
/account/lists
/account/favorites
```

## B. Grocery-order lifecycle map

```text
Area check
→ real store/service scenario availability
→ catalog/search
→ cart with units/estimated weights
→ delivery method + real capacity slot
→ substitution policy per item
→ quote: estimated goods + fees + authorization ceiling
→ Order=submitted
→ partner/store accepts
→ picking
   → item fulfilled
   → replacement proposed/approved/refused
   → item unavailable/refund requested
   → actual weight recorded
→ final item reconciliation
→ dispatch assignment
→ in_progress
→ proof submitted
→ operational completion: Order=completed
→ customer accepts/disputes Proof
→ support/reconciliation case
→ payment/refund only through verified provider gates
```

BiKuBe V1 currently starts at service scenario/order, not grocery catalog/cart. Missing stages remain disabled—not simulated.

## C. Empty, error and support states

| State | Honest V1 behavior |
|---|---|
| No orders | Explain no history; offer service scenarios/new order |
| No active order | Show history/support/profile, no fake active card |
| Address unsupported | “Outside confirmed launch area” + manual support, no instant availability |
| No real GPS ping | `NOT LIVE`; no fallback marker/map |
| Proof absent | Waiting for worker/admin proof |
| Proof submitted before operational completion | Explain confirmation unlock condition |
| Proof submitted + order completed | Accept or dispute with reason |
| Closed ticket reply | 422 with new-ticket path |
| Internal/foreign ticket | 404, no existence disclosure |
| Payment not configured | Disabled/manual quote; no capture promise |
| Refund requested | `requested/reviewing`, never “refunded” without provider evidence |
| Rewards disabled | Paused/read-only, no points/wallet promise |
| External notification unknown | In-account status is authoritative |

## D. Best mobile navigation patterns

1. 4–5 primary destinations only: Home, Orders, New order/Services, Support, Account/Rewards according to actual usage.
2. Active state by route prefix.
3. Persistent active-order entry only when a real active order exists.
4. Touch targets ≥44px and safe-area bottom padding.
5. Forms keep labels, errors and submit action visible above keyboard.
6. Ticket details move below thread on mobile; never disappear.
7. Status is textual, not color/icon only.
8. No map canvas when tracking is unavailable.

## E. Best customer dashboard patterns

1. “What needs my attention?” before metrics.
2. Active order card only with real data.
3. Next-action card derived from state/proof.
4. Recent orders and support cases.
5. Direct service discovery based on confirmed availability.
6. Honest empty states.
7. Rewards card reflects paused/enabled flags.
8. No promotional countdown, fake demand or fake savings.

## F. Best substitutions flow

Future model:

```text
Per item preference:
  exact alternative
  similar item within price boundary
  refund/omit if unavailable
  ask customer

Picking event:
  original unavailable
→ proposal with original/replacement/quantity/unit/estimated delta
→ customer approves/rejects OR documented timeout policy
→ immutable item-change event
→ final receipt reconciliation
```

BiKuBe V1 adaptation: order-level support/dispute reason only. No live substitute approval until order-item, retailer and communication backends exist.

## G. Best order-detail and tracking patterns

1. Order number, scenario/store and state.
2. Plain-language current state and next action.
3. Semantic ordered timeline with `aria-current=step`.
4. Items/amounts and estimate-vs-final distinction where real.
5. Proof status and customer-confirmation boundary.
6. Support linked to order.
7. Event history translated into customer language.
8. Tracking map only with active assignment + fresh real ping; otherwise textual unavailable/stale state.
9. ETA only from a verified ETA source; absent in BiKuBe V1.

## H. Best support/refund patterns

```text
Order detail
→ Help
→ issue category
→ affected item(s) / reason
→ evidence/description
→ case submitted
→ reviewing
→ approved / declined / needs information
→ provider processing, if applicable
→ completed only after verified provider result
```

BiKuBe current application:

- order-linked customer-visible ticket;
- ownership and visibility return 404 for internal/foreign ticket;
- closed tickets reject direct replies;
- internal messages never load into Customer Account;
- no automatic refund claim.

## I. Best profile/settings structure

```text
Profile
  Name (editable)
  Email (verified change flow later/support now)
  Phone (not stored today)
Addresses
  Separate future owned CRUD/default
Preferences
  Locale (working)
  Notification channels (disabled until real)
Security
  Current-password change (working)
  2FA (unavailable)
  Devices/sessions (unavailable)
Privacy
  Policy links
  Data request via support
  Automated export/delete (unavailable)
Rewards
  Paused/read-only unless owner activates flags
```

## J. Honest BiKuBe V1 adaptation

### Implement now

- state-driven dashboard/order detail;
- semantic timeline and explicit unavailable tracking;
- completion proof accept/dispute boundary;
- order-linked Support;
- factual order/payment summary;
- profile/password/locale;
- responsive/accessibility hardening;
- admin visibility for proof/support lifecycle.

### Defer behind capability/schema gates

- address book/service area;
- grocery catalog/cart/order items;
- substitutions/weighted goods/partial fulfilment;
- delivery slots/capacity;
- reorder/lists/favorites;
- ratings;
- provider refunds;
- notification channels;
- privacy self-service and 2FA.

## 5. Accepted decisions and concrete BiKuBe changes already applied

| Benchmark lesson | Concrete applied change | Evidence |
|---|---|---|
| Order detail must be truth center | Completion proof state/accept/dispute controls hardened | `d65bbb5` |
| Support begins from order | Owned `order_id` persisted and displayed | `d65bbb5` |
| Customer/internal content must be separated | Ticket visibility + message filtering + 404 | `4f756c1` |
| Closed case cannot accept hidden direct reply | Controller enforces replyable states | `4f756c1` |
| No fake live state | Completed/no-GPS order has no interactive fallback map or unconditional LIVE badge | `d65bbb5` |
| Profile/security must offer real controls only | Name update and current-password change | `e94d212` |
| External notification claims require evidence | Email/SMS guarantee removed from Settings | `e94d212` |
| Rewards must reflect backend flags | Unified read-only hub; activation/auto/wallet remain false | `e543a69` |

## 6. Rejected patterns

- Competitor branding, copy, icons and screenshots.
- Wolt/Bolt/Deliveroo live ETA/map adaptation without BiKuBe runtime.
- Instacart/DoorDash live shopper communication.
- MENY/SPAR weighted final charge without item/reconciliation model.
- Getir `in minutes` or no-substitution promise.
- Loyalty/rewards activation based solely on competitor practice.
- Automatic refund outcome inferred from a help-request flow.
- Full desktop/mobile parity claim without browser UAT.

## 7. Evidence limitations

1. Oda/Wolt/Foodora public indexing was limited; many app/account cells are intentionally U.
2. `NOT PUBLICLY VERIFIED` is not `NO`.
3. MENY/SPAR terms document commercial rules better than exact visual UI.
4. DoorDash developer/news evidence is marked P unless a consumer help page confirms it.
5. Getir international flows are historical after market exit; Flink is a substitute benchmark, not a successor.
6. Accessibility statement availability does not prove end-to-end WCAG conformance.
7. No copyrighted assets or competitor wording are included.

## 8. Raw evidence appendices

- `bikube_nordic_grocery_public_evidence_2026-07-11.csv` — 270-row Nordic raw ledger; broad inherited YES claims require the stricter consolidated matrix above.
- `bikube_nordic_grocery_pattern_synthesis_ru_2026-07-11.md`
- `INTERNATIONAL_GROCERY_CUSTOMER_FLOWS_BENCHMARK_RU.md`
- `INTERNATIONAL_GROCERY_CUSTOMER_FLOWS_RU.md`

## Graphify / evidence

- Graph queried: yes
- Source types: EXTRACTED / SERVER / INFERRED / GAP / PUBLIC WEB
- Verified in BiKuBe code/runtime: yes for routes, flags and applied commits
- Competitor runtime verified: no; public sources only
- Unknowns: closed app-only screens, market/city/merchant variation, exact accessibility conformance
- No-fake risk: controlled by U/P classification and explicit BLOCK decisions
