---
Title: BiKuBe Legal & Compliance Framework
Date: 2026-06-18
Status: PLANNING
Scope: Legal, regulatory, and compliance strategy for Narvik/Ballangen pilot
Audience: Founder, Legal Counsel, CFO, Compliance Officer
---

# BiKuBe Legal & Compliance Framework

## Mission
Operate the BiKuBe pilot with zero legal violations while maintaining transparent, fair terms with workers, partners, and customers.

**Core Principle:** Compliance is not a checkbox. It's built into every workflow, contract, and decision.

---

## Jurisdiction & Applicable Laws

**Pilot Region:** Narvik & Ballangen, Nordland County, Norway

**Key Jurisdictions:**
- Norwegian Labor Law (Arbeidsrettslovgivningen)
- Norwegian Consumer Law (Forbrukerkjøpsloven)
- GDPR (EU Data Protection Regulation)
- Norwegian Transport Regulations (for delivery services)
- Norwegian Tax Law (income reporting, VAT if applicable)

---

## Worker Classification & Employment Law

### Current Model: Contractor / Gig Worker

**Legal Status:**
Workers are **independent contractors**, NOT employees.

**Implications:**
- BiKuBe does NOT provide: salary, benefits (health, pension), unemployment insurance
- Workers ARE responsible for: own taxes, own insurance, own business setup
- Relationship: Task-based (per-delivery payment), not hourly/salary
- Control: Workers choose when/if to work, set their own hours

**Risk:** If labor authority classifies workers as employees, BiKuBe liable for back wages, benefits, taxes.

**Mitigation:**
1. **Clear Agreement** stating contractor status
2. **Fair Terms** (no forced shifts, no below-minimum-wage rates)
3. **Worker Independence** (workers can work for competitors)
4. **Income Transparency** (clear per-delivery rates, no hidden deductions)
5. **Documentation** (every worker signs agreement, receives payout statements)

**Current Contract Language (Draft):**
```
Worker Agreement — Contractor Status

"BiKuBe is a platform that connects independent couriers with delivery
requests. You work as a self-employed contractor, not as an employee.

You:
- Decide when to work and when to rest
- Choose which jobs to accept
- Are responsible for your own taxes and insurance
- Can work for other delivery platforms
- Receive payment per delivery completed

BiKuBe:
- Provides the job matching platform
- Sets the per-delivery rate
- Handles customer disputes
- Provides insurance (liability, if available)
- Does not provide: salary, benefits, vacation, sick leave
"
```

**Labor Law Review Needed:** Norwegian labor lawyer must review final agreement.

---

## Worker Protections & Fair Wages

### Minimum Compensation
- **Delivery Rate:** 100-200 kr per delivery (market-competitive for Narvik)
- **Fuel Reimbursement:** If using personal vehicle, mileage deduction (or flat rate TBD)
- **Wait Time:** If pickup > 15 min, additional 50 kr (prevent unpaid waiting)
- **No Unpaid Work:** Every task has a rate; no free "testing" jobs

### Insurance & Liability
**Current (MVP Phase):**
- BiKuBe assumes NO liability for worker accidents, vehicle damage, injuries
- Worker must have own vehicle insurance (liability, comprehensive)
- Worker must have own health/accident insurance

**Future (Post-Pilot, Month 3+):**
- Investigate group liability insurance for workers
- Partner with Norwegian insurance provider
- Offer optional coverage (premium deducted from payout)

**Customer Damage Liability:**
- If worker breaks customer's item, customer can file claim
- BiKuBe facilitates dispute resolution (worker + customer + BiKuBe)
- Outcome: Worker pays, BiKuBe reimburses (if insurance), or customer accepts damage

### Worker Tax Reporting
**Current State:**
- Workers are responsible for own tax reporting
- BiKuBe provides payout statements (earnings summary)
- Workers must file self-employed tax return (if above threshold)

**Future Compliance:**
- BiKuBe may need to register workers for VAT (if income > threshold)
- BiKuBe may need to report earnings to Norwegian Tax Authority (if required)
- **Legal Review Needed:** What's the reporting threshold?

---

## Partner (Restaurant, Store) Agreements

### Standard Partner Agreement (TBD)
```
BiKuBe Partner Agreement

1. SERVICE DESCRIPTION
   BiKuBe provides a platform to list your business and receive delivery
   orders / table reservations / service requests from customers.

2. FEES & COMMISSION
   - Commission: [X]% of order value (or flat fee per order)
   - Delivery Fee: BiKuBe charges customer; Partner keeps order value
   - Payout: Weekly to partner bank account (net of commission)

3. CONTENT RESPONSIBILITIES
   - Partner provides: menu items, photos, descriptions, prices
   - Partner must: keep menu accurate, update pricing in real-time
   - Partner is liable: for food safety, allergen info, quality
   - BiKuBe is NOT liable: for food poisoning, allergic reactions, quality complaints

4. CUSTOMER DATA
   - Partner receives: customer name, phone, address, special requests
   - Partner must NOT: share customer data with third parties
   - Partner must: keep data confidential, comply with GDPR
   - BiKuBe is: data controller; Partner is data processor

5. DISPUTE RESOLUTION
   - Customer wants refund → Partner decides (refund or redeliver)
   - If no agreement → BiKuBe mediates (fair decision)
   - If customer files claim → BiKuBe deducts from partner payout

6. TERMINATION
   - Either party: 30-day notice
   - Immediate termination if: illegal activity, GDPR violation, fraud
   - Partner gets payout for all completed orders (before termination date)

7. LIABILITY
   - Partner is liable: for food, service quality, GDPR compliance
   - BiKuBe is liable: for platform availability, worker conduct, data breach
   - Each party: insures own operations

8. AGREEMENT TERM
   - Starts: When partner account created
   - Ends: When partner requests termination or BiKuBe terminates
   - Amendments: Either party can propose changes with 30-day notice
```

**Review Status:** Legal review needed (Norwegian language, local law compliance)

---

## Customer (Delivery/Service) Terms of Service

### Current (Basic, Needs Expansion)
```
BiKuBe Service Terms (Summary)

1. ORDER PLACEMENT
   - You place order on BiKuBe platform
   - You provide: delivery address, phone, special requests
   - Order is binding once submitted (cancellation possible if partner agrees)

2. PAYMENT
   - You pay through BiKuBe (Vipps, card, etc.)
   - Payment reserved immediately
   - Refund processed if: order cancelled, order not fulfilled, defective service

3. DELIVERY
   - BiKuBe arranges courier (not responsible for punctuality)
   - Courier phones 10 min before arrival
   - You confirm receipt at address
   - After receipt: order complete, no refund (unless defect)

4. COMPLAINTS & REFUNDS
   - Issue within 24 hours of delivery
   - Photo evidence of problem (preferred)
   - BiKuBe investigates and decides
   - Refund issued if legitimate complaint

5. LIABILITY
   - You: responsible for address accuracy
   - BiKuBe: not liable for late delivery (reasonable best-effort)
   - Partner (restaurant): liable for food quality, allergens
   - Courier: not liable for quality (hired by partner)

6. DATA & PRIVACY
   - BiKuBe collects: name, phone, address, payment info
   - BiKuBe uses: for delivery, support, analytics
   - BiKuBe shares: with partner (for their records) and courier (for pickup)
   - You can: request data access, request deletion after 2 years
```

**Status:** Placeholder; legal review needed for full TOS

---

## Data Privacy & GDPR Compliance

### Data Controller vs. Processor
- **BiKuBe = Data Controller** (makes decisions on data use)
- **Partner = Data Processor** (receives customer data to fulfill order)
- **Worker = Data Processor** (receives customer address to deliver)

### Personal Data Collected
1. **Customer:** name, phone, address, payment method, email (order history)
2. **Partner:** business name, phone, email, bank account, tax ID, contact person
3. **Worker:** name, DOB, address, phone, email, bank account, license, SSN

### Data Processing Purposes
| Data | Purpose | Legal Basis | Retention |
|------|---------|-------------|-----------|
| Customer order info | Fulfill order, contact | Performance of contract | 2 years |
| Customer payment | Process payment, dispute resolution | Legal obligation (tax) | 5 years |
| Customer feedback | Improve service, fraud prevention | Legitimate interest | 2 years |
| Partner business info | Platform operation, payout | Performance of contract | While active + 2 years |
| Partner tax ID | Tax reporting (if required) | Legal obligation | 5 years |
| Worker identity | Onboarding, background check | Performance of contract | While active + 2 years |
| Worker bank account | Payout processing | Performance of contract | While active + 2 years |
| GPS location (worker) | Dispatch, tracking, fraud prevention | Performance of contract + consent | 6 months (for tracking history) |

### GDPR Rights (How BiKuBe Complies)

**Right of Access:** "Show me what data you have on me"
- **How:** Filament admin reports (export worker data, customer data, etc.)
- **Timeline:** 30 days
- **Implementation:** [TBD] Data export feature

**Right to Erasure:** "Delete my data"
- **Exception:** Legal holds (tax records, dispute liability, 5 years)
- **Exception:** Lawful basis (can't delete if required by law)
- **How:** Worker/customer requests deletion → Admin reviews → System soft-deletes
- **Implementation:** [TBD] Deletion workflow + audit trail

**Right to Portability:** "Give me my data in standard format"
- **How:** CSV export of all personal data
- **Format:** Name, phone, email, address, transaction history, feedback
- **Implementation:** [TBD] Data export feature

**Right to Object:** "Stop using my data for this purpose"
- **How:** Customer can opt-out of marketing emails
- **How:** Worker can opt-out of GPS tracking (delivery jobs only, no tracking)
- **Implementation:** [TBD] Preference center

### Data Breach Response Plan
```
IF BREACH SUSPECTED:

1. DETECT (within 24 hours)
   - Customer reports suspicious charge
   - System detects unauthorized access attempt
   - Worker reports missing documents

2. INVESTIGATE (within 48 hours)
   - Check logs (what data was accessed?)
   - Check if encrypted (if encrypted, low risk)
   - Estimate scope (1 customer? 100?)

3. ASSESS RISK (within 72 hours)
   - Is data published publicly?
   - Can data be linked to real person?
   - What's the damage scenario?

4. NOTIFY (within 72 hours if required)
   - If HIGH RISK: Notify Norwegian Data Protection Authority
   - If HIGH RISK: Notify affected individuals
   - If LOW RISK: Document internally, no notification

5. REMEDIATE
   - Reset passwords
   - Change API keys
   - Restore from backup if needed
   - Post-incident review (what failed?)
```

**Contact:** Norwegian Data Protection Authority: [CONTACT]

---

## Payment & Money Handling Compliance

### Payment Processor (Vipps/Stripe)
- BiKuBe is NOT a bank (no license needed)
- BiKuBe is a merchant using licensed processor
- All customer funds go directly to Vipps/Stripe escrow
- BiKuBe never touches customer money (good for compliance)

### Payout to Workers
- Weekly/bi-weekly payout to worker bank accounts
- Finance team reconciles: earnings - commission - deductions = payout
- Payout processor (e.g., Stripe Connect) handles transfers
- BiKuBe retains records for 5 years (tax compliance)

### Compliance Notes
- [ ] Implement AML (anti-money laundering) checks if required
- [ ] Track large transactions (>50k kr) for regulatory reporting
- [ ] Maintain payout records for tax authority audits
- [ ] No cash handling (digital only, reduces fraud risk)

---

## Transport & Delivery Regulations

### Goods in Transit
- BiKuBe workers transport food, packages, items
- **Food Safety:** Partner (restaurant) responsible, not courier
- **Item Liability:** Courier takes reasonable care; not liable for damage from external events (accident)
- **Customer Damage Claim:** Partner settles or BiKuBe mediates

### Vehicle Requirements
- **Car Delivery:** Valid driver's license, vehicle registration, liability insurance (mandatory in Norway)
- **Bike Delivery:** No license needed, no registration (but liability recommended)
- **Insurance:** Worker's responsibility (not employer requirement, since contractor model)

### Road Safety & Liability
- **Accident Liability:** Worker's insurance + personal liability
- **BiKuBe Liability:** If BiKuBe is found to have negligently hired dangerous worker (rare)
- **Prevention:** Background check + insurance verification

### Regulatory Reporting (If Required)
- [ ] Check with Norwegian Transport Authority: do delivery couriers need permits?
- [ ] Check with local municipality: any local regulations for food delivery?
- [ ] Check with Norwegian Food Authority: delivery worker food safety training?

**Legal Review Needed:** Norway-specific transport regs

---

## Food Safety & Allergen Responsibility

### Partner Responsibility (Restaurant)
Partner is **solely responsible** for:
- Food safety (cooking temperature, hygiene, shelf-life)
- Allergen information (clearly labeled)
- Expiration dates (not serving expired food)
- Proper packaging (sealed, not spilled)

### BiKuBe Responsibility
BiKuBe is responsible for:
- Courier training (keep warm/cold, don't drop)
- Delivery timing (not delayed > X minutes)
- Audit trail (which courier, which time, which temperature)

### Customer Complaint Handling
```
Customer: "Food smelled bad, got food poisoning"

BiKuBe checks:
1. Partner responsible? (old ingredients, improper storage)
   → Refund customer, BiKuBe retains commission (partner at fault)
2. Courier responsible? (left in hot car 2 hours)
   → Refund customer, deduct from courier payout (courier at fault)
3. Customer liable? (ate expired food, other cause)
   → Investigate; no refund if not BiKuBe fault

Policy: Customer always can request refund; BiKuBe decides fault + recovery
```

**Warning:** Food poisoning claims must be handled carefully (potential legal liability, health authority reporting)

---

## Compliance Checklist (Pre-Launch)

### Legal Documents
- [ ] Partner Agreement (drafted, reviewed, signed with test partner)
- [ ] Customer Terms of Service (drafted, reviewed, accepted on checkout)
- [ ] Worker Agreement (drafted, reviewed, signed with 3+ workers)
- [ ] Privacy Policy (drafted, reviewed, published on website)
- [ ] GDPR Data Processing Agreement (if partner is EU-based)

### Insurance
- [ ] Liability Insurance (BiKuBe operations)
- [ ] Cyber Insurance (data breach, financial loss)
- [ ] Workers Compensation (if any employees, not contractors)
- [ ] Professional Indemnity (if required)

### Regulatory Compliance
- [ ] Business Registration (check: is BiKuBe registered as business?)
- [ ] Tax Registration (VAT, income tax, employer tax if applicable)
- [ ] Transport Permits (if required for delivery operations)
- [ ] Food Authority Compliance (if delivering food)
- [ ] Data Protection Authority Registration (if required in Norway)

### Operational Readiness
- [ ] Workers background-checked (3+ verified)
- [ ] Workers insured (proof on file)
- [ ] Partners onboarded (2+ test partners)
- [ ] Payment processor live (Vipps, Stripe)
- [ ] Support process documented (how to handle complaints)
- [ ] Escalation process defined (who decides disputes)

### Documentation
- [ ] Audit trail system (what actions were taken, when, by whom)
- [ ] Data retention policy (how long we keep data)
- [ ] Incident log (complaints, issues, resolutions)
- [ ] Compliance calendar (tax deadlines, authority reporting)

---

## Ongoing Compliance (Post-Launch)

### Monthly
- [ ] Review new complaints (pattern detection)
- [ ] Audit payout accuracy (any errors?)
- [ ] Check worker insurance (still valid?)
- [ ] Review data access logs (anyone accessing inappropriately?)

### Quarterly
- [ ] Legal review (new laws, contract updates needed?)
- [ ] Compliance audit (are we still compliant?)
- [ ] Risk assessment (new risks emerged?)
- [ ] Update policies (based on learnings)

### Annually
- [ ] Tax compliance review (correct reporting to authorities?)
- [ ] Insurance renewal (still adequate coverage?)
- [ ] Regulatory changes (new laws affecting BiKuBe?)
- [ ] Data protection audit (GDPR compliance)
- [ ] Incident review (any breaches or major issues?)

---

## Compliance Officer Responsibilities

**Roles:**
- **Primary:** Compliance Officer (part-time)
- **Support:** Legal Counsel (external, on-call), HR Manager (worker docs)
- **Escalation:** Founder/CEO (final decisions)

**Daily:**
- Monitor for compliance issues (complaints, support tickets)
- Review worker onboarding (docs complete?)
- Escalate urgent issues (potential breach, legal claim)

**Weekly:**
- Audit new documents (privacy, contracts signed?)
- Review complaints (compliance implication?)
- Check payment accuracy

**Monthly:**
- Compliance report (status, issues, mitigations)
- Training needs (staff need compliance education?)

**Quarterly:**
- Risk assessment update
- Legal consultation (any new concerns?)
- Audit sample (spot-check worker files, partner contracts)

---

## Compliance Costs & Timeline

### Pre-Launch Costs (Weeks 0-6)
- Legal consultation (contract review): 10-20 hours @ 2000 kr/hr = 20-40k kr
- Insurance setup: ~5-10k kr/month (liability)
- Compliance officer setup (part-time): 0-10k kr (if internal hire)
- Tax registration: 0 kr (automatic with business setup)

### Monthly Ongoing
- Legal consultation (on-call): 2-5 hours @ 2000 kr/hr = 4-10k kr
- Insurance premiums: 5-10k kr
- Compliance officer: 20 hours @ 500 kr/hr = 10k kr
- Data protection services (if needed): 0-5k kr

**Total Pilot Phase (3 months):** ~100-200k kr

---

## Next Steps

1. **Hire/Assign Compliance Officer** (part-time, internal or external)
2. **Contact Norwegian labor lawyer** (review worker agreement, tax status)
3. **Get compliance insurance quotes** (liability, cyber, professional indemnity)
4. **Draft Partner Agreement** (with lawyer review)
5. **Draft Terms of Service** (with lawyer review)
6. **Privacy Policy** (GDPR-compliant, published)
7. **Set up audit trail system** (track all actions, data access)
8. **Create compliance calendar** (key deadlines, reporting dates)
9. **Train team** (founder, finance, HR on compliance requirements)
10. **Conduct pre-launch compliance audit** (checklist above)

---

**Document Owner:** Compliance Officer / Legal Counsel  
**Review Frequency:** Monthly (first 3 months), then quarterly  
**Last Updated:** 2026-06-18  
**Status:** PLANNING — Awaiting legal consultation
