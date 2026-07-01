# BiKuBe Accounts And Portals Spec

Status: planning revision  
Date: 2026-06-19

## Customer Account

Current evidence:

- `/account`
- `/account/orders`
- `/account/orders/{order}`
- `/account/billing`
- `/account/billing/documents/{billingDocument}`
- `/account/support`
- `/account/completion-proofs/{proof}/accept`
- `/account/completion-proofs/{proof}/dispute`

Required behavior:

- customers only see their own orders, billing, support and completion proofs;
- payment status must explain provider-disabled/manual states;
- completion proof accept/dispute must not imply payout happened;
- future tracker must use real order/dispatch/worker events only.

## Worker Portal

Current evidence:

- `/worker/dashboard`
- `/worker/orders`
- worker milestone POST routes;
- `/worker/location-pings`
- `/worker/payout-profile`
- `/worker/payout-reviews`
- `/worker/profile`
- `/worker/schedule`
- `/worker/wallet`
- `/worker/support`

Required behavior:

- worker access stays behind auth and `approved.worker`;
- worker sees only own assignments and payout evidence;
- GPS is stored/shared only after privacy approval and real device proof;
- payout profile/reviews are not payout approval;
- private evidence stays private.

## Partner Portal

Current state: not confirmed as a generic portal.

Roadmap:

- partner registry and status lifecycle;
- signed terms and content approval;
- service/menu/catalog management;
- partner order view;
- settlement/reporting view after finance model approval.

No public partner claim is allowed without signed terms and owner approval.

## Portal Readiness Matrix

| Portal | P0 purpose | Ready foundation | Missing before launch |
| --- | --- | --- | --- |
| Customer | View own requests, billing, support, proof decisions | Routes and scope guards exist | Payment/tracker wording and support SOP. |
| Worker | Accept assigned work, milestone progress, submit proof | Approved-worker routes exist | Worker onboarding gates and mobile evidence. |
| Admin | Operate requests, dispatch, finance, support, compliance | Filament OS exists | Readiness widgets, SOPs, owner decisions. |
| Partner | Future partner operations | Not generic yet | Terms, registry, signed partner approval. |

## Data Boundaries

- Customer portal must never expose another customer order, invoice, support ticket or proof.
- Worker portal must never expose unassigned order details or other workers' payout evidence.
- Partner portal must not exist publicly until partner data-sharing terms are approved.
- Admin portal must keep finance/security functions behind roles.

## Owner Decisions

1. Decide if customer account launch requires a payment explanation panel.
2. Decide worker onboarding evidence minimum before cockpit access.
3. Decide whether partner portal work stays out of P0.
4. Approve support/dispute language for customer proof decisions.

## Risks

| Risk | Mitigation |
| --- | --- |
| Customer assumes proof accepted means payout complete | Separate completion and finance messaging. |
| Worker assumes payout profile means payout approved | Show payout blockers and review status. |
| Partner expectations created too early | Keep partner pages draft/setup until signed terms. |
