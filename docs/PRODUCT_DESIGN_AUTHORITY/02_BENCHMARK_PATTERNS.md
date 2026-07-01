# Benchmark Patterns to Adapt

**Purpose:** Summarize best-product patterns BiKuBe should study and adapt without copying.  
**Date:** 2026-06-20  
**Project:** BiKuBe / Bikubi OS  


---

## Pattern Matrix
| Domain | Benchmarks | Pattern to Adapt | BiKuBe Adaptation | Do Not Copy |
|---|---|---|---|---|
| Ride-hailing | Uber, Bolt | Real-time assignment, driver status, ETA, trip lifecycle, safety controls. | Use for worker dispatch and live service tracking only when real GPS/routing exists. | Surge/dark patterns or fake availability. |
| Food delivery | Wolt, Foodora, DoorDash, Deliveroo, Glovo | Restaurant/partner readiness, courier flow, live order status, issue handling. | Partner capacity, meal/grocery pickup/dropoff, support escalation. | Restaurant marketplace scale before local partner operations work. |
| Groceries | Instacart | Shopper substitution, item proof, delivery windows, customer updates. | Grocery scenario with manual substitution notes and proof. | Complex SKU marketplace before partners/data exist. |
| Marketplace | Amazon, eBay, Facebook Marketplace | Search, categories, trust, moderation, reviews, disputes. | Classifieds plus service tie-ins with moderation and prohibited items. | Open unmoderated listings. |
| Accommodation | Airbnb, Booking.com | Trust profiles, cancellation rules, claims, verified reviews. | Apply to partners/workers, service terms, claims/refunds. | Host-style inventory model where not relevant. |
| Field services | TaskRabbit, Helpling, ServiceTitan | Job scopes, worker skills, schedule, quotes, work orders, proof. | Core model for personal tasks, moving, handyman-light, support tickets. | Contractor assumptions without Norway review. |
| ERP/CRM | Odoo, SAP, Dynamics, Salesforce | Admin modules, workflows, permissions, audit, reporting. | Admin OS grouped by operations/finance/security/support. | Overbuilt enterprise complexity before MVP. |
| Productivity | Linear, Notion, ClickUp | Clear status, keyboard/command actions, clean IA, docs/workflows. | Admin command center, ADR/wiki, operational queues. | Productivity features unrelated to dispatch. |
| Payments | Stripe, Adyen, Vipps MobilePay | Provider abstraction, webhooks, idempotency, reconciliation, capture/refund. | Vipps-first Norway fit; keep Stripe/Adyen optional. | Handling funds without legal review. |
| Identity | BankID, MitID, eIDAS | Strong identity proofing and step-up auth. | BankID for worker payout eligibility and high-risk admin/customer actions. | Storing unnecessary national IDs. |
| Accounting | Fiken, Tripletex, Visma, PowerOffice GO | Invoice/export/account mapping, VAT, reconciliation. | Accounting export provider layer after accountant signoff. | Claiming VAT treatment without accountant. |
| Fleet/routing | Onfleet, Routific, Bring, Amazon Logistics | Dispatch boards, route optimization, proof-of-delivery, exception handling. | Manual dispatch first; route suggestions later. | Full fleet automation without order volume. |
| Maps | Google Maps, Mapbox | Geocoding, map layers, ETA, zones, route visualization. | Zone-aware Narvik maps with stale/missing GPS states. | Exposing precise worker location when not needed. |

## Extraction Checklist Per Future Research
UX, UI, workflow, lifecycle, permissions, notifications, architecture, contracts, integrations, accounting, security, scalability, local-fit decision, what to reject.


---
**Status:** Draft product design authority for owner review.  
**Scope:** Documentation only; no production behavior change.  
**Caveat:** Legal/accounting/privacy items are planning guidance and require qualified Norwegian/EU professional review.
