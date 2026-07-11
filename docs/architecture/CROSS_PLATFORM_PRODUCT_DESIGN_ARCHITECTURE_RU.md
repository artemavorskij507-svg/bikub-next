# BiKuBe: кроссплатформенная продуктовая и дизайн-архитектура

**Статус:** proposed / specification only — реализация не заявляется
**Цель:** ясность и надёжность уровня ведущих grocery/delivery-продуктов без копирования их визуального языка или функций.
**Поверхности:** Customer — responsive web, iOS, Android; Worker — только iOS/Android; Admin, Partner, Ops — только web.

## 1. Проверенная исходная реальность и границы

Инспекция локального Laravel-проекта (`Desktop/bikube-next`) подтверждает Laravel 13.8, Filament 5, Fortify, Sanctum 4.3, Horizon, Reverb, WebPush, Postgres/Redis-основание. Но наличие пакета не означает готовую capability:

- `routes/api.php` сейчас содержит только webhook Vipps MobilePay; versioned Customer/Worker API отсутствует.
- Sanctum установлен, но scope/ability-модель мобильных клиентов не спроектирована.
- WebPush и таблица подписок имеются; VAPID отмечен приложением как требующий настройки. Это не APNs/FCM mobile push.
- Reverb установлен, но production broadcasting отдельно не подтверждён.
- Основные Customer/Worker действия являются web routes с session auth/CSRF и Blade/Livewire-контроллерами.
- Worker web уже имеет явные переходы заказа, presence и location pings; это не доказывает offline-safe API или фоновые геолокационные права.

**Архитектурный вывод:** мобильные приложения нельзя честно начинать как thin UI над существующими web endpoints. Сначала нужен стабильный API/domain contract слой. Filament/Livewire остаются web delivery adapters для Admin/Partner/Ops и не становятся мобильным API.

## 2. Product topology

```text
Shared domain language + semantic tokens + API schemas
          │
   ┌──────┴─────────┐
Customer OS       Worker OS
web/iOS/Android   iOS/Android only
   │                  │
   └────── API v1 / auth / events / media ──────┐
                                                │
Laravel modular monolith: Customer, Order, Dispatch, Worker,
Support, Billing/Payment, Notification, Location policy
                                                │
Postgres (truth/audit) · Redis (queue/cache/ephemeral) · object media

Admin / Partner / Ops web → Filament/Livewire → same application services
```

Правило зависимостей: экраны не кодируют допустимые переходы. Laravel application services являются владельцем authorization, state machine, idempotency, price/order snapshots и audit. Все клиенты лишь визуализируют server-provided capabilities (`allowed_actions`).

## 3. Композиционная система

### Иерархия, баланс, ритм, плотность

1. На экране один главный вопрос и один primary action. Срочное состояние заказа важнее промо и discovery.
2. Визуальный вес строится через размер, контраст и пространство, не через множество цветов/теней.
3. Ритм — 4 px base grid; основной вертикальный шаг 8 px. Группы: 8/12; секции: 16/24; крупные разделы: 32/48.
4. Customer density: comfortable, карточки и изображения; Worker density: compact-but-glanceable, минимум декоративности, крупный статус/следующее действие.
5. Контентные контейнеры web: mobile 16 px gutters; tablet 24 px; desktop 32 px, reading max 720 px, commerce grid max 1280 px. Не растягивать строки и формы на всю ширину.
6. Асимметрия допустима для фокуса, но сумма визуального веса должна быть сбалансирована: крупный map/media region компенсируется компактной action sheet, не второй конкурирующей панелью.

### Focus и navigation

- Customer mobile: 4–5 native bottom tabs максимум: Home, Browse/Search, Orders, Account; Cart — contextual badge/action, а не обязательная вкладка. Checkout — линейный stack, tab bar скрывается.
- Worker: map/task-first; bottom navigation максимум Tasks, Activity, Account, но во время active job заменяется фиксированным workflow action region.
- iOS: NavigationStack semantics, swipe-back только когда это не отменяет транзакцию; system sheets, share sheet, Apple Maps chooser.
- Android: predictive back, Material navigation semantics, system permission patterns, intent chooser/maps; hardware/system back никогда не выполняет destructive action молча.
- Web: URL-addressable routes, browser back/forward, keyboard-first, breadcrumbs на глубоких desktop flows. Не имитировать tab bar на desktop.
- Bottom sheet используется для краткого выбора/контекста поверх карты или списка. Long form, юридический текст, сложная ошибка и multi-step checkout получают отдельный экран. Sheet имеет handle, заголовок, явный close/back, три snap points только если каждый полезен.

### Safe areas и thumb zones

- Insets — platform values, не hardcode: top, bottom/home indicator, keyboard, cutout, landscape.
- Primary mobile action располагается в нижней комфортной зоне, но выше `safe-area + 8/12 px`; минимальная цель 44×44 pt iOS / 48×48 dp Android, расстояние между опасными действиями ≥8 px.
- Верхние углы — только редкие/secondary actions. Destructive действие отделено и требует confirmation с последствиями.
- Sticky CTA не перекрывает последний контент: scroll padding равен высоте action region + safe inset.

## 4. Shared design tokens

Токены имеют три слоя: **primitive → semantic → component**. В кодовые базы экспортируются из одного versioned source (например, Tokens Studio/W3C DTCG JSON) в CSS variables, Swift assets, Android resources/Compose и выбранный cross-platform runtime.

```yaml
primitive:
  color.brand.lime: "#c8ff00"
  color.navy.950: "#06111e"
  color.navy.900: "#0a1b2c"
  space: [0, 4, 8, 12, 16, 24, 32, 48, 64]
  radius: {sm: 8, md: 12, lg: 16, sheet: 24, pill: 999}
  type.size: {xs: 12, sm: 14, body: 16, title: 20, h2: 24, h1: 32}
semantic:
  surface: {canvas, raised, overlay, inverse}
  content: {primary, secondary, disabled, inverse}
  action: {primary, secondary, destructive}
  status: {info, success, warning, danger, neutral}
  border: {subtle, strong, focus}
component:
  button: {height-sm: 40, height-md: 48, height-lg: 56}
  mobile-action-region: {min-height: 72}
  sheet: {radius-top: 24, scrim-opacity: 0.48}
```

`#c8ff00` — brand/action accent, не универсальный success. Status всегда кодируется icon + label + color. Dark/light/high-contrast themes проверяются отдельно; system theme поддерживается. Inter допустим на web, но mobile body может использовать San Francisco/Roboto для native metrics; бренд сохраняется токенами, а не насильственной одинаковостью шрифта.

## 5. Shared domain contracts

Единый versioned vocabulary, не общий UI-код любой ценой:

- `OrderSummary`, `OrderDetail`, `OrderStatus`, `OrderStatusEvent`;
- `Money {amount_minor, currency}` — никаких float;
- `AddressSnapshot {formatted, components, lat?, lng?, pin_source, instructions}`;
- `Serviceability {status, reason_code, checked_at}`;
- `TimeWindow {start, end, timezone}`;
- `Quote {id, version, expires_at, lines, total, assumptions}`;
- `PaymentState` отдельно от `OrderStatus`;
- `WorkerAssignment`, `WorkerMilestone`, `CompletionProof`;
- `LocationFix {lat,lng,accuracy_m,captured_at,received_at,source}`;
- `AllowedAction {code, expires_at?, reason_if_unavailable?}`;
- `ProblemDetails {type,title,status,code,detail,field_errors,retryable,correlation_id}`.

OpenAPI 3.1 — source of truth для request/response; generated typed clients; consumer contract tests. State/status не переводится в transport contract — клиент переводит stable code. Все даты ISO-8601 + timezone; IDs opaque strings; pagination cursor-based; media upload через signed URLs/explicit limits.

## 6. Customer: карта экранов и компонентов

| Узел | Экран | Главные компоненты | Обязательные состояния |
|---|---|---|---|
| Entry | Launch/deep link, locale, auth | serviceability prompt, sign-in/passkey/OTP policy, legal consent | loading, offline cached shell, maintenance, unsupported version |
| Home | адрес + доступные сервисы | address switcher, active-order card, service/category rails, support entry | unserviceable, closed/capacity unavailable, no active order |
| Browse | category/list/search | search, filters, result cards, availability provenance | empty, partial load, stale catalog, retry |
| Item/service | detail/configuration | media, price provenance, options, quantity, policy | unavailable, quote needed, validation |
| Cart/request | draft summary | line items, address, slot if real, price/quote summary | conflict, expired quote, removed line, offline read-only |
| Checkout | address → fulfilment → review → payment | step title, editable summaries, terms, idempotent submit | processing, payment uncertain, recoverable error, success |
| Orders | active/history | status card/timeline, timestamp, allowed actions | empty, stale, archived |
| Order detail | source of post-checkout truth | status timeline, canonical address, worker/contact policy, receipt/billing, support | no assignment, assigned-no-fresh-GPS, stale GPS, proof pending, dispute |
| Support | tickets/create/detail | reason codes, attachment, ticket ID, SLA wording only if configured | upload retry, queued, closed + appeal path |
| Account | profile, addresses, notifications, privacy, billing docs | settings rows, sessions/devices, export/delete request | verification required, no docs, error |

Reusable Customer components: AppShell, WebHeader/MobileTabBar, AddressPicker, ServiceabilityBanner, ActiveOrderCard, CatalogCard, SearchField, MoneyLine, StatusBadge, Timeline, QuoteExpiry, InlineProblem, EmptyState, Skeleton, StickyActionRegion, ConfirmDialog, PermissionRationale, SupportEntry.

## 7. Worker: карта экранов и компонентов

| Узел | Экран | Главные компоненты | Обязательные состояния |
|---|---|---|---|
| Entry | secure sign-in/device check | auth, role/approval gate, version gate | not approved, session expired, offline with valid cached session |
| Availability | home/map/task list | online toggle, assignment inbox, connectivity strip | offline, location denied, no tasks, sync pending |
| Offer | assignment offer | route summary, pickup/dropoff, compensation only if verified, timer from server | expired, withdrawn, accept conflict |
| Active task | map + bottom sheet | next milestone, addresses, contact policy, primary CTA | GPS unavailable/stale, map unavailable, server conflict |
| Pickup | arrival/pickup evidence | checklist, scan/photo only if required, issue action | partial upload, permission denied, item issue |
| Dropoff | arrival/completion proof | canonical address/instructions, proof capture, recipient flow | unsafe location, cannot contact, upload queued |
| Completion | submitted/receipt | immutable submission summary, server acknowledgement | pending sync, rejected proof, dispute |
| Tasks/activity | assigned/completed | filters, task cards, status | empty, pagination error |
| Support/safety | issue escalation | urgent/nonurgent split, ticket/call policy | no network, queued report |
| Account | profile, permissions, payout/compliance web-equivalent APIs | document status, notification/location settings | blocked/review pending; no invented approval |

Reusable Worker components: WorkerShell, ConnectivityStrip, AvailabilityToggle, AssignmentCard, MapCanvas, TaskBottomSheet, MilestoneStepper, PrimaryWorkflowAction, CanonicalAddressCard, FreshnessChip, RouteLauncher, ContactRelay, EvidenceCapture, UploadQueue, SyncConflictSheet, SafetyAction, Battery/GPS rationale.

Worker sheet contract: collapsed = current status + next CTA simultaneously visible; half = next steps/address; expanded = full task data. Map never hides the required textual address/instructions.

## 8. Offline, errors и consistency

### Customer

- Offline: cached home/order history may be readable with “данные от …”; create/edit/checkout/payment disabled unless endpoint explicitly supports queued mutation.
- Cart drafts may persist locally, but server revalidates availability, quote and serviceability on reconnect.
- Checkout/payment is never blindly replayed. `Idempotency-Key`, server operation status and payment reconciliation screen are mandatory.
- Error language: what happened, what remains safe, next action, correlation ID for support. Preserve form input.

### Worker

- Encrypted local store: current assignment, canonical snapshots, allowed workflow schema, pending evidence metadata; minimum necessary PII and expiry/remote logout policy.
- Queue only explicitly idempotent transitions. Each command has client command ID, assignment version, captured timestamp and retry policy.
- Preserve ordered milestone chain; conflict does not silently overwrite server. Show “обновить данные / открыть поддержку”.
- Evidence binaries use durable background upload, checksums and server acknowledgement. “Завершено” only after server acceptance, not local tap.
- Location buffer is bounded, consent/purpose-limited and transmitted only for eligible active assignment. No assignment or stale fix => no live marker/ETA claim.

Error taxonomy: validation 422, unauthenticated 401, forbidden 403, conflict/stale 409, rate limit 429, dependency unavailable 503, upgrade required explicit code. Retry only retryable network/5xx with jitter; never retry 4xx mutation automatically except refreshed auth according to policy.

## 9. Accessibility gate (WCAG 2.2 AA + native AT)

- Full Customer web checkout/order/support keyboard flow; no trap; skip links; semantic landmarks.
- VoiceOver and TalkBack E2E for Customer checkout/order problem and Worker accept→proof flow.
- Contrast ≥4.5:1 normal text, ≥3:1 large text/UI boundaries; color never sole signal.
- Text zoom 200% web; mobile Dynamic Type/font scaling without clipped CTA or inaccessible sheet.
- Logical focus after navigation, modal/sheet open/close, validation and async status update; live regions are restrained.
- Touch targets 44 pt/48 dp; landscape and one-handed reach audited.
- Reduced motion; no essential parallax; animation does not block action.
- Maps have equivalent textual route/address/status. Camera/location permissions have manual or operational fallback where possible.
- Norwegian Bokmål launch copy reviewed in context; numbers, dates, currency and address pronunciation tested.

## 10. Framework decision after backend inspection

### Options matrix

| Option | Fit | Strength | Cost/risk | Verdict now |
|---|---|---|---|---|
| PWA/Livewire | Customer responsive web, low-cost discovery | reuse web delivery, instant deploy | weak reliable background location/upload, iOS push/platform limits, cannot meet robust Worker requirements | keep for Customer web; **not Worker primary app** |
| Flutter | greenfield iOS+Android, highly unified custom UI | consistent rendering, one mobile team | Dart stack, more effort for truly native behavior/accessibility, separate from existing JS/PHP skills | viable, but not default without team evidence |
| React Native | API-first iOS+Android plus native escape hatches | TypeScript ecosystem, native nav/modules, incremental platform-specific components | dependency/native module discipline; does not reuse Livewire UI | **recommended mobile default, conditional** |
| Native Swift+Kotlin | maximum background/location/camera/native quality | best platform fidelity and failure control | two teams/codebases, highest cost/time | choose if Worker reliability/regulatory needs and staffing justify it |

### Proposed ADR

**Customer web:** retain responsive Laravel/Livewire where it already works, but move domain interactions behind the same application services/API contracts.
**Customer iOS/Android + Worker iOS/Android:** conditionally select **React Native with TypeScript, native navigation and explicit native modules**, sharing domain client/types/tokens—not screen layouts—with web. Customer and Worker should be separate app targets/products; shared packages may include contracts, networking, auth, observability and tokens.
**Admin/Partner/Ops:** Filament/Livewire web only.

This is a recommendation, not implementation approval. Final selection gate requires: named team competency, 2-week spikes for background location, background evidence upload, push/deep links, VoiceOver/TalkBack, encrypted storage and cold-start; identical native spike if RN fails any critical Worker scenario. Choose native if RN cannot pass these gates without brittle packages. Flutter only wins if the staffed team is demonstrably stronger in Flutter and passes the same native-behavior gates. A single universal PWA is rejected.

## 11. Backend/API prerequisites

1. `/api/v1` OpenAPI 3.1 contracts for auth, profile, serviceability, catalog/services, drafts/quotes, orders, order timeline, support, billing docs; Worker assignment/transition/evidence/presence/location.
2. Application-service reuse between web controllers and API controllers; no duplicated state rules.
3. Sanctum mobile token lifecycle: abilities per Customer/Worker/device, short-lived access strategy or documented personal-token alternative, rotation/revocation, secure device registration, rate limits, 2FA/step-up policy. Cookie/CSRF remains web-only.
4. APNs + FCM provider and device-token registry with platform/environment/app/user/device, rotation, logout deletion, notification preferences. WebPush remains separate. Push payload is a hint; app refetches authorized state.
5. Deep-link/universal-link/app-link verification, notification dedupe and inbox/read model.
6. Idempotency store and operation-status endpoint; optimistic concurrency (`version`/ETag), canonical Problem Details, correlation IDs.
7. Signed media uploads, limits/MIME/virus policy, resumable/background strategy, checksum and processing status.
8. Offline sync contract: queueable command allowlist, command IDs, expiry, ordering, conflict response, tombstones and cache TTL.
9. Location ingestion policy: assignment authorization, freshness/accuracy, rate/battery limits, retention, consent/audit; never infer “live” from old pings.
10. Reverb event contract only after production setup, authorization and reconnect/order-gap strategy. Polling/refetch remains correctness fallback.
11. Observability: API latency/error SLIs, push delivery/open metrics without sensitive payloads, sync backlog, evidence failures, payment/order reconciliation, audit events.
12. Versioning/deprecation/min-supported-app response and remote kill switch per capability.

## 12. No-fake blocks

Release UI must hard-block or honestly downgrade when backend truth is absent:

- no live ETA, moving courier dot or “в пути рядом” without assignment + fresh, accurate coordinates + timestamp/source;
- no real-time stock/availability badge without retailer feed/reservation and provenance;
- no substitution controls unless order/item schema and fulfilment workflow enforce them;
- no automatic refund, refund date or “деньги возвращены” without payment-provider operation, ledger/status and reconciliation;
- no rewards, balance, promo eligibility or savings unless verified, enabled backend source of truth exists;
- no compensation/payout amount in Worker UI unless authoritative settlement contract supplies it;
- no “заказ завершён” on local action before server accepts proof/state transition;
- no “push включён” from permission alone—device token registration and provider delivery readiness required;
- no offline success toast for queued mutation; label “сохранено на устройстве / ожидает отправки”;
- no exact support SLA, capacity, service zone or legal entity detail unless configured and owner-verified.

Permitted fallback: explicit state (“геопозиция недоступна”, “проверяем оплату”, “данные обновлены 12:41”), timestamp, retry/support path. Skeletons only during real loading, never as perpetual camouflage.

## 13. Acceptance gates

### Customer gate

- [ ] Every screen in map has loading/empty/offline/error/stale/permission/session-expired variants as applicable.
- [ ] Responsive proof at 320, 375, 768, 1024, 1440 px; no horizontal scroll; browser navigation works.
- [ ] iOS safe areas/Dynamic Type/VoiceOver and Android insets/font scaling/TalkBack/predictive back pass.
- [ ] Address shown to Customer equals immutable order snapshot consumed by Worker.
- [ ] Double submit/reconnect cannot duplicate order or payment; uncertain payment has recovery screen.
- [ ] Status/price/availability provenance and timestamps are visible; no forbidden claims.
- [ ] Complete keyboard E2E: browse/request→checkout→order→support; WCAG 2.2 AA audit has no critical blocker.
- [ ] Push opt-in is contextual, denial is nonblocking, deep link resolves correct authorized order.
- [ ] Contract tests against OpenAPI and stale-client compatibility pass.
- [ ] Norwegian copy, legal links, privacy/export/delete and analytics consent are owner/legal reviewed.

### Worker gate

- [ ] Real-device matrix covers current supported iOS/Android, small screen, notch, landscape, low battery/data saver.
- [ ] Offer race returns one server winner; withdrawn/expired offer cannot appear accepted.
- [ ] Active assignment survives app kill/restart; next action and canonical address recover safely.
- [ ] Offline queued milestones preserve order/idempotency; conflict is explicit; local tap never fakes completion.
- [ ] Background evidence upload resumes; checksum/server acknowledgement proven; partial upload visible.
- [ ] Location denied/stale/no-assignment states behave truthfully; battery and privacy limits pass.
- [ ] Map outage still permits textual task execution and external native navigation.
- [ ] VoiceOver/TalkBack can complete accept→pickup→dropoff→proof; all actions reachable in thumb zone.
- [ ] Push cold start, foreground, duplicate, revoked assignment and logout token tests pass.
- [ ] Security: encrypted storage, minimal PII, screenshot/log redaction policy, remote revoke/session expiry verified.
- [ ] Safety/support remains reachable from every active milestone and yields durable ticket/reference.

### Architecture release gate

No mobile build begins beyond spikes until API/auth/push/offline owners, OpenAPI draft, state/action matrix, privacy retention, observability and rollout/rollback are approved. “Package installed”, mock response, design prototype or passing happy path is not production evidence.

## 14. Implementation sequence (не утверждение о реализации)

0. Owner confirms launch scope and forbidden claims.
1. Freeze domain language/state/action matrices and design-token source.
2. Extract Laravel application services; author OpenAPI/Problem Details/idempotency/auth model.
3. Build API contract test harness and push/device/offline foundations.
4. Run RN vs native critical Worker spikes; record ADR.
5. Customer vertical slice: auth → serviceability → order detail/support.
6. Worker vertical slice: assignment → one milestone → evidence sync under network loss.
7. Accessibility/security/privacy/real-device gates, then staged internal distribution.
8. Only capabilities with verified backend evidence are enabled by feature flag.
