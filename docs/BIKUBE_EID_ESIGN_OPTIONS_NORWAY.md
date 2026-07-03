# BiKuBe eID / e-Sign Options Norway — Worker Onboarding

Status: planning only. No eID/e-sign provider is integrated. No BankID claim is allowed until real provider proof exists.

## Goal

Support maximum verification gates for worker partner onboarding while avoiding false claims.

Target claim only after proof:

- `typed_acceptance_recorded` after audit evidence exists;
- `BankID_signed` only after a real e-sign/eID provider returns a verifiable signed result;
- never show `e-sign completed` or `BankID signed` before integration and proof.

## Option A — Typed acceptance MVP

Use for controlled internal pilot only if owner accepts risk.

Required evidence:

- worker legal name typed;
- checkbox acceptance;
- contract/SOP version id;
- timestamp;
- IP address/user-agent;
- immutable text snapshot or hash;
- admin-visible audit event;
- downloadable copy for admin/worker.

State mapping:

- before acceptance: `typed_acceptance_pending`
- after acceptance: `typed_acceptance_recorded`
- if document changes materially: `expired` or re-accept required

Important:

- not BankID;
- not advanced e-signature claim;
- not legal advice;
- not employment status confirmation.

## Option B — BankID / MinID / Buypass via provider

Needs provider research and commercial/legal approval.

Possible provider categories:

- Signicat / Criipto / Scrive / DocuSign-style e-sign/eID provider;
- BankID / Buypass / Commfides methods via supported provider;
- ID-porten/MinID availability must be verified for this private commercial use case.

State mapping:

- provider not connected: `BankID_not_integrated`
- signature failed/aborted: `failed`
- provider proof received and stored: `BankID_signed`

Required evidence before `BankID_signed`:

- provider transaction id;
- signer identity reference;
- signed document/version id;
- signature timestamp;
- completion status from provider;
- stored signed PDF/package or provider-verifiable proof;
- admin audit event.

## Option C — Hybrid gate

Recommended path:

1. controlled pilot: typed acceptance MVP with strict wording;
2. before broad public worker onboarding: choose provider and implement real e-sign;
3. for high-risk services: require `BankID_signed` before platform access.

## Provider selection questions

Before implementation, owner must decide:

- Is typed acceptance enough for controlled pilot?
- Is BankID mandatory before any real worker receives paid jobs?
- Which provider supports Norwegian BankID/Buypass/MinID for BiKuBe's organization status?
- What are setup fees, transaction fees, KYC requirements, and contract terms?
- Can a sole proprietor/ENK/operator use the provider, or is AS required?
- Does the provider store documents or must BiKuBe store signed packages?
- What retention/deletion rules apply?

## UI wording rules

Allowed before provider integration:

- `Typed acceptance pending`
- `Typed acceptance recorded`
- `BankID not integrated`
- `Signature provider not connected`
- `E-sign requires separate owner approval`

Forbidden before proof:

- `BankID signed`
- `e-sign completed`
- `legally signed`
- `legally verified`
- `approved to work`

Preferred final wording:

- `Approved for BiKuBe platform access` after all gates and owner approval.
- `Right-to-work verified` only for that specific gate.
- `BankID signed` only for contract signature gate after provider proof.

## Hard gates before eID/e-sign implementation

Stop before:

- package/composer/npm provider installation;
- `.env` provider credentials;
- redirect/callback routes;
- sending real documents to provider;
- creating signed packages;
- using BankID/MinID/Buypass names in public claims;
- relying on ID-porten for private signing without official confirmation.

## Minimum future data model needs

Likely future fields or records, subject to migration approval:

- provider name;
- provider transaction id;
- signature state;
- signer identity reference;
- signed document version;
- signed package storage path/reference;
- signed at / expires at;
- failure reason;
- audit actor.

Do not add migrations until owner approves an execution slice.

## Current decision

For now:

- W3A is preview only;
- W3B is design only;
- no provider is integrated;
- `BankID_not_integrated` is the honest state;
- `BankID_signed` remains a mandatory future gate only after real integration and proof.
