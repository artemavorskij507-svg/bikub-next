# Worker, Customer, and Admin Deep Design

**Purpose:** Deep design for the three highest-impact product surfaces.  
**Date:** 2026-06-20  
**Project:** BiKuBe / Bikubi OS  


---

## Worker Cockpit — Wolt/Uber/Foodora-Level Target
### Dashboard
- Top: online/offline, GPS permission, network, battery, weather/traffic advisory.
- Main card: current/next job with one dominant next action.
- Secondary: earnings readiness, calendar, documents, dispatcher chat, support.
- Offline mode: cached current assignment, local proof queue, retry sync, clear unsupported actions.

### Current Job
Lifecycle button changes by state: Accept → Start route → Arrived pickup/start → Picked up/in progress → Arrived dropoff → Complete → Submit proof. Buttons are large, thumb-safe, and disabled with reasons when conditions fail.

### Safety / Trust
No exact customer-sensitive data until assigned. GPS is consent-based; stale/missing GPS is visible to worker/dispatcher. Completion proof photos require private storage, scan, EXIF stripping, retention, and customer-safe visibility.

## Customer Account — Uber/Amazon-Level Target
### Dashboard
Active order is primary. Secondary cards: tracking, invoices/payments, documents, support, favorites, addresses, notifications.

### Order Detail
Timeline with state explanations; live map only when real fresh GPS exists; invoice/payment state; proof review; support escalation; claim/refund path with clear eligibility and evidence.

### Trust
Customers see honest scope, next step, operator/worker/partner status, last update time, and what BiKuBe can/cannot promise.

## Admin OS — Real Operations OS
### Navigation
Operations, Dispatch, Orders, Workers, Partners, Customers, Catalog, CMS, Payments, Payouts, Accounting, Compliance, Security, Analytics, Support, System, AI.

### Page Standard
Each page includes purpose, posture, KPIs, queue/table, selected record panel, event timeline, actions, disabled action reasons, permissions, and audit evidence.

### Operational Workflows
- Dispatch exception: pending order → candidates → assignment → monitor → escalation.
- Payment exception: failed webhook → verify provider → reconcile → support/customer update.
- Payout exception: ready settlement → eligibility check → maker-checker → payout batch → reconcile.
- Security exception: incident → scope → containment → evidence → corrective action.
- Support exception: ticket → priority/SLA → context → response → resolution → learnings.


---
**Status:** Draft product design authority for owner review.  
**Scope:** Documentation only; no production behavior change.  
**Caveat:** Legal/accounting/privacy items are planning guidance and require qualified Norwegian/EU professional review.
