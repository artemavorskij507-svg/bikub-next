# BiKuBe Page Inventory

**Project:** BiKuBe / Bikubi OS  
**Document Type:** Master blueprint package  
**Status:** Draft for Owner Review  
**Last Updated:** 2026-06-19  
**Prepared by:** Hermes with specialist subagents  

## Status Legend
- **Real:** meaningful working content/functionality.
- **Placeholder:** skeleton or disabled honest state.
- **Broken:** 500/403 mismatch/unusable for intended role.
- **Needs QA:** not fully interacted end-to-end.

## Public Pages
| URL | Status | Purpose | Current Quality | Target Quality | Missing / Next Action |
|---|---:|---|---|---|---|
| `/` | 200 | Home | Real, visually rich | Unified shell + clear launch scope | Check `/p/classifieds` link |
| `/services/social-help` | 200 | Social help | Real | Scope/legal caveats | Test request form |
| `/classifieds` | 200 | Marketplace | Real page | Moderated marketplace | Terms/prohibited items |
| `/services/food` | 200 | GLF MaT meals | Real | Partner/menu/food compliance | Verify request slugs |
| `/services/tow` | 200 | Roadside/tow | Real | Partner/licensing caveats | Verify towing scope |
| `/services/personal-task` | 200 | Errands/tasks | Real | Guided checkout | Define exclusions |
| `/services/moving` | 200 | Moving | Real | Insurance/terms | Test request flow |
| `/category/delivery` | 200 | Delivery category | Real | Catalog/partner UX | Verify cart/locale |
| `/become-worker` | 200 | Worker application | Real | Guided onboarding | Do not submit fake apps |
| `/login` | 200 | Customer/worker login | Real | Robust auth | Smoke test after Fortify fixes |
| `/register` | 500 | Registration | Broken | Working or disabled | Fix Fortify binding |
| `/forgot-password` | 500 | Password reset | Broken | Working or disabled | Fix Fortify binding |

## Account Pages
| URL | Status | Purpose | Current Quality | Next Action |
|---|---:|---|---|---|
| `/account` | Auth | Customer dashboard | Implemented route | Test with customer user |
| `/account/orders` | Auth | Customer orders | Implemented | Timeline/tracker polish |
| `/account/billing` | Auth | Billing documents | Implemented | Payment status UX |
| `/account/support` | Auth | Customer support | Implemented | SLA/context links |

## Worker Pages
| URL | Status | Purpose | Current Quality | Next Action |
|---|---:|---|---|---|
| `/worker/dashboard` | 200 after login | Cockpit | Real, mobile-capable | PWA polish/GPS states |
| `/worker/orders` | 200 after login | Assignments | Real | Lifecycle action focus |
| `/worker/profile` | 200 after login | Profile | Real | Compliance checklist |
| `/worker/schedule` | 200 after login | Availability | Real | Shift UX |
| `/worker/wallet` | 200 after login | Earnings | Real/honest | Payout state clarity |
| `/worker/payout-profile` | 200 after login | Payout profile | Real | Guided setup |
| `/worker/payout-reviews` | 200 after login | Tax/identity reviews | Real | Evidence flow QA |
| `/worker/notifications` | 200 after login | Notifications | Real | Preferences/read state |
| `/worker/support` | 200 after login | Worker support | Real | Ticket flow QA |

## Admin Pages
| URL | Status | Purpose | Current Quality | Next Action |
|---|---:|---|---|---|
| `/admin` | 200 after login | Operations Command Center | Real/strong | Keep as admin home |
| `/admin/operations-command-center` | 200 | Ops overview | Real | KPI consistency |
| `/admin/orders-hub` | 200 | Order lifecycle | Real | Performance/UX polish |
| `/admin/orders` | 200 | Orders resource | Real | Table actions QA |
| `/admin/order-board` | 200 | Kanban/order board | Real | State machine polish |
| `/admin/dispatch-center` | 200 | Dispatch | Real | Assignment workflow QA |
| `/admin/live-operations-map` | 200 | Map | Real | GPS stale/privacy states |
| `/admin/people-workforce` | 200 | People | Real | Role grouping |
| `/admin/worker-*` | 200 | Workforce docs/payouts | Real | Compliance matrix |
| `/admin/finance-control` | 200 | Finance | Real/heavy | Cache/index/reconcile |
| `/admin/payment-records` | 200 | Payments | Real | Webhook/reconcile |
| `/admin/billing-documents` | 200 | Billing | Real | VAT/accounting review |
| `/admin/pricing-rules` | 200 | Pricing | Real | Quote governance |
| `/admin/payment-provider-settings` | 200 | PSP settings | Real/disabled | Provider readiness |
| `/admin/payout-provider-settings` | 403 for current admin | Payout provider settings | Broken permission/menu | Fix permission |
| `/admin/services-catalog` | 200 | Service readiness | Real/strong | Use as catalog cockpit |
| `/admin/service-*` | 200 | Catalog resources | Real | Scenario QA |
| `/admin/content-cms`, `/admin/cms-pages`, `/admin/public-site-pages`, `/admin/seo-metadata` | 200 | CMS/SEO | Real | Publishing workflow |
| `/admin/support-center`, `/admin/support-tickets` | 200 | Support | Real | SLA/escalation |
| `/admin/security-*`, `/admin/audit-log` | 200 | Security | Real | 2FA/reviewer gates |
| `/admin/platform-settings`, `/admin/operations-settings`, `/admin/order-config`, `/admin/map-settings`, `/admin/theme-palette-settings`, `/admin/translation-manager` | 200 | Settings/localization | Real | Permission QA |
| `/admin/g-l-f-ma-t-partner-dashboard` | 200 currently | Partner dashboard | Real | Monitor old syntax log |

## Screenshot Evidence
Browser screenshots were captured during earlier audit for admin and worker dashboard in the active Hermes session. Store formal screenshot evidence in a future UAT/evidence run to avoid mixing blueprint docs with volatile artifacts.


---

## Review Status

**Status:** Draft for owner review.  
**Production Use:** Not approved until owner review and required professional review are complete.  
**Safety:** Documentation-only deliverable; no migrations, DB writes, package installs, system edits, or production code edits are authorized by this blueprint.


**Final Label:** BIKUBE MASTER BLUEPRINT READY FOR OWNER REVIEW
