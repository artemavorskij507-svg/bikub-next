# TREK Pattern Adoption Audit

Clean-room adoption audit for BiKuBe. TREK (github.com/mauriceboe/TREK, AGPL-3.0) is used only as an external product/architecture reference. No TREK code, assets, or file structure is copied. Every row below states TREK's confirmed public behavior, BiKuBe's actual current state (verified against source, not assumed), the real gap, and the independent decision for BiKuBe's own stack (Laravel + PostgreSQL + Redis + Reverb + Filament).

Terminology note: TREK's collaboration mechanism is **not** a proven CRDT/OT system. Confirmed-only vocabulary is used throughout this document: versioned events, idempotent commands, optimistic updates, server-authoritative state, conflict detection, offline mutation queue, retry/reconciliation. An earlier draft of this analysis (produced by an 18-member internal review panel) explicitly flagged "CRDT/OT" as an unverified overclaim; this section replaces that hedge with direct source citations against `github.com/mauriceboe/TREK` (main branch, fetched via GitHub API/raw content, not README-only).

## TREK confirmed mechanisms — exact source citations

- **No CRDT, no OT.** `client/src/sync/mutationQueue.ts` implements a plain offline mutation queue with explicit conflict *detection*, not automatic merge:
  - Idempotency key = mutation UUID (`mutationQueue.ts:86`, doc comment: "Returns the UUID (= idempotency key)").
  - Conflict resolution is a user-configurable strategy — `theirs`/`mine`/`ask` (`mutationQueue.ts:240` `getOfflinePrefs().conflictStrategy`; `:242-249` theirs-wins adopts the server's version and drops the local write; `:254-257` ask-strategy parks the mutation with `status: 'conflict'`).
  - Manual resolution API: `resolveKeepingLocal()` / `resolveKeepingServer()` re-queue or adopt the server entity (`mutationQueue.ts:350-369`).
  - Retry on transient/network error, abort-and-retry-next-trigger on failure (`mutationQueue.ts:106`, `:278`).
  - This is **server-authoritative state with client-side optimistic writes + explicit conflict surfacing**, exactly the vocabulary already adopted — not CRDT/OT.
- **Reconciliation**: `client/src/sync/tripSyncManager.ts:159` — a plain `reconcileTrips(trips: Trip[])` function, called from the sync-trigger paths at `:178` and `:223`. Not an event-sourcing framework; a straightforward reconcile-on-sync pass.
- **Realtime**: `client/src/hooks/useTripWebSocket.ts` (29 lines, read in full) is a plain pub/sub listener hook — `joinTrip`/`addListener`/`removeListener` from `client/src/api/websocket.ts`, reacting to named events like `collab:note:deleted`/`collab:note:updated` by re-fetching affected data (`:14-17`). No client-side merge logic lives in the WebSocket layer at all — the server pushes an event, the client reloads. This directly validates BiKuBe's Stage 1 approach (Reverb broadcasts a minimal versioned event, consumers refetch/re-render — no custom merge logic needed).
- **MCP** (`MCP.md`, read in full, 577 lines): a real, admin-gated addon — the `/mcp` endpoint returns 404 until an administrator enables it from Admin Panel → Addons (`MCP.md:27-29`). Auth is OAuth 2.1 with RFC 9728 (protected-resource metadata), RFC 7591 (dynamic client registration), RFC 8707 (audience-bound tokens) — not a bespoke scheme (`MCP.md:47-56`). Explicit, first-class distinction between **Resources (read-only)** and **Tools (read-write)** as separate sections of the spec (table of contents, `MCP.md:16-17`) — this is the exact "read-only first" pattern the internal review panel converged on independently, now confirmed to already be TREK's own real design, not a guess. Static API tokens are explicitly marked deprecated in favor of OAuth (`MCP.md:66`).
- **Offline storage**: `client/src/db/offlineDb.ts` (421 lines) — a Dexie (IndexedDB) wrapper; `client/src/sync/persistentStorage.ts`, `connectivity.ts`, `networkMode.ts`, `syncTriggers.ts` — connectivity/trigger plumbing around the queue above, not a novel protocol.

## BiKuBe current state (verified this session, exact citations)

- `app/Enums/OrderStatus.php` — a real state machine already exists: `Draft, Submitted, Accepted, InProgress, Completed, Cancelled`, with `allowedTransitions()` and `canTransitionTo()`.
- `app/Enums/PaymentStatus.php` — `NotRequired, Pending, Reserved, Paid, Failed, Refunded`.
- `order_events` table — an existing audit-trail table (`actor_type, actor_id, event_type, from_status, to_status, payload, note`).
- **No single source of order truth.** At least 5 independent computations of order state/next-action exist and can drift apart: `WorkerOrderWorkflowService::nextAction()`, `OrderHealthService::evaluate()`, `ManualQuoteReviewPresenter::present()`, `OrderBoard.php` bucketing, `WorkerCockpitController` inline recompute.
- Raw JSON is rendered directly in the Filament admin order view (`OrderResource.php:173-199`, four `Textarea` fields calling `json_encode(..., JSON_PRETTY_PRINT)` on `metadata.intake`, quote breakdown, lifecycle events, dispatch events).
- `laravel/reverb` is installed but **not wired**: no `routes/channels.php`, no `ShouldBroadcast` events, zero broadcast usage anywhere in `app/`.
- No order-lifecycle notifications exist (only customer-support notifications).
- `OrderCompletionProof` exists (submitted/accepted/disputed/rejected) but has no photo/file attachment column wired yet.
- No MCP/Hermes/AI-agent code exists anywhere — clean slate.
- No worker-facing PWA/offline layer exists (the customer-facing PWA is a separate, already in-progress parallel effort — not touched by this work).

## Gap matrix

| Механизм | Есть в TREK (confirmed) | Уже есть в BiKuBe | Реальный gap | Решение | Внедрять |
|---|---|---|---|---|---|
| Order workspace | Order detail page with timeline, line items, invoice, notes panel | Filament `OrderResource` form with raw-JSON textareas; no unified workspace | Да — no single professional order view; JSON dump replaces UX | Custom Filament page: Order Operations Workspace with structured Overview/Intake/Route/Worker/Timeline/Documents/Financials tabs, built from `OrderTruth` | **Да** |
| Order truth / state | Server-authoritative status, single read path | 5 independent state computations, real drift risk | Да — confirmed duplication (see citations above) | `OrderTruth` read model class, used everywhere; wraps existing `OrderStatus`/`PaymentStatus` enums, does not replace them | **Да** |
| Application commands | Named actions with validation | Partial — `OrderEngine`, `WorkerOrderWorkflowService`, `OrderCompletionService` already do real transitions, but not uniformly typed/idempotent | Частично — pattern exists, not fully consistent | Wrap existing services behind named command classes only where a real gap exists (idempotency, audit); do not rewrite what already works | **Частично** |
| Realtime | WebSocket sync of order/collab state | Reverb installed, zero wiring | Да | Wire versioned broadcast events (`OrderStatusChanged.v1` etc.) on private channels per order/customer/worker | **Да** |
| Timeline | Versioned event log per order | `order_events` table exists but not surfaced as a UI timeline, not broadcast | Да (surface + broadcast, not schema — schema already fits) | Timeline component reading `order_events`, broadcasting new rows via Reverb | **Да** |
| Documents/Proof | Document center per order | `OrderCompletionProof` (text-only) + separate `BillingDocument`, no photo storage | Да — no unified doc center, no photo evidence | Add `order_documents` polymorphic-light table + minimal Filament panel; do not touch `WorkerDocument` (unrelated worker-compliance concept) | **Да, minimal** |
| Financial breakdown | Full order economics view | Data exists across `OrderPriceQuote`, `PaymentRecord`, `WorkerSettlementEntry` but not unified into one read view | Да | Read-only Financial Breakdown panel inside Workspace, backend-computed only | **Да** |
| Checklists | Service-specific worker checklist | `WorkerCockpitController` has a hardcoded checklist array; `WorkerShoppingController` has its own separate `scan_status` vocabulary | Частично | Fold both into `OrderTruth`-driven checklist definitions per `task_type`; no new framework | **Частично** |
| Communication | Separate customer/worker/internal channels | Support tickets exist (`SupportTicket*`), no unified order-scoped hub | Частично | Out of scope this phase — support system already covers this reasonably; revisit only if a real complaint surfaces | **Нет (пока)** |
| Notifications | Event-driven notification matrix | Only support notifications exist; zero order-lifecycle notifications | Да | Add `Notifications/Orders/*` classes triggered from the same commands that already mutate state | **Да** |
| PWA / offline (customer) | Installable app, offline queue | Already actively being built by a parallel session (`feat(customer-os)` commits) | N/A | **Not touched — out of scope, avoid duplicate work** | **Нет (не наша зона)** |
| PWA / offline (worker) | Offline mutation queue for worker actions | Nothing exists | Да, but no confirmed connectivity problem in Narvik/Ballangen yet | Design only; implement behind a feature flag, default OFF, per master task's own instruction | **Подготовлено, выключено** |
| MCP | Read-only agent tool gateway, OAuth-scoped | Nothing exists | Да | Minimal read-only MCP gateway over `OrderTruth` and existing policies; deny-by-default; no write tools this phase | **Да, read-only only** |
| Plugin marketplace | Sandboxed third-party plugin registry | N/A — Laravel service providers already serve this role | Нет | Not needed — explicitly rejected per master task instruction | **Нет** |

## What is deliberately NOT implemented this phase, and why

- **Customer OS changes** — a parallel session is actively building the customer-facing React app/PWA/support surfaces right now (commits `e63f068`..`6c61848`). Touching this would collide with in-flight work. Out of scope.
- **Full 15-state order state machine from the master task brief** — BiKuBe's real state machine (`Draft/Submitted/Accepted/InProgress/Completed/Cancelled`) already exists and is used in production. Replacing it wholesale would be a large, risky, non-additive migration on live financial data. Instead: keep the existing enum as the system of record, layer richer sub-states (quote status, proof status, assignment status) as already-existing separate enums/tables, and unify their *presentation* via `OrderTruth` rather than collapsing everything into one giant status column.
- **Write-capable MCP tools** — no readiness gate passed yet (no dated P0 ownership, no idempotency-audited command layer for every mutation). Read-only only, per hard rule.
- **Worker offline mutation queue implementation** — designed and stubbed behind a feature flag, not activated, since no confirmed connectivity problem exists yet (matches master task's own instruction to leave this off by default).
- **Plugin marketplace** — explicitly rejected by the master task; Laravel's existing service-provider/Filament-navigation-group pattern already serves this role.
