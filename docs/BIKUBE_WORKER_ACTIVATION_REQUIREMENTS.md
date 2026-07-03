# BiKuBe Worker Activation Requirements — MAX Gate Model

Status: internal plan only. No activation is approved by this document.

## Activation concept

A worker becomes active only after every mandatory gate reaches the required completed state and the owner explicitly approves platform access.

Final public/admin wording should be:

`Approved for BiKuBe platform access`

Do not use `approved to work` as a broad legal claim unless right-to-work and legal review gates are truly complete.

## Gate 1 — Identity verification

Allowed states:

- `not_started`
- `requested`
- `submitted`
- `under_review`
- `verified`
- `rejected`
- `expired`

Activation rule:

- must be `verified` and not expired.
- if expired, activation becomes `expired_documents` or `suspended`.

Evidence examples:

- ID/passport copy, eID proof, or approved provider result.
- Admin reviewer, timestamp, source, and notes.

## Gate 2 — Right-to-work verification

Allowed states:

- `not_required`
- `required`
- `submitted`
- `under_review`
- `verified`
- `rejected`
- `needs_legal_review`

Activation rule:

- must be `not_required` or `verified`.
- `needs_legal_review`, `required`, `submitted`, or `under_review` blocks activation.
- `rejected` blocks and may require application rejection.

Important:

- this is separate from platform approval.
- do not claim `legally verified` unless this gate and legal review evidence exist.

## Gate 3 — Insurance verification

Allowed states:

- `not_required`
- `required`
- `submitted`
- `under_review`
- `verified`
- `rejected`
- `expired`
- `needs_insurance_review`

Activation rule:

- for walking-only low-risk tasks: may be `not_required` if owner/legal/insurance review confirms.
- for motorized/bulky/moving tasks: must be `verified` before enabling those capabilities.
- `expired` suspends relevant capability.

Important:

- `insured` means verified policy/document exists and covers the relevant work.
- no generic `BiKuBe insured worker` claim without policy proof.

## Gate 4 — Partner contract

Allowed states:

- `not_started`
- `typed_acceptance_pending`
- `typed_acceptance_recorded`
- `BankID_not_integrated`
- `BankID_signed`
- `failed`
- `expired`

Activation rule options:

- controlled pilot: `typed_acceptance_recorded` may be enough if owner accepts MVP risk.
- full/strong gate: `BankID_signed` only after real provider integration and signature proof.
- `BankID_not_integrated` is a blocker if owner requires BankID.

Important:

- typed acceptance is not BankID.
- `BankID_signed` is forbidden until Signicat/Criipto/Scrive/BankID provider proof exists.

## Gate 5 — SOP/training acceptance

Allowed states:

- `pending`
- `accepted`
- `expired`

Activation rule:

- must be `accepted`.
- expired SOP acceptance suspends platform access or relevant capabilities.

Minimum SOP topics:

- service boundaries and blocked goods;
- customer communication;
- proof submission;
- no private cash/payment handling;
- privacy and document handling;
- incident/support escalation;
- motorized delivery safety if relevant.

## Gate 6 — Payout readiness

Allowed states:

- `not_started`
- `manual_only`
- `invoice_required`
- `accountant_review_needed`
- `ready_for_owner_review`
- `approved`

Activation rule:

- payout readiness should not be required for non-paid internal rehearsal.
- for real worker payout, gate must be at least `ready_for_owner_review` and then `approved` before payout is promised.
- payout approval does not mean payout sent.

Important:

- self-employed/ENK/partner model is intended but **NEEDS ACCOUNTANT/LEGAL VERIFY**.
- Wolt-like payout should be adapted as partner settlement/invoice/manual payout until provider is approved.

## Gate 7 — Activation

Allowed states:

- `blocked`
- `ready_for_owner_approval`
- `active`
- `suspended`
- `expired_documents`

Activation rule:

`active` is allowed only when:

- identity = `verified`
- right-to-work = `not_required` or `verified`
- insurance = `not_required` or `verified` for selected capabilities
- contract = accepted per owner-approved standard
- SOP/training = `accepted`
- payout status is compatible with the launch mode
- no document is expired
- owner explicitly approves platform access

## Platform access vs dispatch eligibility

`active` should only mean approved for BiKuBe platform access.

Dispatch eligibility also requires:

- WorkerProfile exists;
- worker role assigned;
- capability flags match service;
- availability is online/available;
- no active conflicting job;
- service is legal/operationally allowed;
- payment/dispatch/order guards pass.

## State separation table

| Stage | Meaning | Can applicant see? | Can admin see? | Allows activation? |
|---|---|---:|---:|---:|
| REQUIRED CHECK | BiKuBe requires this gate | yes, as request | yes | no |
| REQUESTED FROM WORKER | worker has been asked | yes | yes | no |
| SUBMITTED | evidence/acceptance received | yes | yes | no |
| ADMIN REVIEWED | admin performed review | maybe | yes | no |
| OFFICIALLY VERIFIED | gate evidence accepted | maybe | yes | not alone |
| OWNER APPROVED | final platform decision | yes | yes | yes, if all gates pass |
| ACTIVE | platform access enabled | yes | yes | yes |

## Hard block messages

- Identity not verified blocks platform access.
- Right-to-work unresolved blocks platform access.
- Insurance unresolved blocks vehicle/bulky/moving capabilities.
- BankID required but not integrated blocks signature-gated activation.
- Contract/SOP not accepted blocks activation.
- Payout not approved blocks payout claims, not necessarily internal rehearsal.
- Owner approval missing blocks activation even if all checks pass.
