# Публичные positive reviews и delight/retention patterns: Deliveroo Grocery, Bolt Food/Market, Getir (исторически), Flink

**Дата исследования:** 2026-07-11  
**Доступ:** только публичные страницы; без авторизованных экранов.  
**Шкала сигнала:** `single` — один отзыв/редакторская заметка; `repeated` — агрегат/несколько независимых отзывов; `official` — заявление продукта, не пользовательское подтверждение.  
**Решения:** `NOW` / `LATER` / `NA` / `BLOCK` (нельзя показывать как реальность BiKuBe сейчас).

## Критические оговорки

- Маркетинговые «in minutes», «fast/reliable», «real-time» фиксируются как **official product claims**, но не превращаются в доказательство фактического ETA/SLA конкретного заказа.
- Отзыв о быстрой доставке — наблюдение одного пользователя, а не обещание времени для BiKuBe.
- **Getir US/UK/EU evidence ниже — историческое международное доказательство.** Getir вышел из США/Великобритании/Европы в 2024; актуальная карточка приложения отражает прежде всего действующий турецкий продукт. Исторические отзывы нельзя представлять как текущий зарубежный сервис.
- App Store US может показывать отзывы международного приложения без надежно указанного города; рынок обозначен как storefront/вероятный контекст, а не доказанная геолокация автора.
- Даты отдельных App Store отзывов в публичной web-выгрузке часто отсутствуют. Там указано `дата не раскрыта`; дата ответа разработчика приводится отдельно, если доступна.

## Русский source ledger

| ID | Сервис / рынок / дата | Тема и точная похвала/факт | Сигнал | Уверенность / ограничение | Lifecycle | Пользовательская ценность | Измеримая адаптация BiKuBe | Решение |
|---|---|---|---|---|---|---|---|---|
| D1 | Deliveroo, Seychelles storefront (международная карточка), просмотр 2026-07-11, дата заметки не указана. [URL](https://apps.apple.com/sc/app/deliveroo-food-shopping/id1001501844) | Apple Editors’ Choice: «quick, clean interface», «super-easy to find» и оформить заказ; особенно ценятся обновления прогресса курьера. | single/editorial | Высокая для наличия публичной похвалы UX; средняя для grocery-specific: текст общий food delivery. | discovery → checkout → fulfilment | Низкое когнитивное усилие, уверенность после заказа. | Completion rate поиска→корзины; медиана времени найти товар; доля заказов с просмотром timeline; UX-тест ≥80% задач без помощи. | NOW для чистого поиска/timeline; BLOCK для GPS/точного ETA без данных. |
| D2 | Deliveroo, тот же storefront, 94 ratings/4.4 на 2026-07-11. [URL](https://apps.apple.com/sc/app/deliveroo-food-shopping/id1001501844) | Положительный агрегированный рейтинг 4.4/5. | repeated/aggregate | Средняя: малый локальный storefront, смесь restaurant/grocery. | cross-lifecycle | Общее доверие. | Не копировать рейтинг; в BiKuBe считать CSAT после завершения и repeat-order 30d только на реальных данных. | LATER |
| D3 | Deliveroo, текущая международная карточка, обновления 2026. [URL](https://apps.apple.com/sc/app/deliveroo-food-shopping/id1001501844) | Official: тысячи ресторанов/супермаркетов, grocery + beauty/flowers/DIY; заказ сейчас/по расписанию; live tracking; deals/Plus. | official | Высокая для заявленной функции, **не evidence исполнения/ETA**; доступность зависит от рынка. | discovery, scheduling, tracking, retention | «Один вход» для повседневных нужд, планирование, экономия. | Реальные категории с count доступных SKU; schedule-slot только при подтвержденной мощности; coupon redemption rate; повторные корзины. | NOW категории/честные слоты; LATER membership; BLOCK live GPS/ETA. |
| D4 | Deliveroo, Apple privacy/accessibility disclosure, 2026-07-11. [URL](https://apps.apple.com/sc/app/deliveroo-food-shopping/id1001501844) | Privacy label перечисляет покупки, точную/примерную локацию, контакты, search/usage; разработчик **не указал поддерживаемые accessibility features**. Это не похвала, а guardrail retention/trust. | official | Высокая для disclosure; не аудит фактической обработки. | account/settings | Контроль данных и доступность уменьшают churn/exclusion. | Показать purpose-based consent; экспорт/удаление заявки и SLA; accessibility audit WCAG 2.2 AA, keyboard/screen-reader pass rate. | NOW privacy controls; NOW accessibility baseline. |
| B1 | Bolt Food/Market, global Google Play, updated 2026-07-06; просмотр 2026-07-11. [URL](https://play.google.com/store/apps/details?id=com.bolt.deliveryclient) | 4.5/5, ~256K reviews, 10M+ downloads. | repeated/aggregate | Высокая для store aggregate; смесь food/grocery и рынков. | cross-lifecycle | Социальное доказательство и привычность. | BiKuBe: только verified completed-order CSAT; показывать N вместе со score; monitor repeat 30/90d. | LATER |
| B2 | Bolt Food, US App Store storefront, дата отзыва не раскрыта; найден 2026-07-11. [URL](https://apps.apple.com/us/app/bolt-food/id1451492388?see-all=reviews&platform=iphone) | Отзыв: «safe, reliable, and ultra-fast… first choice», каждый опыт «smooth and professional». | single | Средняя: поисковый публичный snippet; рынок автора не подтвержден, grocery не указан. | fulfilment → retention | Предсказуемость формирует first-choice habit. | On-time-to-promised-window %, incident-free orders %, 30d repeat; не обещать ultra-fast. | NOW метрики reliability; BLOCK маркетинговый ETA. |
| B3 | Bolt Food/Market, global Google Play, 2026-07-06. [URL](https://play.google.com/store/apps/details?id=com.bolt.deliveryclient) | Official: courier location tracking, advance scheduling, pickup, deals, Google Pay/cards; Bolt Market — milk/bread/coffee, pet/cosmetics/alcohol. | official | Высокая для заявленного scope; selected markets; не доказывает качество. | browse → checkout → tracking | Широкая convenience-корзина, прозрачность, выбор исполнения. | Category coverage %, payment success %, scheduled-slot fulfilment %, status event latency; pickup только если есть partner workflow. | NOW категории/status timeline; LATER schedule/pickup/payments; BLOCK courier GPS. |
| B4 | Bolt Food, Google Play data safety, просмотр 2026-07-11. [URL](https://play.google.com/store/apps/details?id=com.bolt.deliveryclient) | Official: данные шифруются в transit; можно запросить удаление; заявлено «no data shared with third parties», собираются location/personal info и др. | official | Средняя: developer-declared, не независимый аудит. | account/privacy | Контроль учетной записи и снижение privacy anxiety. | Delete-request entry in profile; completion SLA and audit log; TLS test; data inventory coverage 100%. | NOW |
| B5 | Bolt Food, Google Play reviews, просмотр 2026-07-11. [URL](https://play.google.com/store/apps/details?id=com.bolt.deliveryclient) | Даже критический отзыв отмечает «a lot of good things… shiny interface», но support трудно найти. Положительный UX-сигнал одновременно показывает recovery gap. | single | Средняя; дата/рынок не раскрыты. | app UX → support recovery | Красивый UI удерживает только до первого сбоя; recovery определяет доверие. | Support CTA ≤2 taps из order detail; contact-attempt success ≥95%; median first response; refund-case state visible. | NOW |
| G1 | **Getir US — ИСТОРИЧЕСКИ**, App Store US; отзыв/ответ разработчика 2022-09-06. [URL](https://apps.apple.com/us/app/getir-groceries-food-beyond/id995280265) | Автор хвалит фактическое прибытие конкретных заказов, промо на checkout и fair-worker model; «won my support». | single + official response | Высокая для текста исторического отзыва; ETA — только единичный опыт 2022, не SLA. | checkout → delivery → retention | Delight от скорости + ценностей бренда + сильного first-order value. | Promised-window accuracy; promo applied-before-pay visibility; courier policy page; repeat after promo vs control. | NOW прозрачность промо/этика; BLOCK копирование 10–15 min. |
| G2 | **Getir US — ИСТОРИЧЕСКИ**, App Store US, дата отзыва не раскрыта (контекст 2022). [URL](https://apps.apple.com/us/app/getir-groceries-food-beyond/id995280265) | «friendly and competent» support, refund за испорченный фрукт, easy-to-use app, smiling riders; ассортимент улучшался после feedback; «gamified free products and promotions… hooked me». | single | Высокая для отзыва; смешанный опыт, не доказательство автоматического refund. | issue → support/recovery → retention | Человеческое восстановление спасает отношения; обратная связь по ассортименту дает agency. | Issue flow с фото; refund decision/status timestamps; CES after support; requested-SKU conversion; promo repeat lift and margin guardrail. | NOW case tracking/feedback; LATER gamification; BLOCK automatic refund claim. |
| G3 | **Getir US — ИСТОРИЧЕСКИ**, App Store US, ответ 2022-07-18. [URL](https://apps.apple.com/us/app/getir-groceries-food-beyond/id995280265) | Ретроспективная похвала: «groceries in minutes, great promotions, fast agile development, helpful and friendly customer service»; затем деградация. | single/longitudinal | Высокая как retention lesson; негативная поздняя фаза предупреждает не масштабировать обещание быстрее reliability. | adoption → repeat → churn | Delight становится ожиданием; нарушение обещания сильнее разовой ошибки. | Cohort on-time %, support CSAT и repeat по месяцу; alert при падении; не повышать acquisition spend при breach rate выше порога. | NOW |
| G4 | Getir, **текущий продукт — Турция**, Google Play updated 2026-07-02. Международные US/UK/EU claims этой страницы нельзя считать live. [URL](https://play.google.com/store/apps/details?id=com.getir&hl=en_US) | Official: 1,500+ товаров, promos/coupons, contact-free; claimed real-time inventory/no substitutions. | official | Средняя: маркетинг; market text partly legacy and storefront ambiguous. | catalog → checkout → fulfilment | Уверенность, что заказанное будет получено; быстрый top-up shop. | SKU availability accuracy; unavailable-after-pay rate; substitutions consent. | LATER inventory integration; BLOCK «no substitutions» без real stock. |
| G5 | Getir, App Store disclosure, просмотр 2026-07-11. [URL](https://apps.apple.com/us/app/getir-groceries-food-beyond/id995280265) | Tracking/data-linked categories extensive; accessibility support not declared. | official | Высокая для label; не аудит. | account/privacy/accessibility | Trust/access. | Data-minimization register; deletion/export; WCAG audit; no dark patterns in consent. | NOW |
| F1 | Flink, current Germany/Netherlands product; App Store US storefront, дата отзыва не раскрыта; просмотр 2026-07-11. [URL](https://apps.apple.com/us/app/flink-groceries-in-minutes/id1531321108) | «consistently proved itself»; organized/user-friendly app; excellent service; stock kept well; recent purchases suggested; delivery notes persist; helps during sickness/surgery/hectic days. | single, multi-use | Высокая для detailed repeated-use testimony; exact author market absent. | repeat browse → checkout → support → retention | Снижение нагрузки для уязвимых/занятых; память предпочтений. | Reorder-from-history completion; note reuse rate; stock-fill rate; support CSAT; accessibility task success for low-energy scenarios. | NOW history + saved instructions; LATER recommendations. |
| F2 | Flink current international storefront, дата отзыва не раскрыта. [URL](https://apps.apple.com/us/app/flink-groceries-in-minutes/id1531321108?see-all=reviews&platform=iphone) | Путешественник: easy to use, very fast service, курьер уже ожидал; «would give more stars». | single | Средняя: город/страна не указаны; скорость — один заказ, не ETA evidence. | onboarding → delivery → advocacy | Быстрый success у нового/гостевого пользователя создает advocacy. | First-order completion %, address-error %, first-order CSAT; localized address instructions. | NOW onboarding/address quality; BLOCK speed promise. |
| F3 | Flink current Google Play, updated 2026-07-06; 36.9K reviews/4.2. [URL](https://play.google.com/store/apps/details?id=com.pickery.app&hl=en_US) | Положительный агрегат; выделенный отзыв: хорошее качество и две доставки менее 20 минут, но малая выборка/цены делают сервис occasional-use. | repeated aggregate + single | Высокая для aggregate; single для speed/quality; рынок автора не указан. | fulfilment → retention | Качество и скорость delight, но ассортимент/цена ограничивают frequency. | Item quality issue rate; basket fill; repeat frequency; contribution margin; promised-window accuracy. | NOW quality/fill metrics; BLOCK ETA. |
| F4 | Flink current Germany/NL/France listing, 2026-07-06. [URL](https://play.google.com/store/apps/details?id=com.pickery.app&hl=en_US) | Official: 2,300+ SKU, fresh/organic/local/household, saved favorites flow, extended hours, cards/Apple Pay/PayPal/iDEAL. | official | Высокая для declared catalog; availability market-dependent; «minutes» marketing only. | browse → pay → delivery | One-stop top-up/weekly convenience, local relevance, payment choice. | Publish only live available SKU count; local assortment share; favorites reorder rate; payment success. | NOW honest catalog/favorites; LATER multi-pay. |
| F5 | Flink current, App Store privacy/accessibility, 2026-07-11. [URL](https://apps.apple.com/us/app/flink-groceries-in-minutes/id1531321108) | Privacy label: identifiers may track; other data claimed not linked; accessibility features not declared; iOS 17 minimum creates access constraint. | official | Высокая for disclosure, not audit. | account/accessibility | Trust and device inclusion. | Minimum-device support policy; accessibility statement; delete/export; test screen reader/keyboard/contrast. | NOW |
| F6 | Flink current, App Store mixed review, дата не раскрыта. [URL](https://apps.apple.com/us/app/flink-groceries-in-minutes/id1531321108) | Пользователь говорит «usually reliable, I get what I ordered» и ценит delivery instructions, но repeated human-verification interrupts shopping/payment and loses cart/favorites. | single | Высокая для UX lesson; рынок не известен. | browse → account verification → pay | Security friction can destroy otherwise reliable retention. | Verification challenge rate; checkout abandonment after challenge; cart persistence 100% across auth/retry; accessible CAPTCHA alternative. | NOW |

## Delight → retention patterns (что повторяется)

1. **Reliability before raw speed.** Похвала скорости появляется у Bolt/Getir/Flink, но устойчивый retention язык — «consistently», «usually reliable», «first choice». Управлять следует promised-window accuracy и incident-free orders, не рекламным минутным ETA.
2. **Low-friction app + remembered context.** Clean interface, easy search, recent purchases, favorites и сохраненные инструкции уменьшают effort каждого следующего заказа.
3. **Catalog convenience must be truthful.** Широкие категории усиливают one-stop value; реальное удержание ограничивают out-of-stock и малый выбор. Публиковать live availability, а не номинальный каталог.
4. **Tracking reduces uncertainty.** Публично подтверждены product claims Deliveroo/Bolt и редакторская похвала Deliveroo progress updates. Для BiKuBe сейчас безопасен event timeline; GPS/точный ETA заблокированы без runtime evidence.
5. **Recovery is a retention feature.** Friendly competent support/refund спасал исторический Getir; hidden/slow support разрушает даже shiny UX. Case status, evidence upload и clear outcome важнее «чат-бота ради чат-бота».
6. **Promos acquire; fairness retains.** Getir delight показывал сильный hook, но исчезающий coupon вызывает обратный эффект. Скидка должна быть применена и видима до оплаты; измерять incremental repeat и margin, не redemption alone.
7. **Account/privacy/accessibility — trust floor, не delight garnish.** Все apps собирают чувствительные данные; несколько не заявили accessibility support. BiKuBe должен дать delete/export, purpose clarity, accessible verification и WCAG baseline с первого релиза.

## Приоритет BiKuBe

### NOW
- Четкий mobile browse/search; реальные категории и наличие.
- Repeat order/history, favorites, сохраненные delivery instructions.
- Order-detail event timeline: `принят → подтвержден → назначен → забран → доставлен`; timestamps и source-of-truth.
- Support ≤2 taps из заказа: тип проблемы, фото, статус case, решение и финансовый статус отдельно.
- Coupon eligibility/applied amount до подтверждения платежа; отсутствие «исчезающих» промо.
- Privacy center: цели данных, export/delete request, retention summary.
- WCAG 2.2 AA baseline, keyboard/screen-reader/contrast; cart persistence across auth/error.
- Dashboard metrics: promised-window accuracy, fill rate, incident-free %, support CES/CSAT, 30d repeat, first-order success.

### LATER
- Персональные recommendations и промо-геймификация после consent/experiment/margin controls.
- Membership/free-delivery program только при доказанной unit economics.
- Multi-payment, pickup, advanced scheduling после готовности partner/dispatch/payment workflows.
- Inventory/substitution automation после retailer integration and auditability.

### NA
- Super-app finance/taxi/car-rental breadth Getir не относится к grocery Customer OS V1.
- Массовый urban dark-store model не переносится напрямую в Narvik/Ballangen без отдельной demand/unit-economics проверки.

### BLOCK / WOULD BE FAKE TODAY
- «Доставка за N минут», live ETA или on-time guarantee без измеряемой capacity/history.
- Courier GPS/live map без реального GPS pipeline, consent, retention и worker-safety controls.
- «No substitutions», instant availability без inventory integration.
- «Automatic/instant refund» по наличию формы обращения; request, decision, issued, settled — разные состояния.
- Публичные fake ratings, fake stock, fake support response time или fake promo savings.

## Покрытие и пробелы

| Запрошенная область | Покрытие | Итог |
|---|---|---|
| Speed/reliability | D1/D3, B1/B2, G1/G3, F2/F3/F6 | Пользовательские single signals отделены от marketing; ETA не выводился. |
| Catalog/convenience | D3, B3, G2/G4, F1/F4 | Strong official scope + Flink/Getir user nuance. |
| App UX | D1, B5, G2, F1/F2/F6 | Clean/easy/memory patterns подтверждены. |
| Tracking | D1/D3, B3 | YES как публичная функция competitors; для BiKuBe только timeline NOW, GPS BLOCK. |
| Support recovery | B5, G2/G3, F1 | Best evidence — historical Getir + Flink single reviews; issuance automation не предполагается. |
| Promos | D3, B3, G1/G2/G3/G4 | Hook подтвержден; fairness guardrail обязателен. |
| Account/privacy | D4, B4, G5, F5 | Official platform disclosures; не независимые privacy audits. |
| Accessibility | D4, G5, F5, F6 | Позитивных отзывов почти нет; отсутствие declarations и CAPTCHA friction — важный evidence gap. Bolt accessibility публично не верифицирована рассмотренными источниками. |

## Источники: надежность и ограничения

- **Наиболее сильные для praise:** App Store full-text reviews/editorial; Google Play aggregate counts.
- **Official, но не performance evidence:** product descriptions, privacy/data-safety labels, release notes.
- Trustpilot страницы были защищены anti-bot и не использованы как row-level evidence; поисковые snippets не повышались до уверенного repeated signal.
- Отдельные App Store/Google Play отзывы часто не раскрывают дату/город в публичной web-выгрузке; это явно отмечено, а не угадано.
- Все URL проверены публичным извлечением/поиском 2026-07-11.
