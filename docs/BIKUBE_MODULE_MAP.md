# BiKuBe Module Map

**Project:** BiKuBe / Bikubi OS  
**Document Type:** Master blueprint package  
**Status:** Draft for Owner Review  
**Last Updated:** 2026-06-19  
**Prepared by:** Hermes with specialist subagents  

## Module Matrix
| Module | Purpose | Roles | Current Code Status | Gap | Dependencies | Risk | Priority |
|---|---|---|---|---|---|---|---|
| Order Engine | Order lifecycle/events/proofs | Customer, admin, worker | Models/services/resources exist | Formal state machine | Pricing, dispatch, billing | High | P0/P1 |
| Service Scenario Engine | Configurable services/forms | Admin, customer | ServiceCategory/Page/Scenario/Field exist | Guided UX, validation hardening | CMS, pricing | Medium | P1 |
| Delivery groceries | Grocery intake/dispatch | Customer, partner, worker | Scenarios present | Food/cold-chain policy | Partners, payments | High | P1 |
| Delivery meals | Prepared food delivery | Customer, restaurant, courier | GLF MaT/public routes exist | Partner/menu flow | Food compliance, partner portal | High | P1/P2 |
| Bulky delivery | Large items | Customer, worker | Scenario/assets exist | Vehicle/insurance scope | Dispatch/pricing | Medium | P1 |
| Moving | Moving help | Customer, worker/partner | Public page/form exists | Terms/insurance scope | Pricing, proof | Medium | P1 |
| Eco disposal | Waste transport | Customer, partner | Concept/scenario | Approved waste flow | Municipality, proof | High | P2 |
| Handyman | Light repair/tasks | Customer, worker/partner | Concept/scenario | Regulated work exclusions | Legal/HMS | High | P2 |
| Roadside/tow | Assistance/towing | Customer, partner | Public page/form exists | Vehicle/licensing verification | Partner, insurance | High | P2 |
| Personal task | Errands/helping hand | Customer, worker | Public page/form exists | Scope boundaries | Worker eligibility | Medium | P1 |
| Classifieds | Marketplace/listings | Public/customer/admin | Public page exists | Moderation, delivery tie-in | CMS/support | Medium | P3 |
| Customer account | Orders/billing/support | Customer | Controllers/views exist | Tracker/billing UX | Auth/orders | Medium | P1 |
| Worker cockpit | Field execution | Worker | Pages/controllers exist | PWA lifecycle polish | Dispatch/GPS/proof | High | P1 |
| Partner portal | Partner operations | Partner/admin | Not clearly implemented | Build portal | Contracts/payouts | High | P2 |
| Admin operations | Command center | Admin/ops | Strong Filament pages | Nav grouping/performance | All modules | Medium | P1 |
| Dispatch | Assign work | Dispatcher | DispatchEngine/pages exist | Matching/reassignment | Workers/orders | High | P1 |
| Payments | Charge/reserve/refund | Finance/customer | Vipps classes/records exist | Webhook/reconcile | PSP/legal | High | P2 |
| Payouts | Worker/partner payment | Finance/worker | Settlement/payout review exists | Provider automation/permissions | Accounting/compliance | High | P2 |
| Accounting | Billing/export/close | Finance | Billing docs exist | VAT/export/period close | Accountant | High | P2 |
| BankID/eID | Identity trust | Worker/admin/customer | Not integrated | Provider flow | Privacy/legal | High | P2 |
| Contracts/e-sign | Agreements | All roles | Planned | Contract templates/storage | Legal/eID | High | P2 |
| Notifications | Updates | All roles | Laravel notifications exist | Templates/preferences | Mail/SMS/push | Medium | P1 |
| Support | Tickets/messages | Customer/worker/admin | Strong support models | SLA/context polish | Orders/files | Medium | P1 |
| CMS | Pages/SEO/translations | Content/admin | Resources exist | Publishing workflow | Public site | Medium | P1 |
| Analytics | KPIs | Owner/admin | Pulse/admin KPIs partial | Business dashboards | Data quality | Medium | P3 |
| Security/RBAC | Access/audit | Admin/security | Strong models/services | 2FA, permission cleanup | Auth | High | P0/P1 |
| Legal/compliance | Policies/evidence | Owner/admin | Security docs/models partial | Legal doc set | Lawyer/accountant | High | P0/P1 |
| HR/onboarding | Worker applications | Workforce/admin | Models/services exist | Eligibility matrix | Documents/BankID | High | P1 |


---

## Review Status

**Status:** Draft for owner review.  
**Production Use:** Not approved until owner review and required professional review are complete.  
**Safety:** Documentation-only deliverable; no migrations, DB writes, package installs, system edits, or production code edits are authorized by this blueprint.


**Final Label:** BIKUBE MASTER BLUEPRINT READY FOR OWNER REVIEW
