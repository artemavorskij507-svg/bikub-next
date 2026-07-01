# CMPAAA-010 Pilot Implementation Backlog

Status: planning artifact only  
Date: 2026-06-18  
Scope: Admin OS, public pages, customer account, worker cockpit, worker registration, legal/identity roadmap  
Approval boundary: no coding, migrations, DB writes, plugin installs, `.env` edits, provider contact, legal commitments, worker/customer/partner contact, payment/payout/eID activation, or production state changes are authorized by this document.

## 1. Operating Rules

BiKuBe pilot planning must stay honest:

- No fake payment, payout, GPS, ETA, review, rating, partner count, order count, BankID, MinID, Buypass, e-sign, worker approval, or production readiness claims.
- Public pages may say "Payment coming soon", "ETA after dispatcher confirms", "GPS after pickup", "Manual confirmation", and "Identity review is manual until provider is connected".
- Every public service must eventually become a structured order through the Service Scenario Engine and Order Engine.
- Legal, tax, employment, food, insurance, eID, and contract-signing assumptions must be verified with a Norwegian lawyer, accountant, provider, or authority before launch.

Evidence inspected:

- `routes/web.php`: public service pages, request routes, customer account, worker cockpit, support, worker onboarding, payout review, GPS ping routes.
- `docs/CLAUDE_BIKUBE_CONTEXT.md`: Narvik-first platform context, route inventory, current blockers.
- `docs/BIKUBE_NEXT_MODULE_MAP.md`: module map and service scenario posture.
- `docs/WORKER_COCKPIT_PRODUCTION_CONTRACT.md`: worker cockpit lifecycle, GPS, proof, support, honesty rules.
- `app/Filament/Pages/Dashboard.php`: command center snapshot, readiness corridor, real blocker labels.
- `app/Filament/Pages/OperationsCommandCenter.php`: admin shell and readiness gates.
- `app/Filament/Resources/WorkerApplications/WorkerApplicationResource.php`: worker application review surface.
- `app/Filament/Resources/WorkerDocuments/WorkerDocumentResource.php`: private worker document review and compliance actions.
- `php artisan route:list`: confirmed account, worker, admin, public, service, payment webhook, support routes.

External reference points checked for planning context:

- Norge.no: public-service login options include MinID, BankID, Buypass and Commfides.
- Altinn: employees must have written employment contracts; employer obligations need formal review.
- Skatteetaten: VAT/MVA registration and rates must be validated before charging VAT.
- eID/e-sign provider and eIDAS/Norway validity questions require provider/legal review before implementation.

## 2. Pilot Modules

| Pilot module | Pilot posture | First useful release | Hard blockers |
| --- | --- | --- | --- |
| Store Delivery | Primary Narvik/Ballangen pilot | Public page, request form, admin dispatch, worker lifecycle, manual confirmation | Pricing, dispatch SOP, eligible workers, payment readiness |
| Bulky Delivery | Second delivery vertical | Size/stairs/helper request, admin review, manual quote, worker assignment | Weight/insurance/liability, helper availability |
| Personal Assistant / Errands | Narrow pilot only | Non-regulated errands with clear exclusions | Legal scope, no care/medical/NAV claims |
| Mobile Car Wash Partner Pilot | Partner pilot | Partner landing, booking request, dispatch/admin handoff | Partner agreement, location/water/environment rules |
| Auto Services Expansion | Roadmap pilot | Service page and intake for safe non-emergency auto services | Safety, provider qualification, insurance |
| Classifieds + Delivery | Marketplace-adjacent pilot | Classifieds page, delivery request, pickup/dropoff proof concept | Seller/buyer proof, fraud, payment holding |
| Admin OS Core | Internal operating system | Command center, orders, dispatch, workers, support, finance blockers | RBAC, audit, workflow consistency |
| Worker Onboarding / Identity / Contracts | Compliance foundation | Application, documents, manual review, training, payout readiness | eID/e-sign provider, legal employment model, privacy policy |

## 3. Epic A: Admin OS Core

Goal: make `/admin` an operator cockpit, not a pile of CRUD. Admin OS must show real queues, disabled states, and exact blockers.

### A1. Command Center

| Field | Backlog |
| --- | --- |
| Current state | `/admin` exists as BiKuBe Operations Command Center with real counts, readiness corridor and honest blockers. |
| Missing pages/actions | Daily pilot board, WIP limit panel, launch checklist, active incidents, owner decision queue, "open next blocked task" action. |
| Real workflow | Operator starts day in Command Center, reviews orders/support/workers/payment blockers, opens relevant module, records action through domain service. |
| Disabled states | Hide or disable fake KPIs; show "no real order", "payment provider disabled", "GPS needs mobile HTTPS proof". |
| RBAC roles | owner, admin, dispatcher, finance, support, workforce_manager, content_manager, security_manager. |
| Priority | P0 for pilot operations. |
| Implementation tasks | Add pilot readiness widget; add WIP/task decision panel; add links to current pilot modules; add "no fake data" empty states; audit each card source. |
| Acceptance criteria | Every metric is backed by a model/query or explicitly marked setup/blocked; no card implies payment, GPS, worker, or partner readiness without evidence. |
| Owner approval boundary | Approval required before changing production admin navigation or operational state transitions. |

### A2. Orders

| Field | Backlog |
| --- | --- |
| Current state | Order model, order events, order items, price quotes, admin Orders resource, Orders Hub and account order routes exist. |
| Missing pages/actions | Operator order timeline, structured pilot-specific order panels, cancel/reject/refund placeholders, order health rules, service-specific intake summaries. |
| Real workflow | Customer submits request; admin reviews; dispatch marks ready; worker progresses; customer accepts/disputes proof; finance reviews billing/settlement. |
| Disabled states | Payment capture, refund, auto ETA and auto payout disabled until providers and workflows are connected. |
| RBAC roles | owner/admin full view; dispatcher operational updates; support support-linked view; finance payment/billing view; customer own orders only. |
| Priority | P0. |
| Implementation tasks | Define order status matrix; add pilot order summary sections; add event timeline; add disabled payment/refund buttons with reasons; link support/dispute events. |
| Acceptance criteria | No order action bypasses domain service; customer cannot see other customers' orders; all status changes leave events. |
| Owner approval boundary | Approval required before adding lifecycle transitions or enabling payment/refund behavior. |

### A3. Dispatch

| Field | Backlog |
| --- | --- |
| Current state | Dispatch Center, DispatchEngine, dispatch assignments/events, LiveOperationsMap and order tracking routes exist. |
| Missing pages/actions | Manual dispatch checklist, assignment rejection, reassignment, capacity/zone calendar, ETA-after-confirmation workflow. |
| Real workflow | Dispatcher sees unassigned orders, validates service/zone/worker eligibility, assigns worker, monitors worker milestones, escalates exceptions. |
| Disabled states | Auto dispatch, route optimization and customer-facing live ETA disabled until tested. |
| RBAC roles | dispatcher, owner/admin; support read-only exception context; worker own assignments only. |
| Priority | P0. |
| Implementation tasks | Add dispatch SOP panel; add eligible worker reasoning; add reject/reassign backlog story; add exception ticket action; add zone and availability filters. |
| Acceptance criteria | Assignments are audit-backed; no worker can accept unassigned orders; no fake ETA or route displayed. |
| Owner approval boundary | Approval required before enabling customer-facing tracking or automatic assignment. |

### A4. Workers

| Field | Backlog |
| --- | --- |
| Current state | Public worker application, worker profiles, documents, worker cockpit, payout profile/reviews and approved.worker middleware exist. |
| Missing pages/actions | Full onboarding progress, role/service selection, zone availability, contract status, identity review status, training checklist, resubmission flow. |
| Real workflow | Applicant submits public form; admin reviews application/documents; worker completes portal onboarding; admin approves; worker receives assignments. |
| Disabled states | eID, e-sign, automatic criminal/vehicle checks, real payroll/payout disabled until provider/legal approval. |
| RBAC roles | workforce_manager, compliance_reviewer, legal_reviewer, tax_reviewer, finance, owner/admin. |
| Priority | P0. |
| Implementation tasks | Expand application fields; add onboarding dashboard; add document requirements by role; add approval checklist; add activation/deactivation audit events. |
| Acceptance criteria | Worker cannot access cockpit until approved; every approval/rejection/request-more-info action is logged; documents stay private. |
| Owner approval boundary | Approval required before collecting sensitive ID/bank documents beyond existing manual placeholders. |

### A5. Partners

| Field | Backlog |
| --- | --- |
| Current state | Partner-specific GLF MaT docs/routes appear present; no generic partner portal confirmed for all pilots. |
| Missing pages/actions | Partner registry, contact log, store/service partner onboarding, partner availability, catalog/menu/service scope, commission/settlement rules. |
| Real workflow | Owner approves partner target; outreach happens outside system; partner terms approved; admin records partner and links to service scenarios. |
| Disabled states | Public partner claims, "official partner", live inventory/menu and settlement disabled until signed terms and integration exist. |
| RBAC roles | owner/admin, partner_manager, finance, content_manager. |
| Priority | P1. |
| Implementation tasks | Draft partner model requirements; add partner admin hub; add partner status lifecycle; add CMS partner sections as draft-only. |
| Acceptance criteria | Public site does not claim partner status unless approved and recorded; partner contacts are not sent from system without approval. |
| Owner approval boundary | Approval required before contacting partners or publishing partner names/logos as real. |

### A6. Customers

| Field | Backlog |
| --- | --- |
| Current state | `/account`, account orders, billing, support and proof accept/dispute routes exist. |
| Missing pages/actions | Profile settings, communication preferences, tracker view, payment status explanation, receipts later, structured cancellation/support actions. |
| Real workflow | Customer submits request, sees order status, receives manual/real updates, accepts/disputes proof, opens support. |
| Disabled states | Live courier location, paid receipt, card/Vipps payment and automatic ETA disabled until wired and tested. |
| RBAC roles | customer own records only; support/admin scoped access. |
| Priority | P1. |
| Implementation tasks | Add account profile backlog; add tracker page with honest states; add payment status panel; add receipt placeholder; add cancellation request flow. |
| Acceptance criteria | Customer never sees another customer's order; tracker states come from real events; disabled states are explicit. |
| Owner approval boundary | Approval required before exposing GPS/payment externally. |

### A7. Service Catalog

| Field | Backlog |
| --- | --- |
| Current state | Service categories, pages, scenarios and scenario fields resources exist. |
| Missing pages/actions | Pilot service templates, role requirements, pricing rules per module, field validation by service, CMS-publish approval. |
| Real workflow | Content/service manager defines scenario; admin approves; public request form uses active scenarios; orders retain submitted data. |
| Disabled states | Unapproved scenarios hidden; payment-required scenarios disabled until payment readiness. |
| RBAC roles | service_manager/content_manager, owner/admin, finance for pricing. |
| Priority | P0. |
| Implementation tasks | Define six pilot scenario templates; add required field matrix; add scenario readiness flags; add publish approval checklist. |
| Acceptance criteria | Every pilot CTA maps to an active scenario or shows honest setup state; no broken request links. |
| Owner approval boundary | Approval required before publishing public service pages as final. |

### A8. Public Site Builder

| Field | Backlog |
| --- | --- |
| Current state | Public Site Builder page/section/item resources and preview route exist; `/category/delivery` has DB/fallback assembly. |
| Missing pages/actions | CMS templates for all pilot pages, publish workflow, content safety checks for fake readiness, image/media governance. |
| Real workflow | Content manager drafts page; owner previews; safety validator blocks fake claims; owner publishes. |
| Disabled states | Draft/inactive pages fall back; publish blocked on unsafe content. |
| RBAC roles | content_manager, owner/admin. |
| Priority | P0 for pilot public pages. |
| Implementation tasks | Add page templates for store delivery, bulky, errands, car wash, auto services, classifieds; add approval checklist; add CMS safety fixtures. |
| Acceptance criteria | Draft pages do not affect public routes; unsafe claims are blocked or flagged; preview works behind auth. |
| Owner approval boundary | Owner approval required before publishing each pilot page. |

### A9. Finance / Payments / Payouts

| Field | Backlog |
| --- | --- |
| Current state | Billing documents, payment records, Vipps MobilePay webhook endpoint, payout profiles/reviews, settlement entries/rules and provider settings pages exist. |
| Missing pages/actions | Provider onboarding checklist, payment contract gating, manual payment status rules, payout approval workflow, accountant export, MVA handling decisions. |
| Real workflow | Admin creates quote/invoice; payment provider remains disabled until configured; finance reviews payout readiness; settlement only after completion/customer confirmation/payment proof. |
| Disabled states | Capture, refund, automatic payout, verified bank account, MVA claims disabled until provider/accountant approval. |
| RBAC roles | finance, owner/admin, tax_reviewer, compliance_reviewer. |
| Priority | P0 for readiness, P1 for provider integration. |
| Implementation tasks | Add finance readiness checklist; define payment status truth table; define payout hold/release conditions; add accountant export story. |
| Acceptance criteria | No paid/payout state can be set without recorded evidence; provider disabled state is visible. |
| Owner approval boundary | Approval required before provider setup, credentials, bank data, payouts, accounting claims or `.env` changes. |

### A10. Support

| Field | Backlog |
| --- | --- |
| Current state | Admin Support Center, support tickets resource, account support and worker support routes exist. |
| Missing pages/actions | SLA rules, category-specific playbooks, worker-created new ticket route, order exception macros, escalation matrix. |
| Real workflow | Customer/worker/admin creates or receives support ticket; support links to order/worker/document/dispatch; operator resolves or escalates. |
| Disabled states | Chatbot, SMS/email automation and SLA claims disabled until configured and tested. |
| RBAC roles | support, dispatcher, workforce_manager, finance, owner/admin. |
| Priority | P1. |
| Implementation tasks | Add support playbook docs; add worker create ticket route/story; add escalation categories; add dashboard filters. |
| Acceptance criteria | Every ticket has category, visibility and linked context where relevant; private notes are not shown publicly. |
| Owner approval boundary | Approval required before external message sending or customer notifications. |

### A11. Analytics

| Field | Backlog |
| --- | --- |
| Current state | Dashboard real counts exist; Pulse/Horizon/log viewer routes exist. |
| Missing pages/actions | Pilot KPI definitions, funnel reports, false-claim guardrails, conversion from page to request to completed order, finance metrics. |
| Real workflow | Use internal metrics to operate pilot, not public marketing claims. |
| Disabled states | Public counters/reviews disabled until real sampled data and owner approval. |
| RBAC roles | owner/admin, finance, support, dispatcher. |
| Priority | P2. |
| Implementation tasks | Define KPI dictionary; add analytics dashboard story; add export story; add privacy-safe aggregation. |
| Acceptance criteria | Metrics are reproducible from DB; no sensitive data leaks; no public fake counters. |
| Owner approval boundary | Approval required before publishing metrics externally. |

### A12. Compliance / Evidence

| Field | Backlog |
| --- | --- |
| Current state | Worker document private upload, evidence retention policies, security governance, audit export and incident resources exist. |
| Missing pages/actions | Pilot compliance checklist, consent records, contract/eID status, evidence type matrix, deletion/retention approvals by type. |
| Real workflow | Compliance reviewer checks worker documents, consent and evidence; all sensitive access is logged; retention jobs enforce policy. |
| Disabled states | Automated identity verification, public evidence, contract signature acceptance disabled until approved. |
| RBAC roles | security_manager, compliance_reviewer, legal_reviewer, tax_reviewer, owner/admin. |
| Priority | P0 for worker onboarding. |
| Implementation tasks | Add evidence matrix; add consent record model/story; add role-specific compliance dashboard; add access review story. |
| Acceptance criteria | Private evidence remains private; access/downloads are authorized and auditable; legal/tax assumptions are labelled for verification. |
| Owner approval boundary | Approval required before collecting or exposing new sensitive evidence classes. |

### A13. AI Orchestration

| Field | Backlog |
| --- | --- |
| Current state | Paperclip issue workflow exists; AI launch team map and child issues CMPAAA-113..119 created. |
| Missing pages/actions | Admin AI work queue, approval gates, task-to-evidence ledger, agent WIP policy, prompt/output retention policy. |
| Real workflow | AI prepares drafts/audits; owner approves risky actions; agents do not contact third parties or mutate production without approval. |
| Disabled states | Autonomous production action, external communication and spend disabled by policy. |
| RBAC roles | owner/admin, AI operator, security_manager. |
| Priority | P1. |
| Implementation tasks | Add AI work queue spec; add approval interaction SOP; add evidence retention policy for AI outputs. |
| Acceptance criteria | Every AI output has source/evidence, approval state and rollback path. |
| Owner approval boundary | Approval required before autonomous execution beyond drafts/audits. |

### A14. Hide Dev / Debug From Normal Users

| Field | Backlog |
| --- | --- |
| Current state | Horizon/Pulse/log viewer exist; admin system/security routes exist; debug off in prior environment check. |
| Missing pages/actions | Role audit for dev/debug routes, production nav filtering, security review of log/pulse access. |
| Real workflow | Normal admin users see business OS only; owner/security sees system/debug tools. |
| Disabled states | Dev links hidden unless user role permits and production policy allows. |
| RBAC roles | owner, super_admin, security_manager only for sensitive tooling. |
| Priority | P0 before pilot users. |
| Implementation tasks | Audit nav groups; hide debug modules for normal roles; add route middleware review; add access review evidence. |
| Acceptance criteria | dispatcher/support/content/worker/customer cannot access dev/debug tools; denied access is logged where appropriate. |
| Owner approval boundary | Approval required before changing admin RBAC in production. |

## 4. Epic B: Public Pages

Goal: build/rebuild pilot landing pages with real CTAs, request forms, premium design, mobile responsiveness, CMS-editability later and honest labels.

Global page requirements:

- CTA must lead to a real request form or a clearly disabled setup state.
- Payment label: "Payment coming soon" or "Manual invoice/payment after dispatcher confirms" until provider is configured.
- ETA label: "ETA after dispatcher confirms".
- GPS label: "GPS after pickup / after worker starts and consents".
- No fake reviews, no fake counters, no fake partner logos, no fake production-readiness claims.
- CMS editable later through Public Site Builder; published changes require owner approval.

| Page | Current state | Missing work | Priority | Acceptance criteria | Approval boundary |
| --- | --- | --- | --- | --- | --- |
| `/category/delivery` | Route exists; delivery page has fallback/assembler context. | Align Store Delivery and Bulky Delivery entry points, remove fake claims, ensure mobile CTA path. | P0 | 200 response, mobile CTA, honest payment/GPS/ETA labels, no broken request links. | Approval required before publishing DB CMS page over fallback. |
| Store Delivery page | Dynamic `/services/{serviceSlug}` can render CMS/service pages; no dedicated confirmed store page. | Create service page/story for groceries/store delivery with pickup examples only, not partner claims. | P0 | CTA creates/request form for active scenario or shows setup; no fake store partner status. | Approval required before public publish. |
| Bulky Delivery page | `/services/{serviceSlug}` plus existing delivery category; images present. | Add size/weight/stairs/helper fields and manual quote language. | P0 | Request captures bulky constraints; payment/manual quote labelled. | Approval required before launch copy. |
| Personal Assistant page | `/services/personal-task` route exists. | Narrow service scope to practical errands; exclude care, medical, NAV/municipal claims. | P1 | Page states non-regulated tasks only; request form collects task, time, location, constraints. | Legal review required before public promotion. |
| Mobile Car Wash Partner page | No confirmed dedicated route. | Add CMS/service page for partner pilot with location, vehicle, water/power/parking constraints. | P1 | CTA captures booking interest; partner status labelled pending/manual. | Partner/legal/environment review before launch. |
| Auto Services page | `/services/tow` exists; auto expansion not confirmed. | Add safe non-emergency auto services scope; emergency/tow safety boundary. | P2 | No emergency response claim unless partner and legal readiness exist. | Insurance/legal review before launch. |
| Classifieds page | `/classifieds` route exists. | Add classifieds + delivery concept with pickup/dropoff proof and fraud warnings. | P1 | No payment escrow claim; delivery request flow clearly manual. | Owner approval before marketplace claims. |

Implementation stories:

- B-01: Audit all public pilot pages for language, mobile layout and fake-claim risks.
- B-02: Define pilot page component contract: hero, scenario cards, CTA, honest readiness strip, FAQ, request form link.
- B-03: Add Public Site Builder templates for six pilot pages.
- B-04: Add content safety tests or validator fixtures for fake ETA/payment/GPS/review claims.
- B-05: Add preview/approval checklist before public publish.

## 5. Epic C: Customer Account / LK

Goal: customer account must be useful without pretending to have live tracking/payment automation.

| Capability | Current state | Missing work | Priority | Acceptance criteria |
| --- | --- | --- | --- | --- |
| My orders | `/account/orders` and detail route exist. | Pilot status copy and service-specific summaries. | P0 | Customer sees only own orders and real status. |
| Order status | Order detail exists. | Human-readable pipeline: requested, dispatcher review, assigned, in progress, proof submitted, confirmed/disputed. | P0 | Status derives from order/events/proofs only. |
| Tracker | Not confirmed as standalone customer tracker. | Add honest tracker view without fake map; expose GPS only after policy and worker consent. | P1 | No live location before pickup or before tested GPS policy. |
| Support | Account support list/create/detail/reply exists. | Add order-linked support shortcuts and cancellation/request-change categories. | P1 | Tickets link to customer/order and respect visibility. |
| Payment status | Billing routes exist; provider blocked. | Add payment status panel explaining manual/payment-coming-soon state. | P0 | No fake paid/captured/refunded state. |
| Documents/receipts later | Billing document routes exist. | Receipt templates and post-payment evidence later. | P2 | Receipts only issued from real billing/payment evidence. |

Customer account implementation stories:

- C-01: Add order status vocabulary and customer-safe copy.
- C-02: Add tracker backlog design with disabled GPS/payment states.
- C-03: Add payment status panel for manual/provider-disabled states.
- C-04: Add support shortcuts from order detail.
- C-05: Add receipt/document roadmap after payment provider approval.

Owner approval boundary: approval required before exposing GPS, payment collection, receipts, automated notifications or any external messaging.

## 6. Epic C2: Worker LK / Worker Cockpit

Goal: worker cockpit supports assignment execution, proof and payout readiness with explicit disabled states.

| Capability | Current state | Missing work | Priority | Acceptance criteria |
| --- | --- | --- | --- | --- |
| Available assignments | Worker orders routes exist behind `approved.worker`. | Eligibility explanations and reject flow. | P0 | Worker sees only assigned/eligible own work. |
| Accept/start/pickup/dropoff/complete | Routes exist for lifecycle actions. | Rejection/cancel/escalation flow. | P0 | Illegal transitions blocked by service validation. |
| GPS permission | `POST /worker/location-pings` exists; contract requires consent per ping. | Mobile HTTPS UAT and customer exposure rules. | P0 | No ping without consent; no fake coordinates. |
| Proof upload | Text proof exists; photo proof not implemented per worker contract. | Secure photo proof upload policy and route. | P1 | Photos private; no public URL; retention policy applied. |
| Earnings/payout readiness | Payout profile/reviews/wallet routes exist. | Clear status model, blocked provider labels. | P1 | No fake earnings/payout paid state. |
| Schedule/availability | `/worker/schedule`, presence routes exist. | Availability calendar and zone/skill matching. | P1 | Dispatcher can trust availability state. |
| Support | Worker support routes exist; new ticket creation missing in contract. | Add new ticket creation and assignment issue categories. | P2 | Worker can request help without exposing private tickets. |
| Navigation app opening | Assignment detail route exists; navigation behavior needs audit. | Add safe external map links after address availability. | P2 | No route/ETA claim unless coordinates exist. |

Worker cockpit implementation stories:

- CW-01: Verify lifecycle buttons against `WorkerCockpitController` and workflow services.
- CW-02: Add reject/escalate assignment design.
- CW-03: Add photo proof upload story gated by private media policy.
- CW-04: Add worker support creation story.
- CW-05: Add schedule/availability matching story.
- CW-06: Add navigation link rules and disabled states.

## 7. Epic D: Full Worker Registration System

Goal: production worker onboarding from public registration through admin approval and worker portal readiness.

### D1. Public Worker Registration

Current state:

- `/become-worker` and `POST /become-worker` exist.
- Worker applications and documents exist.

Missing flow:

- Choose role: courier, bulky helper, assistant, car wash worker, roadside helper.
- Registration form with contact, city/zone, language, availability and service skills.
- Email/phone verification only if supported; otherwise manual verification label.
- Consent checkboxes for privacy, document review, GPS while working, terms, training acknowledgement.
- Document upload or document-request placeholders by role.
- Profile photo upload.
- Vehicle info when needed.
- Bank/payout profile info or staged payout readiness.
- Availability zones and skills/services selection.

Stories and acceptance:

| Story | Acceptance criteria | Priority |
| --- | --- | --- |
| D-01 Public worker role selection | Applicant must choose one or more pilot roles; role controls required documents. | P0 |
| D-02 Worker registration fields | Form captures contact, location, availability, skills, vehicle needs and consent. | P0 |
| D-03 Verification labels | UI states whether email/phone/eID is manual, unsupported, pending or verified; no fake verification. | P0 |
| D-04 Document upload policy | Private uploads only; document type and status visible; no public URL. | P0 |
| D-05 Payout readiness staged flow | Payout fields are collected only under approved privacy/security policy; provider disabled label shown. | P1 |

Owner approval boundary: approval required before collecting sensitive ID/bank documents beyond existing manual placeholders.

### D2. Worker Portal Onboarding

Required worker portal panels:

- Onboarding status.
- Missing documents.
- Uploaded documents.
- Contract status.
- Identity verification status.
- Payout readiness.
- Training checklist.
- Approval status.
- Rejection reason.
- Resubmission flow.

Stories and acceptance:

| Story | Acceptance criteria | Priority |
| --- | --- | --- |
| D-06 Onboarding dashboard | Worker sees checklist with status and exact next action. | P0 |
| D-07 Missing documents panel | Required docs derive from role; missing/expired/rejected states clear. | P0 |
| D-08 Contract status panel | Manual contract status shown; e-sign disabled until provider. | P1 |
| D-09 Identity status panel | Manual review/eID provider-disabled states shown; no BankID/MinID/Buypass claim. | P1 |
| D-10 Resubmission flow | Worker can resubmit rejected info with audit trail. | P1 |

### D3. Admin Worker Onboarding

Required admin surfaces:

- Worker applications.
- Document review.
- Identity/eID status.
- Contract status.
- Approve/reject/request more info.
- Assign services/zones.
- Activate/deactivate worker.
- Audit log.
- Notes.
- Compliance checklist.

Stories and acceptance:

| Story | Acceptance criteria | Priority |
| --- | --- | --- |
| D-11 Worker application command panel | Admin can review all applicant data and linked docs in one view. | P0 |
| D-12 Request more info | Admin can request more information without approving/rejecting. | P0 |
| D-13 Service/zone assignment | Approved worker gets explicit service roles and operating zones. | P0 |
| D-14 Activate/deactivate | Status changes are audited and block/unblock cockpit access. | P0 |
| D-15 Compliance checklist | Admin sees identity, contract, payout, training and insurance status. | P0 |

### D4. Data / Document Types

| Document/data type | Pilot posture | Storage/approval rule |
| --- | --- | --- |
| Profile photo | Manual review | Private or controlled media; no public use without consent. |
| ID document | Placeholder/manual review only | Do not claim eID; collect only with approved privacy/legal policy. |
| Driving license | Needed for courier/car roles | Private evidence; review/expiry fields. |
| Vehicle photos | Needed for courier/car wash/auto | Private review; not public marketing evidence. |
| Insurance docs | Needed by role | Verify requirements with insurer/lawyer. |
| Bank account/payout info | Staged | Do not collect/store more than approved; provider disabled until ready. |
| Tax/employment classification docs | Manual/legal review | Verify with Norwegian lawyer/accountant/authority. |
| Signed contract | Manual until provider | e-sign disabled until provider/legal approval. |
| Consent records | Required | Store timestamp, version, scope, IP/user where legally appropriate. |
| Training acknowledgment | Required by role | Versioned checklist; audit event. |

## 8. Identity / eID / Contract Signing Roadmap

This roadmap is not legal advice and does not approve any provider.

| Topic | Current verified planning point | Implement now | Keep disabled until |
| --- | --- | --- | --- |
| BankID | Norway eID option; normally provided through banks; must verify API/provider path and business eligibility. | Manual identity review status labelled "BankID not connected". | Provider contract, API credentials, legal/privacy review, tested integration. |
| MinID | Public-sector eID option; not equivalent to all high-security/private business eID use cases. | Mention only in research/admin roadmap, not as connected login. | Confirm relevance and integration route. |
| Buypass | Norway eID option; may support high security; provider requirements/costs must be checked. | Manual provider-disabled state. | Provider approval and tested API. |
| Commfides | Norway eID option; evaluate only if needed. | Research item only. | Provider approval and business case. |
| ID-porten | Relevant mainly for public-sector login integrations; likely not direct first-choice for private marketplace worker onboarding without integration approval. | Research item only. | Confirm eligibility and use case. |
| E-sign providers | Options include Nordic/global providers; legal validity depends on signature level, identity assurance, evidence and contract type. | Manual contract upload/status. | Legal review, provider contract, audit trail design. |
| Manual review | Practical first implementation. | Use document checklist, admin review, consent records, manual contract status. | Upgrade when provider approved. |

Identity/e-sign research stories:

- ID-01: Research provider options for BankID/Buypass/Commfides/e-sign with API, cost, onboarding time and eligibility.
- ID-02: Define identity verification levels: manual, document reviewed, eID verified, contract signed.
- ID-03: Define data minimization and retention policy for ID documents and contracts.
- ID-04: Define legal questions for worker agreement, contractor/employee model, insurance and payout.
- ID-05: Define provider-disabled UI copy and admin state machine.

Acceptance criteria:

- No UI claims "BankID connected", "MinID connected", "Buypass connected" or "contract signed" unless code/config/provider and test evidence prove it.
- Manual review states are explicit.
- Sensitive evidence is private, access-controlled and audited.
- All provider integration tasks require owner approval.

## 9. Cross-Epic Pilot Backlog

### P0: Must Exist Before Manual Pilot

| ID | Story | Owner role | Acceptance criteria | Approval boundary |
| --- | --- | --- | --- | --- |
| P0-01 | Pilot service scenario matrix for Store Delivery, Bulky Delivery, Errands, Car Wash, Auto, Classifieds Delivery | Product/Admin | Each pilot has slug, fields, disabled states, worker role and admin owner. | Owner approves scenario scope before publish. |
| P0-01 artifact | Draft matrix: `docs/CMPAAA-142_PILOT_SERVICE_SCENARIO_MATRIX.md` | Product/Admin | Ready for owner review; no publish or DB change implied. | Owner approves selected pilot scope before implementation. |
| P0-02 | Admin Command Center pilot readiness panel | Backend/Filament | Shows real order/dispatch/worker/support/payment blockers. | Code approval required. |
| P0-03 | Manual dispatch SOP integrated into admin | Ops/Dispatch | Dispatcher can follow step-by-step manual workflow. | Owner approves SOP. |
| P0-04 | Worker onboarding role and document matrix | Workforce/Compliance | Required docs by role visible to admin and worker. | Legal/privacy approval before sensitive collection. |
| P0-05 | Public pages honesty audit and page templates | Frontend/CMS | All pages have real CTA or honest disabled state. | Owner approves publish. |
| P0-06 | Payment/payout disabled truth table | Finance | No state implies payment or payout readiness without evidence. | Owner/accountant approval before finance claims. |
| P0-07 | RBAC audit for normal users vs dev/debug tools | Security | Normal users cannot access debug/dev/system-only tools. | Owner/security approval before RBAC production changes. |

### P1: Should Exist For Controlled Pilot

| ID | Story | Owner role | Acceptance criteria | Approval boundary |
| --- | --- | --- | --- | --- |
| P1-01 | Customer tracker with honest disabled GPS states | Frontend/Backend | Tracker never shows fake route/location. | Owner approves customer GPS exposure. |
| P1-02 | Worker support ticket creation | Backend/Support | Worker can open own support ticket with correct visibility. | Code approval required. |
| P1-03 | Photo proof upload | Backend/Security | Private media upload, retention and access audit exist. | Privacy/security approval required. |
| P1-04 | Partner registry draft | Admin/Partner | Partner records have draft/approved/suspended states. | Owner approval before partner publication. |
| P1-05 | Contract status manual workflow | Compliance/Admin | Manual contract upload/status and audit log. | Legal approval before real contracts. |
| P1-06 | Zone/availability matching | Dispatch/Worker | Dispatcher sees eligible workers by zone/service/availability. | Code approval required. |

### P2: Later Pilot Hardening

| ID | Story | Owner role | Acceptance criteria | Approval boundary |
| --- | --- | --- | --- | --- |
| P2-01 | Provider-based eID integration | Compliance/Backend | Provider contract, API, test evidence and audit trail. | Owner/provider/legal approval required. |
| P2-02 | E-sign provider integration | Legal/Backend | Signature evidence, contract templates, callbacks and storage policy. | Legal/provider approval required. |
| P2-03 | Automated payment capture | Finance/Backend | Provider credentials, webhooks, reconciliation and failure handling. | Owner/accountant/provider approval required. |
| P2-04 | Automated payout | Finance/Backend | Payout provider contract, approval workflow and audit evidence. | Owner/accountant/provider approval required. |
| P2-05 | Analytics dashboard | Analytics | DB-backed KPIs only; no public claims. | Owner approval before external use. |

## 10. Pilot Go / No-Go Gates

| Gate | Go condition | No-go condition |
| --- | --- | --- |
| Public pages | Pages are mobile responsive, honest, owner-approved and request CTAs work. | Fake reviews/counters/ETA/payment/GPS or broken CTAs. |
| Service scenarios | Pilot scenarios active with required fields and admin review path. | Public CTA has no active scenario or missing order fields. |
| Admin OS | Command Center, Orders, Dispatch, Workers, Support and Finance blockers visible. | Operators must use raw CRUD without workflow context. |
| Workers | Manual onboarding, documents, approval and cockpit access rules work. | Worker can access cockpit before approval or sensitive docs are uncontrolled. |
| Dispatch | Manual assignment and lifecycle events work. | Assignment can bypass audit or worker eligibility. |
| Customer account | Customer can see own orders, status and support. | Cross-customer access risk or fake tracker/payment state. |
| Finance | Payment/payout disabled states are honest and accountant questions listed. | UI implies real capture/payout without provider. |
| Compliance | Evidence stays private and review actions are logged. | ID/contracts/bank data collected without approved policy. |
| Legal/eID | Manual review language is clear; provider roadmap is approval-gated. | BankID/MinID/Buypass/e-sign is claimed connected without verified integration. |

## 11. Owner Approval Boundaries

Owner approval is required before:

- Any production code change.
- Any migration or production DB write.
- Any seed or data mutation.
- Any `.env`, nginx, systemd, queue, scheduler or provider config change.
- Any payment, payout, bank, eID, contract-signing or external provider setup.
- Any worker/customer/partner/lawyer/accountant/provider contact.
- Any real user/access creation.
- Any publishing of public pages as final.
- Any sensitive document collection beyond already approved manual placeholders.

## 12. Recommended Next Tasks

1. Approve or revise this backlog as the pilot implementation source of truth.
2. Split P0 stories into implementation issues only after owner approval.
3. Start with P0-01, P0-03, P0-04 and P0-05 as planning/design tasks before code.
4. Keep CMPAAA-113 through CMPAAA-119 aligned with this backlog rather than creating a parallel plan.
