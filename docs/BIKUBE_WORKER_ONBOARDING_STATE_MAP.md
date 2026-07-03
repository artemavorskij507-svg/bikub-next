# BiKuBe Worker Onboarding State Map

Date: 2026-07-03
Runtime: production `/var/www/bikube-next`, branch `main`

## Current readiness

| Area | Status | Truth |
|---|---:|---|
| W1 public application | READY | `/become-worker` accepts application-only worker partner interest. |
| W1 submitted state | READY | New applications use `application_submitted`. |
| W1 admin review | READY | Admin can mark `under_admin_review`, reject, or withdraw. |
| W2A admin checklist | READY | Admin can prepare pending document checklist for `under_admin_review` applications. |
| W2B document review UI | READY | Admin Worker Documents table shows W2A scope, next safe action, cautious labels. |
| W2C application cockpit | READY | Admin application detail shows W1 truth, W2A checklist, blockers, timeline. |
| Compliance counters | READY | Navigation badges show applications/documents needing review. |
| Dispatch worker guard | AUDITED | Dispatch eligibility uses approved worker profile + online/available availability + active-job guard. |
| Public copy acceptance | AUDITED | No forbidden employment/payout/insurance/BankID/e-sign claims found on worker public pages. |
| Role access | AUDITED | Guest can view public form; admin resources are protected. |

## Hard gates still closed

- Public worker document upload is not enabled.
- Worker upload portal is not enabled.
- Account invitation to applicants is not enabled from W1/W2A flow.
- WorkerProfile creation is not enabled from W1/W2A flow.
- Worker role assignment is not enabled.
- Worker activation is not enabled.
- Payout setup is not enabled.
- Dispatch eligibility is not changed by onboarding.
- Contract/e-sign/BankID integration is not enabled.
- Insurance/legal/tax eligibility is not claimed as verified.
- Stripe live, capture, refund, invoice issue, settlement, payout are blocked.
- Real paid customer launch remains blocked.

## Current production counts after validation

- `worker_applications`: 2
- `worker_documents`: 7
- `worker_profiles`: 1
- `worker_payout_profiles`: 1
- `dispatch_assignments`: 7
- `payment_records`: 36
- `captured_count`: 0
- `refunded_count`: 0
- `billing_issued`: 0

## Next owner decisions

1. Approve/deny public worker document upload design.
2. Approve/deny applicant account invitation phase.
3. Verify Norway legal/accounting/insurance checklist wording before making it public.
4. Decide if worker onboarding should remain admin-only until first controlled pilot worker.

## W1/W2 lifecycle matrix

| State | Admin sees | Applicant sees | Next safe action | Blocked action | Dispatch / activation |
|---|---|---|---|---|---|
| `application_submitted` | New application in queue | Receipt only | Mark under review | approve/invite/profile/upload | none / inactive |
| `under_admin_review` | Review cockpit | No portal yet | Reject, withdraw, or prepare W2A checklist | activation/account/payout/dispatch | none / inactive |
| `rejected` | Closed/rejected application | No approval claim | No action unless reopened later | dispatch/profile/payout | none / inactive |
| `withdrawn` | Archived application | No approval claim | Archive | dispatch/profile/payout | none / inactive |
| legacy `approved` | Beyond-W1 historical profile state | Not a W1 result | Treat as existing profile audit item | legal/insurance/payout claims | only if profile+availability guards pass |
| documents `pending` | W2A checklist rows | No upload portal yet | Wait for later approved upload/review phase | public upload/approval/activation | none / inactive |

W1/W2A never grants worker role, WorkerProfile, payout readiness, or dispatch eligibility.
