# BiKuBe Contracts and E-Sign Plan

**Project:** BiKuBe / Bikubi OS  
**Document Type:** Master blueprint package  
**Status:** Draft for Owner Review  
**Last Updated:** 2026-06-19  
**Prepared by:** Hermes with specialist subagents  

> **Legal Review Caveat:** This document is a planning and research aid only. It is not legal advice. Legal structures, terms, consumer obligations, privacy/GDPR practices, e-signature flows, and compliance procedures must be reviewed by qualified Norwegian/EU counsel before production use.

> **Privacy/GDPR Review Caveat:** This is not a completed DPIA or GDPR compliance determination. Lawful bases, retention, processors, consent, security controls, and data subject rights need qualified privacy review.


## Contract / Document Matrix
| Document | Why Needed | Who Accepts/Signs | When Shown | Stored Where | Current Status | Legal Risk | Implementation Plan |
|---|---|---|---|---|---|---|---|
| Customer Terms | Platform/service rules, liability, cancellation | Customer | Signup/checkout | DB acceptance + PDF/version | Missing/needs review | High | Draft, lawyer review, versioned acceptance |
| Privacy Policy | GDPR transparency | All users | Footer/signup/checkout | CMS + version | Needs review | High | Data map + counsel review |
| Cookie Policy | Cookie/ePrivacy | Public users | Banner/footer | CMS/consent log | Needs review | Medium | Consent manager |
| Cancellation/Refund Policy | Consumer rights | Customer | Checkout/terms | Versioned docs | Needs lawyer | High | Service-specific rules |
| Delivery Terms | Delivery scope | Customer/partner/worker | Scenario checkout | Versioned | Needs review | Medium | Category template |
| Moving Terms | Damage/insurance/scope | Customer/partner | Checkout | Versioned | High | Define exclusions/proof |
| Handyman Terms | Regulated work exclusions | Customer/partner | Checkout | Versioned | High | Exclude certified work unless verified |
| Eco Disposal Terms | Waste limitations | Customer/partner | Checkout | Versioned | High | Prohibited waste + approved disposal evidence |
| Roadside Terms | Towing/roadside scope | Customer/partner | Checkout | Versioned | High | Verify licensing/insurance |
| Partner Agreement | Partner duties, insurance, payouts | Partner company | Onboarding | Signed PDF + audit | Missing | High | E-sign + org verification |
| Worker/Contractor Agreement | Worker duties/classification | Worker | Onboarding | Signed PDF + audit | Missing | High | Lawyer-defined worker model |
| Data Processing Agreement | Processors/vendors | Vendors/partners | Vendor onboarding | Contract repository | Missing | High | Vendor inventory + DPA |
| Payout Terms | Settlement/payout conditions | Worker/partner | Payout setup | Versioned acceptance | Partial concept | High | Tie to payout eligibility |
| Complaint Process | Consumer support/disputes | Customer/admin | Terms/support | CMS + tickets | Partial support | Medium | Link support SLA |
| Proof of Completion Template | Evidence and acceptance | Worker/customer | Completion | Order proof records | Partial | Medium | Standardize checklists/photos |
| E-sign Flow | Binding agreements | Worker/partner/customer | High-risk agreements | Provider + local audit | Planned | Medium/high | Select provider, store audit trail |
| BankID Verification Flow | Identity trust | Worker/admin/customer | Onboarding/step-up | Identity verification record | Planned | High privacy | Minimize PII; provider reference only |

## E-Sign Requirements
- Clear consent to electronic signing.
- Immutable signed copy or provider reference.
- Timestamp, signer identity, IP/user agent where lawful.
- Versioned templates.
- Retention/deletion policy.
- Admin audit log.
- Re-signing flow on material terms changes.

## BankID/eID Requirements
- Use for worker payout eligibility and high-risk admin/customer actions.
- Store provider reference, verification level, legal-name confirmation, timestamp, expiry; avoid national ID unless legally required.
- Require DPIA/privacy review before launch.


---

## Review Status

**Status:** Draft for owner review.  
**Production Use:** Not approved until owner review and required professional review are complete.  
**Safety:** Documentation-only deliverable; no migrations, DB writes, package installs, system edits, or production code edits are authorized by this blueprint.


**Final Label:** BIKUBE MASTER BLUEPRINT READY FOR OWNER REVIEW
