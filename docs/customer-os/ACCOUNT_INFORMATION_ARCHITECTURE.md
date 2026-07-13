# BiKuBe Customer OS — Information Architecture

Status: implementation baseline
Principle: action-first, evidence-backed, no fake availability, ETA, GPS, payment, reward, rating, savings or support promises.

## Navigation model

### Primary sidebar
1. Overview — current priority, active order/support/document, recent activity.
2. Orders — all customer orders, lifecycle, proofs and customer decisions.
3. Billing documents — issued customer documents only; no fake wallet or saved cards.
4. Support — customer-visible requests, new request, public thread.

### Primary action
- New order — visually separated CTA to the public scenario/catalog entry point, never styled as a passive navigation page.

### Account
1. Profile — account identity and the hub for account management.
2. Notifications — persisted in-account notifications only.
3. Rewards — read-only/inactive unless real records and enabled capabilities exist.

Settings and Security are child areas of Profile rather than disconnected top-level navigation sections.
The ambiguous Delivery shortcut is removed. Service entry points belong to the New order/catalog flow.

### Mobile bottom navigation
1. Overview
2. Orders
3. New order (primary central action)
4. Support
5. Account/Profile

## Screen contract

| Screen | Primary job | Required content | Honest fallback |
|---|---|---|---|
| Overview | Tell the customer what needs attention now | priority card, active order/support/document, recent orders, quick actions | useful empty state and New order CTA |
| Orders | Truth centre for service requests | filters, localized states, next action, order detail, proof decision | no order state with catalog CTA |
| Order detail | Explain current lifecycle and customer action | status, next action, summary, timeline, payment truth, proofs, support | no ETA/map unless eligible real tracking exists |
| Billing | Show financial documents | issued documents and evidence-backed state | no documents; no saved-card/provider claims |
| Support | Resolve customer problems | request list/create/public thread, related owned order | no tickets; clear new request action |
| Profile | Identify and manage the account | avatar/identity, editable name, email truth, phone limitation, language, member date, account-area shortcuts | support-assisted verified contact change |
| Settings | Preferences | locale control and only implemented communication preferences | unavailable external delivery settings described honestly |
| Security | Protect account | password change, current limitations, privacy links | 2FA/session/export/delete marked unavailable with support path |
| Notifications | Review recorded updates | unread/read account notifications | no recorded updates |
| Rewards | Inspect real loyalty records | inactive state and real records only | no balance, benefit or savings fabrication |

## Profile composition

Desktop uses a 12-column responsive canvas instead of a 560px island:
- 8 columns: identity hero and compact name editor.
- 4 columns: Account management shortcuts (Settings, Security, Notifications).
- Full width: Contact information and account/privacy assistance.

The primary save button is content-width, not stretched. Read-only fields look intentionally read-only, not broken inputs.

## Visual rules

- Preserve BiKuBe dark navy + lime system.
- Use lime only for the primary action/current state, not every surface.
- Use decorative imagery only for atmosphere or service category recognition; it must not imply a real order, ETA, route, courier, balance or availability.
- Motion is subtle, CSS-first, and disabled by `prefers-reduced-motion`.
- 44px targets, visible focus, semantic headings and 200% zoom resilience.

## Delivery phases

### Now
- Navigation simplification.
- Profile hub reconstruction.
- Dashboard composition polish using current controller data.
- RU/NB/EN/UK parity and focused contract tests.

### Next (requires verified domain support)
- Saved addresses and address verification.
- Verified phone-change flow.
- Communication preference persistence.
- Device/session management and 2FA.

### Later (separate owner/legal/provider approval)
- Saved payment methods/provider wallet.
- Active rewards/referrals.
- Push notifications.
- Authenticated offline data.
- Native Android/iOS packaging and store release.
