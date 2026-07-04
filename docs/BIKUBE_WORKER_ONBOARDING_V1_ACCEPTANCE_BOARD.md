# BiKuBe Worker Onboarding V1 — Acceptance Board

Status: **accepted baseline for controlled internal pilot**.
Freeze date: 2026-07-04.
Scope: Worker Onboarding V1 only; no new activation, dispatch, payout, BankID/e-sign, or money action is enabled by this document.

## 1. Current accepted flow

1. Public/applicant entry: `/become-worker` remains the public application entry.
2. Applicant portal: authenticated applicant routes under `/worker/applicant/*`.
3. Private document upload: applicant uploads own documents only; private storage; no public file URLs.
4. Typed acceptance: typed acceptance recorded with document hashes and audit event; label remains `Typed acceptance recorded — not BankID signature`.
5. Admin document review: admin can approve, reject/request replacement, mark not required with reason, compliance status, risk level, notes, audit events.
6. Recommendation engine: admin sees gate states, blockers, controlled-pilot recommendation, payout/accounting warning.
7. Owner ready gate: `ready_for_owner_approval` is separate from activation and requires safe gates.
8. Controlled pilot activation: applicant #5 activated only as internal no-vehicle errand pilot; dispatch/payout blocked.
9. Worker dashboard: worker dashboard renders; controlled pilot safety copy and disabled dispatch availability CTA are visible.
10. Suspension/rollback: admin can suspend controlled pilot without deleting records or touching money/dispatch/payout.
11. Manual/admin email notifications: admin-triggered safe onboarding emails exist; no automatic real-send requirement in V1 freeze.

## 2. Current controlled pilot worker

- `worker_application_id`: 5
- `worker_profile_id`: 2
- User email: `elegant1k271+worker@gmail.com`
- Role: `worker` only
- Owner/admin/super_admin role: no
- WorkerProfile status: `approved` only for worker dashboard middleware
- Pilot scope: low-risk no-vehicle errand / internal controlled pilot only
- `dispatch_eligibility`: false
- `dispatch_eligibility_intended`: false
- Availability: absent/offline; no online/available row for this worker
- Payout profile: none
- BankID/e-sign: not integrated

## 3. Safety truth

- Worker can access `/worker/dashboard`, `/worker/orders`, `/worker/support`.
- Worker cannot go online: `WorkerAvailabilityService::setOnline()` blocks controlled pilot.
- `User::isEligibleWorker()` = false.
- `DispatchEngine::eligibleWorkers()` does not include this worker.
- Payout is not enabled and wallet shows manual/accountant review blocker.
- Payment/money untouched: no capture, refund, issued billing document, payout, or settlement execution.
- No public-launch claim, no broad legal/work approval claim, no coverage guarantee claim.

## 4. Production-ready for controlled pilot

- Applicant onboarding flow.
- Applicant dashboard/status pages.
- Private document upload and reupload after rejection.
- Typed acceptance MVP with audit trail and hashes.
- Admin document review and replacement requests.
- Admin recommendation/owner-ready gate.
- Owner-controlled internal pilot activation.
- Worker dashboard with dispatch blocked.
- Payout blocked UX.
- Controlled pilot suspension/rollback flow.
- Manual/admin onboarding email notifications.

## 5. NOT enabled

- Public worker recruitment campaign.
- Real customer dispatch.
- Online/available worker presence for this pilot worker.
- Automatic assignment.
- Payout profile approval or payout execution.
- Automatic settlement, invoice, capture, refund, or payout.
- BankID/e-sign provider integration.
- Public legal, insurance/coverage, employment, or payout guarantee claims.
- Vehicle, bulky, moving, tow, food delivery, eco, passenger, pharmacy, alcohol/tobacco, or regulated handyman scope.

## 6. Next roadmap

1. Visual/browser QA with real browser screenshots and owner acceptance.
2. Email real-send configuration later; keep safe admin-triggered copy.
3. V2 BankID/e-sign only after provider/legal/DPA decisions.
4. V3 payout/accounting only after accountant review and payout profile lifecycle approval.
5. V4 real dispatch only after legal/accounting/insurance/support/payment readiness and owner preflight.
6. Public launch only after legal entity, privacy, worker agreement, insurance, tax/accounting, and operational SOP review.

## 7. Final safety counts

```json
{
  "users": 4,
  "worker_applications": 4,
  "worker_profiles": 2,
  "worker_payout_profiles": 1,
  "worker_account_invitations": 0,
  "worker_availabilities": 1,
  "dispatch_assignments": 7,
  "payment_records": 36,
  "billing_documents": 1,
  "captured_count": 0,
  "refunded_count": 0,
  "billing_issued": 0
}
```

## 8. Acceptance verdict

- Worker Onboarding V1 controlled pilot baseline: **ACCEPTED**.
- Real customer launch readiness: **NO**.
- Dispatch eligibility for worker #2: **FALSE**.
- Payout enabled for worker #2: **NO**.
- Money touched by Worker Onboarding V1 freeze: **NO**.
