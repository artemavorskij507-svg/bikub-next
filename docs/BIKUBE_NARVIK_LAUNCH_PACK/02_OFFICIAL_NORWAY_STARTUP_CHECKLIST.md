# Official Norway Startup Checklist

Status: owner/legal/accounting review required  
Date: 2026-06-19

## Scope

This checklist is a planning control for launching in Norway. It is not legal, accounting, tax or employment advice.

## Company And Tax

| Item | Status | Owner action |
| --- | --- | --- |
| Confirm legal entity and Bronnoysund registration posture | Needs owner confirmation | Provide entity details or approval to register. |
| Confirm MVA/VAT treatment and threshold | Needs accountant | Norwegian accountant review before charging/claiming MVA. |
| Confirm bookkeeping system and chart of accounts | Needs accountant | Choose accounting workflow before live payment. |
| Confirm invoice/receipt requirements | Needs accountant | Approve invoice numbering, receipt wording and archive policy. |

## Labor And Worker Model

| Item | Status | Owner action |
| --- | --- | --- |
| Worker classification | High-risk assumption | Norwegian labor lawyer must approve contractor/employee model. |
| Worker agreement | Draft only | Legal review and Norwegian-language version required. |
| Insurance/liability | Open | Decide worker vehicle, accident, cargo and customer damage coverage. |
| Identity/tax/bank data collection | Blocked | Approve minimum data fields and retention before collecting more sensitive data. |

## Consumer And Service Terms

| Item | Status | Owner action |
| --- | --- | --- |
| Customer terms | Draft only | Legal review before public launch. |
| Privacy policy/GDPR notices | Needs review | Approve controller/processor roles and retention. |
| Refund/cancellation rules | Needs owner/legal | Define manual policy before payment enablement. |
| Restricted services/items | Needs owner/legal | Approve prohibited items/tasks list. |

## Payments And Payouts

| Item | Status | Owner action |
| --- | --- | --- |
| Payment provider | Disabled | Owner selects and approves provider onboarding. |
| Webhook signature verification | Not production configured | Implement/test only after provider approval. |
| Payout provider/manual bank workflow | Disabled | Owner/accountant approve payout model first. |
| Settlement rules | Draft/needs approval | Approve worker rates, platform fee and hold/release gates. |

## Production Readiness

| Item | Status | Owner action |
| --- | --- | --- |
| Domain/HTTPS | Needs production check | Approve production deployment plan. |
| Backups | Needs evidence | Approve backup/restore test before launch. |
| Monitoring/log retention | Needs evidence | Approve operational monitoring policy. |
| Incident process | Draft | Assign incident owner and escalation contacts. |

## Human-In-Command Gates

Owner approval is required before legal commitments, production deployment, provider setup, external contact, migrations, package/plugin installs, payment/payout enablement, sensitive-data expansion or public launch claims.

## Norway Review Disclaimer

This checklist is a launch-planning artifact only. All legal, tax, accounting, employment, insurance, MVA/VAT, consumer-law, GDPR and contract content requires review by qualified Norwegian professionals before use.

## AS / Startup Workstream

| Workstream | Planning question | Evidence required |
| --- | --- | --- |
| Entity | Is BiKuBe operating through an existing entity or new AS? | Bronnoysund/Altinn documentation from owner or advisor. |
| Bank/accounting | Which business bank and bookkeeping system will be used? | Accountant-approved process and access owner. |
| MVA/VAT | When must MVA registration happen and how are services classified? | Accountant written guidance before charging/claiming MVA. |
| Contracts | What customer, worker and partner terms are required? | Norwegian legal review and approved Norwegian/English text. |
| Insurance | What coverage is required for delivery, damage, vehicle, worker and partner risk? | Insurance broker/legal recommendation. |

## Compliance Gate Matrix

| Gate | Must be true before | Current posture |
| --- | --- | --- |
| Privacy notice approved | Collecting real pilot customer/worker data beyond current forms | Needs review. |
| Worker model approved | Approving workers for real paid work | Needs lawyer/accountant review. |
| Payment policy approved | Enabling card/Vipps/provider capture | Disabled. |
| Payout policy approved | Paying workers through platform workflow | Disabled. |
| Refund/dispute policy approved | Taking paid customer orders | Draft needed. |
| Partner terms approved | Publishing partner names/logos as confirmed | Not approved. |

## Owner Decisions

1. Provide legal entity posture and preferred accounting advisor.
2. Decide whether P0 pilot can run as manual request/quote without online payment.
3. Decide minimum worker document set for legal review.
4. Decide whether customer-facing terms/privacy pages are needed before any public pilot traffic.
5. Decide insurance review owner.

## Risks

| Risk | Impact | Control |
| --- | --- | --- |
| Worker deemed employee when treated as contractor | Back pay/tax/legal exposure | Legal review before paid worker operation. |
| MVA treatment wrong | Tax/accounting exposure | Accountant review before invoicing. |
| Consumer terms absent | Refund/dispute exposure | Terms and complaint SOP before paid orders. |
| Sensitive evidence retained incorrectly | GDPR/security exposure | Retention schedule and access audit before scale. |
