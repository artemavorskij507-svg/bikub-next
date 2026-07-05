# BiKuBe Client Account/App — Production Readiness Audit (Phase A)

**Date:** 2026-07-05
**Scope:** Client-facing account (`account.*`) + public order flow. Read-only audit, no code changes made in this pass.
**Environment:** production VPS (185.230.64.8), domain bikube.cloud, branch `main`, HEAD `2be5964 fix(worker-onboarding): complete applicant login handoff UX`.

## 0. Repo/safety state (verified)

- `git branch --show-current`: `main`
- `git log -1 --oneline`: `2be5964 fix(worker-onboarding): complete applicant login handoff UX`
- Branch is **132 commits ahead of origin/main** (never pushed) — no `git pull` was or will be run.
- **Worktree is dirty**: 22 changed/untracked files, mostly pre-existing uncommitted work on the **worker partner contract flow** (`WorkerApplicantPortalController`, `WorkerOnboardingService`, `WorkerPartnerContractService`, `contract.blade.php`, `contract-snapshot.blade.php`, Filament WorkerApplications pages, lang files, dispatch-center view). This is **not our work** and per instructions was **not touched or committed**.
- Files modified by us today (prior task, email/SMS/DNS setup): `config/services.php`, `routes/api.php`, `routes/web.php`, new `app/Http/Controllers/Api/ResendWebhookController.php`.
- **Recommendation:** commit or stash the worker-contract dirty files before any further work touches adjacent areas (routes/web.php, Filament) — currently one accidental `git checkout -- .` away from losing accepted work.

## 1. Codebase inventory (verified via `php artisan route:list`, `find`)

| Item | Count |
|---|---|
| Routes total | 255 |
| Controllers | 37 |
| Models | 83 |
| Migrations | 69 |
| Filament Resources | 21 |
| Notifications | 6 (all under `Support/`) |
| Mailables | 1 (`WorkerOnboardingStatusMail`) |
| Policies | 20 |
| Tests | 6 |

**Gap found:** zero Notifications/Mailables exist for client order lifecycle (created/confirmed/status changed/completed) or client account events (welcome, password changed). All 6 existing notifications are support-ticket related. This is a real blocker for "Email setup" (section 7 of the task) beyond raw SMTP capability.

## 2. Client account (`account.*`) route/page inventory (verified)

| Route name | URI | Controller | View | HTTP (unauth) |
|---|---|---|---|---|
| account.dashboard | /account | AccountDashboardController | account/dashboard.blade.php | 302 → /login ✅ |
| account.billing.index | /account/billing | AccountBillingController | account/billing/index.blade.php | 302 → /login ✅ |
| account.billing.documents.show | /account/billing/documents/{id} | AccountBillingController | account/billing/show.blade.php | (auth-gated) |
| account.orders.index | /account/orders | AccountOrderController | account/orders/index.blade.php | 302 → /login ✅ |
| account.orders.show | /account/orders/{order} | AccountOrderController | account/orders/show.blade.php | (auth-gated) |
| account.orders.location | /account/orders/{order}/location | AccountOrderController | — | (auth-gated) |
| account.orders.manual-quote.payment.show | .../manual-quote/payment | AccountManualQuotePaymentController | account/orders/payment.blade.php | (auth-gated) |
| account.support.index | /account/support | AccountSupportController | support/index.blade.php (shared) | 302 → /login ✅ |
| account.support.create | /account/support/create | AccountSupportController | support/create.blade.php (shared) | (auth-gated) |
| account.support.show | /account/support/{ticket} | AccountSupportController | support/show.blade.php (shared) | (auth-gated) |

**Missing from client account entirely** (present for `worker.*` but not `account.*`):
- **Profile** page (worker has `worker.profile.index`, client has none — only a low-level `PUT user/profile-information` from Jetstream/Fortify with no dedicated page found in `account.*`)
- **Settings** page (language/notifications/privacy) — none found
- **Notifications** page/inbox — none found (worker has `worker.notifications.index`)
- **Wallet/Payments/Invoices** page — worker has `worker.wallet.index`; client only has `account.billing.*` (documents, not a wallet/balance view)

This directly matches gaps against your target blueprint section 4 (Profile, Settings, Notifications, Wallet) — **these sections do not exist yet for clients** and would be net-new builds, not fixes.

## 3. Public order flow (verified via curl)

- `/login` → 200, `/register` → 200
- `/services/{slug}/request` → order request form (public, pre-auth)
- `/order-requests/{orderNumber}/received` → confirmation page
- `/orders/{orderNumber}/status` → public status page (no login required — token/slug based presumably)
- Legal pages `/legal/privacy`, `/legal/terms` → **200** (fixed earlier this session, was a 500 route-not-found bug, unrelated to this task but confirmed still fixed)

## 4. Mobile / native app (verified — negative result)

Searched repo root for `android`, `ios`, `capacitor`, `expo`, `flutter` directories/config: **none found**. Only a doc filename match (`SECURITY_AUDIT_EXPORT_RETENTION_POLICY.md`), not an app.

**Honest conclusion: no native/wrapped mobile app exists in this repo.** BiKuBe today is a responsive Laravel Blade web app only. Recommended path per your own instructions: **PWA-first** (manifest + service worker + install prompt), defer Capacitor/React Native/Flutter to a later dedicated phase.

## 5. NOT verified in this pass (honest gaps)

- **Browser visual audit / screenshots** — not performed. This environment has SSH + curl only; no headless-browser/screenshot tool was available to me this session. HTTP status codes were checked (200/302 as expected), but no visual/console/network error inspection, no mobile/tablet viewport rendering was done. **Needs**: a Playwright/browser-capable run (e.g. via the `/run` skill or a browser tool) to produce actual screenshots and console/network logs — this is the single biggest gap before any UI/UX claims can be made.
- **Competitor benchmarking** (Wolt/Foodora/Bolt Food/etc.) — not done yet, requires web research pass.
- **Authenticated flow walkthrough** (actually logging in as a test client and clicking through order creation → tracking → history) — not done. No test client credentials were available/created this pass; creating one requires either an existing seeder/factory or registering a throwaway account (safe, no money involved) — needs your go-ahead since it touches the `users` table on production.
- **Filament admin pages** — inventoried (21 resources) but not opened/screenshotted.
- **Accessibility/performance scans** — not run (need Lighthouse or similar, not available via SSH-only access).

## 6. Quick wins identified (safe, not yet implemented)

1. Add client-facing Notifications/Mailables for order lifecycle events (order received, status changed, completed) — currently zero exist, so "Email setup" for client flow has nothing to send yet beyond raw SMTP transport.
2. Build the missing client Profile/Settings/Notifications pages (currently absent, not broken — net-new scope).
3. Commit/stash the dirty worker-contract files to protect that accepted work before further route/Filament edits land nearby.

## 7. Email config (verified, current state)

- `MAIL_MAILER=smtp` via Resend (`smtp.resend.com`), domain `bikube.cloud` verified (SPF+DKIM), tested send confirmed delivered to external inbox (Gmail) earlier this session.
- `MAIL_FROM_ADDRESS=noreply@bikube.cloud`, `MAIL_FROM_NAME=BiKuBe`.
- Webhook `POST /api/webhooks/resend` live, Svix-signature-verified, tested with valid+invalid signatures (200/401 respectively).
- **Gap**: no Mailables/Notifications wired to actual order/account events yet (see section 1/6).

## Next step proposal

Given the size of the full brief (Phases B–D, UI rebuild, tests, competitor research, mobile PWA strategy), I'd propose doing this as separate focused passes rather than one mega-change, starting with:
1. A real browser pass (screenshots + console/network errors) — needs a browser-capable tool, tell me if you want me to spawn that via an agent/skill.
2. Your go-ahead to create one throwaway test client account so I can walk the authenticated order flow end-to-end.


---

## UPDATE — Browser audit completed (Playwright + real Chrome, this session)

Ran a real headless-Chrome (Playwright) pass against `bikube.cloud`, 3 viewports (390×844 mobile, 820×1180 tablet, 1440×900 desktop), public pages + authenticated client flow (test account `keks@admin.no`, provided by user, no money involved). 28 page/viewport combinations captured with screenshots, console errors, network errors, and horizontal-overflow checks. Screenshots saved locally in the session scratchpad (not on production).

### Bugs found and FIXED this session

1. **`/services/delivery` → 500** on all viewports. Root cause: route `public.categories.delivery` called `PublicCmsController::deliveryCategory()`, which didn't exist (only `personalTaskCategory`/`movingCategory` wrappers existed, delivery's was missing). Fixed by adding the missing one-line wrapper method following the exact existing pattern (`return $this->servicePage('delivery', $seo);`). Verified: now returns 200. File: `app/Http/Controllers/PublicCmsController.php`. Backup kept at `/tmp/PublicCmsController.php.bak-*` on server.

2. **Homepage never finished loading** (`networkidle`/`load` timed out consistently, 15-20s+, across all viewports). Root cause: ~28 unoptimized homepage PNGs at 1.3–2.3 MB each (~50 MB total across `set1/` + `v2/` folders) — several banner/hero images had no compressed counterpart at all (category images already had good `.jpg` versions sitting unused next to them for *some* images, but banners/hero/`set1` images did not). Fixed via `pngquant --quality=60-80` in place (same filenames, zero blade/view changes needed). Result: ~50 MB → ~13.3 MB (3.7× smaller), visually no perceptible quality loss (screenshots compared before/after). Homepage now loads cleanly (200, no console errors, no overflow) on mobile/tablet/desktop. **Originals backed up** at `/tmp/bikube-image-backup/` on the server before compression (50 MB, not deleted).

### Bug found, NOT fixed (needs a decision)

3. **Dead sidebar links**: "Настройки" (Settings) and "Безопасность" (Security) in the client account sidebar are literally `href="#"` — no page exists behind them. "Уведомления" (Notifications) bell/nav item is mislabeled — it links to `account.support.index`, not a real notification inbox. File: `resources/views/layouts/account-shell.blade.php` lines 73–93. This confirms the earlier route-audit finding: **no dedicated Profile/Settings/Notifications pages exist for clients yet** — this is net-new UI + backend work (a real page + route + controller), not a one-line fix, so it wasn't done in this pass without your sign-off on scope.

### Verified good

- Client account pages (`account.dashboard`, `account.orders`, `account.support`, `account.billing`) all render **200**, zero console errors, zero network errors, no horizontal overflow, on both desktop and mobile, when authenticated with the test account.
- Login flow works end-to-end with the provided test credentials.
- Dashboard UX is more mature than the raw route list suggested: has active-order tracking widget, honest trust copy ("No fake tracking", "Payment reserved ≠ captured" — GPS/payment-capture correctly gated), quick-access tiles, recent orders, notifications feed, empty state for payments ("Платежей пока нет").
- Legal pages (privacy/terms, fixed earlier this session) render correctly at 200.
- Mobile layout (390px) has no overflow and readable typography on all pages tested.

### Still not verified (honest)

- Emoji-based nav icons (🔔⚙️🔒) rendered as empty boxes in my headless Linux Chrome — almost certainly a missing-emoji-font issue specific to this sandboxed test environment, not a real bug for actual users on Windows/Mac/Android/iOS browsers, but **not independently confirmed** on a real end-user device.
- Order creation flow, order tracking detail page, worker-side pages, Filament admin pages — not walked through yet.
- Accessibility scan, performance scan (Lighthouse-style), competitor benchmarking — not done.
