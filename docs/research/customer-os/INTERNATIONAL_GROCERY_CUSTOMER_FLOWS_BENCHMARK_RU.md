# Международный benchmark Customer OS: Instacart / Uber Eats Grocery / DoorDash Grocery

**Дата проверки:** 2026-07-11  
**Метод:** только публичные официальные страницы. `YES` = функция прямо подтверждена; `PARTIAL` = подтверждён только вариант/часть либо функция зависит от merchant/рынка; `NOT PUBLICLY VERIFIED` = в просмотренных публичных источниках надёжного подтверждения нет; `NOT APPLICABLE` = неприменимо. Confidence: High/Medium/Low. Статус **не означает**, что функции нет в приложении. Он означает только уровень публичной верификации.

> Региональная оговорка: Instacart в основном США/Канада; страницы Uber и DoorDash локализуются и ассортимент функций зависит от страны, города, магазина и модели fulfilment. Product/news pages DoorDash могут описывать запуск в США, а не универсальную доступность. Нельзя переносить эти выводы на Норвегию без отдельной runtime-проверки.

## Матрица 30 функций

| # | Функция | Сервис | Вердикт | Публичное наблюдение | Источник | Уверенность |
|---:|---|---|---|---|---|---|
|1|Каталог grocery/retail|Instacart|YES|Help Center описывает оформление заказов и shopping/delivery.|[I1]|High|
|1||Uber Eats Grocery|YES|Официальная помощь прямо называет grocery order.|[U1]|High|
|1||DoorDash Grocery|YES|Официальный анонс описывает grocery/retail shopping.|[D2]|High|
|2|Поиск товаров|Instacart|PARTIAL|Каталог подразумевается, но конкретный публичный flow поиска в выбранных источниках не описан.|[I1]|Medium|
|2||Uber Eats Grocery|NOT PUBLICLY VERIFIED|Надёжного описания UI поиска в просмотренных официальных страницах нет.|—|Low|
|2||DoorDash Grocery|NOT PUBLICLY VERIFIED|Надёжного описания UI поиска нет.|—|Low|
|3|Категории/фильтры|Instacart|NOT PUBLICLY VERIFIED|Публичная evidence для конкретных фильтров не найдена.|—|Low|
|3||Uber Eats Grocery|NOT PUBLICLY VERIFIED|Публичная evidence для grocery-фильтров не найдена.|—|Low|
|3||DoorDash Grocery|NOT PUBLICLY VERIFIED|Публичная evidence для grocery-фильтров не найдена.|—|Low|
|4|Карточка товара (цена/единица)|Instacart|PARTIAL|Инструкции задаются конкретному item, но полный состав PDP публично не зафиксирован.|[I2]|Medium|
|4||Uber Eats Grocery|PARTIAL|Help описывает item и replacement, но не полный PDP.|[U1]|Medium|
|4||DoorDash Grocery|PARTIAL|Substitution preferences привязаны к item; полный PDP не подтверждён.|[D1]|Medium|
|5|Добавление/изменение корзины до заказа|Instacart|YES|Официальная справка об order changes подтверждает изменения.|[I3]|High|
|5||Uber Eats Grocery|YES|Официальная страница «Change items in my order».|[U1]|High|
|5||DoorDash Grocery|PARTIAL|Анонс подтверждает добавление items в grocery cart, но не все рынки.|[D2]|Medium|
|6|Количество товара|Instacart|PARTIAL|Item changes подтверждены, детальный quantity flow публично не описан.|[I3]|Medium|
|6||Uber Eats Grocery|PARTIAL|Изменение items подтверждено без полного quantity flow.|[U1]|Medium|
|6||DoorDash Grocery|NOT PUBLICLY VERIFIED|В выбранных источниках нет точного customer flow.|—|Low|
|7|Весовые товары / корректировка веса|Instacart|YES|Help: больший фактический вес меняет сумму; можно удалить item и получить refund.|[I8]|High|
|7||Uber Eats Grocery|PARTIAL|Final receipt может иметь price adjustment; причины зависят от заказа/ритейлера.|[U3]|Medium|
|7||DoorDash Grocery|NOT PUBLICLY VERIFIED|Customer-facing официального подтверждения weighted-item flow не найдено.|—|Low|
|8|Предварительные item-инструкции|Instacart|YES|Можно добавить инструкции для конкретных items, replacements и delivery.|[I2]|High|
|8||Uber Eats Grocery|PARTIAL|Можно задать предпочтение replacement; общие item notes не подтверждены.|[U1]|Medium|
|8||DoorDash Grocery|YES|Официальная документация/Help подтверждает item instructions и preferences.|[D1][D5]|High|
|9|Предварительно выбрать замену|Instacart|YES|Replacement instructions доступны до/во время shopping.|[I2]|High|
|9||Uber Eats Grocery|YES|До grocery order можно указать replacement preference.|[U1]|High|
|9||DoorDash Grocery|YES|Можно pre-select replacements.|[D1]|High|
|10|Выбрать «refund if unavailable»|Instacart|YES|Order changes показывают replacements и refunds; instructions управляют заменой.|[I2][I3]|High|
|10||Uber Eats Grocery|PARTIAL|Help подтверждает replacement approval; универсальный refund toggle зависит от merchant.|[U1][U2]|Medium|
|10||DoorDash Grocery|YES|Help прямо предлагает replacement или refund preference.|[D1]|High|
|11|Предложение замены при OOS|Instacart|YES|Shopper replacement/refund видны в item changes.|[I3]|High|
|11||Uber Eats Grocery|YES|Раздел «Replacing unavailable items».|[U1]|High|
|11||DoorDash Grocery|YES|Customer substitution preferences используются при out-of-stock.|[D1]|High|
|12|Одобрить/отклонить замену|Instacart|YES|Можно отслеживать изменения и общаться с shopper о replacements.|[I3][I5]|High|
|12||Uber Eats Grocery|YES|Можно потребовать approval для replacement.|[U1]|High|
|12||DoorDash Grocery|PARTIAL|Preferences и коммуникация подтверждены; точный approve/reject UI публично описан не полностью.|[D1][D2]|Medium|
|13|Чат с shopper/dasher|Instacart|YES|Help прямо: chat anytime during fulfilment.|[I5]|High|
|13||Uber Eats Grocery|NOT PUBLICLY VERIFIED|В выбранных grocery-help страницах live shopper chat не подтверждён.|—|Low|
|13||DoorDash Grocery|YES|Официальный анонс: communicate seamlessly with a Dasher when change needed.|[D2]|High|
|14|Добавить товар после checkout|Instacart|YES|Chat help прямо допускает request to add items during fulfilment.|[I4][I5]|High|
|14||Uber Eats Grocery|PARTIAL|«Change items» существует, но допустимость после начала fulfilment зависит от стадии/merchant.|[U1]|Medium|
|14||DoorDash Grocery|PARTIAL|Анонс говорит add items to grocery cart; after-checkout timing не подтверждён.|[D2]|Low|
|15|Частичное исполнение заказа|Instacart|YES|Отдельные items могут быть replaced/refunded, заказ продолжается.|[I3]|High|
|15||Uber Eats Grocery|YES|Unavailable item может быть заменён; issue reporting item-level.|[U1][U2]|High|
|15||DoorDash Grocery|YES|OOS item допускает замену/refund без отмены всего заказа.|[D1]|High|
|16|Финальная сумма после shopping|Instacart|YES|Фактический вес может увеличить charge; изменения item отражаются в заказе.|[I8][I3]|High|
|16||Uber Eats Grocery|YES|Официальная помощь прямо упоминает price adjustment on final receipt.|[U3]|High|
|16||DoorDash Grocery|NOT PUBLICLY VERIFIED|Customer-facing источник о reconciled final grocery total не найден.|—|Low|
|17|Детализированный receipt|Instacart|PARTIAL|Order/item changes публично подтверждены; полный состав receipt не описан.|[I3]|Medium|
|17||Uber Eats Grocery|YES|Есть final receipt и отдельная помощь по adjustment.|[U3]|High|
|17||DoorDash Grocery|PARTIAL|Order issue выбирается из Orders, но детализация receipt не подтверждена.|[D3]|Medium|
|18|Выбор delivery slot / schedule|Instacart|YES|Можно reschedule order.|[I7]|High|
|18||Uber Eats Grocery|NOT PUBLICLY VERIFIED|В выбранных источниках grocery scheduling не подтверждён.|—|Low|
|18||DoorDash Grocery|NOT PUBLICLY VERIFIED|В выбранных источниках scheduling не подтверждён.|—|Low|
|19|Pickup|Instacart|PARTIAL|Платформа имеет pickup, но в выбранной evidence нет универсальности для stores/regions.|[I1]|Medium|
|19||Uber Eats Grocery|NOT PUBLICLY VERIFIED|Grocery pickup flow не подтверждён выбранными страницами.|—|Low|
|19||DoorDash Grocery|PARTIAL|Официальные merchant pages различают pickup/delivery, но customer grocery coverage не универсальна.|[D4]|Medium|
|20|Статусы заказа|Instacart|YES|Можно track shopper progress и item changes.|[I3][I4]|High|
|20||Uber Eats Grocery|YES|Receipt icon → Upcoming → current order.|[U5]|High|
|20||DoorDash Grocery|PARTIAL|Orders и order issues подтверждены; полный grocery status taxonomy нет.|[D3]|Medium|
|21|Tracking доставки|Instacart|YES|Официальная страница «Tracking your order and delivery».|[I4]|High|
|21||Uber Eats Grocery|YES|Order tracking screen и status flow подтверждены.|[U4][U5]|High|
|21||DoorDash Grocery|PARTIAL|Коммуникация с Dasher подтверждена, но точный grocery tracking UI в источнике нет.|[D2]|Medium|
|22|Отмена заказа|Instacart|YES|Бесплатно до принятия shopper; после может быть $15 fee.|[I7]|High|
|22||Uber Eats Grocery|YES|Orders → Active → Help → Cancel Order; refund зависит от стадии.|[U4]|High|
|22||DoorDash Grocery|NOT PUBLICLY VERIFIED|Выбранная публичная grocery evidence не фиксирует cancellation policy.|—|Low|
|23|Перенос заказа|Instacart|YES|Официальная help page объединяет cancel/reschedule.|[I7]|High|
|23||Uber Eats Grocery|NOT PUBLICLY VERIFIED|Публично не подтверждено выбранными источниками.|—|Low|
|23||DoorDash Grocery|NOT PUBLICLY VERIFIED|Публично не подтверждено.|—|Low|
|24|Сообщить missing item|Instacart|YES|Report problem перечисляет missing items.|[I6]|High|
|24||Uber Eats Grocery|YES|Issue with grocery order — item-level проблемы.|[U2]|High|
|24||DoorDash Grocery|YES|Orders → Help → Missing or incorrect items.|[D3]|High|
|25|Сообщить wrong/damaged/spoiled item|Instacart|YES|Help перечисляет incorrect, expired, damaged, spoiled.|[I6]|High|
|25||Uber Eats Grocery|PARTIAL|Grocery issue flow подтверждён, но категории зависят от формы/региона.|[U2]|Medium|
|25||DoorDash Grocery|PARTIAL|Missing/incorrect явно; damaged/spoiled в выбранной странице не подтверждены.|[D3]|Medium|
|26|Refund/credit по item-level issue|Instacart|YES|Instacart может issue credit or refund for eligible issues.|[I6]|High|
|26||Uber Eats Grocery|PARTIAL|Issue/refund help существует; eligibility не универсальна и оценивается по случаю.|[U2][U3]|Medium|
|26||DoorDash Grocery|PARTIAL|Self-report flow есть; автоматический результат/размер refund публично не гарантирован.|[D3]|Medium|
|27|Self-service support из order detail|Instacart|YES|Проблема сообщается по конкретному заказу в Help Center/app flow.|[I6]|High|
|27||Uber Eats Grocery|YES|В active order: Help; отдельный grocery issue flow.|[U4][U2]|High|
|27||DoorDash Grocery|YES|Orders → order → Help → Order Issues.|[D3]|High|
|28|История заказов / Orders navigation|Instacart|PARTIAL|Tracking/order changes подтверждают order-centric navigation; точная history page не зафиксирована.|[I3]|Medium|
|28||Uber Eats Grocery|YES|Receipt icon и Upcoming/current order публично описаны.|[U5]|High|
|28||DoorDash Grocery|YES|Help прямо ссылается на Orders button.|[D3]|High|
|29|Профиль/account settings|Instacart|PARTIAL|Help taxonomy содержит Profile and Account Settings, но отдельные controls не исследованы.|[I2]|Medium|
|29||Uber Eats Grocery|NOT PUBLICLY VERIFIED|Конкретная структура grocery account/profile выбранными источниками не подтверждена.|—|Low|
|29||DoorDash Grocery|NOT PUBLICLY VERIFIED|Конкретная структура grocery account/profile не подтверждена.|—|Low|
|30|Accessibility / доступность customer flow|Instacart|NOT PUBLICLY VERIFIED|В выбранном корпусе нет конкретной публичной accessibility-спецификации grocery flow.|—|Low|
|30||Uber Eats Grocery|NOT PUBLICLY VERIFIED|В выбранном корпусе нет grocery-specific accessibility evidence.|—|Low|
|30||DoorDash Grocery|NOT PUBLICLY VERIFIED|В выбранном корпусе нет grocery-specific accessibility evidence.|—|Low|

## Реестр источников (source ledger)

|ID|Сервис|Точное название страницы|URL|Что подтверждает|
|---|---|---|---|---|
|I1|Instacart|Instacart Help Center|https://www.instacart.com/help/|Customer help / ordering scope.|
|I2|Instacart|Adding instructions for specific items, replacements, or delivery|https://bashas.instacart.com/help/section/4179348463/3611338923|Item, replacement и delivery instructions (co-branded Instacart Help).|
|I3|Instacart|Instacart Help Center - Order changes|https://www.instacart.com/help/section/2114054412|Shopper progress, replacements и refunds.|
|I4|Instacart|Instacart Help Center - Tracking your order and delivery|https://www.instacart.com/help/section/2516384192/1408209144|Tracking; Chat link; добавление/изменение items.|
|I5|Instacart|Instacart Help Center - Chat with your shopper|https://www.instacart.com/help/section/2516384192|Чат во время fulfilment, replacements/preferences.|
|I6|Instacart|Instacart Help Center - Report a problem with your order|https://www.instacart.com/help/section/3252458959|Missing/wrong/damaged/spoiled; eligible credit/refund.|
|I7|Instacart|Instacart Help Center - Cancel or reschedule your order|https://www.instacart.com/help/section/3252458959/4103669891|Cancel/reschedule; timing and potential fee.|
|I8|Instacart|Instacart Help Center - Check out with your EBT card|https://www.instacart.com/help/section/3698914653|Весовая корректировка и дополнительный charge/refund option (контекст EBT).|
|U1|Uber Eats|Change items in my order|https://help.uber.com/ubereats/stores/article/change-items-in-my-order?nodeId=efca19f9-501c-418a-9e20-a4a84ff20489|Unavailable items, replacement preference и approval.|
|U2|Uber Eats|Issue with grocery order|https://help.uber.com/ubereats/restaurants/article/issue-with-grocery-order?nodeId=bcd8321e-51f3-4135-8975-33886f611a56|Grocery-specific item/replacement issue flow; merchant variability.|
|U3|Uber Eats|I have a price adjustment issue|https://help.uber.com/ubereats/stores/article/i-have-a-price-adjustment-issue?nodeId=64868650-8bd0-4de0-9e59-adee1734dafb|Adjustment on final receipt.|
|U4|Uber Eats|Cancel my order|https://help.uber.com/ubereats/stores/article/cancel-my-order?nodeId=400ed8fb-e51f-485d-a9e0-62dd64641cc2|Active order → Help → Cancel Order.|
|U5|Uber Eats|Check the status of my order|https://help.uber.com/ubereats/stores/article/check-the-status-of-my-order-?nodeId=14ad371a-cc67-408c-8d62-34bf738dc8c6|Bottom receipt icon, Upcoming, current order/status.|
|D1|DoorDash|What are customer substitution preferences?|https://help.doordash.com/en-us/consumers/article/what-are-customer-substitution-preferences|Similar/pre-selected replacements, refund, shopper contact.|
|D2|DoorDash|DoorDash Announces New Retail Partnerships and Shopping Features to Help Consumers Get What They Need Now|https://about.doordash.com/en-us/news/doordash-announces-new-retail-partnerships-and-shopping-features-to-help-consumers-get-what-they-need-now|US retail/grocery shopping, substitution preferences, Dasher communication; product announcement, не глобальная гарантия.|
|D3|DoorDash|How can I report a missing or incorrect item from my order?|https://help.doordash.com/en-us/consumers/article/my-order-was-missing-an-item-incorrect-order|Orders → Help → Order Issues → Missing/incorrect.|
|D4|DoorDash|How to Refund Marketplace Orders in the Merchant Portal|https://help.doordash.com/en-us/merchants/article/how-to-refund-your-storefront-customers-in-merchant-portal|Pickup/delivery refund capability со стороны merchant; не customer UX.|
|D5|DoorDash Developer|Substitution Preferences and item instructions|https://developer.doordash.com/en-US/docs/marketplace/retail/orders/features/substitution_preference/|Структура substitution choice/item instructions; integration evidence, не гарантия UI каждому customer.|

## Лучшие паттерны для BiKuBe (рус.)

1. **Три явных выбора для каждого заменяемого товара:** «конкретная замена», «подобрать похожий», «вернуть деньги». Лучшее публичное подтверждение — DoorDash D1 и Uber U1. Не молчаливое автозамещение.
2. **Approval как настройка, а не обязательная задержка:** customer может заранее разрешить подходящую замену или потребовать подтверждение (Uber U1). Нужен timeout с честным исходом, но его длительность нельзя копировать без runtime evidence.
3. **Лента изменений на уровне позиции:** original → replacement/refund, цена/количество/вес, кто и когда изменил. Instacart I3 наиболее ясно подтверждает видимость item changes.
4. **Предварительные инструкции рядом с item**, а не только общий комментарий заказа (Instacart I2; DoorDash D5).
5. **Чат контекстно из заказа и товара**, с сохранением решения в audit trail. Instacart I5 — сильный образец. Для BiKuBe не показывать chat/live shopper, пока backend и staffing реально не готовы.
6. **Estimate vs Final:** до оплаты явно маркировать оценочную сумму; после shopping — финальный receipt с дельтой по весу, заменам, refunds и fees (Instacart I8; Uber U3).
7. **Частичное исполнение — нормальный исход:** item-level refund не должен превращать весь заказ в cancelled.
8. **Support начинается из order detail:** Orders → заказ → Help → тип проблемы → конкретные items (DoorDash D3). Показывать eligibility/следующий шаг, не обещать автоматический refund.
9. **Отмена должна объяснять последствия до подтверждения:** стадия, возможная комиссия и сумма возврата (Instacart I7; Uber U4).
10. **Одна мобильная точка входа в активный заказ:** компактный persistent entry/status, затем timeline, items, receipt, support (Uber U5).
11. **Честные состояния:** `shopping not started`, `changes awaiting decision`, `partially fulfilled`, `final total pending`, `refund requested/reviewing/issued/declined`. Не выдавать request за completed refund.
12. **Регион/merchant capability flags:** substitution, weighted goods, pickup, scheduled delivery и returns должны включаться capability-driven, а не обещаться глобально.

## Что нельзя считать доказанным

- Отсутствие публичной документации **не доказывает отсутствие функции**.
- Developer/merchant pages подтверждают модель данных или операционную возможность, но не обязательно доступный customer UI.
- News announcement подтверждает объявленный rollout, но не текущую доступность во всех регионах.
- Не верифицированы: точные SLA ответа на replacement, GPS fidelity, refund automation/timing, полный account/settings IA, accessibility conformance и единый DoorDash weighted-item reconciliation flow.
