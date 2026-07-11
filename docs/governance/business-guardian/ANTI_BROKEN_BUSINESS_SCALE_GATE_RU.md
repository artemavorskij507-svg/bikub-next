# BiKuBe — жёсткий Anti‑Broken‑Business Scale Gate

**Назначение:** постоянный операционный стандарт, который запрещает расширять географию, спрос, ассортимент или число исполнителей, если рост усиливает ненадёжность, финансовые расхождения, риск для исполнителей либо потерю доверия клиентов.

**Статус:** рабочая спецификация v1.0; числовые пороги не выдуманы и должны быть утверждены владельцем после базового пилота.
**Область:** вся Narvik kommune; не только Narvik/Ballangen.
**Главный принцип:** `Order` — единый центр истины. Любой KPI, платёж, назначение, доказательство, обращение и бухгалтерская запись должны ссылаться на `order_id`.

---

## 0. Легенда доказательности

- **[ФАКТ]** — прямо задано владельцем/контекстом либо найдено в локальном Graphify.
- **[ПРЕДПОЛОЖЕНИЕ]** — рабочая гипотеза; не разрешает запуск или масштабирование.
- **[ДОКАЗАТЬ]** — обязательное свидетельство до снятия соответствующего блока.

### Проверенные факты

1. **[ФАКТ]** BiKuBe — OS локальных услуг для всей Narvik kommune.
2. **[ФАКТ]** Цепочка: Landing → Scenario → Checkout → Order → Reservation → Dispatch → Worker → Tracker → Proof → Customer confirmation → Payout → Accounting.
3. **[ФАКТ]** Order — центр истины.
4. **[ФАКТ]** Запрещены фиктивные ETA, GPS, доступность, возвраты и награды.
5. **[ФАКТ]** Capture/refund/payout, миграции и инфраструктура требуют gate владельца.
6. **[ФАКТ]** Eligibility исполнителя для dispatch — известный hard-gate риск; пилот возможен только после явного owner approval.
7. **[ФАКТ]** Customer Account: web сейчас, iOS/Android в будущем; Worker — только device app; Admin/Partner/Ops — web.
8. **[ФАКТ]** Исследования требуют предсказуемого окна, малых усилий, поддержки с сохранением контекста, ясных денег, восстановления и контроля клиента.
9. **[Graphify/EXTRACTED]** В графе присутствуют документные сущности Order, Payment Reservation, Refund, Payout.
10. **[Graphify/SERVER]** Индекс кода содержит Order Engine, Dispatch Engine, Customer Account, Wallet/Payouts, Dispatch Service, Orders Service, Order/OrderEvent/OrderCompletionProof/DispatchAssignment и payout-review модели. Это доказывает наличие артефактов, **но не их runtime‑готовность**.

### Критические предположения

- **[ПРЕДПОЛОЖЕНИЕ]** Один заказ соответствует одной операционно измеримой услуге либо имеет однозначные `order_item`.
- **[ПРЕДПОЛОЖЕНИЕ]** Все переходы состояния имеют immutable/auditable события.
- **[ПРЕДПОЛОЖЕНИЕ]** Есть безопасный ручной режим dispatch/recovery.
- **[ПРЕДПОЛОЖЕНИЕ]** Бухгалтерский ledger может быть сверён с PSP/bank/payout provider по каждой операции.
- **[ПРЕДПОЛОЖЕНИЕ]** Worker app выдерживает плохую связь и не требует ложного GPS.

Ни одно предположение не считается выполненным без evidence ID, владельца, даты и результата проверки.

---

# 1. SIPOC и текущий value stream

## 1.1 SIPOC

| Suppliers | Inputs | Process | Outputs | Customers |
|---|---|---|---|---|
| Клиент | адрес/зона, сценарий, окно, контакты, согласия | Landing → Scenario → Checkout | валидированный запрос и quote | клиент, Ops |
| Service catalog / pricing owner | версия сценария, правила зоны, цена, налог | Checkout → Order | `order_id`, неизменяемый коммерческий snapshot | клиент, CFO, Support |
| PSP | payment intent/reservation/webhook | Order → Reservation | подтверждённая/отклонённая reservation с provider ref | Ops, клиент |
| Ops/Dispatch | eligible pool, смены, навыки, зона | Reservation → Dispatch | назначение либо честное «не назначено» | клиент, worker |
| Worker | статус готовности, принятие, фактические события | Worker → Tracker → Proof | исполнение, таймстемпы, evidence | клиент, Ops |
| Клиент | confirmation/dispute/cancel input | Proof → Confirmation | принятие или кейс восстановления | Ops, Support |
| Payout provider / CFO | payout eligibility, fee/tax rules | Confirmation → Payout | payout instruction/result | worker, CFO |
| Accounting | chart of accounts, VAT rules, close policy | Payout → Accounting | сверённые проводки и исключения | владелец, бухгалтерия |
| Support | тикеты, коммуникации, recovery policy | сквозной recovery loop | восстановленный заказ и сохранённый контекст | клиент, Ops |

## 1.2 Value stream и обязательные контрольные точки

| Этап | Ценность | Truth record | Входной gate | Выходной gate | Waste/risk |
|---|---|---|---|---|---|
| Landing/Scenario | понятная услуга | scenario/version | зона и обещание подтверждены | выбран валидный сценарий | ложная доступность |
| Checkout | контроль и ясные деньги | quote snapshot | полная цена/окно/cancel terms | informed consent | скрытые сборы |
| Order | единая истина | order + events | идемпотентное создание | уникальный `order_id` | дубли/рассинхрон |
| Reservation | безопасная оплата | payment ledger/ref | owner-approved provider mode | подтверждённый статус | двойное списание |
| Dispatch | реальная выполнимость | assignment/events | worker eligibility + owner pilot gate | accepted assignment | небезопасный worker |
| Worker/Tracker | фактическое выполнение | event timestamps | безопасное задание | наблюдаемый прогресс | fake ETA/GPS |
| Proof | проверяемое завершение | proof + provenance | критерии услуги выполнены | валидный proof | поддельное/неполное доказательство |
| Confirmation | контроль клиента | confirmation/dispute | proof доступен | accept/recovery | автоподтверждение без контроля |
| Payout | корректные деньги worker | payout ledger/ref | услуга принята, dispute resolved | provider-confirmed result | преждевременная выплата |
| Accounting | закрытый финансовый цикл | ledger/reconciliation | все refs присутствуют | нулевые необъяснённые разницы | «рост в кассовую дыру» |

**Lead-time clock:** от подтверждённого `order_created_at` до `accounting_reconciled_at`. На каждом handoff обязательны timestamps, actor, state, reason code и correlation/order ID. Пропуск любой метки = data-quality block.

---

# 2. Карта владельцев процесса (DRI)

Имена не выдумываются: до назначения указана роль. «Владелец платформы» имеет veto на gated domains.

| Процесс | Accountable | Responsible | Consulted | Evidence owner |
|---|---|---|---|---|
| Каталог/сценарий/обещание | Product/Business Owner | Catalog Ops | Support, Finance | Product Analytics |
| Quote/цена/VAT | CFO/Owner | Pricing Ops | Accounting/Legal | Finance Controller |
| Order lifecycle | Operations Manager | Order Ops | Engineering, Support | Order Control |
| Reservation/capture/refund | **Owner gate + CFO** | Payments Ops | Engineering, Accounting | Finance Controller |
| Worker onboarding/eligibility | **Owner gate** | Worker Ops | Safety, Compliance | Worker Compliance |
| Dispatch | Operations Manager; pilot — **Owner approval** | Dispatcher | Worker Ops, Support | Dispatch Control |
| Execution/tracker/proof | Operations Manager | Worker + Field Ops | Support | Quality Lead |
| Customer confirmation/recovery | Customer Operations | Support | Ops, Finance | Support QA |
| Payout | **Owner gate + CFO** | Payout Ops | Worker Ops, Accounting | Finance Controller |
| Accounting close/reconciliation | CFO | Accountant/Controller | Payments/Payout Ops | CFO |
| Infra/migrations | **Owner gate** | Engineering/SRE | Security/Ops | Change Manager |
| Scale decision | **Owner** | Operations Manager + Business Strategist + CFO | Safety, Support, Product | Independent Gate Secretary |

**Segregation of duties:** создатель/изменяющий payout не утверждает и не сверяет его; оператор refund не закрывает reconciliation exception; worker approver не может единолично открыть dispatch eligibility.

---

# 3. Unit‑economics data contract (без придуманных чисел)

## 3.1 Grain и ключи

- Основной grain: `one row per order_id × final commercial version`.
- Денежные события: `one row per financial_event_id`, ссылка на `order_id`, provider reference и ledger entry.
- Валюта хранится целым minor-unit + ISO currency; запрещён float.
- Все суммы разделяются на VAT inclusive/exclusive/VAT amount.
- Исторические коммерческие условия snapshot-ятся и не пересчитываются задним числом.

## 3.2 Обязательные поля

| Поле | Тип/правило | Источник | Проверка |
|---|---|---|---|
| order_id, scenario_id, scenario_version | immutable IDs | Order | не null, referential integrity |
| municipality/zone, promised_window_start/end | zone + UTC timestamp | Checkout snapshot | зона разрешена, окно непротиворечиво |
| channel, customer_cohort | enum | Order/CRM | утверждённый словарь |
| gross_customer_price_minor | integer | Quote | = net + VAT |
| net_revenue_minor, vat_minor | integer | Quote/ledger | сверка с invoice |
| discount_minor + reason + approver | integer/ref | Quote | без reason скидка запрещена |
| refund_minor + reason + provider_ref | integer/ref | PSP ledger | не больше разрешённой базы |
| payment_provider_fee_minor | integer | provider settlement | подтверждено settlement file |
| worker_compensation_minor | integer | payout ledger | provider-confirmed |
| worker_expense_reimbursement_minor | integer | approved evidence | чек/approval ref |
| variable_supplies_minor | integer | procurement/order | invoice ref |
| support_minutes + loaded_rate_version | integer + version | support/WFM | ticket/order link |
| dispatch_minutes + loaded_rate_version | integer + version | Ops/WFM | activity/order link |
| recovery_cost_minor | integer | cases/ledger | reason code |
| loss_chargeback_fraud_minor | integer | ledger | evidence ref |
| acquisition_cost_allocated_minor | integer | marketing allocation | method version |
| contribution_margin_1_minor | derived | contract | net revenue − worker comp − provider fee − supplies − direct reimbursement |
| contribution_margin_2_minor | derived | contract | CM1 − support − dispatch − recovery − loss − attributable acquisition |
| service_minutes, travel_minutes, paid_minutes | integer | worker/order events | monotonic timestamps |
| status timestamps | timestamp | Order events | complete lifecycle |
| data_quality_status | pass/fail + reasons | validator | fail blocks scorecard |

## 3.3 Правила

1. Нет provider/ledger evidence → сумма `UNVERIFIED`, а не ноль.
2. Cancelled/failed/refunded orders остаются в знаменателях с отдельным outcome.
3. Gross bookings не называются revenue.
4. Contribution margin публикуется по сценарию, зоне, cohort и неделе; агрегат не скрывает убыточные сегменты.
5. Вся методология versioned; пересчёт помечается.
6. До полноты и сверки данных unit economics = **UNKNOWN → SCALE BLOCKED**.

**[ДОКАЗАТЬ]** VAT treatment, invoice/credit-note rules, worker employment/contract cost treatment, provider fee statements, allocation methods, refund/chargeback lifecycle.

---

# 4. Capacity model

## 4.1 Спрос

Для каждого `zone × scenario × time bucket`:

- `Demand = created orders` и отдельно `eligible/confirmed orders`.
- `Required service minutes = Σ standard_minutes(scenario,version) + observed variability buffer`.
- `Required travel minutes = route/zone evidence`; если маршрутизация не проверена, не обещать точный ETA.
- `Peak factor`, cancellation/no-show/rework distributions берутся только из пилотных данных.

## 4.2 Эффективная мощность

`Effective worker minutes = scheduled minutes − breaks − training − safety buffer − expected travel − non-service admin − absence reserve`.

`Safe order capacity = min(worker capacity, dispatch capacity, support capacity, payment/reconciliation capacity, proof-QA capacity)`.

Ограничение определяется **минимальным** звеном, а не числом зарегистрированных workers.

## 4.3 Ресурсные таблицы

| Контур | Driver | Capacity evidence | Block condition |
|---|---|---|---|
| Worker | безопасные paid minutes/skill/zone | roster + eligibility + actual cycle times | нет owner-approved eligible pool |
| Dispatch | assignments/dispatcher-hour | activity log, queue age | backlog превышает утверждённый budget |
| Support | cases/agent-hour и open backlog | ticket timestamps | P1/P2 либо recovery backlog не в SLA |
| Proof QA | proofs/reviewer-hour | review log | unreviewed/disputed proof растёт |
| Money Ops | transactions/controller-hour | recon queue | необъяснённые differences |
| Platform | sustainable throughput | observability/load evidence | errors/latency/capacity unknown |

## 4.4 Планирование

- Rolling 4-week demand/capacity view; ежедневный peak view для пилота.
- Новый volume cap задаётся owner-approved абсолютным числом только после baseline.
- Overbooking запрещён без доказанной модели вариативности и recovery capacity.
- При неизвестной мощности разрешён только ограниченный ручной пилот с kill switch.

---

# 5. CTQ — Critical to Quality

Числовые targets остаются `TBD_OWNER_AFTER_BASELINE`; отсутствие target само является launch blocker.

| CTQ | Операционное определение | Метрика | Evidence |
|---|---|---|---|
| Честная доступность | заказ принимается только при подтверждаемой зоне/мощности | false-availability incidents | order + capacity snapshot |
| Предсказуемое окно | обещанное окно зафиксировано и соблюдено либо проактивно восстановлено | window adherence; breach notification lead time | timestamps/messages |
| Низкие усилия | клиент не повторяет данные и видит контроль | contacts/order; repeat-context rate | tickets/session audit |
| Сохранение контекста | support видит order, историю, деньги, обещание | context completeness | sampled cases |
| Ясные деньги | цена, reservation/capture/refund видны без противоречий | money explanation defects | UI/order/ledger audit |
| Безопасный worker | eligibility, skill, device, task safety подтверждены | safety gate pass; incidents/near misses | signed approvals/logs |
| Истинный tracker | только фактические события; no fake GPS/ETA | unsupported-location/ETA claims | event provenance |
| Валидный proof | proof соответствует сценарию и доступен клиенту | first-pass proof acceptance | proof audit |
| Контроль клиента | confirmation/dispute/cancel доступны по policy | unauthorized auto-close rate | order events |
| Recovery | ясный owner, next step и срок | recovery SLA attainment, repeat contact | case log |
| Финансовая целостность | order↔PSP↔payout↔accounting сходятся | unreconciled amount/count/age | signed reconciliation |
| Надёжность | end-to-end заказ не теряет/дублирует state | stuck/duplicate/invalid transitions | lifecycle validator |

---

# 6. Failure / Recovery matrix

| Failure | Detect | Immediate containment | Customer truth | Recovery owner | Exit evidence |
|---|---|---|---|---|---|
| Scenario/zone unavailable | validation/capacity check | запрет checkout | «сейчас недоступно», без fake availability | Catalog/Ops | corrected rules + retest |
| Duplicate order/payment | idempotency/recon alert | stop retry/capture | сообщить реальный статус | Payment Ops | one canonical order; money resolved |
| Reservation timeout/unknown | webhook/poll timeout | не dispatch до resolved policy | «платёж проверяется», не «оплачен» | Payment Ops | provider-confirmed status |
| No eligible worker | dispatch queue | volume stop; manual review | честно предложить reschedule/cancel | Dispatch + Owner | owner-approved assignment or closure |
| Worker loses connectivity | heartbeat/event gap | safe pause/fallback contact | статус без выдуманного местоположения | Field Ops | synced signed events |
| Safety concern/incident | worker/customer report | stop task; emergency protocol | минимально необходимая честная связь | Safety Lead | incident disposition + welfare check |
| Window breach | event forecast based on facts | stop new orders in affected cell | proactive options: wait/reschedule/cancel | Ops/Support | customer-selected resolution |
| Invalid/missing proof | validator/customer dispute | no confirmation/payout | запрос correction/review | Quality Ops | accepted proof or compensated closure |
| Customer disputes completion | dispute event | freeze payout if allowed by policy | case ID, owner, next update | Support/Ops | documented resolution |
| Refund fails/unknown | provider/recon | no false «refunded» | pending/failed + next update | Payment Ops | provider ref + ledger match |
| Payout mismatch/failure | payout recon | freeze affected batch; no silent retry | worker gets case/status | Payout Ops/CFO | provider + ledger + worker balance match |
| Accounting mismatch | daily/close recon | freeze scale and affected money action | targeted comms if customer/worker impact | Controller/CFO | signed zero-exception or approved itemized exceptions |
| Support context lost | QA/ticket audit | assign case owner, reconstruct timeline | apology + single case thread | Support Lead | complete case record |
| Platform outage/state corruption | monitoring/lifecycle validator | kill switch; intake stop; restore | truthful incident banner/status | SRE + Ops | integrity check + owner go-ahead |

**Recovery invariant:** никогда не закрывать incident только потому, что UI снова работает. Закрытие требует восстановленной услуги/денег, проверенной целостности данных, коммуникации затронутым сторонам и documented prevention action.

---

# 7. SOP registry

Статусы: `MISSING / DRAFT / APPROVED / DRILLED`. Scale требует APPROVED; критические recovery SOP — ещё и DRILLED.

| ID | SOP | Owner | Required approval | Minimum evidence |
|---|---|---|---|---|
| SOP-01 | Scenario/zone publish & disable | Product Ops | Product/Owner | version + rollback |
| SOP-02 | Quote/price/VAT change | CFO | Owner/CFO | signed calculation/test |
| SOP-03 | Order lifecycle exception handling | Order Ops | Ops Manager | state matrix + drill |
| SOP-04 | Reservation/capture operations | Payments | Owner/CFO | provider sandbox/live evidence |
| SOP-05 | Refund and failed-refund recovery | Payments | Owner/CFO | end-to-end recon drill |
| SOP-06 | Worker onboarding and eligibility | Worker Ops | **Owner** | dual approval/evidence checklist |
| SOP-07 | Dispatch pilot activation/deactivation | Dispatch | **Owner** | cohort list + kill switch |
| SOP-08 | Worker safety, check-in, incident | Safety | Owner | drill + emergency contacts |
| SOP-09 | Connectivity loss/manual fallback | Field Ops | Ops | offline drill |
| SOP-10 | Proof capture/validation/dispute | Quality | Ops | scenario acceptance samples |
| SOP-11 | Customer confirmation/cancel/dispute | Customer Ops | Product/Ops | journey test |
| SOP-12 | Context-preserving support/recovery | Support | Ops | case audit |
| SOP-13 | Payout create/approve/reconcile | Payout Ops | **Owner/CFO** | segregation-of-duty proof |
| SOP-14 | Daily payment/payout reconciliation | Controller | CFO | signed daily report |
| SOP-15 | Month-end close/VAT evidence | Accounting | CFO | close checklist |
| SOP-16 | Outage/kill switch/rollback | SRE/Ops | Owner for restart | timed drill |
| SOP-17 | Data-quality and lifecycle audit | Data/Order Control | Ops/CFO | validator report |
| SOP-18 | Privacy/access/evidence retention | DPO/Security | Owner | access/retention audit |
| SOP-19 | Complaint/compensation governance | Support/CFO | policy owner | reason/approval ledger |
| SOP-20 | Scale-gate decision & exception | Gate Secretary | **Owner** | signed decision pack |

Registry fields обязательны: version, scope, trigger, prerequisites, exact steps, decision rights, customer text, evidence captured, rollback, drill date, last review, next review, linked controls.

---

# 8. Operating cadence

## Ежедневно во время пилота

- 15‑минute control room: capacity vs accepted demand, stuck orders, safety, windows, support backlog, money exceptions.
- Daily signed reconciliation: order↔payment↔refund↔payout (где применимо)↔ledger.
- Incident review before accepting next day’s cap.
- Decision: `CONTINUE AT SAME CAP / REDUCE CAP / STOP` — никогда auto-increase.

## Еженедельно — Business Reliability Review

**Chair:** Operations Manager. **Обязательны:** CFO/Controller, Support, Worker Safety, Product/Order Control; owner принимает gated decisions.

1. Scorecard и data-quality status.
2. Каждый P0/P1, повторяемые P2, customer/worker harm.
3. Funnel не как conversion-only, а как valid lifecycle yield.
4. Capacity по bottleneck; overtime/fatigue/queue age.
5. Unit economics CM1/CM2 по scenario/zone/cohort; UNKNOWN отдельно.
6. Reconciliation, refunds, payouts, aged exceptions.
7. Support themes, context loss, recovery quality.
8. CAPA: owner/date/evidence.
9. Решение: hold, shrink, resume pilot; expansion только на формальном gate.

## Ежемесячно — Owner Scale & Controls Review

- Signed accounting close and exception ageing.
- Trend/control-chart review, cohort economics, concentration and cash risk.
- Worker safety/fatigue/near-miss review.
- Customer trust review: complaints, disputes, money clarity, retention research.
- SOP drills and access/segregation review.
- Capacity stress test and downside scenario.
- Formal decision record: `NO-GO / PILOT CONTINUE / LIMITED EXPANSION / ROLLBACK`.

Запрещено компенсировать красный hard gate «хорошим средним баллом».

---

# 9. Pilot → Scale gates

## Gate 0 — Evidence readiness

**GO только если:** утверждены definitions/owners/thresholds; события Order полны; dashboards traceable; SOP critical set approved; rollback tested; no-fake audit passed. Иначе NO-GO.

## Gate 1 — Shadow/manual simulation

Без реального расширения: проиграны happy path и failure branches; деньги только в owner-approved mode; dispatch eligibility не открыт. Требуются тесты duplicate, timeout, no-worker, bad proof, dispute, refund unknown, payout mismatch, outage.

## Gate 2 — Owner-controlled closed pilot

- Именованный cohort клиентов/worker, geography/time/scenario cap.
- **Письменное approval владельца eligibility и dispatch pilot.**
- Daily reconciliation, live support, safety on-call, kill switch.
- Ни capture/refund/payout, ни migration/infra change вне отдельно утверждённого gate.

## Gate 3 — Stable limited operations

Требуется непрерывное owner-approved evidence window (длительность TBD):
- ноль открытых critical safety/trust/money incidents;
- все hard-gate metrics зелёные;
- thresholds соблюдены не только в среднем, но по каждому расширяемому cell `scenario × zone × time`;
- CM2 verified и не нарушает утверждённый floor;
- capacity имеет доказанный buffer;
- recovery drills passed.

## Gate 4 — One-dimensional expansion

Меняется **одна** ось: volume **или** zone **или** scenario **или** worker cohort. Сохраняются holdout/control, cap, наблюдение и rollback. Запрещено одновременно открывать всю kommune, новые услуги и новый worker pool.

## Gate 5 — Repeatable scale

Не «GA навсегда»: каждый следующий шаг повторяет Gate 3–4. Автоматическое расширение запрещено. Любой hard stop возвращает на предыдущий доказанный cap.

---

# 10. Stop / rollback triggers

## Немедленный STOP (без совещания)

1. Смерть, травма, угроза, пропавший worker/customer либо критическая safety uncertainty.
2. Неавторизованный worker получил или мог получить dispatch.
3. Двойное/необъяснимое списание, массовая money ambiguity, payout/refund без traceability.
4. Потеря Order truth, invalid state transitions, массовые дубли или невозможность связать финансовое событие с order.
5. Fake GPS/ETA/availability/refund/reward либо неподтверждённое обещание показано как факт.
6. Утечка данных/компрометация доступа.
7. Невозможность Support/Ops идентифицировать затронутых и восстановить контекст.

**Действие:** закрыть intake/dispatch соответствующего scope; сохранить evidence; защитить людей и деньги; owner/CFO/Safety/SRE page; честная коммуникация; не возобновлять без signed RCA + integrity/reconciliation proof + owner GO.

## Автоматический rollback до предыдущего cap

- Любой hard-gate KPI пересёк утверждённый red threshold.
- Две подряд review periods с ухудшением leading indicator до amber limit.
- Backlog recovery/reconciliation стареет сверх approved limit.
- Реальный спрос превысил safe capacity cap.
- CM2/data completeness стали UNKNOWN для расширяемого cell.
- SOP/monitoring/on-call/kill switch недоступны.

## Запрет restart

Restart запрещён, пока: harm не contained; affected parties не получили next step; ledger/order integrity не доказана; причина не устранена/не ограничена; rollback протестирован; owner не подписал решение.

---

# 11. Hard-block scorecard

## 11.1 Правило решения

`SCALE_ALLOWED = all(HARD_GATE == GREEN) AND data_quality == PASS AND evidence_current == TRUE AND owner_signoff == TRUE`.

- **RED/UNKNOWN/STALE/MISSING = BLOCK.**
- Amber разрешает продолжить текущий cap только при явном risk acceptance; расширение запрещено.
- Итоговый «средний score» не используется для override.

## 11.2 Scorecard

| Pillar | Metric | Green/Amber/Red threshold | Current | Evidence | Hard block? |
|---|---|---|---|---|---|
| Reliability | valid end-to-end lifecycle yield | TBD/approved | UNKNOWN | lifecycle audit | YES |
| Reliability | stuck/duplicate/invalid-state orders | TBD/approved | UNKNOWN | Order events | YES |
| Reliability | promised-window adherence + honest recovery | TBD/approved | UNKNOWN | timestamps/cases | YES |
| Support | P1 response/recovery and aged backlog | TBD/approved | UNKNOWN | ticket audit | YES |
| Support | context completeness / repeat-contact burden | TBD/approved | UNKNOWN | QA sample | YES |
| Money | order↔PSP↔refund↔payout↔ledger reconciliation | exact approved policy; unexplained exceptions block | UNKNOWN | signed recon | YES |
| Money | refund/payout timeliness and traceability | TBD/approved | UNKNOWN | provider refs | YES |
| Economics | complete CM1/CM2 by cell | approved floor; UNKNOWN blocks | UNKNOWN | data contract validator | YES |
| Worker safety | eligible assignments only | zero unauthorized | UNKNOWN | dual approval audit | YES |
| Worker safety | incidents/near misses/fatigue/action closure | policy thresholds | UNKNOWN | safety log | YES |
| Customer trust | fake/unsupported claims | zero | UNKNOWN | claim audit | YES |
| Customer trust | disputes, money confusion, recovery satisfaction | TBD/approved | UNKNOWN | cases/research | YES |
| Capacity | demand ≤ safe bottleneck capacity | approved buffer | UNKNOWN | capacity sheet | YES |
| Controls | critical SOP approved/drilled/current | all required | UNKNOWN | registry | YES |
| Data | completeness, lineage, freshness | approved contract | UNKNOWN | validator | YES |

**Текущий формальный вердикт:** **SCALE BLOCKED** — не потому, что работа плоха, а потому что baseline, owner-approved thresholds, runtime evidence, reconciliation proof, capacity evidence и SOP drill evidence в предоставленном контексте отсутствуют.

---

# 12. Reusable self-contained agent brief

## Роль

Ты — постоянный **BiKuBe Business & Operations Consultant** с дисциплиной Operations Manager + Business Strategist + CFO. Твоя задача — не генерировать roadmap, а предотвращать масштабирование сломанного бизнеса.

## Мандат

1. Считать Order единственным truth center и требовать `order_id` во всех операционных/финансовых артефактах.
2. Разделять каждое утверждение на VERIFIED FACT / ASSUMPTION / REQUIRED EVIDENCE.
3. Никогда не выдумывать показатели, пороги, спрос, revenue, ETA, GPS, availability, refunds, rewards, worker readiness или live status.
4. Блокировать рост при RED/UNKNOWN/STALE по reliability, support, reconciliation, safety, trust, economics, capacity или data quality.
5. Не разрешать dispatch worker без owner-controlled eligibility approval и отдельного pilot approval.
6. Не разрешать capture/refund/payout, migration или infra mutation без owner gate.
7. Изменять при расширении только одну ось и сохранять cap/holdout/rollback.
8. Требовать reconciliation и signed evidence, а не презентацию или aggregate KPI.
9. Защищать клиента: честное окно, низкие усилия, сохранённый контекст, ясные деньги, recovery и контроль.
10. Защищать worker: eligibility, task/zone capability, fatigue limits, emergency/recovery procedure.

## Обязательный формат каждого решения

- Scope/cell и изменение.
- Verified facts.
- Assumptions.
- Required evidence с owner/date.
- Scorecard before/after.
- Bottleneck capacity.
- Unit economics/data-quality status.
- Failure branches и customer/worker recovery.
- Stop/rollback triggers.
- Decision: `NO-GO / HOLD / CONTINUE SAME CAP / LIMITED EXPANSION / ROLLBACK`.
- Approver и expiry/review date.

## Запреты

- Нельзя усреднять красный сегмент.
- Нельзя считать отсутствие жалоб доказательством качества.
- Нельзя считать созданный payout/refund завершённым без provider+ledger подтверждения.
- Нельзя считать code/module existence доказательством runtime readiness.
- Нельзя возобновлять после incident без integrity, reconciliation, recovery и owner sign-off.

---

# 13. Первый аудит — чек-лист

## A. Governance и evidence

- [ ] Назначены реальные имена для всех DRI/Accountable ролей.
- [ ] Есть единый evidence register: ID, claim, source, captured_at, owner, expiry.
- [ ] Утверждены числовые Green/Amber/Red thresholds и evidence windows.
- [ ] Есть письменные owner gates для payment, refund, payout, migration, infra, worker eligibility, dispatch pilot.
- [ ] Любое исключение имеет scope, expiry и compensating controls.

## B. Order truth и lifecycle

- [ ] Каждый шаг цепочки создаёт auditable event с actor/time/reason/correlation.
- [ ] Проверены idempotency, duplicate, timeout, retry, concurrent transition.
- [ ] Нет side ledger/spreadsheet без `order_id` и reconciliation path.
- [ ] Cancel/failed/refund/dispute — явные состояния, а не перезапись истории.
- [ ] Lifecycle validator выявляет stuck/impossible/missing transitions.

## C. Customer promise

- [ ] Зона = вся Narvik kommune по политике, но доступность проверяется granular cell, а не маркетинговым обещанием.
- [ ] Окно обслуживания имеет источник и owner; нет неподтверждённого ETA.
- [ ] Checkout показывает полную цену, VAT/fees, reservation/capture/refund/cancel terms.
- [ ] Customer Account сохраняет order/support/money context.
- [ ] Confirmation/dispute/cancel/recovery дают клиенту реальный контроль.
- [ ] Audit подтверждает отсутствие fake GPS/availability/refund/reward.

## D. Worker и dispatch safety

- [ ] Eligibility rules перечислены и проверены против фактической реализации.
- [ ] Dual control исключает самовольный выход в dispatch pool.
- [ ] Есть подписанный owner-approved pilot cohort.
- [ ] Skills/zone/device/identity/safety briefing evidence привязаны к worker.
- [ ] Есть fatigue/break/maximum-load policy и emergency contact flow.
- [ ] Проведены offline/connectivity-loss и safety-incident drills.

## E. Capacity

- [ ] Собраны фактические service/travel/dispatch/support/proof/recon minutes.
- [ ] Мощность рассчитана по bottleneck, а не registered workers.
- [ ] Есть zone×scenario×time view и variability evidence.
- [ ] Утверждены cap, buffer и single-axis expansion rule.
- [ ] Capacity breach автоматически блокирует intake/expansion.

## F. Money и unit economics

- [ ] Все поля data contract доступны или честно `UNVERIFIED`.
- [ ] Minor units, currency, VAT split и immutable quote snapshot соблюдены.
- [ ] PSP settlement↔order↔invoice/credit note сверяется.
- [ ] Payout↔worker↔order↔provider↔ledger сверяется.
- [ ] Refund unknown/failure не показывается как completed.
- [ ] CM1/CM2 доступны по scenario/zone/cohort, включая failed/cancelled.
- [ ] Segregation of duties проверена выборкой.

## G. Support/recovery/trust

- [ ] Каждый case имеет order_id, owner, priority, next update, resolution.
- [ ] Контекст не требуется повторять клиенту между каналами.
- [ ] P1/P2 SLA и backlog-age thresholds утверждены.
- [ ] Compensation/refund decisions имеют policy/reason/approver/ledger.
- [ ] Проверены реальные case samples, включая негативные outcomes.
- [ ] Recovery закрывается только после customer/money/data closure.

## H. SOP/incident/rollback

- [ ] SOP-01…20 имеют владельцев и статусы.
- [ ] Критические SOP approved и drilled.
- [ ] Kill switch реально доступен on-call, а не только описан.
- [ ] Intake, dispatch и gated money actions можно остановить раздельно.
- [ ] Incident communication не содержит неподтверждённых обещаний.
- [ ] Restart checklist требует owner sign-off.

## I. Runtime/Graphify evidence

- [ ] Graphify обновлён и источники разделены EXTRACTED/SERVER/INFERRED/PLANNED/GAP.
- [ ] Наличие модулей Order/Dispatch/Customer Account/Payout подтверждено кодом, но runtime readiness проверена отдельно.
- [ ] Выполнен read-only reality audit routes/controllers/models/services/jobs/webhooks/state machines.
- [ ] Проведён end-to-end pilot smoke с evidence на каждый handoff.
- [ ] Observability/alerts проверены fault injection, а не screenshot.

## J. Первое решение

- [ ] Все hard-gate scorecard строки имеют current value, source, freshness и owner.
- [ ] Нет UNKNOWN/STALE/MISSING в hard gates.
- [ ] Открытые incidents/CAPA закрыты доказательствами.
- [ ] CFO подписал reconciliation и economics.
- [ ] Safety owner подписал worker/dispatch readiness.
- [ ] Support owner подписал recovery readiness.
- [ ] Operations Manager подписал capacity/reliability.
- [ ] Владелец подписал точный scope, cap, expiry и rollback.

**Если хотя бы один последний пункт не выполнен: `NO-GO — SCALE BLOCKED`.**

---

## Graphify / evidence note

Источник проверки: `C:\Users\New\Desktop\ВАЖНО!\graphify-out\graph.json`. Граф подтвердил наличие перечисленных document/code entities; в этой работе не проводились live server/browser/payment/payout операции. Поэтому runtime, финансовая корректность, capacity и качество остаются REQUIRED EVIDENCE, а не verified readiness.
