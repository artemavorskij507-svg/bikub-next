# BiKuBe Integration Blueprint

**Project:** BiKuBe / Bikubi OS  
**Document Type:** Master blueprint package  
**Status:** Draft for Owner Review  
**Last Updated:** 2026-06-19  
**Prepared by:** Hermes with specialist subagents  

> **Legal Review Caveat:** This document is a planning and research aid only. It is not legal advice. Legal structures, terms, consumer obligations, privacy/GDPR practices, e-signature flows, and compliance procedures must be reviewed by qualified Norwegian/EU counsel before production use.

> **Accounting and Tax Review Caveat:** This is not accounting, tax, VAT, payroll, or financial advice. Revenue model, VAT/MVA, invoicing, bookkeeping, payment handling, payouts, and retention must be reviewed by a qualified Norwegian accountant/tax advisor.

> **Privacy/GDPR Review Caveat:** This is not a completed DPIA or GDPR compliance determination. Lawful bases, retention, processors, consent, security controls, and data subject rights need qualified privacy review.


## Integration Principles
- Prefer official documented APIs and Norwegian-suitable providers.
- Keep providers replaceable behind interfaces.
- Never store raw secrets in logs/exports/screenshots.
- Verify webhooks with raw-body signatures and idempotency.
- Make disabled/manual states explicit in Admin OS.

## Integration Matrix
| Integration | Provider Options | Norway Suitability | API Requirements | Difficulty | Privacy/Data Risk | Laravel Approach | Admin Settings | Testing |
|---|---|---|---|---|---|---|---|---|
| Payments | Vipps/MobilePay, Stripe, Adyen | Vipps strong local fit | OAuth/API keys, webhooks, capture/refund | High | Payment refs/personal data | Existing PaymentProviderInterface/Vipps classes | Provider readiness/secrets | Sandbox + webhook replay |
| BankID/eID | BankID via Signicat/Buypass/etc | Strong Norway trust | OIDC/API, verified identity claims | High | High identity sensitivity | IdentityVerification service/model | Purpose/retention/settings | Test users/sandbox |
| E-signature | Signicat, Scrive, Penneo, BankID-sign | Strong Nordic fit | Templates, signer flow, signed PDF/audit | Medium/high | Contract/ID data | ContractSigningProvider | Templates/provider keys | Sandbox signing |
| SMS | Twilio, Link Mobility, Telenor, Sinch | Norway support varies | API key, sender ID, delivery callbacks | Medium | Phone/message content | Notification channel | Templates/rate limits | Test numbers |
| Email | Postmark, Mailgun, SES, SMTP | General | API/SMTP, DKIM/SPF/DMARC | Low/med | Email PII | Laravel Mail | Sender/templates | Mail log/sandbox |
| Push | WebPush/FCM/APNs | Useful for worker PWA | VAPID/FCM/APNs | Medium | Device tokens | Existing webpush package | Opt-in/preferences | Browser/mobile tests |
| Maps/geocoding/routing | Google, Mapbox, HERE, OSM/Nominatim/OSRM | Need Norway coverage | Geocode, route, distance, map tiles | Medium/high | Addresses/GPS | Map service abstraction | API key/zone settings | Known addresses |
| Accounting/invoicing | Fiken, Tripletex, PowerOffice, Visma | Norway fit | Invoice/customer/product/VAT/export APIs | High | Financial/customer data | AccountingProvider interface | VAT/accounts/export settings | Sandbox/export files |
| Payouts/bank transfers | Bank file/manual, PSP payouts, Nets/Adyen/Stripe Connect | Needs review | Beneficiary, KYC, transfers | High | Bank/KYC data | PayoutProviderInterface | Manual/disabled first | Dry-run/manual approval |
| Storage/S3 | S3, Backblaze, MinIO | General | Private buckets, signed URLs | Medium | Evidence/docs/photos | Laravel filesystem private disk | Bucket/retention | Upload/download/scan |
| Monitoring/logging | Pulse, Horizon, Sentry, Netdata, health checks | General | Agents/API keys | Medium | Logs may contain PII | Existing packages + Sentry | Retention/redaction | Alert tests |
| Support/chat | Internal tickets, Intercom/Zendesk/Crisp | Optional | API/webhook | Medium | Support PII | Keep internal first | Templates/SLA | Ticket flow |
| Analytics | Plausible, Matomo, GA4, internal | GDPR impact varies | JS/API | Medium | Behavioral data | Consent-aware | Consent/settings | Cookie audit |
| OCR/document verification | BankID first; OCR later | Sensitive | OCR/API, scan docs | High | Identity docs | Evidence pipeline | Strict retention | Synthetic docs only |

## Current Recommendation
Pilot should use manual/disabled payments/payouts unless Vipps, accounting, webhooks, settlement, refund, and legal/accounting review are complete. Manual bank review payout provider is an acceptable honest MVP if clearly labeled and maker-checker controlled.


---

## Review Status

**Status:** Draft for owner review.  
**Production Use:** Not approved until owner review and required professional review are complete.  
**Safety:** Documentation-only deliverable; no migrations, DB writes, package installs, system edits, or production code edits are authorized by this blueprint.


**Final Label:** BIKUBE MASTER BLUEPRINT READY FOR OWNER REVIEW
