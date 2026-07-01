---
Title: BiKuBe Plugin Strategy (Filament 5 & Laravel)
Date: 2026-06-18
Status: PLANNING
Scope: Plugin philosophy, evaluation framework, and decisions for BiKuBe MVP
Audience: Backend Architect, Filament Specialist, Engineering Lead
---

# BiKuBe Plugin Strategy

## Philosophy

**Default: Build, don't buy.**

Plugins are acceptable only if:
1. The feature is **universally needed** (not niche)
2. **Zero dependencies** on maintainer (can fork if needed)
3. **Minimal integration surface** (one route, one feature, not core domain logic)
4. **Active maintenance** (updates in last 6 months)
5. **Clear rollback path** (can remove without breaking code)
6. **Free** (no licensing fees, open-source preferred)

**Avoid plugins for:**
- Core business logic (order creation, dispatch, payout)
- Domain models (Worker, Order, Partner)
- Admin navigation (build custom)
- Payment processing (use provider SDKs directly)
- Security features (implement ourselves with audit)

---

## Filament 5 Plugin Landscape

### Category 1: Genuine Helpers (Low Risk)

These plugins solve real problems without replacing BiKuBe's core.

#### Media Library & Image Upload

**Status:** EVALUATE (not critical for MVP)

**Candidates:**
- Filament Media Manager (built into Filament, free)
- Livewire File Manager (third-party, free)

**BiKuBe Use Case:** Partner logos, menu photos, worker documents

**MVP Strategy:** Use simple file upload (Laravel file storage), not plugin. If we need fancy media gallery later, Filament Media Manager is built-in.

**Decision:** SKIP for MVP. Implement custom file upload in Filament resources.

---

#### Advanced Table Filters & Sorting

**Status:** SKIP (Filament 5 has excellent native tables)

**Why:** Filament 5 tables support:
- Column sorting
- Search filters (LIKE queries)
- Boolean filters (radio buttons)
- Date range filters
- Multi-select filters (array queries)
- Custom filter builders

No plugin needed. Better to learn Filament filters than add dependency.

---

#### Calendar / Scheduling Component

**Status:** EVALUATE (useful for table reservations, delivery slots)

**Candidates:**
- Full Calendar (JavaScript library, integrates with Filament)
- Spatie Calendar (Laravel package, minimal Filament integration)

**BiKuBe Use Case:** Table reservation calendar, delivery slot selection (UI only)

**MVP Strategy:** Use simple date/time inputs (HTML5 native), not plugin. If we need calendar visualization later, implement with Alpine.js + HTML.

**Decision:** SKIP for MVP. Custom date selector is faster than plugin integration.

---

#### File Import / CSV Upload

**Status:** EVALUATE (useful for bulk menu upload, worker batch import)

**Candidates:**
- Laravel Excel (Maatwebsite, popular, well-maintained)
- Filament Sheets (Filament native import/export)

**BiKuBe Use Case:** Partner bulk upload menu items, admin bulk import worker data

**MVP Strategy:** CSV parsing is simple. Partner provides CSV → Laravel reads → create models → done. Don't need plugin for pilot.

**Decision:** SKIP for MVP. Implement custom CSV handler in controller.

---

### Category 2: Risky / Unnecessary

These plugins solve problems BiKuBe doesn't have yet.

#### Translatable Fields

**Status:** SKIP (not needed)

**Why:** BiKuBe is Norwegian-first (Norsk UI). Future multilingual expansion can use built-in Laravel translations, not plugin.

**Decision:** NO. If multi-language needed later, implement via Laravel locale middleware + translation files.

---

#### Advanced Form Builders

**Status:** SKIP (Filament forms are excellent)

**Why:** Filament 5 forms support:
- Conditional fields (if X then show Y)
- Repeatable fields (arrays)
- Custom validation rules
- Custom components
- Field dependencies

Better to write custom Filament form component than rely on third-party.

**Decision:** NO. Use native Filament forms only.

---

#### Multi-Tenancy

**Status:** SKIP (not needed for pilot)

**Why:** BiKuBe is single-tenant (one system, all Narvik/Ballangen). Future partner multi-tenancy can be built post-MVP.

**Decision:** NO. Implement tenant isolation via database queries, not plugin.

---

#### Full-Text Search

**Status:** SKIP (not needed for pilot size)

**Why:** For <1000 orders/day, simple LIKE queries are fine. Postgres search or Elasticsearch can wait.

**Decision:** NO. Use native Filament text filters.

---

### Category 3: Deprecated / Watch List

These plugins should NOT be used.

#### Laravel Telescope (Debug Toolbar)
**Risk:** Performance impact in production, can expose sensitive data if misconfigured  
**Decision:** Use only in local development, disable in staging/production

#### Bouncer (Permission System)
**Risk:** Spatie Gates are sufficient; Bouncer adds unnecessary complexity  
**Decision:** Use Laravel's native `can()` / Gate and Policy system

#### Voyager (Admin Panel)
**Risk:** Completely unnecessary (Filament is our admin)  
**Decision:** NEVER

---

## Plugin Evaluation Matrix

### Template for Each Plugin Decision

When considering a plugin, answer:

| Criterion | Yes/No | Notes |
|-----------|--------|-------|
| **Problem:** Does it solve a real BiKuBe problem? | | |
| **Universality:** Will 80%+ of code use it? | | |
| **Maintenance:** Active in last 6 months? | | |
| **Rollback:** Can we remove it without rewriting? | | |
| **Simplicity:** < 500 LOC, single responsibility? | | |
| **Security:** Any vulnerability history? | | |
| **Testing:** Does it have test coverage? | | |
| **License:** Free & open source? | | |
| **Dependencies:** How many dependencies does it add? | | |
| **Alternatives:** Can we build it ourselves in < 4 hours? | | |

**Scoring:**
- 8+ YES → CONSIDER
- 6-7 YES → MAYBE (need architect approval)
- <6 YES → SKIP

---

## Approved Plugins (Current)

### NONE for MVP

The current implementation uses:
- Filament (built-in components only)
- Laravel (standard packages: Eloquent, Views, Auth)
- Tailwind CSS (for styling)
- Alpine.js (for interactivity)
- PostgreSQL (database)

**Why:** These are sufficient for MVP. Adding plugins introduces maintenance burden and vendor lock-in.

---

## Future Plugin Candidates (Post-MVP)

### Month 2-3 (If Needed)

#### 1. Laravel Excel (CSV Import)
**When:** After GLF MaT launch, if we need bulk menu upload  
**Risk:** Low (well-maintained, single responsibility)  
**Cost:** ~1 hour integration  
**Decision:** Revisit if manual CSV import becomes bottleneck

#### 2. Spatie Query Builder (Advanced Filters)
**When:** If admin filters become complex (many facets, saved filters)  
**Risk:** Low (Spatie is reputable, minimal coupling)  
**Cost:** ~2 hours integration  
**Decision:** Revisit if native filters insufficient

#### 3. Laravel Pulse (Performance Monitoring)
**When:** After we hit 1000 orders/day (monitoring becomes critical)  
**Risk:** Low (first-party Laravel package)  
**Cost:** Zero (Laravel 11+ includes it)  
**Decision:** Activate when monitoring needed

---

## Security & Maintenance Policy

### For Every Installed Plugin

1. **Vendor Lock-In Check**
   - Can we uninstall in < 2 hours?
   - Is the feature portable to another library?

2. **Security Audit**
   - Run: `composer audit` after install
   - Review: GitHub vulnerabilities
   - Subscribe: Maintainer's security mailing list

3. **Testing**
   - Write tests for plugin usage
   - Don't rely on plugin's tests
   - Test rollback scenario (remove plugin, verify app still works)

4. **Documentation**
   - Document: Why we chose this plugin
   - Document: How it's used in code
   - Document: Rollback procedure
   - Document: When to replace it

5. **Dependency Management**
   - Composer version constraint: `~X.Y` (not `*`, not `>=`)
   - Don't update minor versions in production without testing
   - Security patches: apply immediately, always

### Quarterly Review

Every 3 months, check:
- [ ] Plugin still maintained?
- [ ] Any security vulnerabilities?
- [ ] Is it still necessary? (Can we remove now that our feature set changed?)
- [ ] Are there better alternatives?

---

## Plugin Installation Checklist

Before installing ANY plugin:

### Pre-Install
- [ ] Architect reviews and approves
- [ ] Evaluation matrix completed with 8+ YES
- [ ] Test rollback procedure on staging
- [ ] Security audit passed (`composer audit`)
- [ ] Documentation drafted (why, how, when to remove)

### Install
```bash
composer require vendor/plugin
composer audit  # Re-check dependencies
php artisan vendor:publish  # Publish config if needed
git add composer.* package.*
git commit -m "add: [plugin-name] for [feature]"
```

### Post-Install
- [ ] Tests pass (`php artisan test`)
- [ ] Code review (did install break anything?)
- [ ] Staging UAT (test feature manually)
- [ ] Document config/setup in CONTRIBUTING.md

### Post-Deploy
- [ ] Monitor logs for errors
- [ ] Test feature in production (same test case from UAT)
- [ ] If error: rollback immediately
  ```bash
  composer remove vendor/plugin
  php artisan migrate:rollback  # If migrations added
  git revert [commit]
  php artisan about  # Verify clean state
  ```

---

## Plugin Removal Checklist

If we decide to remove a plugin:

1. **Identify Usage**
   ```bash
   grep -r "namespace.*Plugin\|use.*Plugin" app/ resources/
   ```

2. **Replace Functionality**
   - Migrate to native Laravel / Filament equivalent
   - Write custom code if needed
   - Add tests for replacement

3. **Clean Up**
   ```bash
   composer remove vendor/plugin
   rm -rf config/plugin.php  # If exists
   ```

4. **Migration**
   ```bash
   php artisan migrate  # Rollback plugin migrations if any
   git add -A
   git commit -m "remove: [plugin-name] — replaced with custom [feature]"
   ```

5. **Verify**
   - [ ] Tests pass
   - [ ] No broken imports
   - [ ] Feature still works
   - [ ] Documentation updated

---

## Decision Log

### Plugins We Rejected & Why

#### Decision: SKIP Bouncer Permission Plugin
**Date:** 2026-06-18  
**Reason:** Laravel Gates + Policies are sufficient; added complexity  
**Alternative:** Native `can()` / Policy system  
**Effort to Build:** 4 hours (custom RBAC policy)

#### Decision: SKIP Translatable Fields Plugin
**Date:** 2026-06-18  
**Reason:** Norwegian MVP doesn't need multi-language yet  
**Alternative:** Implement via Laravel locale middleware later  
**Effort to Build:** 8 hours (full translation system)

#### Decision: SKIP Full Calendar Plugin
**Date:** 2026-06-18  
**Reason:** HTML5 date/time inputs sufficient for pilot  
**Alternative:** Custom Alpine.js calendar if needed post-MVP  
**Effort to Build:** 6 hours (calendar UI)

---

## Recommended Approach for MVP

### For Admin (Filament)
✅ Use: Filament's built-in resources, pages, tables, forms  
❌ Don't add: Plugins to Filament, custom theme plugins

### For Public Pages (Blade + Alpine)
✅ Use: Tailwind CSS, Alpine.js (both free)  
❌ Don't add: UI component libraries (build custom)

### For Backend (Laravel)
✅ Use: Eloquent, Query Builder, Collections, standard packages  
❌ Don't add: ORM plugins, repository patterns (overengineering)

### For Database (PostgreSQL)
✅ Use: Native Postgres features (JSONB, full-text search, UUIDs)  
❌ Don't add: Search libraries (use Postgres directly)

### For Payment Processing
✅ Use: Stripe SDK, Vipps SDK (provided by vendor, not plugin)  
❌ Don't add: Payment abstraction layers (vendor lock-in)

### For Monitoring & Logging
✅ Use: Laravel's Log, Laravel Pulse (built-in)  
❌ Don't add: Sentry, DataDog (until we scale past MVP)

---

## Emergency Escape Hatch

**If an installed plugin causes production issue:**

1. **Immediate:** Disable the feature in config (if plugin has feature flag)
2. **Within 1 hour:** Deploy rollback (git revert)
3. **Follow up:** Root cause analysis, decide if plugin is to blame or config

**Example:**
```php
// If plugin has feature flag:
'plugins.media-library.enabled' => env('MEDIA_LIBRARY_ENABLED', false),

// Disable in .env:
MEDIA_LIBRARY_ENABLED=false

// Deploy → Problem solved immediately
```

---

## Success Metrics

- [ ] **Zero unplanned plugin removals** (only strategic removal)
- [ ] **Plugin maintenance time < 5% of dev time**
- [ ] **All plugins have current security audits**
- [ ] **Each plugin justified in code comment or docs**
- [ ] **Rollback tested quarterly for each plugin**

---

## Next Steps

1. **Enforce this policy** (add to CONTRIBUTING.md)
2. **Create plugin approval checklist** (for architecture review)
3. **Set up dependency scanning** (GitHub Dependabot for auto-alerts)
4. **Plan quarterly review** (calendar event, checklist)
5. **Document existing decisions** (decision log, move to git history)

---

**Document Owner:** Backend Architect / Engineering Lead  
**Review Frequency:** Quarterly (post-MVP)  
**Last Updated:** 2026-06-18  
**Status:** PLANNING — Policy frozen, awaiting team adoption
