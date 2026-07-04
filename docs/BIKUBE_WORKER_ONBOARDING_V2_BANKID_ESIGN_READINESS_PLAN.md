# BiKuBe Worker Onboarding V2 — BankID / E-sign Readiness Plan

Status: **not integrated**. This document is a readiness plan only. It does not enable BankID, e-sign, activation, dispatch, payout, or public launch.

## Objective

Replace typed acceptance with a provider-backed signing flow only after owner/legal approval and provider account setup.

## Provider decisions required

- Select provider: BankID directly, Signicat, Criipto, Verified, Scrive, or another Norway-compatible e-sign provider.
- Confirm pricing, data processing agreement, retention, audit logs, webhook support, and test environment.
- Confirm whether worker agreement draft is legally acceptable for e-sign.
- Confirm data controller / processor roles.

## Technical requirements

- Dedicated signing table or durable records for:
  - worker_application_id
  - user_id
  - provider
  - provider_signing_id
  - document_version
  - document_hash
  - status
  - signed_at
  - signer_identity_reference
  - webhook payload hash
  - audit trail
- Webhook verification with provider signature validation.
- Idempotent status sync.
- No activation on webhook alone; owner gate remains separate.
- No dispatch/payout side effects from signing.

## UX requirements

Applicant:
- See current typed acceptance state.
- See e-sign not available until provider is configured.
- Start signing only when invited by admin.

Admin:
- See signing status.
- See document version/hash.
- See provider audit reference.
- Retry/cancel safely if provider supports it.

## Safety rules

- Do not mark a worker as signed without provider confirmation.
- Do not store raw secrets or full sensitive identity documents in metadata.
- Do not activate WorkerProfile from signing alone.
- Do not enable dispatch/payout from signing alone.

## Current V2 verdict

- BankID/e-sign provider: **not selected**.
- Provider account: **not configured**.
- Production signing: **not ready**.
- Current typed acceptance remains: **Typed acceptance recorded — not BankID signature**.
