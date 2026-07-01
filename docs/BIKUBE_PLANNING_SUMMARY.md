---
Title: BiKuBe OS Launch Planning Summary
Date: 2026-06-18
Status: PLANNING COMPLETE
Scope: Consolidated planning for Narvik/Ballangen pilot launch
Audience: Founder, Core Team, Stakeholders
---

# BiKuBe OS Launch Planning Summary

## What Just Happened

**Mode Switch:** Transitioned from GLF MaT module implementation (Phase 0-8 complete) to **BiKuBe OS-wide launch planning** (read-only, strategic documents).

**Deliverables:** Six comprehensive planning documents created, covering organizational structure, operational workflow, legal compliance, and technical strategy.

---

## Planning Documents Created

### 1. **BIKUBE_LAUNCH_TEAM_STRUCTURE.md**
Defines the organization for executing the pilot launch.

**Key Points:**
- **Minimum Viable Team:** 6.25 FTE (founder, 2-3 backend devs, 1-2 frontend, 1 ops lead, 0.5 finance, 0.5 HR)
- **Core Roles:** Backend Architect, Senior Developer, Filament Specialist, Product Manager, Dispatch Manager, Finance Controller, HR Manager
- **Decision Authority Matrix:** Who decides what (founder → team lead → contributor)
- **Communication Cadence:** Daily standups, weekly syncs, bi-weekly planning, monthly retrospectives
- **Status:** Awaiting team member assignments

### 2. **BIKUBE_PILOT_MODULE_OWNERSHIP.md**
Maps business modules to owners and defines customer/partner/worker flows per module.

**Five Pilot Modules:**
1. **Food Delivery (GLF MaT)** — Priority 0, Week 7 launch, ready to pilot
2. **Grocery Delivery** — Priority 1, Week 8 launch, needs product catalog resource
3. **Bulky Delivery** — Priority 1, Week 9-10 launch, needs zone/pricing models + legal review
4. **Personal Assistant (Errands)** — Priority 2, Month 2, needs legal review (employment status)
5. **Auto Services** — Priority 2, Month 2+, needs legal + insurance review

**Each Module Includes:**
- Customer flows (what can they do?)
- Partner/admin flows (what can partner staff manage?)
- Worker flows (how do workers execute?)
- Payment model (commission, fees, payout)
- Launch SLA (response time, fulfillment time)
- Success metrics (orders/day, satisfaction)
- Blockers & dependencies
- Status & next steps

**Status:** Module Leads not yet assigned

### 3. **BIKUBE_ADMIN_OS_ARCHITECTURE.md**
Specifies Filament 5 admin OS structure for multi-role operators.

**Navigation (15 Top-Level Groups):**
- Dashboard
- Command Center (strategic view)
- Orders & Dispatch (operations)
- Customers (CRM-light)
- Workers & HR (recruitment, payouts, onboarding)
- Partners (multi-tenant partner portals)
- Service Catalog (menu, scenarios, zones)
- Public Site (CMS, pages, SEO)
- Finance & Payments (incoming, outgoing)
- Support & Communications (tickets, bulk messaging)
- Analytics (dashboards, reports)
- Compliance & Security (audit, privacy, governance)
- Billing & Products (invoices, webhooks)
- Settings (platform configuration)
- Dev/Debug (hidden, for admins only)

**Design Principles:**
- Functional > Beautiful (operators care about speed)
- Role-based navigation (dispatcher sees dispatch, finance sees payments)
- Confirmation flows (prevent accidental bulk actions)
- Clear error messages (don't panic operators)
- Performance optimized (< 1s page load)

**Plugins:** None for MVP (Filament 5 native is sufficient)

**Status:** Architecture frozen, awaiting implementation

### 4. **BIKUBE_WORKER_ONBOARDING_ROADMAP.md**
Detailed plan for recruiting, verifying, contracting, and paying workers.

**Five Onboarding Stages:**
1. **Recruitment** (Week 0-1) — 15+ applications via Facebook, NAV.no, word-of-mouth
2. **Document Verification** (Week 1-2) — Manual review (future: BankID/MinID auto-verify)
3. **Contracts & Agreements** (Week 2-3) — Worker Agreement, Insurance, GDPR, NDA
4. **Background Check & Approval** (Week 3-4) — Police check, reference, interview, vehicle inspection
5. **Onboarding & Training** (Week 4+) — Video, manual, app training, first delivery supervised

**Identity & KYC:**
- **Phase 1 (MVP, Weeks 0-4):** Manual document verification by HR
- **Phase 2 (Month 2):** BankID integration (auto-identity, auto-bank-link)
- **Phase 3 (Month 3):** E-signature integration (contracts auto-signed)
- **Phase 4 (Future):** Insurance integration (group liability offered)

**Payout Profile:**
- Bank account (IBAN, holder name)
- Tax ID (SSN, org number)
- Payment preferences (weekly/bi-weekly)
- Validation (account holder match, IBAN checksum, test transfer)

**Success Metrics:**
- [ ] 20+ applications by Week 2
- [ ] 15+ approved by Week 4
- [ ] 80%+ retention after 4 weeks
- [ ] 10+ deliveries per worker by Week 4

**Status:** Awaiting Filament resources build (recruitment pipeline, doc verification, contracts, payout setup)

### 5. **BIKUBE_LEGAL_COMPLIANCE_FRAMEWORK.md**
Compliance strategy for operating legally in Norway (Narvik/Ballangen).

**Key Legal Issues:**
- **Worker Classification:** Contractors, not employees (requires fair agreement + documentation)
- **Liability:** BiKuBe liable for platform, worker liable for vehicle/conduct, partner liable for food quality
- **Payment:** Use licensed processor (Vipps, Stripe), BiKuBe never touches customer money
- **Insurance:** Liability (platform), cyber (data breach), workers compensation (if employees later)
- **Food Safety:** Partner responsibility (allergens, expiration), courier responsibility (packaging, timing)
- **Transport:** Worker insurance mandatory (vehicle), background check recommended
- **GDPR:** BiKuBe = controller, partner/worker = processors, 30-day response to data requests, 2-year retention

**Compliance Checklist (Pre-Launch):**
- [ ] Partner Agreement (reviewed, tested with 2+ partners)
- [ ] Customer ToS (reviewed, accepted on checkout)
- [ ] Worker Agreement (reviewed, signed with 3+ workers)
- [ ] Privacy Policy (drafted, published)
- [ ] Tax registration (business setup)
- [ ] Insurance (liability, cyber)
- [ ] Background checks (3+ workers)
- [ ] Data protection audit (GDPR compliance)

**Ongoing (Monthly):**
- Review complaints for patterns
- Audit payout accuracy
- Check worker insurance validity
- Review data access logs

**Status:** Awaiting legal counsel review (contracts, tax obligations, transport permits)

### 6. **BIKUBE_PLUGIN_STRATEGY.md**
Philosophy for plugin adoption (default: don't).

**Core Principle:** **Build, don't buy.** Plugins only if:
1. Feature is universally needed
2. Zero dependencies on maintainer
3. Minimal integration surface
4. Active maintenance
5. Clear rollback path
6. Free & open-source

**Current Plugins (MVP):** NONE
- Use Filament's built-in components only
- Use Laravel standard packages only
- Use Tailwind + Alpine.js for frontend

**Future Plugin Candidates (Post-MVP):**
- Laravel Excel (CSV import) — if bulk menu upload needed
- Spatie Query Builder (advanced filters) — if native filters insufficient
- Laravel Pulse (monitoring) — when we hit 1000 orders/day

**Rejected Plugins:**
- Bouncer (RBAC) — Laravel Gates/Policies sufficient
- Translatable Fields — Norwegian MVP doesn't need yet
- Full Calendar — HTML5 date/time sufficient
- Full-Text Search — Postgres LIKE sufficient for pilot

**Evaluation Matrix:** 8-point checklist before any plugin install

**Status:** Policy frozen, awaiting team adoption

---

## Master Action Items

### Immediate (This Week)
- [ ] **Assign Core Team Members** (match people to roles in Launch Team Structure)
- [ ] **Kickoff Meeting** (founder + team leads, 2 hours, set expectations & timeline)
- [ ] **Create Slack/Communication Channel** (daily standup, decision log)
- [ ] **Confirm Budget & Resources** (hours allocated per role, tool access)

### Week 1-2 (Prep Phase)
- [ ] **Legal Counsel Engagement** (contract review, tax consultation, 5 hours estimated)
- [ ] **Insurance Setup** (liability, cyber insurance quotes, TBD)
- [ ] **Filament Module Leads Assigned** (who builds food, grocery, auto modules?)
- [ ] **Worker Recruitment Channel Setup** (Facebook group, NAV.no posting, referral incentive)
- [ ] **Payment Processor Testing** (Vipps sandbox, Stripe test mode)

### Week 2-4 (Build Phase)
- [ ] **Admin OS Navigation Build** (implement 15 top-level groups, role-based filtering)
- [ ] **Worker Onboarding Resources** (recruitment pipeline, doc verification, contracts, payout setup)
- [ ] **GLF MaT Module Completion** (Filament resources, partner portal, menu management)
- [ ] **Grocery Module Foundation** (product catalog, store management, order flow)
- [ ] **Legal Documents Ready** (Partner Agreement, Worker Agreement, ToS, Privacy Policy — all reviewed)

### Week 4-6 (Validation Phase)
- [ ] **Worker Verification Process Test** (3+ workers onboarded, documents verified, contracts signed)
- [ ] **GLF MaT Partner Onboarded** (test account created, menu loaded, staff trained)
- [ ] **End-to-End UAT** (customer orders → partner confirms → worker delivers)
- [ ] **Admin Operator Training** (dispatcher, finance, support team trained on admin OS)
- [ ] **Compliance Audit** (GDPR, insurance, contracts all verified)

### Week 6-8 (Launch Phase)
- [ ] **Final Legal Sign-Off** (all agreements reviewed by counsel)
- [ ] **Go/No-Go Decision** (founder decides if ready to launch)
- [ ] **Marketing/PR** (partner announcement, local media, job posting)
- [ ] **Soft Launch** (internal testing, 2-3 trusted workers, 1-2 partners)
- [ ] **Public Launch** (open to all workers, activate GLF MaT partner, go live)

---

## Success Metrics (Pilot Target)

**By End of Week 4:**
- ✅ 15+ workers onboarded & verified
- ✅ 2+ partners (GLF MaT + 1 grocery store) test accounts live
- ✅ 100+ test orders created (internal + partner staff)
- ✅ Admin team can confirm order in < 1 minute
- ✅ Worker can accept & complete delivery in < 30 minutes
- ✅ Zero compliance violations

**By End of Pilot (Week 8+):**
- ✅ 40+ active workers
- ✅ 5+ live partners (food, grocery, auto services pilots)
- ✅ 500+ real customer orders
- ✅ $20k+ revenue generated
- ✅ NPS > 50 (customer satisfaction)
- ✅ Worker satisfaction > 7/10
- ✅ Partner satisfaction > 8/10
- ✅ Zero safety incidents
- ✅ 99.5% uptime

---

## Dependencies & Blockers

### External (Require Owner Decision)
1. **Legal Counsel** — Need Norwegian labor lawyer (5-10 hours) to review contracts
   - **Owner Action:** Contact law firm, negotiate rate
   
2. **Worker Insurance** — Need to confirm if worker liability insurance is mandatory in Norway
   - **Owner Action:** Check with Norwegian Transport Authority, insurance provider
   
3. **Payment Processor** — Need Vipps sandbox access for testing
   - **Owner Action:** Contact Vipps integration team, get credentials
   
4. **Partner Recruitment** — Need initial 2-3 partner commitments (GLF MaT + others)
   - **Owner Action:** Pitch partners, sign test agreements

### Internal (Engineering)
1. **Filament Admin Resource Build** — Navigation restructure, role-based filters
   - **Effort:** 20-30 hours
   - **Lead:** Filament Optimization Specialist
   
2. **Worker Onboarding Filament Resources** — Recruitment pipeline, doc verification, contracts
   - **Effort:** 15-20 hours
   - **Lead:** Senior Developer
   
3. **Module-Specific Admin Pages** — GLF MaT dashboard, Grocery dashboard, Auto dashboard
   - **Effort:** 30-40 hours (split across modules)
   - **Lead:** Filament Specialist + Senior Developer
   
4. **Payment Payout System** — Worker payout reconciliation, bank transfer integration
   - **Effort:** 10-15 hours
   - **Lead:** Backend Architect

### Regulatory (Compliance Team)
1. **Regulatory Permits** — Confirm if transport/food delivery permits needed
   - **Owner Action:** Check municipality & Norwegian Food Authority
   - **Timeline:** Urgent (needed pre-launch)
   
2. **Tax Registration** — Confirm VAT, income tax, employer tax obligations
   - **Owner Action:** Contact Norwegian Tax Authority, accountant
   - **Timeline:** Urgent (needed pre-launch)

---

## Skill Clusters Used in Planning

**PLANNING & STRATEGY:**
- ✅ Product Shepherd (scope, acceptance criteria)
- ✅ Senior Project Manager (timelines, dependencies)
- ✅ Sprint Prioritizer (module prioritization)
- ✅ Business Strategist (go-to-market, partner strategy)
- ✅ Reality Checker (no fake data, honest assessment)
- ✅ Evidence Collector (proof requirements, UAT validation)

**ENGINEERING & ARCHITECTURE:**
- ✅ Software Architect (system design, module organization)
- ✅ Backend Architect (domain model, order flow, dispatch)
- ✅ Codebase Onboarding Engineer (current state audit)
- ✅ Database Optimizer (schema review, migration planning)
- ✅ Code Reviewer (quality gates, security)

**ADMIN OS & FILAMENT:**
- ✅ Filament Optimization Specialist (navigation, UX, operator workflows)
- ✅ UI Designer (layout, component structure, accessibility)
- ✅ UX Architect (operator journey, error handling, workflow clarity)
- ✅ Workflow Architect (dispatch process, exception handling, SOP docs)
- ✅ Workflow Optimizer (fast decisions, bulk actions, confirmations)

**WORKER ONBOARDING & HR:**
- ✅ HR Onboarding (recruitment, document verification, training)
- ✅ Recruitment Specialist (sourcing, screening, referral programs)
- ✅ Agentic Identity & Trust (KYC framework, BankID roadmap)
- ✅ Document Generator (contract templates, offer letters)
- ✅ Compliance Auditor (GDPR, background checks, data retention)

**LEGAL & FINANCE:**
- ✅ Legal Compliance Checker (contracts, terms, regulatory)
- ✅ Compliance Auditor (GDPR, payment law, transport regs)
- ✅ Tax Strategist (worker classification, income reporting)
- ✅ Bookkeeper/CFO (payout accuracy, reconciliation, reporting)

**INTENTIONALLY NOT USED:**
- ❌ All China market roles (not relevant)
- ❌ Blockchain/Solidity roles (not needed)
- ❌ Game engines, real estate, healthcare (not in scope)
- ❌ Social media, podcast, video (marketing comes later)

---

## Who Should Own What

| Document | Primary Owner | Support | Review By |
|----------|---------------|---------|-----------|
| Launch Team Structure | Founder / CEO | Product Manager | Board (if exists) |
| Pilot Module Ownership | Product Manager | Module Leads | Founder |
| Admin OS Architecture | Filament Specialist | Backend Architect | Product Manager |
| Worker Onboarding | HR Manager | Compliance Officer | Founder, Legal |
| Legal Compliance | Legal Counsel (external) | Compliance Officer | Founder, Board |
| Plugin Strategy | Backend Architect | Frontend Lead | Engineering Lead |

---

## How to Use These Documents

### For the Founder
1. **Review Launch Team Structure** — Make assignments (who is your engineering lead?)
2. **Review Pilot Modules** — Decide go/no-go on each module timeline
3. **Assign Module Leads** — Who owns GLF MaT? Grocery? Auto?
4. **Approve Timeline** — Realistic 8-week pilot launch?
5. **Confirm Budget** — Are the FTE estimates correct?

### For Engineering Lead
1. **Review Admin OS Architecture** — Is Filament navigation plan realistic?
2. **Review Plugin Strategy** — Agree with "no plugins for MVP" approach?
3. **Assign Filament Lead** — Who will own admin OS build?
4. **Plan Sprints** — Break 8-week timeline into 2-week sprints
5. **Estimate Effort** — Are hours estimates realistic? (20-30 for admin, etc.)

### For Legal Counsel
1. **Review Legal Compliance Framework** — Key legal risks identified?
2. **Review Worker Onboarding** — Contractor classification sustainable?
3. **Draft Contracts** — Partner Agreement, Worker Agreement, ToS
4. **Check Compliance** — GDPR, payment law, transport regs covered?
5. **Sign-Off** — Pre-launch legal stamp of approval

### For Operators (Post-Launch)
1. **Follow Admin OS Navigation** — Where to find what (Dispatch Center, Orders, Workers, etc.)
2. **Follow Operator SOPs** — How to confirm order, assign worker, handle complaint
3. **Follow Security Policies** — Who can access what data
4. **Follow Escalation Paths** — When to call manager vs. CEO

---

## Risks & Mitigations

| Risk | Likelihood | Impact | Mitigation |
|------|-----------|--------|-----------|
| Worker classification challenged by labor authority | Medium | High | Clear contractor agreement, fair terms, documentation |
| Legal delays (contract review) | Medium | Medium | Engage lawyer this week, parallel path (non-binding partnerships) |
| Payment processor integration issues | Low | High | Test in sandbox early (Week 1), fallback to manual (Week 0) |
| No partner (GLF MaT) willing to pilot | Low | High | Backup partners identified, test with internal data |
| Admin OS too complex, operators slow | Medium | Medium | Simple MVP design, operator training, iterative UX improvements |
| Worker churn (too many early dropouts) | Medium | Medium | Fair pay, clear expectations, referral incentives, support |
| Compliance violations found | Low | High | Monthly audits, legal review, proactive fixes |

---

## Roadmap (High-Level)

```
WEEK 0 (This week)
├─ Assign core team members
├─ Kickoff meeting (2 hours)
├─ Engage legal counsel (contract review)
└─ Start worker recruitment (Facebook, NAV.no)

WEEK 1-2 (Prep)
├─ Admin OS navigation build (Filament)
├─ Worker onboarding Filament resources (doc verification, contracts)
├─ Legal documents drafted & reviewed
├─ Payment processor testing (Vipps sandbox)
└─ GLF MaT partner initial pitch

WEEK 2-4 (Build)
├─ Admin OS complete (15 groups, role-based nav)
├─ Worker onboarding process live (first 5 workers test)
├─ GLF MaT module complete (menu, orders, delivery)
├─ Grocery module foundation (product catalog, store setup)
├─ Legal documents finalized & signed
└─ Compliance pre-audit

WEEK 4-6 (Validate)
├─ Worker verification test (3+ workers onboarded)
├─ GLF MaT UAT (order → confirmation → delivery)
├─ Admin operator training (dispatcher, finance, support)
├─ End-to-end testing (customer journey)
└─ Final compliance audit

WEEK 6-8 (Launch)
├─ Legal sign-off (all agreements approved)
├─ Soft launch (internal + trusted workers)
├─ Go-live decision (founder approval)
├─ Public launch (announcement, marketing)
├─ Monitor & support (first 100 orders)
└─ Retrospective & next phase plan

MONTH 2-3 (Growth)
├─ Grocery delivery launch
├─ Auto services MVP
├─ Worker recruitment ramp (20 → 40)
├─ Partner onboarding (2 → 5 partners)
└─ Performance optimization (analytics, efficiency)

MONTH 3+ (Scale)
├─ BankID/MinID integration (worker identity)
├─ E-signature integration (contracts)
├─ Payment integration (real online payments)
├─ Marketing & PR (growth campaign)
└─ Next geographic expansion (Tromsø, Bodø)
```

---

## Next Action (Today)

**For Founder:**
1. Read all 6 planning documents (1-2 hours)
2. Schedule team kickoff for tomorrow (15 min setup)
3. Assign core team members (engineering lead, product manager, operations lead)
4. Contact legal counsel (request contract review proposal)
5. Reply with approval/feedback to team

**For Engineering Lead (Once Assigned):**
1. Review Admin OS Architecture + Plugin Strategy
2. Assign Filament Lead + Senior Developers (who builds what)
3. Plan 8-week sprint breakdown (2-week sprints)
4. Identify technical blockers (Vipps sandbox, Postgres features, etc.)

**For Product Manager (Once Assigned):**
1. Review Pilot Modules + Launch Team Structure
2. Prioritize module timelines (is Week 7 realistic for GLF MaT?)
3. Start partner outreach (GLF MaT, grocery store, auto services)
4. Create acceptance criteria per module (what "done" looks like)

**For HR/Onboarding Lead (Once Assigned):**
1. Review Worker Onboarding Roadmap
2. Set up recruitment channels (Facebook group, NAV.no, contacts)
3. Draft worker communication (landing page, application form, confirmation email)
4. Contact background check provider (timeline, cost)

---

## Success = This Plan Working

- ✅ Teams assigned and clear on roles
- ✅ Legal documents reviewed & signed
- ✅ Worker onboarding process running (3+ workers by Week 4)
- ✅ GLF MaT launch on schedule (Week 7)
- ✅ Admin operators trained & productive
- ✅ Zero compliance violations
- ✅ 500+ customer orders by Week 8
- ✅ Team ready to scale to Month 3 (Grocery, Auto, 40+ workers)

---

**Document Prepared By:** Валера (Product Planning & Strategy Agent)  
**Planning Mode:** Read-only, no code, no DB writes  
**Skill Clusters Used:** Core Strategy, Architecture, Admin OS, Worker Onboarding, Legal/Finance, Partnership  
**Date Completed:** 2026-06-18, 22:15 UTC  
**Status:** ✅ PLANNING COMPLETE — Ready for Implementation Phase
