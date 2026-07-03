# BiKuBe Worker Partner Norway Compliance Matrix — MAX Gates

Status: research/plan document only. Not legal advice. No public claim is approved by this document.

## Principle

BiKuBe should keep maximum worker checks, but each claim must stay in a gate state until verified. The UI/admin must separate:

`REQUIRED CHECK → REQUESTED FROM WORKER → SUBMITTED → ADMIN REVIEWED → OFFICIALLY VERIFIED → OWNER APPROVED → ACTIVE`

Never show a gate as complete unless evidence exists.

## Worker model

- Intended model: self-employed / ENK / partner, not employee.
- Status: **NEEDS LEGAL/ACCOUNTANT VERIFY** before public/contract claims.
- Operator: BiKuBe owner.
- Payout target: Wolt-like partner payout model, but **NEEDS ACCOUNTANT VERIFY**.

## Master gate matrix

| Gate | Required check | Requested from worker | Submitted | Admin reviewed | Officially verified | Owner approved | Active effect |
|---|---|---|---|---|---|---|---|
| Identity | ID/passport/eID identity | ID/eID evidence | file/eID proof | admin checks match | `identity=verified` | yes | permits next gates only |
| Right-to-work | citizen/EEA/permit/Ukraine status | residence/work permission if needed | evidence | admin checks | `right_to_work=verified` or `not_required` | yes | permits platform access review |
| Insurance | vehicle/liability where relevant | policy/document if required | evidence | admin checks | `insurance=verified` or `not_required` | yes | permits relevant service capability only |
| Contract | partner terms accepted/signed | typed acceptance or e-sign | acceptance/signature proof | admin checks | `BankID_signed` only after real provider proof | yes | permits final approval review |
| SOP/training | safety + service SOP accepted | SOP checklist | acceptance | admin checks | accepted and current | yes | permits final approval review |
| Payout | partner payout readiness | invoice/bank/tax info | evidence | accountant/admin checks | approved only after review | owner yes | payout readiness only, not payout sent |
| Activation | all previous gates pass | none | n/a | admin final checklist | no open blocker | explicit owner approval | WorkerProfile/role/availability may be enabled later |

## Service-specific document hypotheses — NEEDS VERIFY

| Service | Identity | Right-to-work | Insurance | Driving/vehicle | Extra risk | Public launch status |
|---|---|---|---|---|---|---|
| personal-task.errand | required | if needed | likely not required for walking tasks | if motorized | customer-property/privacy | controlled pilot only until verified |
| delivery.groceries | required | if needed | vehicle insurance if car/van used — verify | licence if motorized | food handling if unpacked/open food — verify | controlled pilot only |
| delivery.bulky | required | if needed | likely required/strongly recommended — verify | licence + vehicle registration if motorized | goods damage/injury | controlled pilot only |
| moving.helper | required | if needed | liability/cargo/property damage — verify | vehicle docs if vehicle used | high injury/property risk | legal/insurance review before public |
| handyman.assembly | required | if needed | liability — verify | n/a unless vehicle | restricted trades/electrical/plumbing/height work | keep limited to assembly/simple tasks |
| eco.disposal | required | if needed | vehicle/cargo liability — verify | licence + vehicle docs if motorized | waste rules/site fees/hazardous goods | needs official verification |
| delivery.meals | required | if needed | vehicle insurance if motorized | licence/vehicle if used | Mattilsynet/food handling | later phase only |
| tow/roadside | STOP | STOP | likely special insurance/permits | special capability | high regulatory/liability risk | not allowed until official verification |

## Mandatory admin wording

Use:

- `identity verified`
- `right-to-work verified`
- `insurance verified`
- `BankID signed`
- `approved for BiKuBe platform access`
- `payout approved for owner review`

Only after the specific gate is genuinely verified.

Avoid:

- `approved to work` as a legal employment/right-to-work claim unless legal gate is truly complete.
- `legally verified` unless legal verification evidence exists.
- `insured` unless policy/document was verified.
- `BankID signed` unless real provider signature proof exists.
- `employment status confirmed` unless lawyer/accountant confirms.

## Verification source backlog

Official/manual verification needed from:

- UDI: residence/right-to-work categories.
- Skatteetaten: ENK/self-employed tax/invoice expectations.
- Altinn/Brønnøysund: ENK/business registration obligations.
- Arbeidstilsynet: employee-vs-contractor risk.
- Statens vegvesen: commercial vehicle/licence requirements where relevant.
- Insurer/broker: private vs commercial vehicle/cargo/liability coverage.
- Mattilsynet: food/meals handling if delivery.meals moves forward.
- Lawyer/accountant: final partner agreement and payout treatment.

## Current product rule

Until official verification and owner approval, BiKuBe may collect applications and admin-review documents, but must not activate workers, advertise legal compliance, enable dispatch eligibility, or promise payout/insurance/employment status.
