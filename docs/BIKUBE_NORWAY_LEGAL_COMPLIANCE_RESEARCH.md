# BiKuBe Norway Legal Compliance Research

**Project:** BiKuBe / Bikubi OS  
**Document Type:** Master blueprint package  
**Status:** Draft for Owner Review  
**Last Updated:** 2026-06-19  
**Prepared by:** Hermes with specialist subagents  

> **Legal Review Caveat:** This document is a planning and research aid only. It is not legal advice. Legal structures, terms, consumer obligations, privacy/GDPR practices, e-signature flows, and compliance procedures must be reviewed by qualified Norwegian/EU counsel before production use.

> **Accounting and Tax Review Caveat:** This is not accounting, tax, VAT, payroll, or financial advice. Revenue model, VAT/MVA, invoicing, bookkeeping, payment handling, payouts, and retention must be reviewed by a qualified Norwegian accountant/tax advisor.

> **Privacy/GDPR Review Caveat:** This is not a completed DPIA or GDPR compliance determination. Lawful bases, retention, processors, consent, security controls, and data subject rights need qualified privacy review.


## Source Classes Used
Official/primary sources to use for final verification:
- Altinn — starting/running business: https://www.altinn.no/en/start-and-run-business/
- Skatteetaten — VAT/MVA/business: https://www.skatteetaten.no/en/business-and-organisation/
- Brønnøysundregistrene — company registry: https://www.brreg.no/en/
- Datatilsynet — GDPR/privacy: https://www.datatilsynet.no/en/
- Forbrukerrådet — consumer rights: https://www.forbrukerradet.no/
- Arbeidstilsynet — employment/HMS: https://www.arbeidstilsynet.no/en/
- Mattilsynet — food safety: https://www.mattilsynet.no/
- Miljødirektoratet — waste/environment: https://www.miljodirektoratet.no/
- Statens vegvesen — vehicles/road transport: https://www.vegvesen.no/
- BankID: https://www.bankid.no/
- Vipps MobilePay developer docs: https://developer.vippsmobilepay.com/
- Narvik municipality: https://www.narvik.kommune.no/

## Classification Legend
- **Confirmed from source:** supported by official source category, still verify exact application.
- **Likely / needs verification:** likely relevant but depends on operating model.
- **Needs lawyer/accountant:** cannot be finalized by Hermes.

## Compliance Topics
| Area | Current Interpretation | Status | Required Review |
|---|---|---|---|
| Business registration | BiKuBe operator and partners should be identifiable through Norwegian business registration where applicable. | Confirmed from source category | Legal/accounting |
| VAT/MVA | VAT threshold, seller-of-record vs intermediary, commission, delivery fee, refund, partner payout treatment must be designed. | Needs accountant | Accountant |
| Consumer rights | Clear pre-contract info, pricing, cancellation/refund, complaint process, service scope, provider identity are required. | Confirmed/needs lawyer | Lawyer |
| Employment vs contractor | Worker control, scheduling, pricing, uniforms, discipline, exclusivity, and platform dependence may create employment risk. | Needs lawyer | Employment lawyer |
| GDPR/privacy | Addresses, phone/email, photos, GPS, IDs, payments, support, worker docs are personal data. DPIA likely for location/identity. | Confirmed/needs DPIA | Privacy counsel |
| Food delivery | Prepared food/grocery handling can trigger Mattilsynet hygiene, traceability, temperature, vendor verification obligations. | Likely / needs verification | Food compliance |
| Waste/eco disposal | Hazardous/electrical/commercial waste requires strict scope, approved recipients, and documentation. | Needs verification | Municipality/legal |
| Handyman/repair | Electrical/plumbing/structural/fire/asbestos/gas work must be excluded or routed to qualified partners. | Likely / needs verification | Lawyer/HMS |
| Roadside/towing | Vehicle, insurance, road safety, licensing/transport obligations may apply. | Needs verification | Statens vegvesen/insurance |
| Payments/payouts | Avoid holding client funds unless licensed; use PSP. Marketplace/split payout model needs fintech review. | Needs lawyer/accountant | Fintech/accountant |
| BankID/eID | Useful for worker identity and high-risk customer/admin actions; minimize stored identity data. | Likely / needs vendor | Privacy/legal |
| Insurance | Liability, worker injury, vehicle, cargo, cyber/privacy, food, waste/environment coverage likely needed. | Needs broker | Insurance broker |

## Launch Legal Unknowns
1. Seller of record vs marketplace/agent model.
2. Worker relationship model: employee, contractor, partner company, or hybrid.
3. VAT/MVA treatment for mixed services and platform commission.
4. Consumer cancellation/refund exceptions by service type.
5. Food delivery responsibility split between BiKuBe, restaurant/store, courier.
6. Waste transport/disposal permitted scope.
7. Towing/roadside insurance and licensing scope.
8. Privacy retention periods for completion proof, GPS, support, worker docs, payouts.


---

## Review Status

**Status:** Draft for owner review.  
**Production Use:** Not approved until owner review and required professional review are complete.  
**Safety:** Documentation-only deliverable; no migrations, DB writes, package installs, system edits, or production code edits are authorized by this blueprint.


**Final Label:** BIKUBE MASTER BLUEPRINT READY FOR OWNER REVIEW
