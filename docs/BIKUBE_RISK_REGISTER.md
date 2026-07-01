# BiKuBe Risk Register

**Project:** BiKuBe / Bikubi OS  
**Document Type:** Master blueprint package  
**Status:** Draft for Owner Review  
**Last Updated:** 2026-06-19  
**Prepared by:** Hermes with specialist subagents  

## Risk Rating
Likelihood: Low / Medium / High. Impact: Low / Medium / High / Critical. Status: Open / Mitigating / Accepted / Closed.

| ID | Risk | Category | Likelihood | Impact | Mitigation | Owner | Status |
|---|---|---|---|---|---|---|---|
| R001 | Worker misclassification as contractor vs employee | Legal/HMS | High | Critical | Lawyer review, choose model, adjust contracts/controls | Owner/legal | Open |
| R002 | Wrong VAT/MVA/invoicing model | Accounting/tax | High | Critical | Accountant review before real payments | Finance | Open |
| R003 | BiKuBe accidentally holds client funds/payment service risk | Fintech/legal | Medium | Critical | PSP-led flow, legal review, no fund custody | Owner/finance | Open |
| R004 | `/register` and `/forgot-password` 500s | Technical/auth | High | High | Fortify view bindings or disable routes | Engineering | Open |
| R005 | Payout settings permission mismatch | Security/RBAC | High | Medium | Align permission names/seeders/nav | Engineering/security | Open |
| R006 | Real payment webhook spoof/replay | Security/finance | Medium | Critical | Signature verification, idempotency, reconciliation | Engineering | Open |
| R007 | Payout fraud / bank detail swap | Finance/security | Medium | Critical | BankID, maker-checker, step-up auth, audit | Finance/security | Open |
| R008 | Evidence/photo privacy breach | GDPR/security | Medium | High | Private storage, EXIF strip, scanning, retention | Security/DPO | Open |
| R009 | GPS overcollection or misuse | GDPR/trust | Medium | High | DPIA, consent, minimization, staleness rules | DPO | Open |
| R010 | Food delivery hygiene liability | Compliance | Medium | High | Vendor verification, food safety procedure | Ops/legal | Open |
| R011 | Waste disposal non-compliance | Compliance | Medium | High | Prohibited waste list, approved disposal proof | Ops/legal | Open |
| R012 | Roadside/towing licensing/insurance gap | Compliance | Medium | High | Partner verification, insurance review | Ops/legal | Open |
| R013 | Admin account takeover | Security | Medium | Critical | Mandatory 2FA/passkeys, alerting, least privilege | Security | Open |
| R014 | Heavy Filament pages under load | SRE/performance | Medium | Medium | Caching, indexes, query profiling, pagination | SRE/eng | Open |
| R015 | Dirty production working tree loses work | DevOps | High | High | Backup/branch/commit before implementation | Engineering | Open |
| R016 | Mixed localization reduces trust | Product/UX | High | Medium | Translation plan and status vocabulary | Product | Open |
| R017 | Legal docs missing before launch | Legal | High | Critical | Contract/document matrix and counsel review | Owner/legal | Open |
| R018 | Fake or placeholder actions appear live | Trust/product | Medium | High | Disabled states with explanation; no fake data | Product/eng | Mitigating |


---

## Review Status

**Status:** Draft for owner review.  
**Production Use:** Not approved until owner review and required professional review are complete.  
**Safety:** Documentation-only deliverable; no migrations, DB writes, package installs, system edits, or production code edits are authorized by this blueprint.


**Final Label:** BIKUBE MASTER BLUEPRINT READY FOR OWNER REVIEW
