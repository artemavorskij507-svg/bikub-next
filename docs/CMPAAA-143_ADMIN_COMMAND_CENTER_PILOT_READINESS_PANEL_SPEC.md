# CMPAAA-143 Admin Command Center Pilot Readiness Panel Spec

Date: 2026-06-18
Scope: design only. No production code change is approved by this document.

## 1. Purpose

Add a pilot readiness panel to `/admin` so the operator can start the day with a truthful Narvik/Ballangen pilot view:

- real order, dispatch, worker, support and finance blockers;
- explicit disabled/setup states for payment, payout, GPS and external communications;
- no fake KPIs, fake ETA, fake GPS, fake ratings, fake worker readiness or fake payment readiness;
- links into the existing Admin OS modules without creating new operational state transitions.

This panel belongs on the existing Filament dashboard implemented by:

- `app/Filament/Pages/Dashboard.php`
- `resources/views/filament/pages/dashboard.blade.php`
- `resources/css/filament/admin/theme.css`

## 2. Current Evidence

The current dashboard already has:

- `getBusinessSnapshot()` with persisted model counts for orders, dispatch, workers, support, finance, services and customers.
- `getOrderPipeline()` with persisted order lifecycle counts.
- `getDeliveryCorridor()` with honest delivery path blockers.
- `getLaunchReadiness()` with business-area readiness rows.
- Blade sections for snapshot cards, order pipeline, delivery corridor, launch blockers and readiness table.

The remaining CMPAAA-010 P0-02 gap is not a new top-level page. It is a focused pilot readiness panel and WIP/decision rail inside the existing Command Center.

## 3. Proposed Panel Contract

Panel title:

`Narvik / Ballangen pilot readiness`

Panel sections:

| Section | Backing source | Display rule |
| --- | --- | --- |
| Intake | `Order` submitted/accepted counts and route existence | Show real count or "No real pilot requests yet". |
| Dispatch | `DispatchEngine::listUnassignedOrders()` and assignment relation counts | Show waiting/unassigned counts only from persisted orders. |
| Workers | `WorkerProfile`, `WorkerAvailability`, `WorkerDocument` | Distinguish approved workers, online/available workers and pending documents. |
| Support | `SupportTicket` unresolved count | Show real open support load. |
| Finance | `BillingDocument`, `PaymentRecord`, provider route/status labels | Always label external provider as disabled/blocked until verified. |
| GPS / proof | route existence plus hard-coded blocker until mobile HTTPS proof is validated | Never imply real GPS readiness from route existence alone. |

Primary CTA links should reuse existing routes only:

- `filament.admin.pages.orders-hub`
- `filament.admin.pages.dispatch-center`
- `filament.admin.pages.people-workforce`
- `filament.admin.pages.finance-control`
- `filament.admin.pages.support-center`
- `filament.admin.pages.live-operations-map`
- `filament.admin.pages.system-security`

Missing routes must render disabled controls with an exact blocker, not broken links.

## 4. WIP And Owner Decision Rail

Add a compact side rail next to the pilot panel:

| Item | Source | Label |
| --- | --- | --- |
| Active pilot WIP | static policy label for now | "WIP limit: 1 active implementation issue" |
| Payment decision | provider readiness/service status if available, otherwise static blocker | "Owner approval required before provider activation" |
| Worker activation | worker approval/document counts | "Manual review required before paid assignments" |
| Public launch | Site Builder/public route status only if already available | "Owner approval required before publishing pilot claims" |

This rail is advisory and must not create tasks, users, orders, provider settings, payment states, payout states or evidence states.

## 5. RBAC Visibility

Use current dashboard access rules. The panel can be visible to the same operational roles already allowed into the dashboard:

- `super_admin`
- `owner`
- `admin`
- `dispatcher`
- `finance`
- `support`
- `content_manager`
- `workforce_manager`
- `security_manager`
- reviewer roles currently allowed by `Dashboard::canAccess()`

If role-specific hiding is later required, use a follow-up design. Do not add new permissions in this task.

## 6. No-Fake-Claim Rules

The panel must not display:

- simulated payment readiness;
- simulated payout readiness;
- simulated GPS or map markers;
- fake ETA;
- fake ratings/reviews;
- fake partner count;
- fake worker availability;
- fake completion proof;
- fake production readiness.

Allowed labels:

- "No real pilot requests yet"
- "Payment provider disabled"
- "Payout provider disabled"
- "GPS requires mobile HTTPS proof"
- "Worker approval/manual review required"
- "ETA after dispatcher confirms"
- "Owner approval required before publishing"

## 7. Implementation Shape After Approval

Minimal code change:

1. Add `getPilotReadinessPanel()` to `app/Filament/Pages/Dashboard.php`.
2. Add one Blade section in `resources/views/filament/pages/dashboard.blade.php`.
3. Reuse existing CSS classes where possible; add small CSS only if the existing grid/panel classes cannot fit the layout.
4. Do not add migrations, seeders, new routes, provider settings or state-changing actions.

Suggested return shape:

```php
[
    'cards' => [
        ['area' => 'Intake', 'value' => 0, 'status' => 'setup', 'detail' => 'No real pilot requests yet.', 'url' => '...'],
    ],
    'decisions' => [
        ['label' => 'Payment decision', 'status' => 'owner approval required', 'detail' => 'Provider activation is blocked.'],
    ],
]
```

## 8. Acceptance Criteria

- Every numeric value comes from an existing model query/service call.
- Every route link is guarded by `Route::has()` or equivalent.
- Provider/GPS/worker states are labelled as setup/blocked unless backed by real production evidence.
- Empty states are explicit and honest.
- No database write, migration, seeding, package install, service restart or `.env` change is required.
- Validation after implementation includes `php -l`, relevant `route:list` grep, view clear/cache if Blade changed, smoke checks for `/` and `/admin` redirect/auth behavior, and fresh Laravel log tail.

## 9. Files Likely Affected

Implementation after owner approval should be limited to:

- `app/Filament/Pages/Dashboard.php`
- `resources/views/filament/pages/dashboard.blade.php`
- optionally `resources/css/filament/admin/theme.css`

## 10. Approval Gate

Owner approval required before code implementation:

YES

Reason: the change touches the production-facing admin dashboard. The current worktree also has existing tracked changes in `Dashboard.php`, so implementation must be coordinated to avoid overwriting unrelated work.
