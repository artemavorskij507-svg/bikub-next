# Architecture, Data, APIs, Events, and State Machines

**Purpose:** Define target technical architecture for complete BiKuBe.  
**Date:** 2026-06-20  
**Project:** BiKuBe / Bikubi OS  


---

## Architecture Layers
1. Public/customer/worker/partner/admin presentation layer.
2. Application services: OrderEngine, DispatchEngine, PricingEngine, ScenarioEngine, PaymentService, PayoutService, SupportService, NotificationService.
3. Workflow/rule layer: state machines, rule engine, eligibility checks, policy gates.
4. Event bus: domain events, notifications, analytics, audit.
5. Data layer: Postgres, Redis cache/queue/session, private storage.
6. Integration layer: Vipps/Stripe/Adyen, BankID/e-sign, accounting, maps/routing, email/SMS/push, monitoring.

## Core State Machines
| Domain | States |
|---|---|
| Order | draft, submitted, review_needed, priced, accepted, dispatch_ready, assigned, in_progress, completed, proof_pending, customer_confirmed, disputed, closed, cancelled, refunded |
| Assignment | proposed, offered, accepted, rejected, en_route, arrived, started, completed, failed, reassigned |
| Payment | not_required, pending, authorized, capture_pending, captured, failed, refunded, partially_refunded, disputed |
| Payout | blocked, eligible, review_pending, approved, batched, sent, paid, failed, reconciled |
| Worker | applicant, invited, verifying, document_pending, approved, active, restricted, suspended, offboarded |
| Support | new, triaged, assigned, waiting_customer, waiting_worker, waiting_partner, escalated, resolved, closed, reopened |
| Contract | draft, issued, viewed, signed, expired, superseded, revoked |
| Identity | unverified, email_verified, phone_verified, bankid_pending, bankid_verified, expired, revoked |

## API Principles
- Separate public/customer/worker/partner/admin API scopes.
- Ownership checks for every customer/worker/partner resource.
- Idempotency for payments, payouts, webhooks, proof uploads, and state transitions.
- Rate limits for auth, support, uploads, GPS, webhooks.
- Version external API before partner/mobile integrations.

## Event Examples
OrderCreated, QuoteCalculated, PaymentAuthorized, DispatchRequested, AssignmentAccepted, WorkerGpsPinged, ProofUploaded, ProofAccepted, CustomerDisputed, InvoiceIssued, PayoutApproved, TicketEscalated, IdentityVerified, ContractSigned, AiSuggestionCreated.

## Database Model Concepts
Use normalized core models with event tables for history. Sensitive documents use private media records with scan/hash/retention metadata. Financial records are append-oriented and reconciled; avoid overwriting money history.

## Scalability
Start with Laravel queues and Redis. Add caching for admin metrics, query indexes for queues, Horizon/Pulse monitoring, and provider abstraction. Split services only if load and team maturity require it.


---
**Status:** Draft product design authority for owner review.  
**Scope:** Documentation only; no production behavior change.  
**Caveat:** Legal/accounting/privacy items are planning guidance and require qualified Norwegian/EU professional review.
