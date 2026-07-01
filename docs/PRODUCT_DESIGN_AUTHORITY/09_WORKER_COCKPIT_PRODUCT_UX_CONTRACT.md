# Worker Cockpit Product UX + Functional Contract

**Project:** BiKuBe / Bikubi OS  
**Status:** Target production UX contract for owner review  
**Scope:** Documentation only; no production behavior change  
**Audience:** Owner, Product, Operations, Engineering, UX, Compliance  
**Benchmark set:** Wolt Partner/Courier, Uber Driver, Foodora Courier, Bolt Driver  
**Final label:** BIKUBE WORKER COCKPIT PRODUCT UX CONTRACT READY FOR OWNER REVIEW

---

## 0. Contract boundaries

This document defines the **target production Worker Cockpit**, not the current implementation. It is a product, UX, and functional contract for future implementation waves.

### Non-negotiable production rules

- No fake assignments, GPS, ETA, earnings, payouts, ratings, shifts, support messages, or proof.
- Every visible action must call a real backend route/event or be disabled with a visible reason.
- GPS is explicit, consent-based, scoped to work purpose, and must expose stale/denied/unavailable states.
- Earnings and payout status must distinguish estimated, approved, blocked, paid, and manually reviewed amounts.
- Legal/accounting/privacy statements are planning guidance only and require Norwegian/EU professional verification.

### Design principle

BiKuBe should feel like a **local operations cockpit**, not a generic courier clone: fast enough for drivers, honest enough for Norwegian compliance, and clear enough for mixed work types in Narvik/Ballangen.

---

## 1. Product north star

The Worker Cockpit helps an approved worker answer four questions in under 5 seconds:

1. **Can I work now?** — approval, online, GPS, assignment eligibility.
2. **What is my next job/action?** — one dominant next action.
3. **What must I prove?** — pickup/drop-off/completion proof and support escalation.
4. **What will I earn / what is blocked?** — transparent wallet and payout readiness.

---

## 2. Responsive layout contract

### 2.1 Desktop layout

Target: dispatcher-adjacent worker, laptop/tablet at home/car, operations review.

```text
┌────────────────────────────────────────────────────────────────────────────┐
│ BiKuBe Worker   [Online ●] [GPS Fresh] [Narvik]        Bell  Help  Profile │
├──────────────┬──────────────────────────────────────────────┬──────────────┤
│ NAV          │ PRIMARY WORK AREA                            │ RIGHT RAIL   │
│ Dashboard    │ ┌──────────────────────────────────────────┐ │ Readiness    │
│ Orders       │ │ Current / Next Assignment                │ │ GPS          │
│ Schedule     │ │ One dominant action                      │ │ Wallet       │
│ Wallet       │ └──────────────────────────────────────────┘ │ Support SLA   │
│ Support      │ ┌─────────────┐ ┌─────────────┐ ┌────────┐ │ Alerts       │
│ Profile      │ │ Timeline    │ │ Map / GPS   │ │ Proof  │ │              │
└──────────────┴──────────────────────────────────────────────┴──────────────┘
```

Rules:
- Left nav is persistent.
- Center area has exactly one primary next action.
- Right rail shows readiness, alerts, and payout blockers.
- Destructive/irreversible actions require confirmation.

### 2.2 Tablet layout

Target: tablet in car, portrait/landscape.

```text
┌──────────────────────────────────────────────┐
│ BiKuBe Worker  [Online] [GPS] [Bell]         │
├──────────────────────────────────────────────┤
│ Dashboard Orders Schedule Wallet Support     │
├──────────────────────────────────────────────┤
│ CURRENT ASSIGNMENT / OFFER                   │
│ [Dominant action button]                     │
├──────────────────────────────────────────────┤
│ Map / Timeline / Proof tabs                  │
├──────────────────────────────────────────────┤
│ Readiness + Wallet compact cards             │
└──────────────────────────────────────────────┘
```

Rules:
- Nav becomes top segmented tabs.
- Right rail collapses into cards below primary assignment.
- Buttons are minimum 44px height.

### 2.3 Mobile layout

Target: worker phone during delivery.

```text
┌──────────────────────────────┐
│ Status bar: Online · GPS OK  │
├──────────────────────────────┤
│ ONE PRIMARY CARD             │
│ Assignment / step / blocker  │
│                              │
│ [BIG ACTION BUTTON]          │
│ [Secondary action]           │
├──────────────────────────────┤
│ Map / Timeline / Proof       │
├──────────────────────────────┤
│ Dashboard Orders Wallet Help │  ← bottom nav
└──────────────────────────────┘
```

Rules:
- One-handed use.
- Bottom nav max 5 items: Dashboard, Orders, Wallet, Support, More.
- Emergency/help is always reachable in one tap.
- Offline/no-signal banner stays pinned above the action button.

### 2.4 PWA layout

Target: installed app-like experience without native app dependency.

PWA requirements:
- Install prompt after worker approval, not during public browsing.
- App shell caches layout, icons, offline instructions, current assignment summary if already loaded.
- No background fake GPS. Browser constraints must be stated honestly.
- Offline queue is allowed only for safe events with idempotency keys and visible “pending sync” status.
- Sensitive data must not be cached beyond operational need.

PWA frame:

```text
┌──────────────────────────────┐
│ BiKuBe                       │
│ Offline mode · Last sync 12:41│
├──────────────────────────────┤
│ Cached active assignment      │
│ Pending proof sync: 1         │
│ Unsupported offline actions   │
└──────────────────────────────┘
```

---

## 3. Global navigation and shell

### Primary navigation

| Item | Purpose | Desktop | Tablet | Mobile/PWA |
|---|---|---|---|---|
| Dashboard | readiness + current work | left nav | top tab | bottom nav |
| Orders | assignments and history | left nav | top tab | bottom nav |
| Schedule | availability and shifts | left nav | More/top | More |
| Wallet | earnings/payout | left nav | top tab | bottom nav |
| Notifications | alerts | header badge | header badge | bell |
| Support | help, safety, tickets | left nav | top tab | bottom nav Help |
| Profile | compliance/profile | header/menu | menu | More |

### Global status chips

Always visible:
- Online/offline/busy.
- GPS: fresh/stale/denied/unavailable/off.
- Network: online/no signal/sync pending.
- Battery warning only if browser exposes relevant state or worker reports battery saver manually; never fake.

---

## 4. Global states

| State | UI behavior | Allowed actions | Disabled actions |
|---|---|---|---|
| Empty | “No assignments yet” + how work arrives | go online, view schedule/support | job actions |
| Loading | skeleton cards, no fake values | cancel navigation | submit actions |
| Offline app | cached assignment + sync queue | view cached, call support | online transitions needing server |
| GPS denied | red/yellow GPS card with browser instructions | continue if policy allows | live tracking, GPS proof |
| GPS unavailable | “Device/browser cannot provide GPS” | manual support escalation | location ping |
| Battery saver | show advisory if detected/reported | continue | none unless GPS unavailable |
| No signal | pinned banner + queued safe events | emergency phone, cached view | non-idempotent server actions |
| Assignment offer | modal/card with accept/decline/contact | accept, decline if supported, support | start route until accepted |
| Active delivery | stepper + dominant next action | next valid milestone | out-of-order milestones |
| Emergency | one-tap call/support escalation | call dispatcher, create urgent ticket | none hidden |

---

## 5. Page contracts

## 5.1 Dashboard

**Purpose:** Worker’s operational home: readiness, current job, and next action.  
**Target user:** Approved worker/courier/service worker.

### Widgets/cards
- Work readiness card.
- Online/offline switch.
- Current assignment or assignment offer.
- GPS status card.
- Today earnings card.
- Payout blocker card.
- Notifications/urgent alerts.
- Support/emergency CTA.
- Schedule teaser.

### Empty state
```text
No assignment right now.
You are [online/offline]. BiKuBe dispatch will show real assignments here.
[Go online] [View schedule] [Contact support]
```

### Wireframe
```text
┌─ Dashboard ───────────────────────────────┐
│ Ready to work?  Online ●  GPS Fresh       │
├───────────────────────────────────────────┤
│ CURRENT: No active assignment             │
│ [Go online]                               │
├───────────────┬───────────────┬───────────┤
│ Today earnings│ Payout status │ Alerts    │
├───────────────┴───────────────┴───────────┤
│ Support / Emergency                        │
└───────────────────────────────────────────┘
```

### Benchmark comparison
- **Uber Driver:** strong online switch and next-trip focus. BiKuBe adopts one dominant action but adds explicit Norwegian compliance blockers.
- **Wolt/Foodora:** clear task queue and support. BiKuBe adds local dispatcher context and no-fake GPS/ETA honesty.
- **Bolt:** fast status surface. BiKuBe improves transparency around payout/manual review.

---

## 5.2 Orders / Assignments list

**Purpose:** Show current, offered, active, and recent assigned work.  
**Target user:** Worker deciding what to do next.

### Widgets/cards
- Active assignment card pinned at top.
- Assignment offer cards.
- Upcoming/manual assignments if real.
- Completed/recent jobs.
- Filters: Active, Offers, Completed, Issues.

### Empty state
```text
No assignments are available.
Stay online to receive dispatches, or contact support if you expected work.
```

### Wireframe
```text
┌─ Orders ─────────────────────────────┐
│ [Active] [Offers] [Completed]        │
├──────────────────────────────────────┤
│ OFFER #BKB-1023                      │
│ Grocery delivery · Narvik            │
│ Pickup: confirmed after accept       │
│ [Accept] [Decline/Contact dispatcher]│
├──────────────────────────────────────┤
│ Recent completed jobs                │
└──────────────────────────────────────┘
```

---

## 5.3 Assignment offer screen

**Purpose:** Let worker accept or reject a real offered assignment.  
**Target user:** Online worker.

### Required data
- Order number.
- Service category.
- Pickup area and drop-off area, not sensitive full details until policy allows.
- Compensation estimate only if real and calculated.
- Time window only if real.
- Required capabilities/vehicle.
- Expiry countdown only if backend supports expiry.

### Actions
| Action | Worker clicks | Backend event | Validation | Success | Failure |
|---|---|---|---|---|---|
| Accept offer | `Accept assignment` | `worker.accepted` / assignment accepted | approved worker, assignment owned, status offered/assigned, not expired | active delivery starts; button becomes Start | already assigned, expired, offline, ineligible |
| Decline offer | `Decline` | `worker.declined` if supported | assignment owned, decline window open | offer removed, dispatcher notified | if unsupported, show contact dispatcher |
| Contact dispatcher | `Need help` | support/escalation event | authenticated worker | urgent support context opened | support unavailable -> phone fallback |

### Wireframe
```text
┌─ New assignment ─────────────────────┐
│ Grocery delivery                     │
│ Area: Narvik center → Ankenes        │
│ Vehicle: car                         │
│ Earnings: 145 NOK estimated          │
│ Notes: customer details after accept │
│ [Accept assignment]                  │
│ [Decline] [Contact dispatcher]       │
└──────────────────────────────────────┘
```

Norway adaptation: show **honest area-level info** before accept to protect privacy while still enabling informed acceptance.

---

## 5.4 Active delivery / current job

**Purpose:** Step-by-step execution of a real assignment.  
**Target user:** Worker on route.

### Stepper
```text
Accepted → Started → Arrived pickup → Picked up → Arrived drop-off → Proof submitted → Customer confirmation
```

### Widgets/cards
- Dominant next action.
- Step timeline.
- Pickup/drop-off details as allowed.
- GPS freshness and last sent time.
- Customer/contact policy card.
- Proof requirements.
- Support/emergency.

### Wireframe
```text
┌─ Active delivery #BKB-1023 ──────────┐
│ Step 3 of 6: Arrive at pickup        │
│ GPS: Fresh · 8m · sent 12 sec ago    │
├──────────────────────────────────────┤
│ Pickup                               │
│ Address shown according to policy    │
│ [Open maps] [Call dispatcher]        │
├──────────────────────────────────────┤
│ [I arrived at pickup]                │
│ [Problem at pickup]                  │
└──────────────────────────────────────┘
```

---

## 5.5 Pickup screen

**Purpose:** Confirm arrival and pickup without ambiguity.  
**Target user:** Worker at pickup point.

### Actions
| Action | Worker clicks | Backend event | Validation | Success state | Failure state |
|---|---|---|---|---|---|
| Arrived pickup | `I arrived at pickup` | `worker.arrived_pickup` | active assigned order, correct prior status, worker ownership | step advances to pickup confirmation | out of order, GPS stale if policy requires GPS, server error |
| Confirm pickup | `Picked up` | `worker.picked_up` | arrived pickup event exists | drop-off step appears | missing arrival, order reassigned, support escalation |
| Pickup problem | `Problem at pickup` | `worker.pickup_issue_reported` / support ticket | reason required | support case opened and dispatcher alerted | support unavailable; phone fallback |

### Empty/failure states
- If pickup details missing: “Dispatcher has not confirmed pickup details yet.”
- If no signal: allow local note draft, but milestone sync requires server.

---

## 5.6 Drop-off screen

**Purpose:** Confirm arrival at delivery/service destination.  
**Target user:** Worker at drop-off.

### Actions
| Action | Worker clicks | Backend event | Validation | Success | Failure |
|---|---|---|---|---|---|
| Arrived drop-off | `I arrived at drop-off` | `worker.arrived_dropoff` | picked-up milestone exists | proof step opens | out of order, GPS stale if required |
| Delivery problem | `Problem at drop-off` | `worker.dropoff_issue_reported` / support | reason required | dispatcher/support alerted | no signal -> phone fallback |

---

## 5.7 Completion proof

**Purpose:** Capture worker proof and start customer confirmation/dispute process.  
**Target user:** Worker after delivery/service completion.

### Proof types
- Text note: required minimum.
- Photo proof: only after secure media policy, EXIF stripping, malware scanning, private storage, retention rules.
- Signature/customer confirmation: future only if legally approved.

### Actions
| Action | Worker clicks | Backend event | Validation | Success | Failure |
|---|---|---|---|---|---|
| Submit text proof | `Submit completion proof` | `worker.completion_proof_submitted` | arrived dropoff exists, note min/max length, ownership | waiting for customer confirmation | duplicate proof, invalid text, server error |
| Add photo | `Add photo` | `worker.proof_photo_uploaded` future | media security ready, file valid, EXIF stripped | photo private + attached | disabled until policy ready |
| Edit proof | `Edit pending proof` | `worker.completion_proof_updated` if allowed | proof still pending | updated timeline | locked after review |

### Wireframe
```text
┌─ Completion proof ───────────────────┐
│ Required before final completion      │
│ [Text note textarea]                  │
│ [Photo upload disabled: security pending]│
│ [Submit proof]                        │
│ Status: Waiting for customer review   │
└──────────────────────────────────────┘
```

Norway adaptation: explicit evidence/privacy language and no customer-visible private media until policy allows.

---

## 5.8 GPS / location screen or card

**Purpose:** Make location sharing transparent and operationally reliable.  
**Target user:** Worker and dispatcher indirectly.

### States
| State | UI | Worker action |
|---|---|---|
| Permission unknown | “Enable GPS for active assignments” | Enable GPS |
| Granted/fresh | green: last sent, accuracy | continue |
| Stale | amber: last update too old | retry GPS |
| Denied | red: browser denied | open instructions |
| Unavailable | device/browser unsupported | contact support/manual update |
| Battery saver | warning: GPS may be delayed | disable saver/check settings |
| No signal | offline banner, queue disabled/safe | call support if critical |

### GPS action table
| Action | Click | Backend event | Validation | Success | Failure |
|---|---|---|---|---|---|
| Enable GPS | `Enable location` | browser permission + `worker.gps_enabled` if logged | HTTPS, browser support, consent | watchPosition starts; pings sent | denied/unavailable |
| Send ping | automatic after consent | `worker.location_ping_recorded` | online, active/allowed, valid lat/lng, accuracy threshold | last sent updated | rejected stale/poor accuracy |
| Stop sharing | `Stop location sharing` or offline | `worker.gps_stopped` / offline event | authenticated | pings stop | server unavailable -> local stopped state shown |

---

## 5.9 Support and emergency

**Purpose:** Make help accessible without blocking delivery execution.  
**Target user:** Worker under operational friction or safety risk.

### Support categories
- Order problem.
- Pickup issue.
- Drop-off/customer issue.
- GPS / app problem.
- Schedule/availability problem.
- Payout problem.
- Document/compliance problem.
- Safety/emergency.

### Emergency rules
- Emergency is always visible in active job and dashboard.
- Emergency includes phone-first fallback; do not rely only on web support.
- Safety incidents create high-priority support case and notify dispatcher/admin.

### Actions
| Action | Click | Backend event | Validation | Success | Failure |
|---|---|---|---|---|---|
| Open support ticket | `Create support request` | `worker.support_ticket_created` | category, message, worker auth | ticket created + linked context | fallback phone/contact if unavailable |
| Reply | `Send reply` | `worker.support_reply_added` | ticket belongs to worker, open status | message appended | closed ticket -> disabled reason |
| Emergency call | `Emergency help` | optional `worker.emergency_opened` + phone link | none for phone | phone dialer/support shown | if no phone, show emergency instructions |

Benchmark adaptation: Uber/Bolt emphasize safety toolkits; BiKuBe must adapt to local dispatcher-based operations and Norwegian emergency norms.

---

## 5.10 Wallet

**Purpose:** Worker trust: earnings, settlements, payout blockers.  
**Target user:** Worker checking payment confidence.

### Cards
- Today estimated earnings.
- Completed jobs count.
- Ready for review amount.
- Blocked amount with reasons.
- Paid amount.
- Payout profile readiness.
- Tax/identity review status.
- Settlement history.

### Rules
- Never show “payable” unless payout gates pass.
- Never show “paid” until accounting/payment record confirms.
- Display “manual review” clearly.

### Actions
| Action | Click | Backend event | Validation | Success | Failure |
|---|---|---|---|---|---|
| Open payout profile | `Complete payout profile` | none/read | auth worker | profile page | blocked if unapproved worker |
| Save payout info | `Save encrypted profile` | `worker.payout_profile_saved` | required fields, country/currency, encryption | saved, still no payout | validation/security failure |
| Submit review | `Submit for review` | `worker.payout_profile_submitted` | profile complete | status pending review | blockers displayed |

Accounting/tax caveat: payout and worker classification need qualified Norwegian accountant/tax advisor verification.

---

## 5.11 Payout status

**Purpose:** Show why a worker can or cannot receive payout.  
**Target user:** Worker and support.

### Statuses
```text
not_started → draft → submitted → under_review → approved → payout_ready → paid
                                      ↓ rejected / changes_requested
```

### Empty state
```text
Payout is not ready yet.
Complete your payout profile and required reviews. No payout will be executed automatically from this page.
```

---

## 5.12 Notifications

**Purpose:** Worker alert center.  
**Target user:** Worker managing operational changes.

### Categories
- Assignment offer.
- Assignment changed/cancelled.
- Support reply.
- Payout blocker/review status.
- Document/compliance expiry.
- Schedule change.
- System/security.

### Actions
| Action | Click | Backend event | Validation | Success | Failure |
|---|---|---|---|---|---|
| Mark read | `Mark read` | `worker.notification_read` | notification belongs to worker | moves to history | not found/forbidden |
| Open action | card/action link | audit optional | worker owns target | target screen opens | unauthorized -> safe error |
| Mark all read | `Mark all read` | `worker.notifications_read_all` | worker auth | unread count zero | partial failure shown |

---

## 5.13 Profile and compliance

**Purpose:** Worker identity, capabilities, compliance status, contact data.  
**Target user:** Worker and operations support.

### Cards
- Personal/contact information.
- Worker status: pending/approved/restricted/suspended.
- Capabilities/service categories.
- Vehicle information.
- Documents checklist.
- Payout/tax/identity checklist.
- Account/security.

### Actions
| Action | Click | Backend event | Validation | Success | Failure |
|---|---|---|---|---|---|
| Update contact | `Save profile` | `worker.profile_updated` | fields valid | saved + audit | validation error |
| Request vehicle change | `Request vehicle update` | `worker.vehicle_change_requested` | reason/details | pending admin review | direct change disabled if affects eligibility |
| View document status | `Documents` | read only | auth worker | checklist | unavailable -> support CTA |

Norway adaptation: preserve audit trail for details affecting insurance, service eligibility, payouts, and tax.

---

## 5.14 Schedule / availability

**Purpose:** Show real working windows or honestly show no shift model.  
**Target user:** Worker planning work.

### Modes
BiKuBe must choose one policy:

1. **Free online mode:** worker goes online anytime if eligible.
2. **Scheduled shifts:** worker books/receives approved shifts.
3. **Hybrid:** scheduled peaks + free online fallback.

### Widgets
- Today availability.
- Upcoming shifts/windows if real.
- Past work history.
- Online eligibility from schedule policy.
- Time-off/unavailable report.

### Actions
| Action | Click | Backend event | Validation | Success | Failure |
|---|---|---|---|---|---|
| Set availability | `Set availability` | `worker.availability_window_saved` | valid time range, not conflicting | schedule updates | policy disabled/invalid |
| Go online from schedule | `Go online` | `worker.presence_online` | readiness gates | online | blocked reasons |
| Report unavailable | `I cannot work` | `worker.unavailable_reported` | reason required if active shift | dispatcher notified | no signal -> phone fallback |

---

## 6. Action contract master table

| Domain | Button | Backend event | Required validation | Success state | Failure state |
|---|---|---|---|---|---|
| Presence | Go online | `worker.presence_online` | approved, not suspended, policy gates | online badge green | blockers list |
| Presence | Go offline | `worker.presence_offline` | no irreversible active conflict or confirm | offline badge | confirm if active job |
| GPS | Enable GPS | `worker.gps_enabled` / pings | consent, browser, accuracy | GPS fresh | denied/unavailable |
| Assignment | Accept | `worker.accepted` | ownership, assignment state, eligibility | active assignment | expired/reassigned/ineligible |
| Assignment | Decline | `worker.declined` | support policy | removed/dispatcher notified | unsupported -> contact dispatcher |
| Job | Start order | `worker.started` | accepted state | in progress | invalid transition |
| Job | Arrived pickup | `worker.arrived_pickup` | in progress | pickup confirmation | GPS/stale/out-of-order |
| Job | Picked up | `worker.picked_up` | arrived pickup | route to drop-off | invalid sequence |
| Job | Arrived drop-off | `worker.arrived_dropoff` | picked up | proof step | invalid sequence |
| Proof | Submit proof | `worker.completion_proof_submitted` | arrived dropoff, proof valid | pending customer review | duplicate/invalid |
| Support | Create ticket | `worker.support_ticket_created` | category/message/context | ticket created | fallback contact |
| Support | Reply | `worker.support_reply_added` | ownership/open | reply visible | closed/forbidden |
| Wallet | Save payout | `worker.payout_profile_saved` | valid/encrypted fields | saved | validation/security |
| Wallet | Submit payout review | `worker.payout_profile_submitted` | complete profile | under review | blockers |
| Notifications | Mark read | `worker.notification_read` | ownership | read state | not found |
| Profile | Save contact | `worker.profile_updated` | field validation | saved/audited | error |
| Schedule | Set availability | `worker.availability_window_saved` | policy/time validation | schedule shown | invalid/disabled |

---

## 7. Benchmark adaptation matrix

| Screen | Wolt pattern | Uber Driver pattern | Foodora pattern | Bolt pattern | BiKuBe target adaptation |
|---|---|---|---|---|---|
| Dashboard | task queue + earnings | go-online + next trip | shifts/tasks | online + offers | combine readiness, local dispatch, no-fake blockers |
| Offer | delivery card | trip request | courier task | ride/order offer | area-level privacy before accept, real compensation only |
| Active job | pickup/drop flow | navigation-first trip | step-by-step delivery | route/task focus | one dominant action + proof + dispatcher support |
| GPS | live courier tracking | driver location core | active route tracking | driver tracking | explicit consent, stale/accuracy, Norway privacy language |
| Wallet | earnings summary | weekly earnings/payout | courier earnings | driver earnings | manual review, tax/identity blockers, no payout automation |
| Schedule | shift/slots in some markets | mostly free online | shift-heavy | market-dependent | choose free/scheduled/hybrid for Narvik operations |
| Support | help center | safety toolkit | rider/courier support | support/safety | phone-first local emergency + ticket context |

Why BiKuBe can be better adapted for Norway:
- smaller local market means dispatcher context can be clearer than global marketplace abstractions;
- privacy and worker trust can be explicit rather than hidden;
- payouts can be conservative/manual until accounting is verified;
- multilingual/localization can be chosen deliberately for Narvik/Ballangen;
- service types can expand beyond food delivery into errands, moving, towing, and local services.

---

## 8. UX completeness score

Target contract completeness: **91 / 100**

Why not 100:
- exact Norwegian legal/accounting/payout policy still needs professional verification;
- schedule policy is undecided;
- GPS retention/DPIA requires privacy review;
- native app/background GPS constraints may require later native wrapper if PWA is insufficient.

---

## 9. Missing components before full production

1. Owner-approved worker readiness policy.
2. Assignment offer/decline/expiry policy.
3. GPS privacy/retention/DPIA decision.
4. Schedule mode decision: free online vs shifts vs hybrid.
5. Secure media upload policy for proof photos.
6. Worker emergency escalation SOP.
7. Payout/accounting/tax verification by qualified Norwegian advisor.
8. Localization strategy: nb-first, English pilot, or multilingual.
9. Authenticated worker test account/evidence plan.
10. Accessibility acceptance checklist for mobile worker flow.

---

## 10. Recommended implementation order

1. **Wave 3A:** Readiness gate + cockpit shell/dashboard stabilization.
2. **Wave 3B:** Assignment offer + active delivery stepper.
3. **Wave 3C:** GPS permission/stale/offline/no-signal UX.
4. **Wave 3D:** Completion proof + support/emergency workflow.
5. **Wave 3E:** Wallet + payout transparency.
6. **Wave 3F:** Schedule/availability policy and UI.
7. **Wave 3G:** Notifications + profile/compliance UX.
8. **Wave 3H:** PWA/offline sync + mobile accessibility pass.
9. **Wave 3I:** Localization and final browser evidence pass.

Estimated number of implementation waves: **9**.

---

## 11. Acceptance standard for each future wave

Each implementation wave must include:

1. read-only audit;
2. ADR if policy/architecture changes;
3. smallest safe implementation;
4. PHP lint/view cache/route checks;
5. browser evidence desktop/tablet/mobile where possible;
6. no fake production data;
7. relevant-hunk-only commit;
8. stop for owner approval before next wave.

---

**Status:** Documentation-only product UX contract ready for owner review.  
**No code/database/infrastructure changes are authorized by this document.**
