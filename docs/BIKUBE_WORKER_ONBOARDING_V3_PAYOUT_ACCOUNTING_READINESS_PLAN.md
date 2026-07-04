# BiKuBe Worker Onboarding V3 — Payout / Accounting Readiness Plan

Status: **not enabled**. This is a readiness plan only and does not create payout profiles, payouts, settlements, invoices, payment captures, or accounting exports.

## Objective

Define the safe path from controlled pilot work evidence to accountant-reviewed payout setup.

## Required owner/accountant decisions

- Confirm worker model: self-employed / ENK / partner terms.
- Confirm required worker tax documentation.
- Confirm invoice/self-billing model.
- Confirm VAT/MVA handling.
- Confirm payout provider and bank data handling.
- Confirm Fiken/accounting export requirements.
- Confirm payout approval roles and audit retention.

## Data model requirements before enabling payouts

- Worker payout profile with explicit status lifecycle:
  - missing
  - submitted
  - accountant_review_needed
  - owner_review_needed
  - approved
  - suspended
- Evidence links:
  - worker_profile_id
  - application_id
  - contract/signing reference when V2 is ready
  - tax/accounting evidence status
  - payout method status
- Audit events for every status change.

## Payout safety gates

Payout may be considered only after:

1. Real completed work evidence exists.
2. Customer confirmation/proof rules pass.
3. Payment/capture/invoice policy is owner-approved.
4. Worker profile is active for the relevant scope.
5. Payout profile is accountant/owner approved.
6. No open dispute/support blocker exists.
7. Settlement amount is computed by a reviewed rule.

## Current controlled pilot truth

- WorkerProfile #2 has no payout profile.
- Wallet must show payout blocked/manual review state.
- No automatic payout exists.
- No salary or payout promise exists.
- No settlement execution exists.

## Implementation phases

### V3-A — read-only payout readiness cockpit

Show worker/admin payout blockers with no mutation.

### V3-B — payout profile submission

Worker can submit payout/tax information privately. No approval yet.

### V3-C — accountant/owner review

Admin/accountant can approve or reject payout profile. No payout execution yet.

### V3-D — settlement calculation preview

Preview amounts from completed work evidence. No payout execution.

### V3-E — payout execution gate

Only after separate owner approval and provider/accounting verification.

## Current V3 verdict

- Payout/accounting: **not ready for execution**.
- Worker #2 payout: **blocked**.
- Money touched by this plan: **no**.
