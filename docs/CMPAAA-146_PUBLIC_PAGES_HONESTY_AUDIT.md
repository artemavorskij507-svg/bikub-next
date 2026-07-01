# CMPAAA-146 Public Pages Honesty Audit

Date: 2026-06-18
Scope: public Laravel routes/templates for the Norway pilot surface.
Status: draft audit, no production content changed.

## Executive Summary

The public surface currently contains multiple launch/production claims that are not safe unless backed by real operational evidence, provider readiness, approved partners, worker capacity, and payment/GPS implementation.

Main risk categories:

- Fake or unverified reviews, ratings, counters, and order/ad counts.
- ETA, 24/7, same-day, emergency response, and live tracking promises before operational readiness is proven.
- Online payment, safe payment, payout, insurance, verified worker/helper, and partner claims without visible proof gates.
- Regulated social/care/medicine language that needs legal/compliance review before public promotion.

Recommendation: do not publish or promote these pages as final until the copy is changed to pilot-safe language and the owner approves the public launch scope.

## Checked Routes And Templates

| Route | Template/controller | Risk |
| --- | --- | --- |
| `/` | `resources/views/public/home.blade.php` | High |
| `/category/delivery` | `resources/views/public/categories/delivery.blade.php` via `PublicOrderRequestController::deliveryCategory()` | Medium |
| `/services/{serviceSlug}` | `resources/views/public/services/scenario.blade.php` via `PublicCmsController::servicePage()` | High |
| `/services/food` | `resources/views/public/food.blade.php` | High |
| `/classifieds` | `resources/views/public/classifieds.blade.php` | High |
| `/services/moving` | `resources/views/public/moving.blade.php` | High |
| `/services/tow` | `resources/views/public/tow.blade.php` | Critical before legal/insurance/partner review |
| `/services/personal-task` | `resources/views/public/personal-task.blade.php` | High |
| `/services/social-help` | `resources/views/public/social.blade.php` | Critical before care/compliance review |

## Findings

### F1: Generic service scenario page claims active service/live capabilities

File: `resources/views/public/services/scenario.blade.php`

Current risky copy:

- `Service status: Active`
- `Live tracking`
- `Worker execution`
- `Partner fulfilment`

Why risky: the page turns model flags into public readiness claims. A scenario being active in the catalog does not prove live GPS, worker availability, partner fulfillment, or production launch readiness.

Pilot-safe replacement pattern:

- `Service status: Pilot request intake`
- `Scheduling request`
- `GPS after pickup, worker consent, and tested policy`
- `Manual dispatcher review`
- `Partner setup / partner confirmation required`

### F2: Home page promises online payment, live status, 24/7 support, verified workers

File: `resources/views/public/home.blade.php`

Current risky copy includes:

- `Онлайн-оплата`
- `Поддержка 24/7`
- `Статус заказа live`
- `Проверенные исполнители`
- `Оплатите удобно`
- `Проверенный исполнитель примет ваш заказ`
- `Отслеживайте статус в реальном времени`
- `Эвакуатор 24/7`

Why risky: payment provider, support staffing, worker verification, and real-time tracking must be evidenced before public claims.

Pilot-safe replacement pattern:

- `Payment coming soon / manual invoice after dispatcher confirms`
- `Dispatcher support during pilot hours`
- `Status updates after dispatcher review`
- `Workers approved manually before assignment`
- `Emergency/24-7 services not active until partner and insurance review`

### F3: Food page contains fake ratings, fake reviews, delivery ETA, live tracking, and payment methods

File: `resources/views/public/food.blade.php`

Current risky copy includes:

- Dish ratings such as `4.9`, `4.8`, `4.7`.
- Review names/text and `Більше 4800 задоволених гостей`.
- Delivery ETA `30-60 хвилин`.
- `Картка онлайн, готівка, Apple Pay, Google Pay`.
- `Live-трекінг`.
- Kyiv delivery zones while the current Norway launch scope is Narvik/Ballangen.

Why risky: these are public factual claims. They need real reviews, real payment provider readiness, real delivery operations, and a confirmed geography.

Pilot-safe replacement pattern:

- Remove ratings/reviews or label as `example menu preview` with no customer proof claims.
- `ETA after restaurant/dispatcher confirms`.
- `Payment method confirmed manually after request`.
- `Tracking after pickup when worker GPS policy is active`.
- Align geography to the approved launch market or mark page as demo/internal.

### F4: Classifieds page contains fake marketplace KPIs and demo listings

File: `resources/views/public/classifieds.blade.php`

Current risky copy includes:

- `7 активных объявлений`
- `4.8 av 5 рейтинг пользователей`
- `проверенные пользователи`
- Featured listings with locations, dates, prices, premium/VIP/top badges.
- `От 99 NOK`
- `В тот же день`

Why risky: this looks like a live marketplace with verified users, active listings, ratings, pricing, and same-day delivery.

Pilot-safe replacement pattern:

- `Marketplace concept / pilot intake`
- `Demo examples, not live listings`
- `User verification after launch`
- `Delivery quote after dispatcher confirms`
- No premium/VIP/top labels unless backed by real product rules.

### F5: Moving page contains fake operational proof, insurance, fixed-price, and success counters

File: `resources/views/public/moving.blade.php`

Current risky copy includes:

- `Проверенные исполнители`
- `Фиксированная цена`
- `Страхование груза`
- `500+ успешных переездов`
- `4.9 / 5 средний рейтинг`
- `100% довольных клиентов`
- `7 дней Работаем в неделю`

Why risky: moving work needs real worker vetting, pricing rules, insurance coverage, and actual customer evidence.

Pilot-safe replacement pattern:

- `Manual estimate before work starts`
- `Worker assignment after admin review`
- `Photo checklist and completion proof`
- `Insurance coverage to be verified before launch`
- Remove counters/ratings until real.

### F6: Tow/roadside page makes emergency, 24/7, response-time, police/rescue, and subscription claims

File: `resources/views/public/tow.blade.php`

Current risky copy includes:

- `24/7 veihjelp`
- `Akutt hjelp - døgnet rundt`
- `15-30 MIN`
- `Vi sender nærmeste bil til deg umiddelbart`
- `Samarbeid med politi og redningstjeneste`
- `Ubegrenset veihjelp i Norge`
- Yearly subscription packages.

Why risky: roadside/tow is high-risk operationally and legally. Emergency response, public safety, insurance, partner capacity, phone availability, and subscriptions must be verified before publication.

Pilot-safe replacement pattern:

- `Roadside/tow partner setup`
- `Request callback / manual dispatch`
- `ETA after operator confirms`
- `No emergency guarantee`
- `Coverage and insurance under review`
- Remove police/rescue cooperation unless formally documented and approved.

### F7: Personal task page implies verified helpers, live tracking, ETA, safe payment, and assignment

File: `resources/views/public/personal-task.blade.php`

Current risky copy includes:

- `Verifiserte hjelpere`
- `Live sporing`
- `Se status, ETA og meldinger underveis`
- `En verifisert lokal hjelper får oppdraget`
- `Sikker betaling`
- visual cards `15 min`, `Tildelt hjelper`.

Why risky: these claims need worker onboarding, GPS policy, payment provider, and assignment engine evidence.

Pilot-safe replacement pattern:

- `Helpers are manually reviewed before assignment`
- `Status updates after dispatcher review`
- `ETA after helper accepts`
- `Payment coming soon / manual invoice`
- Avoid pre-filled fake assigned-helper states.

### F8: Social help page enters regulated care territory and includes fake reviews/ratings/payment claims

File: `resources/views/public/social.blade.php`

Current risky copy includes:

- `Социальная помощь`
- `Проверка самочувствия`
- `напомним о лекарствах`
- `Сопровождение`
- fake rating/reviews.
- `Безопасные платежи`
- monthly plan price.

Why risky: care, medicine, wellbeing checks, elder help, and accompaniment may trigger regulated service, privacy, insurance, worker qualification, and municipality/health-care boundaries. This needs Norwegian legal/compliance review.

Pilot-safe replacement pattern:

- Restrict to non-medical practical errands unless approved.
- `No medical, health, NAV, municipal, or emergency service`.
- `Medication pickup only where lawful and after pharmacy/customer rules are verified`.
- Remove reviews/ratings and plan pricing until approved.

### F9: Delivery category page still needs content safety review before DB CMS publish

File: `resources/views/public/categories/delivery.blade.php`

Risk level is lower than the pages above because existing known policy says fallback should remain if DB page is missing/inactive/draft. Still, all DB Site Builder content for `/category/delivery` must be checked before publish.

Required publish checklist:

- No fake ETA, ratings, order count, partner count, payment ready, GPS ready, worker assigned, delivery completed, payout completed, or reviews.
- Use only approved labels:
  - `Partner setup`
  - `Pickup example`
  - `ETA after dispatcher confirms`
  - `Payment coming soon`
  - `GPS after pickup`
  - `Manual confirmation`
  - `Rating after launch`

## Page Template Safety Rules

Use these as the default public page template claims until launch evidence exists.

### Allowed Pilot Labels

- `Pilot request intake`
- `Manual dispatcher review`
- `Quote after details are confirmed`
- `ETA after dispatcher confirms`
- `Worker/helper assignment after admin review`
- `Partner confirmation required`
- `Payment coming soon`
- `Manual invoice/payment after confirmation`
- `GPS after pickup and worker consent`
- `Completion proof after work is done`
- `Rating/reviews after launch`

### Forbidden Until Proven

- `24/7`
- `emergency`
- `15-30 min`
- `same day`
- `live tracking`
- `online payment`
- `Apple Pay / Google Pay`
- `verified users/workers/helpers`
- `insured`
- `fixed price`
- customer counts, order counts, ad counts
- ratings/reviews
- subscriptions/membership packages
- police/rescue/municipality/NAV cooperation
- medical/care guarantees

## Recommended Patch Plan

Requires owner approval because it changes public production-facing copy.

1. Replace high-risk labels in `resources/views/public/services/scenario.blade.php`.
2. Convert `/` homepage benefits and steps to pilot-safe language.
3. Convert `/services/food` to Norway/pilot-safe GLF MaT demo or mark it as internal preview.
4. Convert `/classifieds` listings/KPIs to explicit demo/pilot placeholders.
5. Convert `/services/moving` counters/ratings/insurance/fixed-price claims to request/quote language.
6. Convert `/services/tow` to partner setup/manual callback and remove emergency/24-7 claims until approved.
7. Convert `/services/personal-task` to non-regulated errands with manual assignment/payment/GPS labels.
8. Unpublish or rewrite `/services/social-help` before public promotion; legal/compliance review required.
9. Add a lightweight automated content audit test/command for forbidden claims in public templates and CMS payloads.

## Owner Approval Request Draft

Decision: approve a public-copy honesty patch for the listed templates.

Why now: these pages are publicly reachable and several claims imply live operations, verified workers, payment readiness, emergency response, reviews, and regulated care capability.

Options:

- A) Patch all high-risk public templates to pilot-safe language now.
- B) Hide the riskiest pages from navigation and patch only `/`, `/category/delivery`, and `/services/{serviceSlug}` first.
- C) Leave code unchanged and treat this document as the backlog item only.

Recommendation: A for honesty and launch safety, with no DB writes and no service/provider changes.

What the patch will do if approved:

- Blade copy changes only.
- No DB writes.
- No migrations.
- No `.env`, nginx, systemd, payment, payout, or GPS provider changes.
- Preserve public routes and CTAs where possible, but relabel them as request/quote/manual review.

Owner approval required: YES

