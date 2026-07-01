# BiKuBe Integrations Roadmap

Status: planning revision  
Date: 2026-06-19

## Rule

No integration is production-ready until owner approval, provider approval, legal/accounting review where relevant, credentials, webhook verification, tests and rollback plan exist.

## Integration Matrix

| Integration | Current state | Next gate |
| --- | --- | --- |
| Vipps MobilePay/card payment | Webhook route/model foundations exist; provider disabled | Owner selects provider and approves onboarding. |
| Payout/bank transfer | Payout provider disabled; manual bank review not implemented | Owner/accountant approve payout operating model. |
| Maps/geocoding/GPS | Worker location ping and admin map foundations exist | HTTPS/mobile permission proof, privacy review and customer visibility policy. |
| Email/SMS notifications | Mail/log foundations likely exist; no external sending approved | Owner approves provider and message policy. |
| eID/e-sign | Not connected | Legal/provider review before collecting/using identity signatures. |
| Accounting export | Billing/settlement foundations exist | Accountant approves export format and MVA treatment. |
| Partner systems/menu inventory | Not connected | Signed partner terms and explicit integration scope. |
| Backups/monitoring | Runtime has Horizon/Pulse packages | Production backup/restore and monitoring evidence. |

## Recommended Sequence

1. Confirm manual pilot with provider-disabled payment copy.
2. Implement accounting-ready invoice/settlement evidence internally.
3. Approve payment provider and connect sandbox only.
4. Test payment create/capture/refund/webhook fail/duplicate/replay cases.
5. Approve payout model and implement manual evidence workflow.
6. Expose GPS/tracking only after mobile, privacy and operator tests.

## Permanent Disabled Labels Until Gates Pass

- `Payment provider not connected yet`
- `Payout provider is not configured`
- `Manual payout evidence workflow is not implemented`
- `ETA after dispatcher confirms`
- `GPS after pickup when real worker sharing is enabled`

## Integration Readiness Levels

| Level | Meaning | Allowed now |
| --- | --- | --- |
| L0 Draft | Planning only | Docs and owner decisions. |
| L1 Local disabled | Models/UI exist but provider disabled | Payment/payout current state. |
| L2 Sandbox | Provider sandbox with no live money | Only after owner/provider approval. |
| L3 Controlled live | Limited production use with rollback | Requires legal/accounting/security approval. |
| L4 Scaled | Repeated production operation | Requires audited evidence and SOP maturity. |

## Integration Risks

| Integration | Main risk | Required control |
| --- | --- | --- |
| Payment | Fake paid state or bad refund policy | Webhook verification, accounting review, rollback. |
| Payout | Worker paid without tax/legal basis | Settlement approval, manual evidence, accountant review. |
| GPS/map | Privacy breach or false tracking claim | Consent, HTTPS, device proof, customer visibility policy. |
| SMS/email | External contact without consent | Message policy and provider approval. |
| eID/e-sign | Over-collection of identity data | Legal basis and retention policy. |
| Accounting | Wrong MVA/revenue treatment | Accountant-approved export/invoice flow. |

## Owner Decisions

1. Select no provider until legal/accounting review is scheduled.
2. Decide whether first pilot uses manual invoice/payment only.
3. Decide if GPS should be admin-only for P0.
4. Decide whether email/SMS remains disabled until after manual pilot.

## Next Actions

- Keep all provider integrations disabled.
- Draft provider decision criteria without contacting providers.
- Define manual payment/payout SOPs before any integration work.
