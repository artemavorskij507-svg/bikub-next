# BiKuBe Client Account — Product Blueprint (Phase B)

**Date:** 2026-07-05 · **Basis:** Phase A audit (`CLIENT_ACCOUNT_APP_AUDIT.md`) + browser walkthroughs with test client `keks@admin.no`.
**Status legend:** ✅ live & verified · 🟡 live, needs work · ⬜ not built · 🚫 deliberately blocked until owner approval.

## 1. Target client account structure (current → target)

| Section | Route | Status | Notes |
|---|---|---|---|
| Dashboard | `/account` | ✅ | Hero, active order, stats, recent orders, notifications preview, trust panel, quick actions |
| Orders list | `/account/orders` | ✅ | Cards + human statuses |
| Order detail | `/account/orders/{id}` | ✅ | Command panel, timeline (Создан→…→Завершён), honest GPS gating, payment state |
| Quote accept/decline | `/account/orders/{id}` (manual-quote) | ✅ | Manual-quote flow, no auto pricing |
| Payment reservation | `/account/orders/{id}/manual-quote/payment` | 🚫 gated | Reserve-only; capture stays manual/owner-approved |
| Billing / receipts | `/account/billing` | ✅ | Documents list, honest "no auto charge" copy |
| Support | `/account/support` | ✅ | Tickets, create, reply |
| Notifications | `/account/notifications` | ✅ new | Real `notifications` table; empty state; mark-read. **Gap: nothing emits customer notifications yet** |
| Profile | `/account/profile` | ✅ new | Read-only + support escalation. **Gap: self-service edit not wired (Fortify action not bound)** |
| Settings | `/account/settings` | ✅ new | Working locale switcher (session-persisted, verified) |
| Security | `/account/security` | ✅ new | Honest "2FA/password change not available yet" |
| Legal | `/legal/privacy`, `/legal/terms` | ✅ | Full document treatment, shared `_shell` partial |
| Wallet | — | ⬜ | Do NOT build until payment capture model is owner-approved; billing covers receipts |
| Addresses book | — | ⬜ | Candidate post-pilot; orders carry addresses per-request today |

## 2. Client flows (as verified in browser)

1. **Order request:** `/services/delivery` → category page → `/services/delivery-bulky/request` form (validated: required fields block empty submit) → confirmation page. Honest copy: "Not a paid booking yet", blocked-goods checklist, manual-review notice.
2. **Quote:** dispatcher issues manual quote → client accepts/declines on order page → (gated) card reservation, hold only.
3. **Tracking:** order detail timeline; live GPS only from real `WorkerLocationPing` — no fake ETA/route (verified on ORD-1782487996-6464).
4. **Completion:** proof submitted by worker → client confirms or disputes → dispute creates support ticket. Charge only after owner approval.
5. **Support:** create ticket (general or from order) → replies visible with `customer_visible` scoping.

## 3. Data map (models actually backing the LK)

`User` (locale, Notifiable) · `Order` (customer_id scoping everywhere) · `OrderEvent` (timeline) · `ManualQuote` · `PaymentRecord` (reserve-only states) · `BillingDocument` · `SupportTicket`/messages · `WorkerLocationPing` (real GPS only) · `CompletionProof` · `notifications` (DB channel, currently unfed).

## 4. States inventory

- **Empty:** dashboard (no orders), billing (no documents), notifications (built this phase), orders list — ✅ present.
- **Loading:** page-level only; no skeletons yet (server-rendered Blade — low priority) — 🟡.
- **Error:** form validation (native + server), flash messages in shell — ✅; global 4xx/5xx pages default Laravel — 🟡 candidate for branding.
- **Blocked/gated:** payment reservation blockers list rendered on payment page — ✅.

## 5. Permissions & security model (verified)

- All `/account/*` behind `auth` middleware (302 verified unauthenticated).
- Ownership: controllers scope by `customer_id` / `$request->user()` (spot-checked Billing `owned()`, Notifications, order policies).
- Raw internal wording removed from customer surfaces this phase (capture/dispatch/settlement).
- Webhook `/api/webhooks/resend` Svix-signature-enforced (401 unsigned, verified twice after concurrent-session regression).

## 6. Email events (target map)

Transport: ✅ Resend SMTP, domain bikube.cloud verified (SPF/DKIM), external delivery confirmed. Webhook logs delivery/bounce.
**Existing senders:** support-ticket notifications (6), worker onboarding mail (1). **Missing (build order):**
1. Order received confirmation (to customer) — on order request stored.
2. Quote ready (customer) — on manual quote issued.
3. Order status changed / completed (customer).
4. Completion confirmation request (customer).
5. Welcome/verify email (uses built-in verification routes).
All must be queued (Horizon present), per-locale (nb/en/uk/ru), and log-mailer testable.

## 7. Analytics events (candidate, not implemented)

order_request_submitted, quote_accepted/declined, reservation_started/confirmed, completion_confirmed/disputed, support_ticket_created, notification_read. No analytics backend chosen — decide post-pilot (Pulse exists for ops metrics).

## 8. Mobile / PWA / app strategy

No native apps in repo (verified). Strategy: **PWA-first**:
1. ✅ (this phase) mobile bottom nav + safe-area in account shell.
2. ⬜ manifest.json + icons + theme-color (small, safe).
3. ⬜ service worker: offline shell + cache static assets only (no order data caching).
4. ⬜ install prompt on account pages.
5. Capacitor wrapper — only after pilot proves retention; store readiness later.

## 9. Release phases

- **P0 (done this phase):** broken pages fixed (delivery 500, homepage load, legal 404 regressions), 4 missing LK sections, nav dead-links, customer copy, legal pages redesign, email transport.
- **P1 (before first real customer):** customer order-lifecycle emails (§6), legal entity details in legal docs, lawyer/accountant review (blockers listed in terms §10), profile self-service via Fortify actions, feature tests for account routes.
- **P2 (pilot polish):** branded error pages, PWA manifest+SW, skeleton states, notification emitters for order events, uk/nb translations of `account_order.php` (currently Russian text in all locales).
- **P3 (post-pilot):** wallet (only with approved capture model), addresses book, analytics, Capacitor.

## 10. Open risks

1. **Concurrent-session file clobbering** — routes/web.php wiped twice today by parallel agent session working from stale copies; both times restored+committed. Process fix needed: one writer per file area, commit early.
2. **Branch never pushed** — `main` is 140+ commits ahead of origin with no remote backup; VPS is the single copy.
3. Fortify profile/password/2FA routes registered but actions unbound — dead infrastructure; either bind actions (P1) or keep honest placeholders (current state).
