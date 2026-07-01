# CMPAAA-148 RBAC audit: normal users vs dev/debug tools

Date: 2026-06-18
Scope: read-only audit of Laravel routes, Filament panel access, custom admin endpoints, and dev/debug tools.

## Situation

The app has a role-gated Filament admin panel and Spatie permissions installed, but some custom `/admin/*` routes live outside Filament's panel route stack. Those routes must not rely on `auth` alone, because a normal authenticated customer account is not an admin operator.

The current worktree already contains unrelated/uncommitted changes, including RBAC files under `app/Policies/`, `config/permission.php`, and `config/filament-shield.php`. No runtime code was changed in this audit.

## Evidence checked

- `git status --short`
- `git log --oneline -5`
- `php artisan route:list`
- `routes/web.php`
- `app/Models/User.php`
- `app/Providers/Filament/AdminPanelProvider.php`
- `app/Http/Middleware/EnsureAdminOperator.php`
- `app/Http/Controllers/AdminLiveOperationsMapDataController.php`
- admin download/support/security controllers
- `config/log-viewer.php`
- `config/pulse.php`
- `config/filament-translation-manager.php`
- anonymous HTTP smoke checks for `/admin`, `/horizon`, `/pulse`, `/log-viewer`, and custom admin endpoints
- Spatie role/permission counts through read-only `php artisan tinker --execute`

## Findings

### High: live operations GPS data route is not restricted to admin roles

Route:

```php
Route::get('/admin/live-operations-map/data', AdminLiveOperationsMapDataController::class)
    ->middleware(['auth', 'admin.operator'])
    ->name('admin.live-operations-map.data');
```

`admin.operator` currently blocks only approved worker accounts:

```php
abort_if($request->user()?->workerProfile?->status === 'approved', 403, 'Worker accounts cannot access Admin Operations data.');
```

This means any authenticated non-worker account can pass the middleware. The controller returns worker names, emails, order numbers, assignment ids, GPS coordinates, zones, and timestamps.

Expected control: require a real admin/dispatch permission such as `admin.dispatch.view`, or require `canAccessPanel($adminPanel)` plus `admin.dispatch.view`.

### High: public site draft preview is admin-prefixed but only checks authentication

Route:

```php
Route::middleware('auth')->prefix('admin')->group(function () {
    Route::get('/public-site-preview/{page}', PublicSitePreviewController::class)->name('admin.public-site-preview');
});
```

Controller:

```php
abort_unless(auth()->check(), 403, 'Preview requires authentication.');
```

Any authenticated normal user can potentially preview draft CMS/Site Builder content by id. This is not catastrophic like payments or GPS, but it violates the Public Site Builder safety model because drafts should stay admin/content-only until approved.

Expected control: require `admin.content.view` or `admin.content.manage`.

### Medium: custom `/admin/*` download/support routes rely on controller permission checks instead of route-level admin middleware

Routes currently use only `auth`:

- `/admin/worker-documents/{workerDocument}/download`
- `/admin/support-activity`
- `/admin/support-attachments/{media}/download`
- `/admin/security-audit-exports/{export}/download`

The controllers checked do perform permission checks (`admin.people.documents.download`, `admin.support.view`, `admin.support.attachments`, `admin.security.audit_exports.download`) before returning sensitive data. That is good.

Residual risk: route-level intent is weak and inconsistent with the Filament panel gate. A future controller edit could accidentally bypass RBAC while the route still looks "admin" by URL only.

Expected control: add a shared route middleware for admin panel access / permission checks, then keep controller checks as defense in depth.

### Medium: Filament Translation Manager has no package gate configured

`config/filament-translation-manager.php` sets:

```php
'gate' => null,
```

The package page appears under the Filament admin panel, so anonymous users are not exposed. Access is still broad for any user admitted to the admin panel unless the package has its own page-level restriction elsewhere.

Expected control: set a gate/permission such as `admin.translations.view` / `admin.translations.manage`, or wrap/register the package page consistently with the Admin OS RBAC model.

### Low/confirmed: anonymous dev/debug endpoints are not publicly open in the smoke check

Observed from `http://185.230.64.8` without authentication:

- `/admin` -> 302 to `/admin/login`
- `/admin/login` -> 200
- `/horizon` -> 403
- `/horizon/api/stats` -> 403
- `/pulse` -> 403
- `/log-viewer` -> 302 to `/admin/login`
- `/log-viewer/api/files` -> 302 to `/admin/login`
- `/admin/live-operations-map/data` -> 302 to `/login`
- `/admin/support-activity` -> 302 to `/login`

This confirms no anonymous exposure in the tested paths. The remaining risk is authenticated normal-user access, not public anonymous access.

### Low/technical debt: Filament Shield policy names and domain permissions are not aligned

Generated policies check permissions like `ViewAny:Order`, while custom resources and seeders mostly use domain permissions like `admin.orders.view`. This can be acceptable if resources use explicit `canAccess()` / `canCreate()` methods, but it creates a confusing dual RBAC model.

Expected control: document the canonical permission scheme and remove/avoid dead policy permissions, or map Shield-generated permissions into the domain model intentionally.

## Patch proposal, approval required before implementation

Minimal safe patch:

1. Replace `EnsureAdminOperator` with a real admin capability check:
   - deny approved workers as today
   - require authenticated user to have one of: `admin.dispatch.view`, `admin.operations.view`, `admin.system.view`, or admin panel access plus route-specific permission
2. Add permission checks to `PublicSitePreviewController`:
   - `admin.content.view` for preview
3. Add route-level middleware aliases for custom admin routes:
   - `admin.permission:admin.support.view`
   - `admin.permission:admin.people.documents.download`
   - `admin.permission:admin.support.attachments`
   - `admin.permission:admin.security.audit_exports.download`
4. Configure or gate Filament Translation Manager access with `admin.translations.view` / `admin.translations.manage`.
5. Add targeted feature tests:
   - normal authenticated customer cannot access `/admin/live-operations-map/data`
   - normal authenticated customer cannot access `/admin/public-site-preview/{page}`
   - dispatcher/support/content roles keep intended access
   - anonymous users still redirect/403

## Validation status

No code was changed, so no `php -l` or cache rebuild was required.

Audit validation completed:

- `php artisan route:list` succeeded and showed 234 routes.
- Anonymous smoke checks confirmed no public anonymous debug exposure.
- Spatie read-only counts returned roles and permissions without printing secrets.

## Risks / blockers

- Cannot prove authenticated normal-user denial without creating or identifying a normal test user. That would require DB inspection/controlled test setup beyond this read-only pass.
- Worktree is already dirty with many unrelated changes. Any implementation should be a focused patch and must not revert unrelated files.
- Production code changes require owner approval.

## Rollback path for future patch

If the proposed RBAC patch is approved and causes unintended lockout, rollback by reverting only:

- middleware alias additions in `bootstrap/app.php`
- changes to `EnsureAdminOperator` or replacement middleware
- route middleware changes in `routes/web.php`
- `PublicSitePreviewController` authorization change
- translation manager gate config change

Do not touch DB roles/permissions or seed production data without separate approval.

## Exact next task

Request owner approval for the minimal RBAC hardening patch, then implement and validate with targeted tests and HTTP checks.

