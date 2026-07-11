## Результат исследования

**Дата среза:** 11 июля 2026  
**География:** преимущественно Norway; для Wolt использованы также Nordic/cross-market сигналы, явно помеченные как не-Norway.  
**Метод:** публичные Trustpilot, Google Play, Reddit search snippets, официальные FAQ/условия и публичные страницы сервисов.

> Важно: отзывы — это пользовательские утверждения и сигналы риска, а не подтверждённые факты. Trustpilot прямо указывает, что не проверяет фактическую точность конкретных заявлений. Aggregate ratings также подвержены selection bias. Официальный FAQ подтверждает существование механизма или правила, но не доказывает частоту сбоя.

---

# 1. Top recurring anti-patterns

## 1. Несовпадение обещанного заказа с фактически доставленным

**Проявления:**

- отсутствующие позиции;
- товар оказался out of stock только при сборке;
- неправильный товар;
- спорная замена;
- меньший вес или объём;
- повреждённый товар;
- короткий срок годности.

**Сигнал:** repeated/high. Наиболее конкретно подтверждается серией отзывов MENY; аналогичная тема присутствует в Foodora/Wolt discussion threads и предусмотрена официальными grocery FAQ.

**Главная ошибка journey:** клиент узнаёт о существенном изменении заказа слишком поздно — после сборки или доставки.

**Контроль BiKuBe:**

1. Каждая позиция должна иметь конечный результат:
   `DELIVERED / SUBSTITUTED / OMITTED / DAMAGED_REPORTED`.
2. Замены только по явному per-item выбору:
   - разрешить любую подходящую;
   - только конкретная альтернатива;
   - связаться со мной;
   - не заменять.
3. Показывать до оплаты, что наличие не гарантировано до подтверждения сборщиком.
4. Перед отправкой — immutable packing manifest с SKU, количеством, фактическим весом и ценой.
5. При расхождении — self-service claim по конкретной строке заказа.

---

## 2. Непрозрачная окончательная цена: вес, замены, резервирование карты

**Проявления:**

- estimated weight отличается от фактического;
- резервируется сумма сверх cart total;
- дешёвая замена, по утверждению клиента, не приводит к ожидаемому снижению;
- подозрение на оплату большего веса;
- изменение заказа может обнулить старую promotional price.

**Сигнал:** repeated/structural. Механизм официально описан MENY, SPAR и Joker; отдельный MENY-отзыв сообщает о нескольких вариантах ценового расхождения.

**Контроль BiKuBe:**

- явно разделить:
  `cart estimate`, `maximum authorization`, `actual captured amount`;
- показывать формулу для каждой весовой позиции:
  `NOK/kg × estimated/final weight`;
- сохранять price snapshot и историю каждой корректировки;
- не списывать больше явного customer-approved ceiling;
- для замены показывать старый товар, новый товар и delta;
- автоматически проверять `captured total == sum(final fulfilled lines + fees)`.

---

## 3. Refunded ≠ refund completed

**Проявления:**

- поддержка обещает возврат, но клиент не видит деньги;
- требуется ещё один email-ответ;
- вместо возврата предлагается voucher/credit;
- неясно, куда вернут деньги;
- клиент должен самостоятельно проверять банк.

**Сигнал:** repeated/high для Foodora discussions; конкретный детальный сигнал у MENY. Не следует считать заявления доказательством финансового нарушения.

**Контроль BiKuBe:**

- отдельная refund state machine:
  `REQUESTED → APPROVED/REJECTED → SUBMITTED_TO_PSP → SETTLED/FAILED`;
- «approved» никогда не называть «refunded»;
- по умолчанию возвращать на original payment method;
- voucher — только явная добровольная альтернатива;
- refund receipt с суммой, line items, PSP reference и ожидаемым сроком;
- alert, если approved refund не отправлен в PSP в установленный SLA.

---

## 4. ETA без operational truth

**Проявления:**

- заказ опаздывает;
- отмена после длительного ожидания;
- delay становится виден только после оформления;
- клиент вынужден ждать доставку, которая не состоится;
- нет полезного объяснения причины и следующего шага.

**Сигнал:** repeated/high для Foodora; присутствует у Oda и MENY; cross-market Wolt review signal.

**Контроль BiKuBe:**

- не показывать live ETA без реального telemetry source;
- до заказа показывать capacity-backed delivery window;
- после заказа разделить:
  `scheduled window`, `latest operational update`, `confirmed delay`;
- lateness watchdog до окончания окна;
- proactive SMS/push с возможностью принять новый интервал или отменить;
- запрет тихой отмены после длительного ожидания;
- логировать, когда и на основании чего менялся ETA.

---

## 5. Поддержка не владеет проблемой end-to-end

**Проявления:**

- обещанный callback не поступает;
- повторное объяснение ситуации;
- поддержка предлагает частичную компенсацию вместо решения;
- клиент не понимает, кто отвечает: магазин, платформа или курьер.

**Сигнал:** repeated/high, особенно Foodora и MENY.

**Контроль BiKuBe:**

- один case ID на проблему;
- timeline обращения виден клиенту;
- назначенный owner и SLA;
- поддержка видит order, payment, delivery events и packing manifest;
- нельзя закрыть case при незавершённом refund;
- escalation по severity, perishability, accessibility и monetary value.

---

## 6. App/login/browser coupling

**Проявления:**

- login зависит от Chrome;
- альтернативный Chromium-браузер не поддерживается;
- после обновлений снова возникают login problems;
- после Vipps-linking приложение зависает на splash/black screen.

**Сигнал:** repeated для Coop; single-current для REMA, но сходный класс app regression.

**Контроль BiKuBe:**

- standards-based browser flow;
- проверка Firefox/Safari/Chrome/Edge и accessibility modes;
- web fallback без принудительной установки приложения;
- passkey/email/phone recovery, не завязанный на один embedded browser;
- canary rollout и login smoke-test перед релизом;
- circuit breaker для нового auth/payment SDK.

---

## 7. Discount/loyalty flow создаёт скрытые потери

**Проявления:**

- покупки или бонусы не регистрируются;
- скидку нужно активировать вручную;
- пользователь считает, что банковская карта уже привязана и приложение не нужно;
- coupon sorting и избыточные notifications мешают использованию.

**Сигнал:** repeated product pattern в REMA/Coop apps; конкретные surfaced reviews единичны, поэтому confidence средний.

**Контроль BiKuBe:**

- никаких «активируйте скидку» без очень явного pre-checkout предупреждения;
- checkout должен показать applied/not-applied promotions;
- post-order reconciliation;
- уведомление при failed loyalty link;
- quiet-by-default notification preferences;
- не смешивать customer entitlement с маркетинговой подпиской.

---

## 8. Accessibility delivery instructions трактуются как необязательный комментарий

**Проявления:**

- товары оставлены снаружи без звонка;
- охлаждённые товары рискуют остаться у двери;
- клиент на костылях вынужден догонять водителя;
- курьер не забирает упаковку или не помогает так, как это делалось ранее.

**Сигнал:** single detailed MENY report, но потенциальная severity высокая.

**Контроль BiKuBe:**

- structured fields вместо free text:
  `ring bell`, `call`, `do not ring`, `doorstep`, `hand-to-customer`,
  `mobility assistance requested`;
- high-priority acknowledgement курьером;
- нельзя завершить hand-to-customer delivery без подтверждения вручения;
- unattended chilled delivery требует явного opt-in;
- accessibility flag не использовать для маркетинга или профилирования.

---

# 2. Evidence ledger: конкретные public pain signals

| # | Service / date / market | Публичная жалоба или наблюдение | Частота и corroboration | Stage / severity | Confidence | Prevention/control для BiKuBe |
|---|---|---|---|---|---|---|
| 1 | **MENY Nettbutikk**, 25.05.2026, Stavanger, NO | Reviewer сообщает: «gjentatte feil»; одна или более позиций отсутствовали примерно в 70% доставок; неоднократно приходили неправильные товары. Пример: вместо 600 г pork carré — 300 г pork chops. | Сам отзыв прямо заявляет repeated; дополнительно MENY Trustpilot показывает recurring keywords `Levering, Ordre, Feil, Tilbakebetaling`; официальный FAQ признаёт возможность out-of-stock/substitution. | Availability → picking → fulfilment; **critical** | **High как pain signal**, не как подтверждённая статистика 70% | Inventory disclaimer; line-level fulfilment state; explicit substitution consent; packing scan; pre-dispatch discrepancy message. |
| 2 | **MENY Nettbutikk**, 25.05.2026, Stavanger, NO | Утверждается, что в квитанции был оплачен больший вес, чем указан на упаковке; более дешёвая замена якобы не дала сопоставимого снижения цены. | Один подробный отзыв; mechanism corroborated официальным FAQ о calculated weight, reserved amount и automatic final adjustment. | Weighted price/payment; **critical** | **Medium-high** | Capture по фактическому весу; фото/scan label как внутреннее доказательство; price delta ledger; automated reconciliation. |
| 3 | **MENY Nettbutikk**, 25.05.2026, Stavanger, NO | Повреждённые товары и короткие сроки годности; клиент говорит, что невозможно планировать ужины, не зная финальный состав доставки. | Сходный отдельный отзыв 21.11.2025 сообщает о near-expiry/не свежем продукте и частых missing lines; FAQ содержит 7-day guarantee с исключениями. | Quality/freshness; **high** | **Medium-high** | Minimum shelf-life rules by category; expiry scan; customer opt-in для short-date goods; auto-refund claim. |
| 4 | **MENY**, 21.06.2026, NO | Reviewer утверждает, что после одобренной рекламации возврат не происходил без ответа на дополнительный email о Visa против Trumf; деньги пришлось искать в bank history спустя недели. | Автор говорит о нескольких случаях; слова `Tilbakebetaling` и `Kundeservice` входят в surfaced recurring topics. | Refund/support/privacy; **critical** | **Medium-high** | Default original-method refund; explicit refund states; no silent pending; no unnecessary identity fields; aging alert. |
| 5 | **MENY Nettbutikk**, 02.06.2026, NO | Missing item; обещанный callback не состоялся; второй support agent, по мнению клиента, не решил проблему кроме возврата за отсутствующий товар. | Автор говорит, что это «не первый раз»; corroborated другими support/refund reviews. | Delivery/support; **high** | **Medium-high** | Case ownership, callback timer, unresolved-case escalation, transparent remedy decision. |
| 6 | **MENY Nettbutikk**, 02.06.2026, NO | Пользователь на костылях сообщает: delivery была оставлена за дверью без звонка; среди заказа могли быть chilled goods; водителя пришлось остановить. | Single report; official FAQ действительно допускает delivery outside door и просит быстро убрать chilled/frozen goods. | Last metre/accessibility; **critical для уязвимых клиентов** | **Medium** | Structured handoff preference; accessibility priority; no unattended perishables without opt-in; proof of handoff. |
| 7 | **MENY Nettbutikk**, 04.11.2025, NO | За два часа до выбранной доставки клиенту сообщили, что товаров нет; он уже потратил день на ожидание. | Single report, но availability/late discovery corroborated отзывом 25.05.2026. | Stock confirmation/scheduling; **high** | **Medium-high** | Capacity + stock checkpoint раньше; deadline for cancellation; proactive alternatives/rebooking. |
| 8 | **Foodora Norway**, public Trustpilot snippet, доступ 11.07.2026 | Stavanger complaint: ожидание более часа, затем заказ получил статус «CANCELED». | Trustpilot foodora.no показывает около **1k** отзывов и TrustScore около **1.1** в surfaced page cross-link; Reddit Norway содержит несколько независимых threads про late/wrong orders/refunds. Aggregate не устанавливает причины каждого отзыва. | Scheduling/cancellation; **critical** | **Medium-high** | Cancellation reason; customer choice to wait/reorder/refund; automatic original-method refund; no cancellation without notification. |
| 9 | **Foodora Norway**, Reddit thread 18.02.2021, NO | Tightly paraphrased: заказ пришёл примерно на 50 минут поздно; вместо полного возврата за испорченную еду, по утверждению участника, предложили gift card 50–100 NOK при заказе около 700 NOK. | Thread title: Foodora refuses refund for wrong orders; другие Norway threads 2023–2024 обсуждают wrong delivery/refund. Это anecdotal. | Late delivery/refund; **critical** | **Medium** | Customer chooses refund versus credit; remedy matrix tied to affected lines/food safety; voucher never default substitute. |
| 10 | **Foodora/Wolt**, Reddit r/norge, 03.09.2023, NO | Один participant сообщает, что подобное происходило с Foodora «много раз» и он перестал пользоваться сервисом; в той же ветке Wolt описан как более готовый вернуть деньги. | Repetition claimed by user; comparative statement remains anecdotal. | Wrong/missing order/support; **high** | **Medium-low** | Standard evidence-light claim process; line refunds; abuse controls behind the scenes rather than blanket denial. |
| 11 | **Wolt**, App Store public review snippet, Croatia/cross-market, дата review не surfaced | Missing item; support якобы сначала предложила 50% discount на неправильный товар вместо immediate refund. | Single non-Norway signal; corroborates general platform pain but **не доказательство Norway flow**. | Missing item/support/refund; **high** | **Low for Norway, medium for generic pattern** | Country-specific refund policy test; full line-item refund for non-delivered item; identify market in support rules. |
| 12 | **Wolt**, Trustpilot wolt.fi snippet, Finland/Nordic, дата не surfaced | App сообщает о delay только после завершения заказа. | Single surfaced review, outside Norway; same late-disclosure pattern appears in Foodora/MENY signals. | Pre-checkout ETA/scheduling; **high** | **Medium for Nordic pattern; low for Norway-specific claim** | Show current delay/capacity before payment; invalidate stale delivery promises at checkout. |
| 13 | **Oda Norway**, Trustpilot search result, доступ 11.07.2026 | Reviewer пишет, что слишком много времени уходит на ожидание доставки, которая не приходит; намерен удалить account. | Single surfaced complaint; Trustpilot result indicates about 480 reviews and 3.1 score. Search page also surfaced positive reports of on-time delivery, поэтому evidence mixed. | Delivery/account retention; **high** | **Medium-low** | Delay/cancellation alerts; clear latest arrival bound; one-tap cancellation/refund; simple account deletion. |
| 14 | **Coop medlem app**, review visible 11.07.2026, NO | App не поддерживает non-Chrome default browser; при выключенном Chrome login становится крайне сложным. | Второй review: GrapheneOS/Vanadium gives «no supported browser found»; Coop replied 01.06.2026, что support planned. **Repeated and vendor-corroborated.** | Onboarding/login/accessibility; **high** | **High** | Standards-based OAuth; browser compatibility matrix; web fallback; error names supported recovery paths. |
| 15 | **Coop medlem app**, review + developer reply 12.01.2026, NO | Reviewer говорит, что login issues после updates происходят не впервые; последний update проблему исправил. | Direct repeated claim; developer acknowledges fix in progress/completion. | Login/release quality; **high** | **High** | Auth regression suite; staged rollout; crash/login telemetry; rollback gate. |
| 16 | **Coop medlem app**, review visible 11.07.2026, NO | Coupon sorting should default to expiry; notifications considered too aggressive. | Single surfaced review; app advertises personal coupons/newsletters, corroborating feature context, not complaint frequency. | App UX/notifications; **medium** | **Medium** | Sort by urgency; notification frequency controls; separate operational and promotional consent. |
| 17 | **REMA 1000 app**, review visible 11.07.2026, NO | App «forgets» selected store during Scan & Pay; at checkout it errors and shopping must be transferred to a staffed till. | Single surfaced review; highly specific reproducible failure. | Store selection/checkout; **critical at payment moment** | **Medium-high** | Persist store ID with cart; validate before scan journey; offline-safe session; graceful cashier handoff preserving cart. |
| 18 | **REMA 1000 app**, review visible 11.07.2026, NO | После подключения Vipps приложение показывало black screen/R logo несколько минут. Reviewer также выражает privacy concern. | Single review; Google Play developer disclosure says app may collect location, personal and other data and share financial info/app activity, but this **не подтверждает** claim о причине freeze. | Payment linking/app stability/privacy trust; **high** | **Medium for freeze, low for alleged motive** | Non-blocking SDK initialization; timeout/retry; clear consent screen; never imply data collection caused freeze without evidence. |
| 19 | **REMA 1000 app**, review visible 11.07.2026, NO | Пользователь ожидал automatic registration through linked bank account, но shopping history allegedly stopped after Sep 2025; некоторые discounts приходится активировать вручную. | Single surfaced review, but combines two discoverability/reconciliation problems. | Loyalty/account/discounts; **high monetary trust** | **Medium** | Show link health; detect missing transactions; checkout discount summary; clear activation requirement and expiry. |
| 20 | **MENY/SPAR/Joker**, official pages, accessed 11.07.2026, NO | Все описывают temporary card reservation для weight/substitution variance; final weight is known only at picking. SPAR/Joker additionally warn that card reservation after cancellation can remain 1–3 business days depending on issuer. | **Structural/repeated across three grocery systems**, not itself a complaint. It corroborates why users may perceive overcharge/duplicate charge. | Checkout/payment; **high confusion risk** | **High** | Separate authorization from charge in wording/UI; show maximum; send cancellation/release receipt; monitor stale authorizations. |
| 21 | **SPAR/Joker**, official terms, accessed 11.07.2026, NO | Guest customers cannot modify submitted orders, only cancel before lock; Trumf members may edit until locking. Updating an order can recalculate prices and remove expired offers. | Officially verified rule in both chains; not evidence of negative sentiment, but clear friction risk. | Onboarding/cart/order amendment/pricing; **medium-high** | **High** | Let all authenticated order owners amend safely; preserve unaffected price snapshots; warn exact price delta before save. |
| 22 | **KIWI PLUSS**, Google Play, accessed 11.07.2026, NO | Public page confirms app handles digital Trumf card, receipts, bonus transfer and financial/personal data context, but current extract surfaced **no actual review text or rating**. | **No negative public review verified in this pass.** | Account/privacy/loyalty; unknown severity | **High confidence in limitation** | Do not infer pain from absence of evidence; still provide export/delete, bonus audit trail and payment-safe recovery. |

---

# 3. Coverage by requested journey stage

| Journey stage | Publicly evidenced pain |
|---|---|
| Onboarding/login | Coop browser dependency; recurring post-update login breakage |
| Address/service area | Official MENY/Joker flows require address/coverage check, but no sufficiently specific negative public complaint was verified |
| Availability/catalog | MENY out-of-stock at picking, late cancellation, search-error banners on MENY/SPAR pages during access |
| Cart/order editing | Guest/member asymmetry at SPAR/Joker; price recalculation after edits |
| Substitutions | Wrong/cheaper/inappropriate replacement reports; official opt-in mechanism |
| Weighted prices | Estimated versus actual weight; alleged receipt/package mismatch |
| Checkout/payment | REMA Scan & Pay loses selected store; Vipps-linked freeze; temporary authorization confusion |
| Scheduling | Stock failure discovered close to delivery; long waits followed by cancellation |
| Late/missing delivery | Foodora, Oda, MENY recurring signals |
| Tracking/ETA | Delay disclosed too late; no reliable updated arrival bound |
| Support | No callback, repeated contact, disputed remedy |
| Refunds | Approved versus actually received; voucher versus original method |
| Account/privacy | Browser lock-in, data-collection anxiety, complex refund destination, loyalty reconciliation |
| App UX | Splash freeze, noisy notifications, poor coupon sorting, auth regressions |
| Accessibility | No-ring/doorstep conflict for mobility-limited customer; browser compatibility barrier |

---

# 4. Source ledger

| ID | Source type | Exact URL | What it supports | Limitations |
|---|---|---|---|---|
| S1 | Trustpilot review profile | https://no.trustpilot.com/review/meny.no | Dated MENY complaints, aggregate recurring keywords, review count/rating | User-generated; unclaimed profile; not fact-checked |
| S2 | Specific MENY review | https://no.trustpilot.com/reviews/6a146f584cf6ebd1aeafe7ea | Repeated out-of-stock, wrong goods, weight/price, quality, substitutions | One reviewer/store |
| S3 | Specific MENY review | https://no.trustpilot.com/reviews/6a37ce121718ee29572ff56e | Refund allegedly pending until extra response | User assertion |
| S4 | Specific MENY review | https://no.trustpilot.com/reviews/6a1efd1762d1e0bfa3ec2fea | Doorstep/accessibility, missing line, callback/support | One case |
| S5 | Specific MENY review | https://no.trustpilot.com/reviews/6920a109eefed42f7bebff46 | Short-date/quality and recurring missing lines | One case |
| S6 | Specific MENY review | https://no.trustpilot.com/reviews/6909cdb65d8ff3097fee96a3 | Cancellation/out-of-stock two hours before delivery | One case |
| S7 | Official MENY FAQ | https://meny.no/faq/handle-nettbutikk | Coverage, scheduling, substitutions, shelf-life, actual weight, card reservation, refunds | Describes policy, not execution quality |
| S8 | Foodora Trustpilot | https://no.trustpilot.com/review/foodora.no | Large negative review corpus; late cancellation/support complaints | Anti-bot prevented full extraction; snippets only |
| S9 | Reddit Norway | https://www.reddit.com/r/norge/comments/lml0dp/foodora_nekter_%C3%A5_refundere_feil_ordere/ | Late delivery, refusal/full-refund versus voucher complaint | Anecdotal; 2021; extraction based on public search snippet |
| S10 | Reddit Norway | https://www.reddit.com/r/norge/comments/1693zj4/svindel_p%C3%A5_bestilling_fra_woltfoodoraannet/ | Repeated wrong-order experience and Foodora/Wolt comparison | Anecdotal |
| S11 | Reddit Norway | https://www.reddit.com/r/norge/comments/1fmwrty/foodorawolt_hva_gj%C3%B8r_man_ved_feil_levering/ | Wrong-delivery handling remains a public discussion topic | Discussion does not quantify incidence |
| S12 | Oda Trustpilot | https://no.trustpilot.com/review/oda.com | Delivery not arriving/waiting complaint; mixed sentiment | Anti-bot; snippet-level evidence |
| S13 | Oda Google Play | https://play.google.com/store/apps/details?id=no.kolonial.tienda&hl=en_US | Official app/product context | No negative review text extracted in this pass |
| S14 | Wolt Google Play | https://play.google.com/store/apps/details?id=com.wolt.android&hl=en_US | Official app context | Global, not Norway-specific review corpus |
| S15 | Wolt App Store review page | https://apps.apple.com/hr/app/wolt-delivery-food-and-more/id943905271?see-all=reviews&platform=iphone | Missing item/refund handling signal | Croatia, not Norway |
| S16 | Wolt Finland Trustpilot | https://www.trustpilot.com/review/wolt.fi?page=4 | Delay shown after order | Finland; not Norway |
| S17 | Coop Google Play | https://play.google.com/store/apps/details?id=no.coop.members&hl=en_US | Browser/login/update/notification complaints and developer replies | Only surfaced sample, not full review analysis |
| S18 | REMA Google Play | https://play.google.com/store/apps/details?id=no.rema.bella&hl=en_US | Store-loss checkout error, Vipps freeze, missing loyalty records | Only surfaced sample |
| S19 | KIWI PLUSS Google Play | https://play.google.com/store/apps/details?id=no.norgesgruppen.apps.kiwipluss.production&hl=en_US | App scope, data disclosures, current update | No negative review text surfaced |
| S20 | SPAR terms | https://spar.no/bruker-og-salgsbetingelser-i-spar-nettbutikk | Order lock, guest limitations, substitutions, promotions, authorization, weighted pricing | Policy rather than complaint |
| S21 | SPAR FAQ | https://faq.socialboards.com/spar/nettbutikk/nb/section/207/nettbutikk | Public support surface | Individual FAQ contents not fully extracted |
| S22 | Joker terms | https://joker.no/bruker--og-salgsbetingelser-nettbutikk | Same structural cart/payment/weight risks as SPAR | Policy rather than complaint |
| S23 | Joker delivery page | https://joker.no/om-joker/la-den-gode-naboen-handle-for-deg | Claimed 15-minute SMS, doorstep carrying, cold chain | Marketing/official claim, not runtime proof |

---

# 5. Priority controls for BiKuBe V1

## P0 — до запуска

1. **Fulfilment ledger per line item**
   - заказанное, фактически собранное, вес, замена, final price.

2. **No-fake delivery state**
   - не показывать GPS/ETA без реального источника;
   - использовать честные статусы и окна.

3. **Refund state machine**
   - refund approval не равен фактической отправке денег.

4. **Explicit substitution contract**
   - решение клиента по каждой позиции или категории.

5. **Authorization transparency**
   - estimate, reserved maximum и final charge — три разные величины.

6. **Missing/damaged self-service**
   - claim из receipt/order detail, без повторного ввода заказа.

7. **Late/cancellation automation**
   - уведомление до конца окна, варианты действий, refund trigger.

8. **Accessible handoff**
   - ring/call/no-ring/hand-to-customer и mobility assistance как структурированные поля.

## P1 — сразу после запуска

- support case timeline и SLA;
- browser compatibility/accessibility matrix;
- release canary + login/payment smoke tests;
- promotion/discount reconciliation;
- shelf-life and weight tolerances;
- stale card-authorization monitoring;
- account deletion/export без обращения в поддержку.

---

## Итог

Наиболее сильный публичный сигнал — не отдельный «плохой интерфейс», а **разрыв между обещанным заказом, фактической сборкой, списанной суммой и последующим исправлением проблемы**. Для BiKuBe главный защитный принцип должен быть:

> Любое изменение заказа, цены, срока доставки или возврата должно иметь видимый клиенту статус, источник, timestamp, ответственного и проверяемый финансовый результат.

**Файлы не создавались и не изменялись.** Ограничения исследования: Trustpilot для Oda/Foodora и Reddit частично блокировали full-page extraction; соответствующие строки основаны только на публично surfaced snippets и поэтому имеют пониженную confidence.