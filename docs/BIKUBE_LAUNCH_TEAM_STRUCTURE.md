---
Title: BiKuBe OS Launch Team Structure
Date: 2026-06-18
Status: PLANNING
Scope: Org structure for BiKuBe pilot launch in Narvik/Ballangen
Audience: Founder, Core Team, Stakeholders
---

# BiKuBe OS Launch Team Structure

## Mission
Build a production-grade local services operating system for Norway (Narvik/Ballangen pilot), structured as a cohesive launch team with clear accountability, skill clusters, and decision authority.

---

## Executive Leadership (1 person)

### Founder / Product Owner / CEO
**Responsibilities:**
- Final product decisions (scope, features, partner strategy)
- Business strategy (go-to-market, pricing, partnerships)
- Investor relations & fundraising narrative
- Risk acceptance (what breaks, what doesn't)
- Budget & resource allocation

**Decision Authority:** Go/no-go on:
- Partner onboarding (who pilots with us)
- Feature freezes & scope changes
- Payment/legal integrations
- Marketing spend & outreach

**Success Metric:** Ship Narvik pilot by [DATE], onboard 1-2 partners, demonstrate $[X] transaction volume

---

## Platform Engineering (Lead: [TBD])

### Core Role: Backend Architect / Tech Lead
**Owns:**
- Laravel domain model (Order, Request, ServiceScenario, Worker, Partner, Customer)
- Database schema (PostgreSQL optimization, migration strategy)
- API contracts (Order engine, dispatch, tracking, payments)
- Worker/courier workflow (assignment, acceptance, pickup, delivery, completion)
- Security baseline (auth, policies, data access)

**Does NOT own:** UI, Filament structure, visual design (those are separate roles)

**Accountable for:**
- Order creation latency < 500ms
- Worker assignment SLA (2 min max after confirmation)
- No data loss / transaction integrity
- Payment readiness (Vipps wired, Stripe ready)
- Security review of PII handling (GDPR, KYC)

**Team Size:** 1-2 developers

---

### Core Role: Senior Developer / Laravel Specialist
**Owns:**
- Laravel feature implementation (controllers, services, middleware)
- Blade template maintenance (public pages)
- Livewire components where needed
- Database migrations & seeders
- Integration testing (API routes, workflows)
- Code review & tech debt prevention

**Accountable for:**
- Code quality (no N+1 queries, proper exception handling)
- Performance (response times, database indexes)
- Maintainability (clear naming, minimal complexity)
- Test coverage on critical paths (order flow, worker assignment)

**Team Size:** 1-2 developers

---

### Core Role: Database Optimizer
**Owns (read-only until migrations approved):**
- Schema audits (missing indexes, denormalization opportunities)
- Query optimization (EXPLAIN ANALYZE)
- Migration planning (safe rollout, rollback strategy)
- Backup/restore procedures

**Does NOT implement** without explicit owner approval.

**Accountable for:**
- No unplanned downtime from migrations
- Data integrity checks before/after schema changes
- Performance regression detection

**Team Size:** 0.5 (part-time, pulls in for schema changes)

---

### Core Role: DevOps / SRE
**Owns:**
- Server health monitoring (CPU, memory, disk, connections)
- Log aggregation & alerting (Laravel, Nginx, system)
- Backup automation & disaster recovery drills
- Deployment process (safe rollout, rollback)
- Performance monitoring (APM, slow query logs)

**Accountable for:**
- 99.5% uptime SLA during pilot
- <1min incident response & root cause analysis
- Zero data loss (proven backup tests)
- Fast rollback (<5min) if deploy breaks

**Team Size:** 0.5 (shared across other projects)

---

## Admin OS / Operations (Lead: [TBD])

### Core Role: Filament Optimization Specialist / Admin UX Architect
**Owns:**
- Filament resource structure (clean navigation, no clutter)
- Admin dashboard layouts (stats, insights, action panels)
- Admin workflows (bulk operations, filters, exports)
- Permission/RBAC system (who sees what)
- Admin user training & SOP documentation

**Does NOT own:** Data models or validation rules (that's Backend Architect)

**Accountable for:**
- Operator satisfaction (fast, intuitive admin actions)
- Zero accidental data loss in admin (confirmations, soft deletes)
- Admin route security (cannot access unauthorized data)
- Operator onboarding time < 2 hours

**Team Size:** 1 designer/developer

---

### Core Role: Workflow Architect / Operations Designer
**Owns:**
- Happy paths for each operator role (dispatcher, support, finance, worker manager)
- Exception handling (order cancellation, worker no-show, payment failure)
- Handoff contracts (what data moves between systems)
- SOP documentation (step-by-step guides for humans)

**Accountable for:**
- Operator productivity (12 sec per order confirmation, etc.)
- Human error prevention (forms with validation, confirmations)
- Observable state (operators always know what's happening)
- Clear escalation paths for exceptions

**Team Size:** 1 (often same person as UX Architect)

---

## Public Pages & Brand (Lead: [TBD])

### Core Role: Frontend Developer / Public Page Builder
**Owns:**
- Landing pages for public URL (home, service categories)
- Service/partner pages (module-specific flows like GLF MaT, grocery, car services)
- Form UI/UX (delivery requests, table booking, worker signup)
- Mobile responsiveness (Tailwind, Alpine.js)
- Asset pipeline (images, SVGs, fonts)

**Does NOT own:** Backend form handling or data models

**Accountable for:**
- Page load < 2s (desktop & mobile)
- Mobile usability (no layout breaks on 320px screens)
- Accessibility (WCAG AA, keyboard navigation)
- Brand consistency (color, typography, spacing)
- No external dependencies on blocked resources

**Team Size:** 1-2 designers/developers

---

### Core Role: Brand Guardian / Design Lead
**Owns:**
- Visual identity (BiKuBe OS brand, local services tone)
- Design system (colors, typography, components)
- Content tone & messaging (professional, trustworthy, local)
- Partner brand protection (no logo misuse, visual consistency)

**Does NOT own:** Implementation (code) or copy (that's content team)

**Accountable for:**
- All public pages feel like "BiKuBe OS" (cohesive brand)
- Premium visual quality (no rough edges, typos, dated design)
- Partner pages feel premium (GLF MaT looks restaurant-grade)
- Accessibility compliance (color contrast, text readability)

**Team Size:** 0.5 (shared across brand efforts)

---

## Operations & Dispatch (Lead: [TBD])

### Core Role: Dispatch Manager / Operations Lead
**Owns:**
- Dispatch workflow design (how orders become worker assignments)
- Worker assignment logic (fair distribution, geography, skill)
- Exception handling (worker no-show, customer complaints)
- Operations analytics (order volume, worker utilization, SLA)

**Accountable for:**
- Order fulfillment SLA (95% within promised time)
- Worker satisfaction (fair assignments, transparent pay)
- Customer satisfaction (reliable delivery, professional behavior)
- Cost optimization (worker idle time, fuel efficiency)

**Team Size:** 1 (human dispatcher for pilot, can be PM wearing two hats)

---

### Core Role: Support Specialist / Customer Success
**Owns:**
- Customer support workflows (ticket intake, resolution)
- Worker support (payment questions, document issues)
- Partner support (order management, dashboard help)
- Complaint resolution & escalation

**Accountable for:**
- Customer satisfaction (NPS > 50 in pilot)
- Support response < 4 hours
- Zero unresolved complaints at end of day
- Support data for product improvements

**Team Size:** 1 (part-time in pilot, scales as volume grows)

---

## Worker Onboarding & HR (Lead: [TBD])

### Core Role: HR / Onboarding Specialist
**Owns:**
- Worker recruitment (sourcing, screening, referrals)
- Onboarding (documents, training, profile setup)
- Compliance (contracts, insurance, BankID/MinID verification)
- Payout profile setup (bank details, tax ID)

**Does NOT own:** Worker payment (that's Finance)

**Accountable for:**
- 15+ active workers by month 2 of pilot
- Zero compliance violations (all documents verified)
- Worker satisfaction (clear expectations, support)
- Zero payment delays (proper bank details collected)

**Team Size:** 1 (recruiter + admin assistant)

---

### Core Role: Identity & Compliance Officer
**Owns:**
- BankID/MinID/Buypass integration planning (when providers connected)
- Document verification workflow (driving license, insurance, TB test)
- Manual approval process (until automated providers ready)
- Data privacy & GDPR compliance (PII retention, consent)

**Accountable for:**
- 100% worker documentation verified before first delivery
- Zero identity fraud
- GDPR compliance (no data leaks, proper retention)
- Audit-ready documentation

**Team Size:** 0.5 (security/compliance person)

---

## Finance & Legal (Lead: [TBD])

### Core Role: Finance Controller / CFO
**Owns:**
- Payment processing (Vipps, manual, Stripe future)
- Worker payouts (weekly/bi-weekly, tax reporting)
- Revenue recognition (customer payments, partner fees)
- Monthly financial statements
- Payment provider integration testing

**Does NOT own:** Legal contracts (that's Legal)

**Accountable for:**
- 100% payout accuracy (no underpayments)
- Weekly reconciliation (no variance > $100)
- Tax reporting ready for Norwegian authorities
- Payment fraud detection

**Team Size:** 0.5 (CFO or accountant)

---

### Core Role: Legal & Compliance Advisor
**Owns:**
- Partner agreements (GLF MaT, future partners)
- Worker contracts (employment status, responsibility)
- Customer terms of service & privacy policy
- Regulatory compliance (transport, food delivery, insurance)

**Does NOT own:** Implementation or technical decisions

**Accountable for:**
- Zero legal liability exposure (contracts reviewed)
- Worker status clarity (contractor vs. employee)
- Insurance requirements met (workers, liability, product)
- Regulatory requirements documented

**Team Size:** 0.5-1 (external legal counsel for contracts)

---

## Product & Strategy (Lead: [TBD])

### Core Role: Product Manager / Strategy Lead
**Owns:**
- Pilot roadmap (phases, features, timelines)
- Partner strategy (who to onboard, when, how)
- Feature prioritization (order creation > payments > reviews)
- Success metrics (orders/day, worker productivity, NPS)
- Go-to-market strategy (pilot launch, partner communication)

**Does NOT own:** Implementation (that's engineering)

**Accountable for:**
- Scope discipline (no gold-plating, MVP focus)
- Clear acceptance criteria for every phase
- Partner satisfaction (easy onboarding, clear value)
- Data-driven decisions (tracking KPIs)

**Team Size:** 1 (can be founder wearing this hat)

---

### Core Role: Reality Checker / Evidence Collector
**Owns:**
- Proof that features actually work (screenshots, videos, test data)
- Validation of "no fake data" rule (real orders, real workers)
- UAT confirmation (features tested in real browsers)
- Bug triage & prioritization (what breaks pilot)
- Documentation of blockers & dependencies

**Does NOT own:** Building features (that's engineering)

**Accountable for:**
- Zero production surprises (all features tested before ship)
- Clear evidence of what's real vs. disabled
- Public confidence that "production-ready" means something
- Honest status reports to founder

**Team Size:** 0.5 (QA mindset, high skepticism)

---

## Minimum Viable Team (MVP)

| Role | Person | Org | Hours |
|------|--------|-----|-------|
| Founder | [YOU] | - | 40h |
| Backend Architect | [Dev 1] | Tech | 40h |
| Senior Developer | [Dev 2] | Tech | 40h |
| Frontend Developer | [Dev 3] | Tech | 40h |
| Filament/Admin UX | [Dev 4] | Ops | 40h |
| Product Manager | [Founder or PM] | Product | 20h |
| Dispatch Manager | [Ops Lead] | Ops | 20h |
| Finance/Payouts | [CFO] | Finance | 10h |
| HR/Onboarding | [HR] | HR | 20h |
| Reality Checker | [QA] | Product | 20h |

**Total:** 250h/week = ~6.25 FTE for 8-week pilot launch

---

## Org Chart (Pilot Phase)

```
FOUNDER / CEO (Product, Partner Strategy)
├── Engineering Lead (Backend Architect)
│   ├── Senior Developer 1
│   ├── Senior Developer 2
│   └── Database/DevOps (0.5)
├── Operations Lead (Dispatch Manager)
│   ├── Filament/Admin UX
│   ├── Workflow Architect
│   ├── Support Specialist (0.5)
│   └── Reality Checker (0.5)
├── Public Pages Lead (Frontend Developer)
│   ├── Brand Guardian (0.5)
│   └── Frontend Dev 2 (if budget allows)
├── Finance/Legal Lead (CFO)
│   ├── Accountant (0.5)
│   └── Legal Counsel (external)
└── HR/Onboarding Lead
    ├── Recruitment Specialist (0.5)
    └── Compliance Officer (0.5)
```

---

## Decision Authority Matrix

| Decision | Authority | Consulted | Informed |
|----------|-----------|-----------|----------|
| Feature scope / MVP definition | Founder + Product Manager | Engineering Lead, Reality Checker | All |
| Partner onboarding | Founder | Legal, HR, Dispatch | Sales, Support |
| Payment provider selection | Founder + CFO | Backend Architect, Security | - |
| Worker pay rate / model | Founder + HR | Finance, Dispatch | - |
| Infrastructure changes | DevOps + Backend Arch | Founder, Finance | - |
| Design/brand direction | Brand Guardian | Frontend Lead, UX Arch | - |
| Bug prioritization | Product Manager + Reality Checker | Engineering Lead | All |
| Data schema changes | Backend Architect | Database Optimizer, DevOps | Product Manager |
| Legal/contract issues | Legal Counsel | Founder, Finance, HR | - |

---

## Communication Cadence

### Daily (15 min standup)
- Engineering: blocker updates, code review needs
- Operations: dispatch issues, worker problems
- Support: urgent customer complaints

### Weekly (1 hour sync)
- Full team: progress, blockers, next week plan
- Finance: payout reconciliation, payment issues
- HR: worker onboarding, compliance status

### Bi-weekly (2 hour planning)
- Founder + Product Manager + Engineering Lead
- Roadmap updates, scope decisions, partner readiness

### Monthly (quarterly review style)
- All teams: KPI review, retrospective, next month goals
- Partner feedback review
- Financial recap

---

## Success Metrics by Role

### Founder
- [ ] Pilot launched on schedule
- [ ] 2+ partners onboarded
- [ ] $[X] revenue generated
- [ ] Investor confidence (clear demo, team trust)
- [ ] Zero regulatory violations

### Engineering Lead
- [ ] System uptime > 99.5%
- [ ] Order creation latency < 500ms
- [ ] Zero production data loss
- [ ] Code coverage > 60% on critical paths
- [ ] Zero security vulnerabilities discovered in audit

### Product Manager
- [ ] All MVP features shipped on time
- [ ] Partner satisfaction > 8/10
- [ ] Customer NPS > 50
- [ ] No scope creep (MVP unchanged after kickoff)
- [ ] Clear evidence of what's real vs. disabled

### Operations/Dispatch
- [ ] 95% order fulfillment SLA met
- [ ] Worker satisfaction > 7/10
- [ ] Dispatch response time < 5min
- [ ] Zero safety incidents
- [ ] Clear SOP documentation

### Finance
- [ ] 100% payout accuracy
- [ ] Weekly reconciliation variance < $100
- [ ] Tax reporting ready for authorities
- [ ] Payment fraud detection implemented

### HR
- [ ] 15+ active workers by month 2
- [ ] 100% compliance documentation verified
- [ ] Worker retention > 80%
- [ ] Zero onboarding delays

---

## Escalation Paths

**Technical Blocker** → Backend Architect → Founder  
**Partner Issue** → Dispatch Manager → Founder  
**Finance/Payment Issue** → CFO → Founder  
**Compliance/Legal Issue** → Legal Counsel → Founder  
**Customer Complaint** → Support → Dispatch Manager → Founder  
**Worker Problem** → HR → Dispatch Manager → Founder

---

## Next Steps

1. **Assign people** to each core role (even if part-time or fractional)
2. **Set start date** for pilot phase (Week 1: Kickoff, Weeks 2-4: MVP build, Weeks 5-6: Validation, Week 7: Launch)
3. **Create team Slack/chat** for daily coordination
4. **Document current blockers** (what's stopping us from starting)
5. **Confirm resource allocation** (budget, hours, access)
6. **Set KPI dashboard** for weekly tracking

---

**Document Owner:** Product Manager / Founder  
**Review Frequency:** After each pilot milestone  
**Last Updated:** 2026-06-18  
**Status:** PLANNING — Awaiting team assignments
