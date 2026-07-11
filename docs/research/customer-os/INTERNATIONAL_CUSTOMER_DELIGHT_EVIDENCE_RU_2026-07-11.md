## Результат: recurring delight patterns

**Дата доступа ко всем источникам:** 11.07.2026.  
**Метод:** публичные отзывы App Store рассматриваются только как сигналы восприятия; официальные help/product pages — как подтверждение публично заявленного поведения. Отзывы приложений Uber Eats и DoorDash смешивают grocery и restaurant delivery, поэтому не-grocery похвала не переносится автоматически на grocery flow.

**Шкала сигнала**

- **Сильный** — повторяющаяся/агрегированная похвала + прямое официальное подтверждение.
- **Средний** — конкретный отзыв + официально подтверждённая функция.
- **Слабый** — единичный или не grocery-specific отзыв, маркетинговое описание либо косвенная связь.
- **Статусы BiKuBe:** `NOW`, `LATER`, `NA`, `BLOCK`.

---

# 1. Instacart

### Публичные сигналы

| Рынок / дата | URL | Похвала / delight signal | Сила и corroboration | Уверенность |
|---|---|---|---|---|
| США; отзыв опубликован не позднее 07.11.2020, дата ответа разработчика 07.11.2020 | [App Store Reviews](https://apps.apple.com/us/app/instacart-groceries-food/id545599256?see-all=reviews) | «Love the convenience», простая связь с shopper, хорошая общая функциональность приложения. | **Средний:** конкретный отзыв; chat и изменение заказа подтверждены Help Center. Сам отзыв смешанный: также жалуется на задержку обновлений и ETA. | Высокая для похвалы convenience/chat; средняя для стабильности UX. |
| США; дата отзыва публично не показана в извлечённой странице, доступ 11.07.2026 | [App Store Reviews](https://apps.apple.com/us/app/instacart-groceries-food/id545599256?see-all=reviews) | Пользователь с нестандартным рабочим графиком хвалит возможность заранее подготовить и приурочить доставку к возвращению домой/уходу на работу. | **Средний:** конкретный жизненный use case; официальная страница подтверждает order status и delivery range, но точная механика предварительного слота в рассмотренном help-фрагменте не документирована. | Средняя. |
| США; текущая карточка на 11.07.2026 | [App Store](https://apps.apple.com/us/app/instacart-groceries-food/id545599256) | 4,8/5 при 4,7 млн оценок. | **Сильный для общей удовлетворённости приложением**, но не доказывает качество каждого grocery stage. | Высокая для агрегата, низкая для отдельных функций. |
| Публичный Help Center; рынок страницы не ограничен явно, доступ 11.07.2026 | [Order changes](https://www.instacart.com/help/section/2516384192/1537248687) | Управление заменами: preferred replacement, refund, approve, other options; добавление товаров до checkout; уведомления об изменениях. | **Сильное функциональное corroboration**, но это не отзыв. | Высокая. |
| Публичный Help Center; доступ 11.07.2026 | [Tracking order and delivery](https://www.instacart.com/help/section/2516384192/1408209144) | Видимость найденных товаров и замен; chat; статус заказа; актуальный delivery range; карта движения к доставке. | **Сильное функциональное corroboration**. | Высокая. |

### Journey/value → измеримая адаптация BiKuBe

| Фокус / journey stage | Пользовательская ценность | Измеримый контроль BiKuBe | Решение |
|---|---|---|---|
| Convenience / оформление | Покупка продуктов без поездки; особенно ценна при болезни, загруженности или нестандартном графике. | `checkout_completion_rate`; медианное время cart→order; доля заказов, оформленных без обращения в поддержку. | **NOW** |
| Selection/search / сбор корзины | Быстро найти товар и при отсутствии увидеть альтернативу. | Search success rate; zero-result rate; add-to-cart from search; каталог показывает только реально заведённые позиции, без заявления о live stock. | **NOW** для поиска по собственному каталогу; live retailer inventory — **BLOCK** |
| Substitutions with control / до и во время shopping | Снижает тревогу: preferred substitute, refund, approve/other option вместо молчаливой замены. | Для каждой позиции обязательная политика `replace_with_selected / contact / refund`; журнал `requested→proposed→approved/rejected/refunded`; `% замен с явным решением клиента`; SLA ответа. | **NOW**, если замены выполняются через реальный статус заказа; автоматические «умные» рекомендации — **LATER** |
| Shopper communication / fulfillment | Возможность уточнить замену и внести изменение без звонков в общий support. | Order-scoped messaging; delivery/read timestamps; first-response time; запрет показывать chat, пока реальный worker не назначен. | **LATER**; **BLOCK**, если нет рабочего messaging backend |
| Tracking / fulfillment→delivery | Понимание, что уже найдено, что изменилось и где заказ в lifecycle. | Timeline только из авторитетных событий; last-updated timestamp; `% заказов со свежим статусом`; stale-status alert. GPS/map и live ETA показывать только при реальной телеметрии. | Статусный timeline **NOW**; GPS/live ETA **BLOCK** |
| Schedule / checkout | Подстраивание доставки под рабочий и домашний график. | Только реальные capacity slots; slot fill rate; on-time-within-window rate; reschedule/cancel rate; не обещать слот без capacity confirmation. | **LATER** |
| Receipts / post-order | Прозрачность итоговых замен, возвратов и фактической суммы. | Immutable item summary: original, replacement, qty/weight, delta, refund; downloadable receipt; reconciliation mismatch rate. | **NOW** |
| Support recovery / issue resolution | Восстановление доверия после сбоя. Позитивный отзыв одновременно показывает, что silence/неактуальный ETA разрушает delight. | Guided issue types; case ID; response SLA; resolution timestamp; reason-coded adjustment; CSAT after case. Никаких заявлений об «automatic refund» без реального платёжного результата. | Case intake/status **NOW**; автоматические refunds **BLOCK** |
| Repeat orders | Экономия времени при регулярных закупках. Лояльность видна в отзыве, но публичный review не доказывает конкретную reorder-механику. | `Buy again` только из фактически доставленных позиций; unavailable items требуют нового решения; repeat-cart conversion; edit-before-submit rate. | **LATER** |
| Accessibility/app usability | Отзыв прямо хвалит общую функциональность, но accessibility conformance не подтверждена. | WCAG 2.2 AA audit; screen-reader labels; keyboard focus; 44×44 touch targets; dynamic text; contrast tests. | Базовая доступность **NOW**; копировать непроверенные accessibility claims — **NA** |

**Главный delight-паттерн Instacart:** не сама «доставка», а ощущение **контролируемого удалённого похода в магазин**: видимость shopping progress + решение по каждой замене + прямой канал к shopper.

---

# 2. DoorDash Grocery

### Публичные сигналы

| Рынок / дата | URL | Похвала / delight signal | Сила и corroboration | Уверенность |
|---|---|---|---|---|
| США; дата отзыва не показана в извлечённой странице, доступ 11.07.2026 | [App Store Reviews](https://apps.apple.com/us/app/doordash-food-grocery-more/id719972451?see-all=reviews&platform=iphone) | Легко зарегистрироваться и пользоваться; приложение адаптируется к текущему местоположению; tracking от pickup до delivery; message/call; многолетнее повторное использование. | **Средний:** конкретный длительный use case, но может относиться не только к grocery. Tracking/communication согласуются с публичным grocery help. | Средняя. |
| США; дата не показана, доступ 11.07.2026 | [App Store Reviews](https://apps.apple.com/us/app/doordash-food-grocery-more/id719972451?see-all=reviews&platform=iphone) | Kind/professional delivery team, «very much on schedule»; нравятся комментарии и возможность выбрать альтернативу либо отменить конкретный item. | **Средний-низкий:** похвала ясная, но текст ориентирован на restaurant delivery. Grocery substitution controls отдельно подтверждены Help Center. | Средняя для общего паттерна контроля; низкая для grocery punctuality. |
| США; дата не показана, доступ 11.07.2026 | [App Store Reviews](https://apps.apple.com/us/app/doordash-food-grocery-more/id719972451?see-all=reviews&platform=iphone) | После wrong order пользователь получил credit refund, скидку на следующий заказ и позитивно оценил recovery. | **Слабый–средний:** единичный restaurant-order signal; не доказательство гарантированной политики или grocery refund. | Низкая для grocery; средняя как UX-pattern recovery. |
| США; текущая карточка на 11.07.2026 | тот же App Store URL | 4,8/5 при 23 млн оценок; Apple отмечает широкий выбор — restaurants, groceries, flowers, pet supplies — и поиск по cuisine/distance. | **Сильный общий app signal**, но grocery-specific доля неизвестна. | Высокая для агрегата; низкая для grocery stage. |
| DoorDash consumer help; регион страницы en-US, доступ 11.07.2026 | [Customer substitution preferences](https://help.doordash.com/en-us/consumers/article/what-are-customer-substitution-preferences) | Четыре публичных варианта: Similar Item, Pre-Select Substitutes, Refund this item, Contact Me. | **Сильное corroboration** точного substitution flow. Важно: при отсутствии ответа shopper иногда может выбрать замену сам. | Высокая. |
| DoorDash consumer help; en-US, доступ 11.07.2026 | [Grocery Orders](https://help.doordash.com/en-us/consumers/article/doordash-customer-grocery-orders) | Curated grocery selection; добавление товаров во время shopping; уведомление Dasher; контакт по вопросам/заменам; refunds за unavailable или недостающее количество; email с обновлёнными charges/refunds; 24/7 chat/call support. | **Сильное функциональное corroboration**. | Высокая. |

### Journey/value → измеримая адаптация BiKuBe

| Фокус / journey stage | Пользовательская ценность | Измеримый контроль BiKuBe | Решение |
|---|---|---|---|
| Convenience + selection | «Одна дверь» для еды, groceries и essentials; быстрый same-day use case. | Категорийный поиск, store/category filters, address eligibility check до checkout; zero-results and abandonment rate. Не заявлять широкий ассортимент без реальных партнёров. | Базовый каталог **NOW**; multi-vertical marketplace **LATER** |
| Substitutions with control | Простая явная политика на item снижает cognitive load. | Радиовыбор на каждой позиции: `выбранная замена / связаться / вернуть`; default должен быть видимым; `% позиций с preference`; `% shopper overrides`. Для аллергий — предупреждение и отсутствие автоматического утверждения. | **NOW** |
| Shopper communication | Быстро разрешает out-of-stock; пользователь ценит message/call. | Маскированный/order-scoped канал; contact availability только после назначения worker; response SLA; audit log. | Messaging **LATER**; обычный телефон без privacy controls — **BLOCK** |
| Добавление товара во время shopping | Исправляет забытый товар без нового заказа. | Cut-off = реальный checkout/start-of-payment event; add-item success rate; worker acknowledgement; пересчёт суммы перед подтверждением. | **LATER** |
| Tracking | Снижает неопределённость от pickup до delivery. | Authoritative milestone timeline; `% events with source`; stale update threshold. Карта только из реального GPS. | Timeline **NOW**; live map **BLOCK** |
| Schedule | Пользователь хвалит соблюдение графика; Help Center связывает substitution article со scheduling, но фактический grocery slot flow здесь не исследован. | Confirmed window; capacity validation; `on_time_window_rate`; late notification lead time. | **LATER** |
| Receipts/refunds | Обновлённые charges и refunds дают финансовую прозрачность. | Item-level final receipt + adjustment reason; email only after actual finalisation; payment/refund reconciliation. | Receipt **NOW**; автоматический возврат денег **BLOCK** до payment integration |
| Support recovery | Быстрая компенсация может превратить ошибку в delight, но нельзя копировать credit/discount как гарантированный сценарий. | Guided incident form; evidence attachments; decision/audit trail; time-to-resolution; разрешённые компенсации по policy и лимитам. | Case recovery **NOW**; instant credit/discount automation **LATER** |
| Repeat orders | Многолетнее использование и membership показывают ценность низкого friction, но grocery-specific reorder не подтверждён. | Rebuild cart from delivered order; substitutions reset; repeat-order conversion; saved-address validation. | **LATER** |
| Accessibility/usability | «Easy to use» и корректная работа при смене локации — полезный usability signal; формальная доступность не доказана. | Location displayed before checkout; explicit address confirmation; screen-reader/keyboard/contrast testing; error text не только цветом. | **NOW** |

**Главный delight-паттерн DoorDash:** **простота повседневного заказа + явный выбор поведения при out-of-stock + видимость и доступность исполнителя**. Отдельно заметен паттерн recovery, но публичное свидетельство слишком слабое, чтобы обещать автоматические credits/refunds.

---

# 3. Uber Eats Grocery

### Публичные сигналы

| Рынок / дата | URL | Похвала / delight signal | Сила и corroboration | Уверенность |
|---|---|---|---|---|
| США; текущая карточка на 11.07.2026 | [Uber Eats App Store](https://apps.apple.com/us/app/uber-eats-food-groceries/id1058959277) | 4,8/5 при 11 млн оценок; «few taps» ordering; groceries, household, pharmacy, pet products; delivery или pickup; schedule in advance; map, ETA и arrival notification. | **Сильный для масштаба общей app satisfaction; средний для публично заявленных возможностей; слабый как grocery-specific review evidence.** | Высокая для карточки продукта, низкая для вывода о grocery delight. |
| Глобальное описание приложения / перечислены города разных стран, доступ 11.07.2026 | тот же URL | Широкий выбор категорий и магазинов, поиск по адресу, delivery/pickup, заказ заранее. | **Средний:** официальное product evidence, не независимый отзыв; доступность зависит от города и партнёра. | Средняя. |
| Uber Help, язык EN, регион явно не закреплён, доступ 11.07.2026 | [Price adjustment issue](https://help.uber.com/en/ubereats/stores/article/i-have-a-price-adjustment-issue?nodeId=64868650-8bd0-4de0-9e59-adee1734dafb) | Во время заказа причины adjustments видны на tracking page; после доставки — в receipt. Документированы replacement/additional items, packaging fees, catalog-price mismatch, promo differences, weight/price variation. | **Сильное corroboration прозрачности корректировок**, но не positive review. | Высокая. |
| Публичный App Store, доступ 11.07.2026 | тот же App Store URL | Положительные grocery-specific тексты не были надёжно выделены среди доступной выборки отзывов. | **Недостаточный сигнал:** общий рейтинг нельзя выдавать за доказательство grocery satisfaction. | Высокая уверенность в ограничении. |

### Journey/value → измеримая адаптация BiKuBe

| Фокус / journey stage | Пользовательская ценность | Измеримый контроль BiKuBe | Решение |
|---|---|---|---|
| Convenience | Заказ everyday items из знакомого приложения за несколько действий. | Steps/taps to checkout; cart completion; address eligibility before product promises; clear delivery/pickup split. | **NOW** |
| Selection/search | Единый поиск по supermarket/pharmacy/pet/household ассортименту. | Search success, category coverage, merchant availability, out-of-catalog rate. Не показывать несуществующие магазины/остатки. | Single-vertical search **NOW**; broad marketplace **LATER** |
| Substitutions with control | Help подтверждает replacement-related adjustments и прямую коммуникацию, но точный consumer grocery approval UI в рассмотренных источниках не подтверждён. | Item-level proposal/approval/refund ledger; explicit price delta before approval; dietary warning. | Контроль замены **NOW** как собственное решение BiKuBe; копирование точного Uber-flow — **NA / NOT PUBLICLY VERIFIED** |
| Shopper communication | Возможность договориться о replacement/additional item упомянута Help, но приватный интерфейс не исследован. | Order-scoped communication, timestamp, identity/privacy controls, no chat before assignment. | **LATER** |
| Tracking | Карта, ETA и arrival notification уменьшают ожидание и необходимость звонить. | Milestone freshness; notification delivery rate; actual-vs-estimated variance. Без GPS/ETA infrastructure — только честные статусы. | Timeline **NOW**; map/ETA **BLOCK** |
| Schedule / pickup | Выбор «позже» и pickup повышает гибкость. | Реальные opening hours/capacity; slot confirmation; pickup-ready event; on-time rate. | **LATER** |
| Receipts / price transparency | Пользователь понимает, почему итог отличается: вес, упаковка, замена, цена каталога, промо. | На receipt обязательны `estimate`, `actual`, delta и reason code на каждой строке; adjustment dispute rate; weighted-item variance. | **NOW** |
| Support recovery | Публичный Help объясняет причины, но в изученной выборке нет устойчивого позитивного grocery recovery signal. | Self-service explanation + dispute button; case SLA; decision and payment-state audit. Не обещать instant refund. | Explanation/case intake **NOW**; auto-refund **BLOCK** |
| Repeat orders | Масштаб и подписка могут поддерживать повторное использование, но exact grocery reorder flow не подтверждён. | Delivered-order history; rebuild cart with revalidation; repeat conversion. | **LATER** |
| Accessibility/app usability | «Few taps» — маркетинговое usability-заявление, не accessibility evidence. Поддержка 39 языков в App Store — локализационный сигнал, не WCAG. | Norwegian/English localization; plain language; screen-reader labels; keyboard/focus; scalable text; automated + manual WCAG tests. | Localization/basic accessibility **NOW**; утверждать parity с Uber — **NA** |

**Главный публично подтверждённый паттерн Uber Eats Grocery:** **широкий everyday assortment + простой привычный checkout + прозрачная расшифровка итоговой корректировки**. Для положительных grocery-specific отзывов доказательная база заметно слабее, чем у Instacart.

---

# Сводные recurring delight patterns

| Паттерн | Evidence across services | Вывод для BiKuBe |
|---|---|---|
| **Convenience / saved trip** | Instacart — прямой customer praise; DoorDash — easy-to-use/long-term use; Uber — сильное product positioning и общий рейтинг. | **NOW:** короткий checkout, ясный адрес, честная availability. |
| **Контроль замены на уровне позиции** | Instacart и DoorDash имеют прямые официальные flows; похвала пользователей связана с альтернативой/refund/contact. | **NOW:** одна явная политика для каждой позиции, audit trail и price delta. |
| **Человек остаётся доступен во время shopping** | Instacart review прямо хвалит easy communication; обе официальные системы документируют контакт в ходе shopping. | **LATER:** order-scoped messaging после назначения worker. Не имитировать чат. |
| **Прозрачный progress** | Instacart: found items, changes, statuses, map; DoorDash: tracking praise; Uber: map/ETA product claim. | **NOW:** event timeline. **BLOCK:** fake GPS/live ETA. |
| **Гибкость времени** | Instacart use case с нестандартным графиком; Uber заявляет advance scheduling; DoorDash имеет публичную scheduling help-связь. | **LATER:** только capacity-backed slots. |
| **Понятный итоговый чек** | Instacart Item Summary; DoorDash updated charges/refunds; Uber reason-coded adjustments. | **NOW:** estimate→actual→reason по каждой строке. |
| **Recovery может создать delight** | DoorDash единичный 5-star recovery review; одновременно у всех платформ встречается недовольство при молчании/непрозрачности. | **NOW:** case ID, SLA, status, evidence, human decision. Денежный результат показывать только после подтверждения provider/ledger. |
| **Повторный заказ экономит усилие** | Лояльность/многолетнее использование подтверждены отзывами, но exact reorder UI публично подтверждён слабо. | **LATER:** rebuild delivered cart с повторной проверкой цены/наличия. |
| **Usability ≠ accessibility** | Есть похвала «easy/functionality/few taps», но формальная доступность рассмотренными источниками не доказана. | **NOW:** собственный WCAG 2.2 AA baseline; не делать конкурентных accessibility claims. |

## Приоритет BiKuBe

1. **NOW:** честный каталог и поиск; простая корзина; item-level substitution preference; статусный timeline; детальный receipt; support case с SLA; WCAG-базис.
2. **LATER:** реальный shopper chat, capacity-backed scheduling, add-items-during-shopping, repeat-order builder, policy-controlled credits.
3. **NA / NOT PUBLICLY VERIFIED:** точное копирование закрытых Uber grocery substitution/reorder/accessibility flows.
4. **BLOCK:** fake live inventory, GPS/map/ETA, chat без назначенного worker, автоматически «выплаченный» refund без подтверждения платёжной системы, гарантированные instant availability или recovery credits.

### Ограничения исследования

- App Store показывает только выборку отзывов; даты части отзывов в извлечённом публичном HTML отсутствуют.
- Uber Eats и DoorDash объединяют restaurant и grocery reviews. Похвала restaurant delivery помечена как косвенная и не выдана за доказательство grocery flow.
- В публичной выборке обнаружено больше негативных grocery forum posts, чем надёжных позитивных; они не использованы как «delight evidence».
- Ни один источник не даёт права утверждать наличие аналогичных возможностей в BiKuBe без отдельной runtime/code verification.