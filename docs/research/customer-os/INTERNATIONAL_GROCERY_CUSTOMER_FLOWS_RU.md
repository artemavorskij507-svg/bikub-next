# Международный benchmark grocery / quick-commerce customer flows

**Срез:** 2026-07-11. **Метод:** только открытые публичные страницы; закрытые экраны приложения не реконструировались. `YES` — прямо подтверждено; `PARTIAL` — подтверждена лишь часть/зависит от рынка; `NOT PUBLICLY VERIFIED` — надежного публичного подтверждения нет; `NOT APPLICABLE` — функция неприменима к прекращенному рынку/модели. Уверенность: высокая / средняя / низкая.

## Границы рынка

- **Deliveroo Grocery:** действующий marketplace, но ассортимент и функции зависят от страны/магазина.
- **Bolt Food / Bolt Market:** действуют только в перечисленных Bolt городах/странах; страницы поддержки глобальны, доступность локальна.
- **Getir:** исторический benchmark. 29.04.2024 компания объявила выход из США, Великобритании, Германии и Нидерландов и фокус на Турции. Поэтому старые US/GB страницы — **историческое свидетельство, не доказательство текущего flow**.
- **Flink:** выбран как текущая quick-commerce замена Getir; публичный сайт подтверждает работу как минимум в Германии/Нидерландах, но конкретный адрес нужно проверять.

## Матрица 30 функций

В каждой ячейке: **статус — наблюдаемый факт — источник [S#] — уверенность**.

| # | Функция | Deliveroo Grocery | Bolt Food / Market | Getir (историч.; сейчас Турция) | Flink (замена) |
|---:|---|---|---|---|---|
|1|Проверка зоны по адресу|YES — FAQ описывает ввод postcode/address для доступных партнеров [S1] — высокая|PARTIAL — сервис локален; публичная support-категория подтверждает app, но не точный UX адреса [S5] — средняя|PARTIAL — US FAQ исторически отвечал «Where does Getir deliver?» [S9]; не текущий международный flow — высокая|YES — shop/site предлагает начать shopping и определить доступность [S12] — средняя|
|2|Просмотр без входа|PARTIAL — публичный web-каталог существует, полнота зависит от адреса [S1] — средняя|NOT PUBLICLY VERIFIED — support не доказывает guest browsing [S5] — средняя|NOT PUBLICLY VERIFIED — старые страницы не доказывают текущий турецкий UX [S9] — высокая|PARTIAL — публичная витрина есть, checkout требует account/address [S12,S14] — средняя|
|3|Поиск товаров|PARTIAL — grocery marketplace подтвержден, конкретный search UX публично не документирован [S1] — средняя|NOT PUBLICLY VERIFIED [S5] — средняя|NOT PUBLICLY VERIFIED для текущего рынка [S9] — высокая|PARTIAL — online shop подтвержден, search UX не описан [S12] — средняя|
|4|Категории/фильтры|PARTIAL — grocery partners/catalog подтверждены, фильтры не специфицированы [S1] — средняя|NOT PUBLICLY VERIFIED [S5] — средняя|NOT PUBLICLY VERIFIED [S9] — высокая|PARTIAL — широкий grocery assortment заявлен [S12,S13], фильтры не подтверждены — средняя|
|5|Карточка товара/цена|YES — заказ товаров у grocery partners и substitutions предполагают выбранную позицию; цена заказа показывается [S2,S1] — средняя|PARTIAL — order information/history подтверждены, публичной карточки нет [S6] — средняя|PARTIAL — историческая US страница обещала real-time inventory и «what you order» [S8] — высокая (историч.)|YES — online shop и ассортимент подтверждены [S12,S13] — средняя|
|6|Аллергены/диетические сведения|PARTIAL — FAQ предупреждает обращаться к партнеру по аллергенам; информация партнера [S1] — высокая|NOT PUBLICLY VERIFIED [S5] — средняя|NOT PUBLICLY VERIFIED [S9] — средняя|NOT PUBLICLY VERIFIED [S12,S14] — средняя|
|7|Корзина|YES — FAQ описывает размещение заказа/fees [S1] — высокая|YES — support описывает заказ и payment method [S5] — высокая|PARTIAL — исторические FAQ/terms подтверждают purchase via app/web [S9,S10] — высокая (историч.)|YES — официальный online shop и shopping [S12,S14] — высокая|
|8|Минимальная сумма|PARTIAL — fees/minimum зависят от партнера/рынка [S1] — высокая|NOT PUBLICLY VERIFIED глобально [S5] — средняя|NOT PUBLICLY VERIFIED для текущего рынка [S9] — высокая|NOT PUBLICLY VERIFIED [S12,S14] — средняя|
|9|Стоимость доставки/сервисный сбор до оплаты|YES — FAQ объясняет delivery/service fees до заказа [S1] — высокая|PARTIAL — payment/order info подтверждены, универсальная структура сборов нет [S5,S6] — средняя|PARTIAL — terms регулируют цену/оплату, но старый GB рынок закрыт [S10,S11] — высокая|PARTIAL — T&C регулируют price/delivery, конкретный экран не публичен [S14] — средняя|
|10|Выбор адреса|YES — доставка строится по адресу/postcode [S1] — высокая|PARTIAL — delivery app подтвержден, точный address flow не открыт [S5] — средняя|PARTIAL — исторический FAQ про delivery area [S9] — высокая (историч.)|YES — delivery-to-door и account shop подтверждены [S12,S13] — высокая|
|11|ASAP доставка|YES — Deliveroo предлагает on-demand delivery [S1] — высокая|YES — Bolt Food является delivery app с order status [S5] — высокая|PARTIAL — исторически «around 10 minutes» [S8]; не международно сейчас — высокая|YES — «delivered in minutes» [S12,S13] — высокая|
|12|Запланированный слот|PARTIAL — FAQ описывает scheduled orders там, где доступны [S1] — высокая|NOT PUBLICLY VERIFIED [S5] — средняя|NOT PUBLICLY VERIFIED [S9] — средняя|NOT PUBLICLY VERIFIED [S12] — средняя|
|13|Безналичная оплата|YES — FAQ описывает payment methods [S1] — высокая|YES — support содержит add payment method [S5] — высокая|PARTIAL — старые terms подтверждают оплату app/web [S10] — высокая (историч.)|YES — app-store называет shopping secure/contactless [S13] — средняя|
|14|Безконтактная доставка|PARTIAL — delivery instructions доступны, универсальная гарантия не установлена [S1] — средняя|NOT PUBLICLY VERIFIED [S5] — средняя|NOT PUBLICLY VERIFIED для текущего рынка [S9] — средняя|YES — Google Play прямо заявляет contactless shopping [S13] — высокая|
|15|Замены: выбор предпочтения|YES — официальный partner FAQ описывает item substitutions [S2] — высокая|NOT PUBLICLY VERIFIED [S5] — высокая|NOT APPLICABLE исторически — US page прямо обещала «No substitutions, ever» из-за real-time inventory [S8] — высокая (историч.)|NOT PUBLICLY VERIFIED [S12,S14] — средняя|
|16|Замены: approve/reject|PARTIAL — substitute можно отклонить после доставки через Order Help/Care; pre-approval customer UX публично не доказан [S2] — высокая|NOT PUBLICLY VERIFIED [S5] — высокая|NOT APPLICABLE для старого US обещания no-substitution [S8] — высокая (историч.)|NOT PUBLICLY VERIFIED [S12] — средняя|
|17|Нет замены → refund|PARTIAL — substitutions/refusal через support подтверждены, автоматизм и срок не универсальны [S2,S1] — высокая|PARTIAL — support существует для order issues, автоматический refund не доказан [S5] — средняя|NOT PUBLICLY VERIFIED текущего flow [S9] — средняя|NOT PUBLICLY VERIFIED [S14] — средняя|
|18|Весовые товары|NOT PUBLICLY VERIFIED — открытые FAQ не дают надежной модели estimated/final weight [S1] — высокая|NOT PUBLICLY VERIFIED [S5] — высокая|NOT PUBLICLY VERIFIED [S9] — высокая|NOT PUBLICLY VERIFIED [S12,S14] — высокая|
|19|Предварительная/финальная сумма|PARTIAL — итог/receipt есть, но публично не доказана перерасчетная модель grocery weights [S1] — высокая|PARTIAL — data export содержит amounts/currency/payment status [S7], но не модель weighted goods — высокая|NOT PUBLICLY VERIFIED текущего flow [S9] — высокая|NOT PUBLICLY VERIFIED [S14] — средняя|
|20|Статусы заказа|YES — FAQ/Order History и Order Help [S1] — высокая|YES — support прямо включает «check the order status» [S5] — высокая|PARTIAL — исторический FAQ подтверждает orders, текущий flow не открыт [S9] — средняя|PARTIAL — доставка в minutes заявлена, status UX не документирован [S12] — низкая|
|21|Карта/геотрекинг курьера|PARTIAL — tracking delivery заявлен в customer FAQ, точность/рынок варьируются [S1] — средняя|PARTIAL — status подтвержден, карта не подтверждена открытой страницей [S5] — высокая|NOT PUBLICLY VERIFIED текущего рынка [S9] — высокая|NOT PUBLICLY VERIFIED [S12] — высокая|
|22|ETA|PARTIAL — on-demand tracking/estimated arrival описывается FAQ, не гарантия [S1] — средняя|PARTIAL — order status есть, публичного ETA-факта недостаточно [S5] — средняя|PARTIAL — исторически «around 10 minutes», не персональный ETA [S8] — высокая|PARTIAL — маркетинговое «in minutes», не персональный ETA [S12] — высокая|
|23|Связь с курьером|PARTIAL — FAQ/Order Help обеспечивают помощь; прямой chat/call зависит от стадии [S1] — средняя|NOT PUBLICLY VERIFIED на найденных официальных страницах [S5] — средняя|NOT PUBLICLY VERIFIED [S9] — средняя|NOT PUBLICLY VERIFIED [S12] — средняя|
|24|Связь с магазином/shopper|PARTIAL — grocery partner выполняет подбор, но customer-to-shop chat публично не доказан [S2] — высокая|NOT PUBLICLY VERIFIED [S5] — высокая|NOT APPLICABLE старой dark-store модели как отдельный marketplace-shop contact; текущий UX не проверен [S8] — средняя|NOT APPLICABLE/NOT PUBLICLY VERIFIED — собственная quick-commerce операция, отдельный seller chat не подтвержден [S12] — средняя|
|25|Чек и история заказов|YES — FAQ направляет в Order History [S1] — высокая|YES — отдельная официальная инструкция history/order information [S6] — высокая|PARTIAL — terms/FAQ подтверждают account orders, текущая история не проверена [S9,S10] — средняя|PARTIAL — account подтвержден, history UX не публичен [S14] — средняя|
|26|Проблема с missing/wrong/damaged item|YES — Order History → Order Help для недавнего заказа [S1,S3] — высокая|PARTIAL — Bolt Food support category доступна, конкретный grocery remedy зависит от рынка [S5] — средняя|PARTIAL — исторический FAQ/support; международный рынок закрыт [S9,S11] — средняя|PARTIAL — shop login содержит Contact Customer Service [S14] — высокая|
|27|Refund/компенсация и статус|PARTIAL — support может урегулировать substitute/order issue; автоматизм/срок не гарантирован [S2,S1] — высокая|PARTIAL — payment history/status экспортируются [S7], но customer refund SLA не подтвержден [S5] — средняя|NOT PUBLICLY VERIFIED текущего рынка [S9] — средняя|NOT PUBLICLY VERIFIED [S14] — средняя|
|28|Профиль: адреса/телефон/payment methods|YES — account/payment/address flows описаны FAQ [S1] — высокая|YES — add payment method, history; privacy охватывает account/order data [S5,S4] — высокая|PARTIAL — US FAQ исторически описывал update personal information [S9] — высокая (историч.)|PARTIAL — registration/personal data update obligation и login подтверждены [S14] — высокая|
|29|Privacy: доступ/экспорт/удаление данных|YES — privacy policy и legal-right requests [S15] — высокая|YES — eater privacy + отдельный personal-data download [S4,S7] — высокая|PARTIAL — US privacy notice описывает rights, но это старый рынок; применимость в Турции не доказана [S11] — высокая|PARTIAL — T&C/account публичны, отдельная проверенная privacy-rights страница в выборке не найдена [S14] — средняя|
|30|Accessibility + mobile/desktop parity|PARTIAL — web FAQ содержит Accessibility Statement link; app и web существуют, функциональный паритет не заявлен [S1] — высокая|PARTIAL — mobile app подтвержден; публичного accessibility statement/desktop ordering parity не найдено [S5] — средняя|PARTIAL — старые GB terms допускали mobile app **или website**, но рынок закрыт; accessibility не подтверждена [S10] — высокая|PARTIAL — iOS/Android apps и web shop существуют [S12,S13,S14], accessibility/parity не заявлены — высокая|

## Реестр источников (source ledger)

| ID | Компания | Точный URL | Заголовок страницы | Наблюдаемое публичное свидетельство | Тип / рынок |
|---|---|---|---|---|---|
|S1|Deliveroo|https://deliveroo.co.uk/faq|Frequently asked questions - Deliveroo|FAQ, Order History → Order Help; fees/payment/address, ссылки legal/accessibility|Официальный consumer FAQ, UK; текущее|
|S2|Deliveroo|https://help.deliveroo.com/en/articles/6404744-faqs-item-substitutions-grocery-partners-only|FAQs: Item substitutions (Grocery partners only) \| Help Centre|Есть substitutions; после доставки клиент может reject через Order Help/Care|Официальный partner help; grocery|
|S3|Deliveroo|https://deliveroo.co.uk/public-authority-requests|Public Authority Requests - Deliveroo|На странице дан consumer-support путь: Order History → recent order → Order Help|Официальная web-страница, UK|
|S4|Bolt|https://bolt.eu/en/privacy/delivery/privacy-for-eaters/|Global Privacy Notice for Bolt Food Clients (Eaters) \| Delivery|Собираются account/order-history/payment/service-use data; описаны privacy rights|Официальная global privacy page|
|S5|Bolt|https://bolt.eu/en/support/categories/360001224900/|Bolt Food \| Bolt Support|Категория содержит app update, payment method, order status, order history|Официальный global support; локальная доступность|
|S6|Bolt|https://bolt.eu/en/support/articles/360016241760/|How to check your order history \| Bolt Food \| Bolt Support|Receipt icon → order history → order information|Официальный support|
|S7|Bolt|https://bolt.eu/en/privacy/eater-data-export/|Bolt Food personal data download|Экспорт содержит card payment dates, amounts, currencies, payment status|Официальная privacy tool/page|
|S8|Getir|https://getir.com/us/|Groceries In Minutes - Getir|Исторически: «No substitutions, ever», real-time inventory, around 10 minutes|Официальная US страница; **рынок прекращен**|
|S9|Getir|https://getir.com/us/faq.html|FAQs - Getir: Groceries In Minutes|Исторический FAQ: delivery area, hours, personal-detail updates|Официальный US FAQ; **рынок прекращен**|
|S10|Getir|https://getir.com/en-GB/help/terms-of-conditions/|Terms & Conditions of Service - Getir|Покупка через mobile app или website|Официальные GB terms; **рынок прекращен**|
|S11|Getir|https://getir.com/us/privacy-policy/|Privacy Notice - Getir: Groceries In Minutes|Data collection/use/sharing and choices/rights|Официальная US privacy; **рынок прекращен**|
|S12|Flink|https://www.goflink.com/en|Flink: Groceries delivered in minutes|Текущий quick-commerce: groceries delivered in minutes, download/start shopping|Официальная product page; география адресная|
|S13|Flink|https://play.google.com/store/apps/details?id=com.pickery.app&hl=en_US|Flink: Groceries in minutes - Apps on Google Play|Door delivery; secure, contactless, convenient shopping|Официальный app-store listing|
|S14|Flink|https://www.goflink.com/en-DE/agb|General Terms and Conditions (T&C) - Flink|Registration/personal data duties; правовая база shop/delivery|Официальные DE terms|
|S15|Deliveroo|https://corporate.deliveroo.co.uk/privacy-policy/|Privacy policy \| Deliveroo plc (LSE: ROO)|Privacy rights/contact; corporate privacy context|Официальная privacy page|
|S16|Getir exit|https://www.reuters.com/business/retail-consumer/turkish-grocery-delivery-company-getir-pulls-out-europe-us-2024-04-29/|Turkish grocery delivery company Getir pulls out of Europe, U.S.|Выход из оставшихся Europe/US markets, фокус на Turkey|Reuters, 2024-04-29; факт market exit|

## Синтез паттернов для BiKuBe

1. **Не обещать закрытый app-flow.** Публично лучше всего доказаны: order history/support у Deliveroo/Bolt, substitutions у Deliveroo, privacy export у Bolt. Весовые товары, точный final-total recalculation, shopper chat и refund SLA почти нигде надежно не раскрыты.
2. **Substitution должна быть явной настройкой на позицию:** «заменить / вернуть деньги / связаться». Deliveroo подтверждает сам механизм, но публичный источник не доказывает идеальный pre-approval UX — его нельзя приписывать конкуренту.
3. **Order detail как единый центр:** статус, состав, предварительная и финальная суммы, substitutions, чек, support issue. Сильный доказанный паттерн — history → order → Order Help (Deliveroo/Bolt).
4. **Разделять обещание и факт:** «in minutes» — маркетинг, не ETA; status — не GPS map; payment amount — не доказательство корректного weighted-goods settlement.
5. **Refund честно моделировать как case:** issue submitted → reviewing → approved/rejected → payment processing → completed; не писать «instant/automatic», пока платежный контур это не доказывает.
6. **Privacy self-service:** Bolt дает сильный ориентир — отдельный экспорт с order/payment data. Для BiKuBe нужны export/delete request, retention explanation и журнал статуса запроса.
7. **Mobile-first, но web не урезать молча:** Deliveroo/Getir исторически показывают web+app; Bolt — преимущественно app. Следует явно обозначить, какие действия доступны на web и mobile, вместо ложного parity.
8. **Доступность — отдельный контракт качества:** наличие ссылки Accessibility Statement у Deliveroo лучше молчания, но не доказывает WCAG всей цепочки. BiKuBe должен публиковать statement, keyboard/screen-reader scope и известные ограничения.
9. **Market availability всегда до каталога:** адрес → доступный магазин/слот → каталог. Нельзя показывать inventory/ETA до проверки зоны.
10. **Getir использовать только как исторический антипример маркировки:** старое «no substitutions» было связано с заявленным real-time inventory; после выхода из международных рынков это нельзя переносить как текущий UK/EU benchmark.

## Ограничения исследования

- Страницы и функции могут быть country-, city-, merchant- и app-version-specific.
- Результаты поисковой индексации и официальные help pages не заменяют проверку authenticated checkout; поэтому неизвестное отмечено `NOT PUBLICLY VERIFIED`, а не «NO».
- Getir US/GB URL сохранены как исторические документы. Текущая турецкая app-цепочка не была доступна в открытой англоязычной документации; она не реконструирована.
- Flink — функциональный заменитель для актуального quick-commerce сравнения, не правопреемник Getir.
