---
Title: BiKuBe Worker Onboarding & Identity Roadmap
Date: 2026-06-18
Status: PLANNING
Scope: Worker recruitment, verification, contracts, and payout setup for pilot
Audience: HR Manager, Compliance Officer, Legal Counsel, Founder
---

# BiKuBe Worker Onboarding & Identity Roadmap

## Mission
Build a trustworthy, compliant, scalable worker onboarding system that:
- Recruits local workers fast (target: 15+ in Narvik/Ballangen by week 4)
- Verifies identity & background (honest, no fake workers)
- Captures legal agreements (contracts, insurance, liability)
- Enables fast payout (correct bank details, tax ID)
- Maintains GDPR/data privacy compliance

---

## Current State

**Existing Filament Resources:**
- WorkerProfiles (basic profile info)
- WorkerApplications (application form)
- WorkerDocuments (upload placeholder)
- WorkerPayoutProfiles (bank details)
- WorkerPayoutReviews (payout history)

**Current Gaps:**
- No BankID/MinID/Buypass integration (manual verification only)
- No document workflow (who approves documents?)
- No contract signing flow (e-sign not implemented)
- No background check (DIY or partner TBD)
- No payout processor integration (manual approval only)
- No identity graph (single source of truth for worker KYC)

---

## Worker Onboarding Funnel (Pilot Phase)

### Stage 1: Recruitment (Week 0-1)

**Goal:** 15+ applications by Week 1

**Channels:**
- Local Facebook group (Narvik/Ballangen communities)
- Word-of-mouth (referral incentive: 500 kr bonus if referred worker completes 10 deliveries)
- Local job sites (NAV.no, local job boards)
- Direct outreach (ask initial workers to refer friends)

**Landing Page: `/worker-signup` or `/become-courier`**

```
┌─ "Earn Extra Income as a BiKuBe Courier" ─────────┐
│                                                   │
│ Work when you want, deliver when you can.         │
│ Earn per delivery: 100-200 kr per delivery.       │
│ Flexible hours, no minimum shifts.                │
│                                                   │
│ What you need:                                    │
│ • Valid driver's license (car/bike)              │
│ • Norwegian bank account                          │
│ • Basic smartphone (GPS navigation)              │
│ • Car or motorcycle in good condition            │
│                                                   │
│ [START APPLICATION]                              │
│                                                   │
│ Questions? Call +47 XXX XXXX or email support    │
└─────────────────────────────────────────────────┘
```

**Application Form (Stage 1):**
```
Name: [________________]
Phone: [________________]
Email: [________________]
Address: [________________]
Birth Date: [________________]
Preferred Service (Car / Bike / On-foot): [______]

Why do you want to join BiKuBe? [_______________]

Do you have valid driver's license? [Yes/No]
Do you have access to vehicle? [Yes/No]
Available hours/days per week? [_______________]

☐ I agree to terms & conditions
☐ I will provide documents after approval

[SUBMIT APPLICATION]
```

**Confirmation Email:**
```
Hi [Name],

Thank you for applying to BiKuBe Courier!

Your application has been received and assigned reference #[APP-001].

Next step: We will review your application within 24 hours and contact you
to schedule a document verification meeting.

We're excited to have you join!

– BiKuBe Team
```

---

### Stage 2: Document Verification (Week 1-2)

**Goal:** All applicants verified by Week 2

**Required Documents (Physical or Photo):**
1. **Identity Document** (valid passport or national ID)
2. **Driver's License** (if vehicle delivery)
3. **Vehicle Registration** (if using own vehicle)
4. **Proof of Insurance** (basic liability for vehicle)
5. **Bank Account Details** (for payout)

**Verification Process:**

**Current (Manual, until provider integration):**
```
Worker submits documents (in Filament admin) →
HR reviews (checks authenticity) →
HR marks as "verified" or "needs resubmission" →
Worker gets notified →
If verified, move to Stage 3
```

**Future (when BankID/MinID provider connects):**
```
Worker logs in with BankID/MinID →
System auto-verifies identity →
System links bank account (no need to submit) →
Fast-track to Stage 3
```

**Current State in App:**
- [ ] Worker documents Filament resource (upload form)
- [ ] Document checklist (which docs are missing)
- [ ] Approval workflow (who approves, when, what's the reason if rejected)
- [ ] Automated notifications (email when doc uploaded, when verified, when rejected)

**Document Upload Filament Resource:**
```
┌─ WORKER DOCUMENT VERIFICATION ────────────────────┐
│ Worker: John Doe (#W-001)                         │
│ Status: 🟡 PENDING VERIFICATION                   │
│ Last Updated: 2026-06-18 14:30                    │
├──────────────────────────────────────────────────┤
│ ✅ Identity Document (Verified, 2026-06-18)      │
│    File: john-doe-passport.pdf                    │
│    Verified By: HR Manager                        │
│                                                   │
│ ⏳ Driver License (Uploaded, Pending Review)      │
│    File: john-doe-drivers-license.jpg             │
│    Upload Date: 2026-06-18 10:15                  │
│                                                   │
│ ❌ Proof of Insurance (NOT SUBMITTED)             │
│    Required: Vehicle liability insurance          │
│    [REQUEST DOCUMENT FROM WORKER]                 │
│                                                   │
│ ❌ Bank Account (NOT SUBMITTED)                   │
│    Required: For payout setup                     │
│    [REQUEST DOCUMENT FROM WORKER]                 │
│                                                   │
│ ─────────────────────────────────────────────── │
│ VERIFICATION STATUS:                              │
│ ☐ Identity verified                              │
│ ☐ Driver license verified                        │
│ ☐ Vehicle registration verified                  │
│ ☐ Insurance verified                             │
│ ☐ Bank account verified                          │
│                                                   │
│ ACTION: HOLD (awaiting insurance + bank details) │
│ NOTES: [__________________________________]      │
│                                                   │
│ [MARK VERIFIED] [REJECT] [REQUEST DOCS]         │
│ [SEND NOTIFICATION] [CALL WORKER]                │
└──────────────────────────────────────────────────┘
```

**Document Storage & Privacy:**
- Documents stored in encrypted storage (S3 with encryption)
- Only HR + Compliance Officer can access
- Auto-delete after 2 years (compliance retention)
- No documents visible in public (worker app, customer view)

---

### Stage 3: Contracts & Agreements (Week 2-3)

**Goal:** All workers have signed agreements by Week 3

**Documents to Sign (Order Important):**

1. **Worker Agreement** (Master agreement)
   - Employment status (contractor, not employee)
   - Responsibilities (safe driving, no harassment, follow rules)
   - Rate of pay (100-200 kr per delivery, no minimum wage guaranteed)
   - Liability (worker responsible for vehicle damage, accidents)
   - Termination (30-day notice either side)

2. **Insurance Verification** (if using vehicle)
   - Proof of car insurance (minimum 5M kr liability)
   - Proof of biking insurance (or liability waiver)
   - Note: BiKuBe may offer group insurance later

3. **Data Privacy & GDPR** (short version)
   - We collect: name, phone, email, address, bank account
   - We use: for onboarding, payments, contact, support
   - We share: with dispatch (location), payout processor (bank details)
   - You can request: access to your data, deletion (except legal holds)
   - Retention: 2 years after last delivery, then delete

4. **NDA / Confidentiality** (optional for MVP)
   - Don't share customer addresses
   - Don't share partner menu prices
   - Don't share order details publicly

**Signing Process:**

**Current (Until e-signature ready):**
```
HR emails PDF to worker →
Worker prints, signs, scans back (or prints + mails) →
HR archives signed copy →
Move to Stage 4
```

**Future (e-signature):**
```
Worker logs into app/portal →
Document shows: "Review & Sign" button →
Worker reads, clicks "Sign" →
System records timestamp, signature →
Auto-confirmation to HR system →
Move to Stage 4
```

**Filament Resource for Contracts:**
```
┌─ WORKER CONTRACTS & AGREEMENTS ───────────────────┐
│ Worker: John Doe (#W-001)                         │
│ Status: 🟡 PENDING SIGNATURE                      │
├──────────────────────────────────────────────────┤
│ DOCUMENT 1: Worker Agreement (Master)             │
│   Version: 1.0 (2026-06-01)                       │
│   Status: 📧 SENT (2026-06-18 10:00)              │
│   [DOWNLOAD] [RESEND] [MARK SIGNED]               │
│                                                   │
│ DOCUMENT 2: Insurance Verification                │
│   Status: ✅ SIGNED (2026-06-18 12:30)            │
│   Signed By: John Doe                             │
│   Timestamp: 2026-06-18 12:30 UTC                 │
│   [VIEW SIGNED]                                   │
│                                                   │
│ DOCUMENT 3: Data Privacy & GDPR                   │
│   Status: ⏳ PENDING (not yet sent)                │
│   [SEND NOW]                                      │
│                                                   │
│ DOCUMENT 4: NDA / Confidentiality (Optional)      │
│   Status: ✅ SIGNED                               │
│   [VIEW SIGNED]                                   │
│                                                   │
│ OVERALL STATUS: 50% SIGNED (2/4 documents)       │
│                                                   │
│ ACTION: SEND Document 3                           │
│ [SEND ALL PENDING] [MARK ALL SIGNED] [REJECT]   │
└──────────────────────────────────────────────────┘
```

---

### Stage 4: Background Check & Approval (Week 3-4)

**Goal:** 15 workers approved and ready to receive jobs by Week 4

**Background Check (Manual for MVP):**
```
HR reviews:
1. Criminal record check (police background, if required)
2. Reference check (call previous employer or personal ref)
3. Vehicle inspection (if using own car)
4. Interview (phone or in-person, ~10 min)
```

**Approval Workflow:**

```
┌─ WORKER APPROVAL STATUS ──────────────────────────┐
│ Worker: John Doe (#W-001)                         │
│ Status: 🟡 PENDING APPROVAL                       │
│ Applied: 2026-06-15                               │
│ Days in Process: 3                                │
├──────────────────────────────────────────────────┤
│ ✅ Documents Verified (2026-06-18)               │
│ ✅ Contracts Signed (2026-06-18)                 │
│ ⏳ Background Check (Pending)                     │
│ ⏳ Interview (Scheduled 2026-06-20 10:00)        │
│ ⏳ Vehicle Inspection (TBD)                       │
│                                                   │
│ NOTES:                                            │
│ [________________________________]               │
│                                                   │
│ ACTIONS:                                          │
│ [REQUEST BACKGROUND CHECK]                       │
│ [SCHEDULE INTERVIEW]                             │
│ [SCHEDULE VEHICLE INSPECTION]                    │
│ [APPROVE] [REJECT] [HOLD]                        │
│                                                   │
│ If Approved: Worker automatically gets           │
│ • Account activated in worker app                │
│ • Can receive delivery jobs                      │
│ • Receives welcome SMS                           │
│ • Onboarding video link                          │
└──────────────────────────────────────────────────┘
```

**Rejection Criteria:**
- Criminal conviction (violent crime, theft, drug trafficking)
- Dishonesty in application (false info)
- Poor driving record (3+ traffic violations in 2 years)
- No valid insurance
- Inability to communicate
- Failed background check

---

### Stage 5: Onboarding & Training (Week 4+)

**Goal:** Worker ready to accept first delivery

**Onboarding Materials:**
1. **Welcome Email** (personalized)
   - "Congratulations, you're approved!"
   - Link to onboarding video (5 min)
   - Link to driver manual (PDF, 10 pages)
   - Safety tips (traffic, accident response)
   - Payment process (how/when you get paid)
   - Customer service (how to handle problems)

2. **Onboarding Video** (5 min walkthrough)
   - BiKuBe mission & values
   - How to accept a job
   - How to navigate (GPS tips)
   - How to pickup (communication with partner)
   - How to deliver (friendly service, proof of delivery)
   - How to handle complaints (report to support)
   - Payment & tax info

3. **Driver Manual** (PDF, 10 pages)
   - Safety rules (speed, traffic laws, defensive driving)
   - Vehicle maintenance (check tire pressure, fuel, lights)
   - Accident procedure (document, photo, report to insurance + BiKuBe)
   - Customer interaction (professional, on-time, friendly)
   - Item care (don't sit on food, keep warm, etc.)
   - Problem escalation (when to call support)
   - Payment & tax (rate, payout schedule, how to track earnings)

4. **Mobile App Training**
   - Demo account with dummy job
   - Walk through: "How to accept a job in 3 taps"
   - Walk through: "How to navigate to pickup"
   - Walk through: "How to get delivery proof"
   - Walk through: "How to mark complete"

**Post-Approval Checklist:**
- [ ] Account activated in worker app (can log in, see jobs)
- [ ] First 5 km geofence enabled (system only suggests nearby jobs)
- [ ] Payout profile confirmed (correct bank, amount)
- [ ] Emergency contact saved (if accident, who to call)
- [ ] Insurance documents on file (liability proof)
- [ ] Welcome SMS sent (with app download link)
- [ ] Onboarding video watched (tracked in system)
- [ ] Manual driver SOP assigned
- [ ] Support contact card (emergency number, email)
- [ ] First job acceptance confirmed (real delivery, supervised if needed)

---

## Identity & KYC Framework

### Current State (Manual)
- HR reviews documents
- HR marks as "verified" (subjective)
- No single source of truth
- No fraud detection

### Target State (BankID/MinID Integration)
- Worker logs in with BankID (Norwegian national eID)
- System auto-verifies identity
- System links bank account (pulls from BankID)
- Single source of truth (state-verified identity)
- Fraud risk: near-zero

### Roadmap

**Phase 1 (MVP, Weeks 0-4):** Manual verification
- HR reviews documents
- HR marks verified/rejected
- Acceptable for 15-20 workers

**Phase 2 (Post-pilot, Month 2):** BankID integration
- Partner with BankID provider
- Implement OAuth login
- Auto-link bank account
- Still manual contracts

**Phase 3 (Month 3+):** E-signature integration
- Partner with e-signature provider (Scrive, DocuSign, etc.)
- Contracts auto-signed in app
- No paper involved
- Full digital onboarding

**Phase 4 (Future):** Insurance integration
- Partner with insurance provider
- Auto-offer group liability insurance
- One-click enrollment
- Premium deducted from payout

---

## Payout Profile Setup

**Required Info (Before First Payment):**

```
┌─ PAYOUT PROFILE SETUP ────────────────────────────┐
│ Worker: John Doe (#W-001)                         │
│ Status: ⏳ PENDING SETUP                           │
├──────────────────────────────────────────────────┤
│ BANK ACCOUNT INFO:                                │
│ Bank Name: [_________________]                    │
│ Account Holder: [______________]                  │
│ IBAN: [___________________________]                │
│ Account Number: [_____________________]           │
│                                                   │
│ TAX INFO:                                         │
│ Tax ID (Org. Number): [_______] (if freelancer)  │
│ Personal Tax ID (SSN): [_______] (hidden, masked)│
│ Income Type: [ ] Employee [ ] Contractor         │
│                                                   │
│ PAYMENT PREFERENCES:                              │
│ Payout Frequency: [ ] Weekly [ ] Bi-weekly       │
│ Minimum Payout: [100 kr] (below min, hold)       │
│                                                   │
│ VALIDATION:                                       │
│ ✅ Account holder matches ID document            │
│ ✅ IBAN is valid (checksum passed)               │
│ ✅ Bank is Norwegian or EU                       │
│ ⏳ Test transfer pending (micro-deposit check)   │
│                                                   │
│ [SUBMIT] [VALIDATE ACCOUNT] [SAVE DRAFT]        │
└──────────────────────────────────────────────────┘
```

**Micro-Deposit Verification (if available):**
- BiKuBe sends 0.01 kr test transfer
- Worker confirms amount in app
- System verifies account access
- Protects against fraud (fake accounts)

---

## Compliance & GDPR

### Data Collected
- Name, phone, email, address (identity)
- Birth date (age verification for regulated services)
- Bank account (payout)
- Driver license (vehicle delivery)
- Vehicle registration (insurance, liability)
- Photos (driver license, insurance docs)
- Location (GPS during delivery)

### Data Retention
- **Active workers:** Indefinite (during employment)
- **Inactive workers:** 2 years (after last delivery)
- **After termination:** Archive 3 months, then delete (except legal holds)
- **Customer complaints:** 3 years (potential dispute liability)

### Data Access (GDPR Right of Access)
- Worker can request: "What data do you have on me?"
- System should provide: export of all data in CSV + PDFs
- Deadline: 30 days
- Route: Filament resource "Request Data Export"

### Data Deletion (GDPR Right to Forget)
- Worker can request: "Delete my data"
- Exception: Legal holds (accident liability, tax records)
- Process: HR reviews, approves deletion, system executes
- Exception notice: "Some data retained for [legal reason]"

### Worker Privacy Statement
```
BiKuBe collects the following data:

What we collect:
- Identity (name, DOB, address)
- Contact (phone, email)
- Financial (bank account, tax ID)
- Professional (driver license, vehicle info)
- Operational (GPS location during delivery, delivery times)
- Communications (messages to/from customers)

Why we collect:
- Onboarding & identity verification
- Payment & tax compliance
- Dispatch & job assignment
- Customer support & complaint resolution
- Safety & insurance liability

Who can access:
- HR/Onboarding team (documents, verification)
- Dispatch team (location during delivery)
- Finance team (bank account for payouts)
- Support team (contact info for disputes)
- CEO/Owner (reports, no PII in reports)

How long we keep:
- While working: until termination + 2 years
- After deletion: fully removed except legal holds

Your rights:
- Access: Request export of all data [LINK]
- Delete: Request deletion after employment [LINK]
- Portability: Export data in standard format
- Complaint: Norwegian Data Protection Authority

Questions? Contact: [SUPPORT EMAIL]
```

---

## Success Metrics

### Recruitment (Weeks 0-2)
- [ ] 20+ applications by Week 2 (target: 15+ approved)
- [ ] Application-to-approval rate > 70% (quality applications)
- [ ] Avg days to approval < 5 days (fast onboarding)

### Verification (Weeks 1-3)
- [ ] 100% document verification (no worker without docs)
- [ ] 0 fraud cases (no fake identities)
- [ ] 0 compliance violations (all GDPR compliant)

### Retention (Weeks 4+)
- [ ] 80% of approved workers active after 4 weeks (no early churn)
- [ ] Avg deliveries per worker > 10 by Week 4
- [ ] 90% payment accuracy (correct payout to all)

### Safety (Ongoing)
- [ ] 0 major accidents in first month (safe driving culture)
- [ ] 0 customer complaints about driver conduct
- [ ] 0 data breaches (PII properly secured)

---

## Filament Resources Needed

1. **Worker Recruitment Pipeline** (Kanban view)
   - Stage: Applications → Docs Verification → Contracts → Background Check → Approved
   - Cards: Worker name, stage, days in stage, action button

2. **Document Verification Resource** (List + detail)
   - Show missing docs, verification status
   - Action: Mark verified, reject with reason, request doc from worker

3. **Contract Management Resource** (List + detail)
   - Show which contracts signed, which pending
   - Action: Send contract, mark signed, download signed copy

4. **Background Check Log** (List)
   - History of checks, results, notes
   - Action: Add check result, schedule interview

5. **Payout Profile Resource** (Edit form + validation)
   - Account details, tax info, payment preferences
   - Validation: IBAN checksum, account holder match

6. **Worker Approval Workflow** (Detail page)
   - Summary of all checks (docs, contracts, background)
   - Single "Approve" button that activates account in worker app

---

## Next Steps

1. **Create Filament resources** (recruitment pipeline, doc verification, contracts)
2. **Design document upload flow** (Filament file upload widget, storage)
3. **Write worker agreement template** (legal review needed)
4. **Create onboarding video script** (5 min walkthrough, record later)
5. **Set up worker landing page** (`/become-courier`)
6. **Contact BankID provider** (for Phase 2 planning)
7. **Reach out to local recruiters** (for fast worker sourcing)

---

**Document Owner:** HR Manager / Compliance Officer  
**Review Frequency:** After first 5 workers onboarded, then monthly  
**Last Updated:** 2026-06-18  
**Status:** PLANNING — Awaiting Filament resource build
