# CMPAAA-147 Payment / Payout Disabled Truth Table

Status: draft evidence artifact only  
Date: 2026-06-18  
Scope: CMPAAA-010 P0-06 Finance / Payments / Payouts  
Approval boundary: no production payment, payout, provider, `.env`, credential, bank-data, accounting, order-state, webhook, or settlement-state change is authorized by this document.

## 1. Purpose

BiKuBe must be honest while payment and payout infrastructure is not production-ready.

This truth table defines what the product may show, what actions must stay disabled, and what evidence is required before any payment or payout action can become available.

Core rule:

- Public and admin surfaces may show quote, invoice, manual review, provider disabled, and setup states.
- They must not imply captured payment, refund readiness, automatic payout, verified bank account, completed settlement, or accounting correctness unless persisted evidence and approved provider/accounting gates exist.

## 2. Evidence Inspected

- `docs/CMPAAA_010_PILOT_IMPLEMENTATION_BACKLOG.md`: Finance / Payments / Payouts backlog requires payment status truth table and payout hold/release conditions.
- `docs/CMPAAA-113_NARVIK_GROCERY_DELIVERY_MVP_SPEC.md`: payment and payout stay manual or blocked until provider/accounting checks are approved.
- `docs/CMPAAA-114_MANUAL_DISPATCH_SOP_V0.md`: dispatch must not mark payment captured, payout paid, or customer-confirmed without dedicated evidence.
- `docs/CMPAAA-142_PILOT_SERVICE_SCENARIO_MATRIX.md`: payment is labelled "Payment coming soon; dispatcher confirms price manually."
- `docs/CMPAAA-146_PUBLIC_PAGES_HONESTY_AUDIT.md`: public pages must not claim payment ready or payout completed.
- `app/Enums/PaymentStatus.php`: order payment states are `not_required`, `pending`, `reserved`, `paid`, `failed`, `refunded`.
- `app/Services/Finance/PaymentReadinessService.php`: provider is always reported as not connected; payment blockers include quote, customer ownership, provider disabled, and open payment support issue.
- `app/Services/Finance/PaymentProviderManager.php`: provider selection may point at sandbox, but configured stays blocked because webhook confirmation/outbound approval are missing.
- `app/Services/Finance/PaymentService.php`: failed provider actions update `payment_records.status` to `provider_disabled` and write an event.
- `app/Services/Finance/DisabledPaymentProvider.php`: intent, capture, refund, and webhook parsing are blocked/rejected.
- `resources/views/filament/pages/payment-provider-settings.blade.php`: admin wording says production payments remain disabled and payment intent/capture/refund/receipts remain blocked.
- `app/Services/Finance/PayoutReadinessService.php`: payout requires settlement entry, approved rule/reviews, accepted completion proof, issued invoice, captured payment, no dispute, configured provider, outbound enabled, worker payout profile readiness, and not already paid.
- `app/Services/Finance/PayoutProviderManager.php`: default provider is disabled; manual bank review is not configured.
- `app/Services/Finance/Payouts/DisabledPayoutProvider.php`: payout instruction, mark paid, and cancel payout are blocked.
- `app/Services/Finance/Payouts/ManualBankReviewPayoutProvider.php`: manual-bank-review actions are blocked because the evidence workflow is not implemented.
- `resources/views/filament/pages/payout-provider-settings.blade.php`: no transfer or mark-paid action is enabled.
- `database/migrations/2026_06_14_120002_create_payment_contract_tables.php`: payment records/events/webhook tables exist.
- `database/migrations/2026_06_14_210001_create_worker_settlement_tables.php`: settlement entries/events exist.
- `database/migrations/2026_06_15_020001_add_payout_provider_settings.php`: payout defaults are fail-closed.
- `config/payment_providers.php`: selected provider is `disabled`; external requests and credentials are false.

## 3. Payment Truth Table

| Context | Required persisted evidence | Current honest state | User/admin label | Enabled actions | Disabled actions | Why disabled |
| --- | --- | --- | --- | --- | --- | --- |
| Public service page before order | Active service scenario only | Manual request / setup pilot | `Payment coming soon` or `Dispatcher confirms price manually` | Submit request if scenario is active | Online card/Vipps checkout, instant receipt | No approved provider or capture flow. |
| New order without quote | Order exists; no latest quote | Payment not ready | `Quote missing` | Calculate real quote where allowed | Payment intent, capture, refund, paid receipt | Amount is not evidenced. |
| Order with quote but no customer owner | Latest quote exists; `customer_id` missing | Payment not ready | `Customer ownership not linked` | Link verified customer account where allowed | Customer payment visibility, payment intent | Payment must not be exposed without a linked customer. |
| Order with quote and customer owner | Quote and customer owner exist | Provider blocked | `Payment provider not connected yet` | Manual review, draft invoice, support issue | Payment intent, capture, refund, provider receipt | `PaymentReadinessService::getProviderStatus()` returns connected false. |
| Payment record draft | `payment_records.status = draft` | Local draft only | `Draft payment record` | Internal review only | External provider request unless readiness passes | Draft is not authorization or capture. |
| Provider action attempted while disabled | Payment record exists; provider returns unsuccessful | Fail-closed | `provider_disabled` / `Payment provider not connected yet` | Audit event review | Retry as live payment, mark paid | `PaymentService::blocked()` writes provider-disabled failure. |
| Webhook received | Webhook payload hash persisted | Rejected / ignored duplicate | `Webhook rejected because signature verification is not configured` | Store rejection evidence | Mutate order/payment to paid/reserved/refunded | Webhook verification is fail-closed. |
| Order `payment_status = pending` | Real quote flow set pending | Needs manual finance review | `Pending` | Resolve blocker/support review | Treat as paid/captured | Pending is not capture evidence. |
| Order `payment_status = reserved` | Future provider authorization evidence required | Not currently trusted as live evidence | `Reserved` only if backed by provider event | Review evidence | Dispatch/payout release solely from this state | Provider authorization is not wired. |
| Order `payment_status = paid` | Future captured provider/manual accounting evidence required | High-risk state | `Paid` only if captured evidence exists | Audit evidence | Create fake paid state | Current provider is disabled; no fake paid status. |
| Order `payment_status = refunded` | Future refund evidence required | High-risk state | `Refunded` only if refund evidence exists | Audit evidence | Create fake refund state | Refund provider flow is disabled. |

## 4. Payout Truth Table

| Context | Required persisted evidence | Current honest state | User/admin label | Enabled actions | Disabled actions | Why disabled |
| --- | --- | --- | --- | --- | --- | --- |
| Worker has no payout profile | Worker exists; no ready payout profile | Blocked | `Worker payout profile missing/incomplete` | Worker/manual profile draft and review | Prepare payout, mark paid | Worker bank/tax/identity readiness is missing. |
| Order has no settlement entry | Order exists; no latest settlement entry | Blocked | `Settlement entry is required` | Calculate settlement ledger where allowed | Payout instruction, mark paid | No ledger amount or rule basis exists. |
| Settlement rule missing/unapproved | Settlement entry has no active approved rule | Blocked | `Settlement rule is not active and approved` | Rule/review workflow | Payout instruction, mark paid | Worker/platform amounts are not governed. |
| Completion proof missing | No accepted completion proof | Blocked | `Customer completion confirmation is required` | Collect/review completion proof | Payout release | Completion and payout are separate gates. |
| Completion disputed | Disputed proof exists | Blocked | `Open completion dispute blocks payout` | Resolve dispute | Payout release | Do not pay out against disputed completion. |
| Invoice missing | No issued billing document | Blocked | `Issued invoice is required` | Create/review invoice draft then issue when approved | Payout release | Accounting basis is incomplete. |
| Payment not captured | No payment record with `status = captured` | Blocked | `Payment is not captured` | Payment blocker review | Payout release | Worker payout cannot rely on pending/draft/fake payment. |
| Provider disabled | Payout provider is `disabled` | Blocked | `Payout provider is not configured` | Provider settings review | Prepare payout, mark paid | Default provider is fail-closed. |
| Manual bank review selected | Provider key `manual_bank_review` | Blocked | `Manual payout evidence workflow is not implemented` | Draft workflow design | Prepare payout, mark paid | Manual evidence/approval flow is not implemented. |
| Outbound disabled | `payout_outbound_enabled = false` | Blocked | `Outbound payout is disabled` | Settings review only | Transfer money, mark paid from system | No outbound transfer authorization. |
| Settlement already paid | Settlement status `paid` | Blocked for repeat action | `Settlement is already marked paid` | Audit review | Duplicate payout | Prevent duplicate payment. |

## 5. Allowed Labels

- `Payment coming soon`
- `Dispatcher confirms price manually`
- `Manual invoice/payment after confirmation`
- `Payment provider not connected yet`
- `Provider disabled`
- `Webhook fail-closed`
- `Payout provider is not configured`
- `Manual payout evidence workflow is not implemented`
- `Settlement ledger calculated; payout blockers remain enforced`
- `Payment is not captured`
- `Customer completion confirmation is required`

## 6. Forbidden Claims Until Evidence Exists

- `Payment ready`
- `Vipps ready`
- `Card payment ready`
- `Paid` without captured evidence
- `Reserved` without provider authorization evidence
- `Refunded` without refund evidence
- `Payout ready`
- `Payout paid`
- `Worker bank account verified`
- `Accounting/MVA ready`
- `Automatic settlement`
- `Receipt issued` unless an issued billing/payment record supports it

## 7. Release Gates Before Enabling Payment

Minimum gates before any live payment action can be considered:

1. Owner approval for provider onboarding and operational risk.
2. Norwegian accountant/legal review of payment, refund, receipt, MVA, and bookkeeping treatment.
3. Provider contract and approved environment.
4. Secrets stored only in encrypted provider vault; no secret printed or stored in docs.
5. HTTPS return and callback URLs.
6. Confirmed webhook signature verification algorithm and replay/idempotency handling.
7. Explicit outbound HTTP approval.
8. Readiness tests for create intent, capture, refund, failed payment, duplicate webhook, and rejected webhook.
9. UI copy audit proving no public fake readiness claims.
10. Rollback plan to provider disabled state.

## 8. Release Gates Before Enabling Payout

Minimum gates before any payout action can be considered:

1. Owner approval for payout operating model.
2. Norwegian accountant/legal review of worker model, tax, MVA, payroll/contractor treatment, and reporting.
3. Approved settlement rules with legal, tax, and finance reviews.
4. Worker identity/tax/payout profile readiness policy.
5. Private evidence retention and access controls verified.
6. Manual payout evidence workflow implemented if using manual bank review.
7. Provider/bank workflow approved if using an external payout provider.
8. Outbound payout setting explicitly enabled only after approval.
9. Duplicate-payout prevention and event audit verified.
10. Rollback plan to payout provider disabled state.

## 9. Acceptance Criteria For CMPAAA-147

- The payment disabled state is described from real code and docs.
- The payout disabled state is described from real code and docs.
- The table separates public labels, admin labels, enabled actions, disabled actions, and required evidence.
- No provider, credential, `.env`, DB, order, payment, payout, webhook, or settlement state was changed.
- Any future implementation task must reference this table before enabling payment or payout behavior.

## 10. Recommended Next Task

Create a small Finance Control UI consistency patch that reuses these exact labels wherever payment/payout actions are disabled:

- `Payment provider not connected yet`
- `Payout provider is not configured`
- `Manual payout evidence workflow is not implemented`
- `Payment is not captured`

Owner approval required before any code patch because the affected pages are production admin surfaces.
