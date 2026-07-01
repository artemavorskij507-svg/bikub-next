# BiKuBe Module Map

Status: planning revision  
Date: 2026-06-19

| Module | Current evidence | Launch status |
| --- | --- | --- |
| Public site | `resources/views/public/*`, public routes, CMS/page resources | Foundation exists; needs content honesty audit per page. |
| Service scenario engine | `ServiceScenario`, `ServiceScenarioField`, Filament resources | Foundation exists; pilot field gaps remain. |
| Order engine | `Order`, `OrderItem`, `OrderEvent`, `OrderPriceQuote`, order admin/account routes | Foundation exists; lifecycle matrix needs hardening. |
| Dispatch | `DispatchAssignment`, `DispatchEvent`, `DispatchCenter`, worker accept/start/milestone routes | Foundation exists; manual SOP and reassignment/rejection gaps remain. |
| Worker cockpit | Worker dashboard/orders/profile/wallet/support/location routes | Foundation exists; mobile/GPS proof and onboarding gates need evidence. |
| Customer account | Account orders, billing, support, completion proof accept/dispute routes | Foundation exists; tracker/payment explanation gaps remain. |
| Finance/payments | Payment records/events/webhooks/settings; disabled provider services | Provider disabled; no production payment readiness. |
| Payouts/settlements | Worker payout profiles/reviews/evidence, settlement entries/rules | Provider disabled; manual payout workflow incomplete. |
| Support | Admin/account/worker support routes and resources | Foundation exists; SLA/playbooks/automation not ready. |
| Public site builder/CMS | CMS pages, public site page/section/item resources and preview route | Foundation exists; publish approval/safety workflow needed. |
| Security/compliance | Security incident, audit export, evidence retention, worker document models | Strong foundation; legal/GDPR review still required. |
| Analytics | Dashboard counts, Pulse/Horizon packages, model foundations | Internal only; public metrics forbidden until real data. |

## P0 Delivery Pilot Map

| Pilot | Existing scenario posture | Next required work |
| --- | --- | --- |
| Store delivery | Existing active scenario per CMPAAA-142 | Add field gaps, manual payment copy, dispatcher checklist. |
| Bulky delivery | Existing active scenario per CMPAAA-142 | Add dimensions/access/helper fields and liability copy. |
| Classifieds delivery | Existing active scenario per CMPAAA-142 | Add seller/buyer role, value band and handover proof plan. |

## P1/P2 Map

Errands and roadside assistance can remain manual-review pilots. Car wash stays disabled/setup until owner approves partner and environmental scope.

## Module Dependency Map

| Upstream dependency | Dependent modules | Why it matters |
| --- | --- | --- |
| ServiceScenario | Public request, order intake, dispatch checklist, pricing | Scenario fields determine what dispatcher can safely review. |
| Order/OrderEvent | Customer account, dispatch, support, finance, analytics | Order event history is the source of truth. |
| DispatchAssignment | Worker cockpit, live operations, support | Assignment must be real before worker execution. |
| OrderCompletionProof | Customer confirmation, settlement, support dispute | Completion proof does not equal payout release. |
| PaymentRecord | Billing, finance, settlement readiness | Provider is disabled; no fake paid state. |
| WorkerSettlementEntry | Worker wallet, finance, payout review | Payout remains blocked until all gates pass. |

## Launch Status By Module

| Module | P0 readiness | Remaining work |
| --- | --- | --- |
| Public site | Conditional | Fix two home-page honesty claims and capture screenshots. |
| Service catalog | Functional | Add P0 field gaps only after owner approval. |
| Orders | Functional | Add timeline/readiness improvements later. |
| Dispatch | Functional manual foundation | SOP, reassignment path and checklist are not yet approved. |
| Worker cockpit | Functional foundation | Mobile/device GPS proof and worker SOP remain. |
| Customer account | Functional foundation | Payment/tracker explanation refinements remain. |
| Finance | Fail-closed | Manual payment/payout SOP and professional review required. |
| Security/compliance | Strong foundation | Privacy/retention/legal review required. |

## Owner Decisions

1. Which modules are required for internal UAT versus public pilot?
2. Should P0 field gaps be implemented before screenshot evidence or after?
3. Should car wash remain excluded from all public planning until partner terms exist?

## Risks

- A module can be technically present but still operationally blocked.
- Service scenario status can be misread as owner-approved public launch.
- Payment/payout model presence can be misread as live money readiness.
- GPS storage can be misread as customer-facing tracking readiness.
