## Результат исследования: recurring customer pain patterns  
**Сервисы:** Instacart, Uber Eats Grocery, DoorDash Grocery  
**Рынок:** преимущественно США; часть публичных форумов не указывает точную юрисдикцию  
**Дата проверки источников:** 11 июля 2026 г.

### Методологическая оговорка

- Публичные отзывы и сообщения на Reddit — это **утверждения отдельных пользователей**, а не доказанные факты.
- Повторяемость означает, что сходный сюжет встречается в нескольких независимых сообщениях либо согласуется с официально документированным сценарием продукта. Она **не показывает реальную частоту среди всех заказов**.
- Trustpilot/BBB допустимы только как complaint evidence, но не как подтверждение факта.
- Официальная справка подтверждает существование механизма или предусмотренного процесса, но не подтверждает, что конкретная жалоба произошла именно так.
- Даты Reddit ниже указаны по публичной дате публикации, где она доступна или однозначно следует из идентификатора/индекса. Если точная дата не была надежно видна, указано `дата не верифицирована`.

---

# Сводные выводы

Наиболее устойчивые и потенциально тяжелые паттерны:

1. **Замена без осознанного согласия** или слишком короткое окно для реакции.
2. **Итоговая сумма выше ожидаемой** из-за веса, более дорогой замены, корректировки цены или временного холда.
3. **Missing / wrong / damaged items**, после которых пользователь должен отдельно доказывать проблему.
4. **Отказ или задержка refund**, особенно после нескольких предыдущих обращений.
5. **Support loop:** бот → шаблонный отказ → новый агент → повторное объяснение → отсутствие окончательного решения.
6. Разрыв между **чатом покупателя с shopper/driver** и реальным моментом checkout.
7. Неточный или двусмысленный **tracking**, который воспринимается как обещание точного ETA.
8. **Неожиданные списания, холды, подписки и fees**, которые пользователь может принять за двойное списание.
9. **App reliability/accessibility failures** особенно опасны именно в коротком окне подтверждения замен.
10. Account/security recovery способен блокировать одновременно заказ, возврат и доступ к истории.

---

# Реестр проблем и controls для BiKuBe

## 1. Замена товара без подтвержденного согласия

| Поле | Результат |
|---|---|
| Сервисы | Instacart, Uber Eats Grocery, DoorDash Grocery |
| Journey stage | Shopping → out-of-stock → substitution |
| Complaint evidence | Instacart: пользовательское обсуждение утверждает, что интерфейс иногда показывает shopper’у замену как выбранную клиентом, хотя клиент ее не выбирал: https://www.reddit.com/r/instacart/comments/1h9s8i4/shoppers_checking_out_too_quickly_to_review/ |
| Дополнительные сигналы | Uber Eats: жалоба на замену обычных товаров более дорогими organic-вариантами: https://www.reddit.com/r/UberEATS/comments/1ipnngs/driver_replaced_items_with_all_organic_options/ ; DoorDash: жалоба на замену без approval: https://www.reddit.com/r/doordash/comments/1csm2ey/dasher_replaced_items_without_approval_doordash/ |
| Market/date | США/не указан; Instacart — декабрь 2024 г.; Uber — февраль 2025 г.; DoorDash — май 2024 г.; даты по публичным публикациям, точная юрисдикция не заявлена |
| Complaint summary | Пользователи утверждают, что получили не выбранную ими замену либо не успели подтвердить ее до checkout. |
| Recurring signal | Один и тот же конфликт встречается у всех трех сервисов: «recommended replacement» может восприниматься shopper’ом как разрешенная замена, а отсутствие ответа — как согласие. |
| Corroboration | DoorDash официально описывает отдельные предпочтения: похожий товар, заранее выбранная замена, refund или контакт с shopper: https://help.doordash.com/en-us/consumers/article/what-are-customer-substitution-preferences ; Uber позволяет заранее выбрать действие «If it’s sold out»: https://help.uber.com/en/ubereats/stores/article/change-items-in-my-order?nodeId=efca19f9-501c-418a-9e20-a4a84ff20489 |
| Confidence | **Высокая** для существования UX-риска; **низкая–средняя** для каждой конкретной жалобы |
| Severity | **Высокая** — цена, аллергии, диета, религиозные ограничения |
| BiKuBe prevention/control | Явные состояния `APPROVED`, `DECLINED`, `NO RESPONSE`; отсутствие ответа никогда не считать согласием. Для каждой замены показывать старый/новый товар, цену, вес, аллергенные отличия и deadline. После deadline — refund, если клиент заранее не разрешил bounded substitution. Audit log: кто, когда и что подтвердил. |

---

## 2. Слишком короткое окно ответа и checkout до реакции клиента

| Поле | Результат |
|---|---|
| Journey stage | Shopper communication → substitution approval → checkout |
| Evidence | Instacart: https://www.reddit.com/r/instacart/comments/1h9s8i4/shoppers_checking_out_too_quickly_to_review/ ; обсуждение shopper’ов о том, сколько ждать ответа: https://www.reddit.com/r/instacart/comments/we9pt6/how_long_you_do_you_wait_for_a_response_from_a/ |
| Market/date | Не указан; август 2022 г. и декабрь 2024 г. |
| Complaint summary | Пользователь может получить push/chat слишком поздно либо shopper завершает покупки до того, как клиент успевает рассмотреть изменения. |
| Recurring signal | Customer- и shopper-side обсуждения описывают одну границу процесса: нет надежного ожидания подтверждения перед checkout. |
| Corroboration | Наличие официальных substitution choices у Uber и DoorDash подтверждает, что реакция клиента является частью flow, но публичные страницы не доказывают гарантированную продолжительность окна. |
| Confidence | **Средняя–высокая** |
| Severity | **Высокая** |
| BiKuBe control | Минимальный configurable response window; push + SMS fallback для критичной замены; заметный countdown; shopper не может закрыть заказ, пока не выбрано допустимое действие. При недоступности клиента применяется только заранее сохраненная политика, а не догадка shopper’а. |

---

## 3. Более дорогая замена и внезапный рост суммы

| Поле | Результат |
|---|---|
| Сервисы | Наиболее четко Uber Eats Grocery; тот же риск существует в documented flows Instacart |
| Journey stage | Substitution → pricing → checkout/final receipt |
| Complaint evidence | Uber: пользователь утверждает, что мясо за $5 заменили вариантом за $10, а дешевые товары — значительно более дорогими: https://www.reddit.com/r/UberEATS/comments/1ipnngs/driver_replaced_items_with_all_organic_options/ |
| Market/date | Не указан, вероятно США; февраль 2025 г. |
| Complaint summary | Клиент ожидает «аналог», но получает товар из другого ценового диапазона. |
| Recurring signal | Сочетается с отдельными жалобами на price adjustment и официально признанной возможностью отличия цены replacement. |
| Corroboration | Uber официально сообщает, что цена replacement может отличаться, включая отличие от promotional price: https://help.uber.com/en/ubereats/stores/article/i-have-a-price-adjustment-issue?nodeId=64868650-8bd0-4de0-9e59-adee1734dafb |
| Confidence | **Высокая** для механизма; **средняя** для recurring harm |
| Severity | **Высокая** |
| BiKuBe control | Price ceiling на замену: по умолчанию не дороже исходного товара более чем на заданные NOK/%; превышение требует отдельного согласия. Показывать `+NOK` и новый projected total, а не только название товара. Для promo-item сравнивать замену с фактически обещанной ценой исходного товара. |

---

## 4. Весовой товар и неожиданный final total

| Поле | Результат |
|---|---|
| Сервисы | Instacart, Uber Eats Grocery |
| Journey stage | Cart estimate → picking/weighing → final charge |
| Complaint evidence | Uber price-adjustment complaint: https://www.reddit.com/r/UberEATS/comments/1fydksq/ubereats_grocery_price_adjustment_fraud/ — автор утверждает, что отдельные корректировки оказались выше ожидаемых/in-store цен. Это allegation, а не установленный fraud. |
| Market/date | Не указан; октябрь 2024 г. |
| Complaint summary | Estimated weight/price при заказе отличается от фактического веса и окончательного списания; пользователь может не понимать источник разницы. |
| Recurring signal | Официальная документация обоих сервисов прямо предусматривает корректировку суммы из-за веса. |
| Corroboration | Instacart: temporary hold покрывает added, replacement и weighted items: https://www.instacart.com/help/section/3252458959/2652713176 ; Uber: variation in weight inputs может менять цену: https://help.uber.com/en/ubereats/stores/article/i-have-a-price-adjustment-issue?nodeId=64868650-8bd0-4de0-9e59-adee1734dafb |
| Confidence | **Высокая** |
| Severity | **Средняя–высокая** |
| BiKuBe control | В корзине разделять `estimated` и `maximum authorized`; задавать клиентский max weight/max total; сохранять введенный shopper’ом вес и фото ценника/весовой этикетки; показывать построчный reconciliation `estimate → actual → delta`. Не списывать больше установленного ceiling без согласия. |

---

## 5. Temporary authorization hold воспринимается как двойное или лишнее списание

| Поле | Результат |
|---|---|
| Сервисы | Instacart, Uber Eats |
| Journey stage | Payment authorization → delivery/cancellation → bank release |
| Evidence | Instacart official: https://www.instacart.com/help/section/3252458959/2652713176 ; Uber official: https://help.uber.com/ubereats/restaurants/article/multiple-charges-for-single-order?nodeId=0152be88-91cd-4360-a71f-fe310e0a912a |
| Market/date | США/глобальная англоязычная справка; актуально на дату доступа 11.07.2026 |
| Complaint summary | Пользователь может видеть одновременно hold и final charge либо hold после отмены и считать это повторным списанием. |
| Recurring signal | Оба сервиса имеют специальные help pages, что указывает на устойчивую потребность в объяснении; это не является доказательством ошибки списания. |
| Corroboration | Uber пишет, что отменяет hold в течение часов, но банку может потребоваться несколько рабочих дней; Instacart объясняет повышенный hold возможными изменениями заказа. |
| Confidence | **Высокая** |
| Severity | **Высокая** для клиентов с ограниченным балансом |
| BiKuBe control | До оплаты показать точную сумму reservation и max exposure. В payment timeline отдельно обозначить `RESERVED — не списано`, `CAPTURED`, `RELEASE REQUESTED`, `RELEASED BY PSP`, `BANK MAY STILL DISPLAY`. Не обещать момент снятия банковского hold. Запрещать второй capture для того же payment intent; idempotency key и reconciliation alert. |

---

## 6. Missing, wrong, expired, spoiled или damaged items

| Поле | Результат |
|---|---|
| Сервисы | Все три |
| Journey stage | Delivery → unpacking → issue reporting |
| Complaint evidence | Uber: два grocery-заказа с missing/wrong item и отсутствием коммуникации по утверждению автора: https://www.reddit.com/r/UberEATS/comments/16b9bl4/i_order_groceries_twice_now_and_both_times_had_1/ ; DoorDash: https://www.reddit.com/r/doordash/comments/v6hm48/grocery_order_had_missing_items_and_had_a_few/ |
| Market/date | Не указан; Uber — сентябрь 2023 г.; DoorDash — июнь 2022 г. |
| Complaint summary | Клиенты сообщают о недостающих, ошибочных или не заказанных позициях; некоторые опасаются, что жалоба автоматически навредит courier’у. |
| Recurring signal | Все три сервиса публикуют отдельные flows для таких проблем. |
| Corroboration | Instacart перечисляет missing, incorrect, expired, damaged/spoiled items: https://www.instacart.com/help/section/3252458959 ; Uber wrong/missing flow: https://help.uber.com/en/ubereats/stores/article/wrong-or-missing-items?nodeId=beb06041-6d9c-44de-9ecf-2a9fa80c3bc9 ; DoorDash: https://help.doordash.com/en-us/consumers/article/my-order-was-missing-an-item-incorrect-order |
| Confidence | **Высокая** для recurring category |
| Severity | **Высокая**, особенно для детского питания, лекарств, аллергенов и spoiled food |
| BiKuBe control | Pick-scan каждого SKU; quantity confirmation; barcode mismatch hard stop; фото повреждения до упаковки; bag/item manifest; customer-side чек-лист. Incident reason разделять на `not picked`, `wrong SKU`, `damaged before delivery`, `delivery loss`, не назначая автоматически вину worker’у. |

---

## 7. Нет немедленной redelivery/replacement после wrong или missing item

| Поле | Результат |
|---|---|
| Сервис | Uber Eats Grocery |
| Journey stage | Post-delivery resolution |
| Evidence | Официальная справка Uber: https://help.uber.com/en/ubereats/stores/article/wrong-or-missing-items?nodeId=beb06041-6d9c-44de-9ecf-2a9fa80c3bc9 |
| Market/date | Англоязычный рынок; доступ 11.07.2026 |
| Complaint summary | Uber указывает, что не может заменить заказ, хотя клиент может иметь право на refund. Для срочной grocery-потребности деньги не всегда решают проблему. |
| Recurring signal | Несколько Reddit-жалоб связывают missing item с необходимостью многократных refund-обращений. |
| Corroboration | Reddit: https://www.reddit.com/r/UberEATS/comments/196unb3/uber_wont_refund_for_missingwrong_grocery_items/ |
| Confidence | **Высокая** для policy limitation; **средняя** для частоты dissatisfaction |
| Severity | **Средняя–высокая** |
| BiKuBe control | Предлагать выбор: item-level refund, wallet credit только по добровольному выбору, либо новый recovery-order. Не обещать redelivery, если нет worker/inventory capacity; показывать `replacement unavailable` честно. |

---

## 8. Отказ в refund после missing/wrong item или из-за истории предыдущих claims

| Поле | Результат |
|---|---|
| Сервис | Особенно выражено в публичных жалобах Uber Eats |
| Journey stage | Issue report → eligibility decision → appeal |
| Complaint evidence | https://www.reddit.com/r/UberEATS/comments/196unb3/uber_wont_refund_for_missingwrong_grocery_items/ ; https://www.reddit.com/r/UberEATS/comments/1ktmsjs/this_is_wild/ |
| Market/date | Не указан; январь 2024 г. и май 2025 г. |
| Complaint summary | Авторы утверждают, что получили отказ в refund либо после предыдущего refund, либо после нескольких чатов без предметного пересмотра. |
| Recurring signal | Сходный сюжет встречается в нескольких независимых threads: конкретная item-level проблема превращается в общий eligibility denial. |
| Corroboration | Официальная формулировка Uber — пользователь «may be eligible», то есть refund не гарантирован: https://help.uber.com/en/ubereats/stores/article/wrong-or-missing-items?nodeId=beb06041-6d9c-44de-9ecf-2a9fa80c3bc9 |
| Confidence | **Средняя–высокая** |
| Severity | **Высокая** |
| BiKuBe control | Выдавать reason code и доказательства решения; отделять fraud-risk score от фактической проверки текущего incident. Обязательная human appeal для high-value/food-safety случая. Нельзя отказывать только текстом «not eligible»; предоставить item-level calculation, срок и канал обжалования. |

---

## 9. Refund/cancellation delay и непрозрачный статус возврата

| Поле | Результат |
|---|---|
| Сервисы | Все три; наиболее явно payment hold описан Instacart/Uber |
| Journey stage | Cancellation/refund → PSP → issuing bank |
| Evidence | Uber hold page: https://help.uber.com/ubereats/restaurants/article/multiple-charges-for-single-order?nodeId=0152be88-91cd-4360-a71f-fe310e0a912a ; Instacart charges/receipt help: https://www.instacart.com/help/section/866017999 |
| Market/date | Англоязычный рынок; доступ 11.07.2026 |
| Complaint summary | После cancellation или refund клиент не видит, находится ли возврат у платформы, PSP или банка; delay воспринимается как отказ. |
| Recurring signal | Специальные help pages и repeated support complaints указывают на устойчивую проблему объяснения статуса, но не позволяют оценить долю фактически просроченных refund. |
| Corroboration | Uber отдельно предупреждает, что bank release может занять несколько business days. |
| Confidence | **Высокая** для transparency risk |
| Severity | **Высокая** |
| BiKuBe control | Refund tracker: `REQUESTED → APPROVED → SENT TO PSP → PSP CONFIRMED → BANK PENDING`. Показывать сумму, исходный payment method, ARN/reference при наличии, ожидаемый диапазон, владельца текущего этапа. Просрочка автоматически создает finance case. |

---

## 10. Support loop и шаблонные ответы без ownership

| Поле | Результат |
|---|---|
| Сервисы | Наиболее заметно Uber; complaint evidence также широко встречается на Instacart Trustpilot |
| Journey stage | Support/contact → escalation → resolution |
| Evidence | Uber: автор заявляет о нескольких чатах и повторном отказе: https://www.reddit.com/r/UberEATS/comments/1ktmsjs/this_is_wild/ ; Instacart Trustpilot complaint corpus: https://www.trustpilot.com/review/instacart.com?page=2 |
| Market/date | Разные рынки; Uber — май 2025 г.; Trustpilot — динамический корпус, доступ 11.07.2026 |
| Complaint summary | Пользователи описывают повторное объяснение одной проблемы разным агентам, шаблонные ответы и отсутствие clear case owner. |
| Recurring signal | Повторяется в нескольких форумах и категориях: missing item, refund, charge, account. Trustpilot используется только как complaint evidence. |
| Corroboration | FTC complaint против Instacart утверждала, среди прочего, что refund option был скрыт из self-service menu. Это allegation регулятора в судебном документе, а не универсальный вывод о каждом заказе: https://www.ftc.gov/system/files/ftc_gov/pdf/Instacart-Complaint.pdf |
| Confidence | **Высокая** для UX-pattern; конкретные individual outcomes не верифицированы |
| Severity | **Высокая** |
| BiKuBe control | Один case ID и owner; вся история заказа, сообщений и доказательств доступна следующему агенту; запрещать закрытие без disposition/reason. После двух неудачных bot turns — human escalation. SLA, callback и reopen без повторной подачи доказательств. |

---

## 11. Неясные fees, promotions, membership и tip-related ожидания

| Поле | Результат |
|---|---|
| Сервисы | Instacart; DoorDash tip-практики — отдельный worker-side риск |
| Journey stage | Checkout → membership/promotion → final charge |
| Evidence | FTC press release об Instacart, датированная декабрем 2025 г.: https://www.ftc.gov/news-events/news/press-releases/2025/12/instacart-pay-60-million-consumer-refunds-settle-ftc-lawsuit-over-allegations-it-engaged-deceptive ; FTC complaint PDF: https://www.ftc.gov/system/files/ftc_gov/pdf/Instacart-Complaint.pdf |
| Market/date | США; декабрь 2025 г. |
| Complaint summary | FTC **alleged** misleading delivery promotions/subscription practices и friction вокруг refunds; settlement/reporting не следует расширять до утверждения, что любой конкретный fee был незаконным. |
| Recurring signal | Регуляторное дело придает более сильный вес общему риску checkout transparency, чем отдельные отзывы. |
| Corroboration | Grocery Dive report: https://www.grocerydive.com/news/instacart-settles-ftc-lawsuit-ecommerce-fees/808336/ |
| Confidence | **Высокая** для регуляторно зафиксированного allegation/settlement; применимость к текущему UI требует повторной проверки |
| Severity | **Критическая** — деньги, consent, compliance |
| BiKuBe control | Checkout ledger до подтверждения: goods, markup, delivery, service fee, small-order fee, tip, tax/MVA, discount, reservation ceiling. Никаких preselected membership/tip. Tip полностью отделить от worker base pay; изменение tip после доставки — только явно и с audit trail. Показывать promotion eligibility и exclusions до нажатия Pay. |

---

## 12. Shopper communication отсутствует либо не приводит к действию

| Поле | Результат |
|---|---|
| Сервисы | Все три |
| Journey stage | Active shopping |
| Complaint evidence | Uber: автор утверждает, что не было сообщения о wrong/missing item: https://www.reddit.com/r/UberEATS/comments/16b9bl4/i_order_groceries_twice_now_and_both_times_had_1/ ; Instacart: жалоба на немедленный refund вместо вопроса о replacement: https://www.reddit.com/r/instacart/comments/1rumalw/no_longer_getting_replacements_just_immediately/ |
| Market/date | Не указан; Uber — сентябрь 2023 г.; Instacart thread обнаружен в 2026 г., точная дата публикации требует дополнительной проверки |
| Complaint summary | Клиент либо не получает вопрос о замене, либо отправляет ответ, который shopper не успевает увидеть до checkout. |
| Recurring signal | Shopper-side threads также обсуждают, сколько ждать клиента и как поступать при no response. |
| Corroboration | DoorDash официально предусматривает `contact your shopper`: https://help.doordash.com/en-us/consumers/article/what-are-customer-substitution-preferences |
| Confidence | **Средняя–высокая** |
| Severity | **Средняя–высокая** |
| BiKuBe control | Structured substitution request вместо свободного чата; delivery/read status; push fallback; shopper видит late reply до checkout. Чат не должен быть единственным доказательством consent — решение хранится отдельным structured event. |

---

## 13. Tracking/ETA воспринимается как точнее, чем он есть

| Поле | Результат |
|---|---|
| Сервисы | Uber Eats, DoorDash; принцип применим к grocery |
| Journey stage | Dispatch → shopping → pickup → delivery |
| Evidence | Uber Google Play обещает возможность real-time tracking: https://play.google.com/store/apps/details?id=com.ubercab.eats&hl=en_US ; DoorDash grocery help указывает на order tracking: https://help.doordash.com/en-us/consumers/article/doordash-customer-grocery-orders |
| Market/date | США; страницы доступны 11.07.2026 |
| Complaint summary | Маркетинговое/продуктовое «real-time tracking» может интерпретироваться как точный ETA или GPS на всех стадиях, хотя публичный источник не подтверждает точность, частоту обновления или tracking внутри магазина. |
| Recurring signal | Tracking — стандартное expectation; задержки и смена статуса усиливают последующие support contacts. |
| Corroboration | Официальные страницы подтверждают наличие tracking, но не гарантируют точность ETA. Поэтому нельзя выдавать status tracking за доказанный live GPS. |
| Confidence | **Средняя** |
| Severity | **Средняя**, выше для unattended delivery и vulnerable users |
| BiKuBe control | Разделить факты и прогнозы: `shopper assigned`, `shopping started`, `checkout completed`, `courier departed`; ETA маркировать `estimate`, показывать last updated и диапазон. Не показывать карту/GPS, если нет реально проверенного feed. Stale location должна явно становиться `location unavailable`. |

---

## 14. Account lock, identity verification и unauthorized-access recovery

| Поле | Результат |
|---|---|
| Сервисы | Uber документирует verification; риск общий для marketplace accounts |
| Journey stage | Login/account recovery → active order/refund access |
| Evidence | Uber identity verification: https://help.uber.com/ubereats/restaurants/article/verifying-my-identity?nodeId=46a06b73-f9b1-4fcf-9dde-49ebefac0652 |
| Market/date | Англоязычный рынок; доступ 11.07.2026 |
| Complaint summary | Verification может защитить аккаунт, но при false positive или потере доступа пользователь рискует не увидеть заказ, сообщения или refund case. Публичная страница подтверждает механизм, но не частоту lockouts. |
| Recurring signal | Account/security complaints часто пересекаются с charge disputes и невозможностью связаться с поддержкой; надежная количественная оценка по рассмотренным источникам отсутствует. |
| Corroboration | Uber прямо связывает verification с предотвращением unauthorized access. |
| Confidence | **Средняя** |
| Severity | **Высокая** |
| BiKuBe control | Step-up verification только для рискованного действия; не блокировать emergency support и просмотр активного заказа. Recovery codes, verified contact change delay, device/session list, revoke sessions, payment method masking. Security case не должен уничтожать order/refund history. |

---

## 15. Accessibility и app reliability ломают критичное окно заказа

| Поле | Результат |
|---|---|
| Сервисы | Все три; публичные app listings доступны, но review-level accessibility evidence ограничено |
| Journey stage | Browse/cart → active shopping notifications → support |
| Evidence | Instacart App Store reviews: https://apps.apple.com/us/app/instacart-groceries-food/id545599256?see-all=reviews ; Uber Google Play: https://play.google.com/store/apps/details?id=com.ubercab.eats&hl=en_US ; DoorDash Google Play: https://play.google.com/store/apps/details?id=com.dd.doordash&hl=en_US |
| Market/date | US storefront; динамические отзывы, доступ 11.07.2026 |
| Complaint summary | App-store reviews содержат allegations об app/navigation/reimbursement issues; состав отзывов меняется. Отдельная публичная accessibility-оценка Instacart: https://www.supersense.app/post/accessible-shopping-instacart-review |
| Recurring signal | Даже редкий crash, inaccessible control или silent push имеет высокий impact во время короткого substitution window. По рассмотренным данным нельзя честно ранжировать три приложения по WCAG/accessibility quality. |
| Corroboration | Наличие app-store complaint corpus подтверждает reports, но не root cause. Supersense — сторонняя accessibility perspective, не официальный аудит соответствия. |
| Confidence | **Средняя** для риска; **низкая** для сравнительной частоты |
| Severity | **Высокая** для screen-reader, low-vision, motor/cognitive impairment users |
| BiKuBe control | WCAG 2.2 AA; screen-reader labels и logical focus; dynamic type/reflow; touch targets; замены доступны без drag/swipe-only interaction; push + SMS/email fallback; draft action сохраняется после crash; low-bandwidth режим; публичный accessibility contact и SLA. Автотесты axe плюс ручная проверка VoiceOver/TalkBack/NVDA. |

---

# Сервисные профили риска

## Instacart

Наиболее заметные темы:

- неоднозначность customer-selected/recommended substitutions;
- weighted-item и authorization-hold surprises;
- missing/wrong/damaged item resolution;
- refund discoverability и support friction;
- subscription/promotion/fee transparency;
- app reliability и короткое окно реакции.

**Сила evidence:** высокая для documented pricing/hold mechanics и регуляторного дела; средняя для пользовательских substitution/support outcomes.

## Uber Eats Grocery

Наиболее заметные темы:

- дорогие replacements;
- price/weight adjustments;
- missing/wrong items;
- refusal/eligibility disputes по refund;
- multiple support chats без пересмотра;
- отсутствие redelivery как стандартного remedy;
- authorization holds и identity verification.

**Сила evidence:** высокая для official mechanics; средняя–высокая для recurring complaint pattern, но не для частоты.

## DoorDash Grocery

Наиболее заметные темы:

- несоответствие между substitution preference и фактической заменой;
- missing/wrong items;
- неясность ответственности retailer/dasher/platform;
- refund/store-credit expectations;
- tracking и communication;
- необходимость четко отделить tip от оплаты worker’а.

**Сила evidence:** высокая для существования substitution/missing-item flows; средняя для complaint outcomes. Публичных grocery-specific customer complaints в рассмотренной выборке меньше, чем Uber/Instacart, поэтому отсутствие сигнала нельзя трактовать как отсутствие проблемы.

---

# Приоритеты для BiKuBe Customer OS

## P0 — до запуска grocery flow

1. **Consent ledger для substitutions**  
   Без молчаливого согласия; timestamp, actor, old/new SKU, old/new price.

2. **Max authorized total**  
   Итог нельзя увеличивать выше явного ceiling.

3. **Payment truth model**  
   `ESTIMATED / RESERVED / CAPTURED / RELEASE REQUESTED / REFUNDED`, без слова «возвращено» до подтверждения PSP.

4. **Item-level incident flow**  
   Missing/wrong/damaged/spoiled с фотографиями, manifest и reason code.

5. **Refund status tracker и appeal**  
   Владелец case, SLA, evidence, human escalation.

6. **No fake tracking**  
   Только подтвержденные lifecycle events; ETA — диапазон и estimate.

7. **Accessibility-safe substitution approval**  
   Не полагаться только на push, цвет, swipe, карту или короткий countdown.

## P1 — сразу после базового запуска

- replacement/redelivery recovery order;
- risk-based account verification без блокировки active-order support;
- late-reply protection перед checkout;
- structured shopper chat;
- fee/tip/promo ledger;
- automated stale-case and overdue-refund alerts;
- customer export истории consent, receipt и support case.

---

# Ограничения исследования

- App Store и Google Play показывают динамическую, персонализированную выборку отзывов; невозможно считать ее репрезентативной без официального API/архива.
- Некоторые Reddit threads могли быть удалены, изменены или не содержать подтверждаемую географию.
- Trustpilot использован только как агрегат complaint evidence.
- BBB не использован для усиления выводов, поскольку найденные более сильные official/first-party sources уже покрывали ключевые механизмы.
- Официальные help pages могут меняться по рынку, аккаунту и retailer integration.
- Ни одна индивидуальная жалоба выше не представлена как установленный факт; выводы относятся к **рискам дизайна и повторяющимся сюжетам**, а не к доказанной распространенности дефекта.