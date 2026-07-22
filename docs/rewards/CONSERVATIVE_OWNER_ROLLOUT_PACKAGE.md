# BiKuBe Rewards — Conservative Owner Rollout Package

**Decision recorded:** Conservative economics selected for a limited pilot.

**Approval state:** `NOT APPROVED YET — PRODUCTION ACTIVATION BLOCKED`.

This package is an execution specification, not permission to create/activate a policy, migrate production, wire order/refund events, enable customer redemption, or push code.

**Independent critical review verdict:** `HARD BLOCK / NOT APPROVED YET`. Before live earning wiring, BiKuBe still needs atomic monthly-budget enforcement, a versioned per-user cap, a pilot cohort/allowlist gate and a unified audited runtime kill switch. The values below are approved economics and rollout requirements—not claims that these missing controls already execute.

## 1. Exact disabled `RewardProgramPolicyVersion` draft

The wrapper below describes the owner-approved draft. `version` must be allocated transactionally as the next version at draft-creation time; it must not be guessed in this document. `effective_from` remains `null` until a separate rollout decision.

```json
{
  "version": "NEXT_SEQUENTIAL_VERSION_ASSIGNED_AT_DRAFT_CREATION",
  "state": "draft",
  "effective_from": null,
  "creation_reason": "Owner-selected Conservative economics for limited pilot; disabled pending separate migration, wiring and activation approvals",
  "rules": {
    "program_enabled": false,
    "earning_enabled": false,
    "redemption_enabled": false,
    "referrals_enabled": false,
    "points_per_nok": 1,
    "points_per_completed_order": 20,
    "minimum_order_ore": 10000,
    "pending_days": 14,
    "expiry_days": 365,
    "expiring_window_days": 30,
    "points_per_nok_redemption": 200,
    "maximum_redemption_percent": 10,
    "earning_reversal_mode": "block",
    "max_reward_debt_points": 0,
    "block_redemption_while_in_debt": true,
    "program_budget_monthly_ore": 415800,
    "safety": {
      "budget_timezone": "Europe/Oslo",
      "budget_liability_rounding": "ceil",
      "per_user_monthly_earning_cap_points": 5000,
      "pilot_cohort_enforced": true,
      "pilot_participant_limit": 100,
      "initial_kill_switch_engaged": true,
      "reversal_releases_budget": false,
      "reversal_releases_user_cap": false,
      "kill_switch": {
        "new_earnings": "block",
        "pending_maturity": "block",
        "new_redemption_reservations": "block",
        "reserved_redemption_release": "allow",
        "reserved_redemption_spend": "allow",
        "reversal_accounting": "allow",
        "expiry_accounting": "allow"
      }
    },
    "referrals": {
      "referrer_points": 500,
      "referred_customer_points": 145,
      "qualification_order_count": 1,
      "minimum_qualifying_order_ore": 20000,
      "monthly_referrer_reward_cap_points": 5000,
      "reward_delay_days": 30,
      "reverse_rewards_on_refund": true
    }
  }
}
```

All four enable flags intentionally remain `false`. This exact `rules` object is accepted by the current strict validator. Do not add undocumented keys to it: the validator rejects unknown keys.

## 2. Plain-language parameter guide

| Parameter | Conservative value | Plain-language meaning |
|---|---:|---|
| `program_enabled` | `false` | Master policy switch. The programme must do nothing while false. |
| `earning_enabled` | `false` | Completed orders must not issue points. |
| `redemption_enabled` | `false` | Policy does not permit spending points. |
| `referrals_enabled` | `false` | Referral rewards are not issued. |
| `points_per_nok` | `1` | One point per whole eligible NOK owned by BiKuBe. Retailer/partner pass-through amounts are excluded. |
| `points_per_completed_order` | `20` | Fixed 20-point bonus for one eligible completed order. |
| `minimum_order_ore` | `10000` | Order needs at least 100 NOK trusted eligible BiKuBe-owned amount. |
| `pending_days` | `14` | Earned points wait 14 days before becoming available. |
| `expiry_days` | `365` | Available earning lot expires after one year according to lifecycle rules. |
| `expiring_window_days` | `30` | Customer UI starts warning 30 days before expiry. |
| `points_per_nok_redemption` | `200` | 200 points correspond to 1 NOK of redemption value; points must not be displayed as cash. |
| `maximum_redemption_percent` | `10` | If redemption is later approved, no more than 10% of an eligible order may be covered. It is currently unusable because redemption remains disabled and no mutation route exists. |
| `earning_reversal_mode` | `block` | If an earning cannot be safely reversed, fail closed rather than creating reward debt. This must never block a real customer payment refund; integration must isolate the reward incident. |
| `max_reward_debt_points` | `0` | Conservative pilot does not permit automatic points debt. |
| `block_redemption_while_in_debt` | `true` | Defensive rule: a customer with debt cannot redeem. Under this payload debt creation is disabled. |
| `program_budget_monthly_ore` | `415800` | Hard monthly issuance-liability ceiling of 4,158 NOK, enforced atomically in policy timezone. |
| `safety.budget_timezone` | `Europe/Oslo` | Determines the monthly budget and per-user cap period without a runtime hardcode. |
| `safety.budget_liability_rounding` | `ceil` | Converts issued points to integer øre conservatively; fractional øre round upward. |
| `safety.per_user_monthly_earning_cap_points` | `5000` | One approved pilot customer cannot earn more than 5,000 points in a policy month. |
| `safety.pilot_cohort_enforced` | `true` | New earning is limited to the owner-approved allowlist. |
| `safety.pilot_participant_limit` | `100` | At most 100 approved customers may belong to this policy-version cohort. |
| `safety.initial_kill_switch_engaged` | `true` | A newly activated policy starts fail-closed until an owner-audited disengagement. |
| `safety.reversal_releases_budget` | `false` | Reversals do not recycle monthly issuance budget and therefore cannot be abused to mint repeatedly. |
| `safety.reversal_releases_user_cap` | `false` | Reversals do not recycle a customer's earning allowance. |
| `safety.kill_switch.new_earnings` | `block` | Emergency state blocks new grants. |
| `safety.kill_switch.pending_maturity` | `block` | Emergency state keeps existing pending lots pending. |
| `safety.kill_switch.new_redemption_reservations` | `block` | Emergency state blocks new redemption reservations. |
| `safety.kill_switch.reserved_redemption_release` | `allow` | Existing reservations can be safely released. |
| `safety.kill_switch.reserved_redemption_spend` | `allow` | Already accepted reservations can be finalized consistently. |
| `safety.kill_switch.reversal_accounting` | `allow` | Cancellation/refund reward accounting continues; it must never block the real payment refund. |
| `safety.kill_switch.expiry_accounting` | `allow` | Expiry accounting continues so liabilities do not become artificially permanent. |
| `referrer_points` | `500` | Referrer receives 500 points after qualification and delay. |
| `referred_customer_points` | `145` | Referred customer receives 145 points after qualification and delay. |
| `qualification_order_count` | `1` | First qualifying completed order can unlock referral reward. |
| `minimum_qualifying_order_ore` | `20000` | Referral order requires at least 200 NOK trusted eligible amount. |
| `monthly_referrer_reward_cap_points` | `5000` | One referrer cannot receive more than 5,000 referral points per month. |
| `reward_delay_days` | `30` | Referral reward waits 30 days, reducing refund/fraud exposure. |
| `reverse_rewards_on_refund` | `true` | Qualifying-order refund cancels/reverses the related referral reward when trusted refund truth exists. |

## 3. Cost model

### Assumptions

- 175 NOK average trusted BiKuBe-owned eligible amount per completed order (`700,000 / 4,000`).
- Core issue per average order: `175 × 1 + 20 = 195 points`.
- Core face cost at 100% redemption: `195 / 200 = 0.975 NOK/order`.
- Qualified referrals: 2% of completed orders (2 / 10 / 20 / 80).
- One referral pair: `500 + 145 = 645 points = 3.225 NOK` face cost.
- Values are gross face cost before expiry/breakage, tax/accounting treatment, fraud, operational cost or incremental revenue.

### Orders and 100% redemption worst case

| Completed eligible orders | Core points | Qualified referrals | Referral points | Total points issued | Gross worst-case cost |
|---:|---:|---:|---:|---:|---:|
| 100 | 19,500 | 2 | 1,290 | 20,790 | **103.95 NOK** |
| 500 | 97,500 | 10 | 6,450 | 103,950 | **519.75 NOK** |
| 1,000 | 195,000 | 20 | 12,900 | 207,900 | **1,039.50 NOK** |
| 4,000 | 780,000 | 80 | 51,600 | 831,600 | **4,158.00 NOK** |

### Realized face cost at different redemption rates

| Orders | 30% redeemed | 50% redeemed | 70% redeemed | 100% redeemed |
|---:|---:|---:|---:|---:|
| 100 | 31.18 NOK | 51.98 NOK | 72.76 NOK | 103.95 NOK |
| 500 | 155.93 NOK | 259.88 NOK | 363.82 NOK | 519.75 NOK |
| 1,000 | 311.85 NOK | 519.75 NOK | 727.65 NOK | 1,039.50 NOK |
| 4,000 | 1,247.40 NOK | 2,079.00 NOK | 2,910.60 NOK | 4,158.00 NOK |

Budget must be reserved against issued face liability, not only currently redeemed cost. Breakage must not be used as guaranteed profit.

## 4. Refund, debt, expiry, breakage and abuse impact

### Refunds

- Before maturity: pending lot is reversed; no spendable liability remains.
- After maturity but before spend: remaining available points are reversed.
- After spend: Conservative `block` mode creates no automatic debt. Reward reversal must fail closed into an operational incident.
- A rewards failure must **never block, delay or deny a valid payment refund**. Payment refund and reward reconciliation must be separate transactions/queues when live integration is designed.
- Partial refunds remain blocked until a trusted immutable partial-refund allocation snapshot exists.

### Reward debt

- Automatic reward debt is disabled (`max_reward_debt_points = 0`).
- This removes negative-balance customer confusion but requires manual reconciliation if spent points relate to a later refund.
- Customer redemption is disabled during the pilot, so the spent-before-refund path cannot occur unless a later separately approved rollout enables it.

### Expiry and breakage

- Earning lots expire after 365 days; warning begins 30 days before expiry.
- At 30%, 50% and 70% redemption, modeled breakage is respectively 70%, 50% and 30% of issued face value, but accounting treatment requires accountant confirmation.
- Expiry cannot consume points held by an unresolved reservation; release after expiry must not resurrect spendable points.

### Referral abuse

Controls in the disabled payload: 200 NOK qualifying threshold, one completed qualifying order, 30-day delay, 5,000-point monthly referrer cap, reversal on refund.

Additional pilot controls required operationally: invitation-only participants, one verified account per participant, duplicate device/payment/contact review, self-referral detection, repeated-address/manual relationship review, velocity alerts and manual suspension. These controls must not be claimed as automated unless implemented and tested.

## 5. Minimum BiKuBe contribution-margin gates

These are internal management thresholds, not Norwegian legal/market facts. Margin means `(BiKuBe-owned eligible revenue - worker/partner payout - payment fee - direct variable service cost - expected refund/fraud reserve) / BiKuBe-owned eligible revenue`, measured **before** rewards. Rewards must not be issued from retailer/partner pass-through value.

| Scenario | Minimum pre-reward contribution margin | Pilot reward eligibility |
|---|---:|---|
| `delivery.groceries` | 15% | Eligible only in owner-approved closed corridor |
| `delivery.meals` | 20% | Disabled; Mattilsynet/partner/legal gates remain |
| `delivery.bulky` | 25% | Eligible only in owner-approved closed corridor |
| `moving.home` | 30% | Disabled for first rewards pilot |
| `moving.business` | 32% | Disabled |
| `eco.furniture` | 30% | Disabled |
| `eco.disposal` | 35% | Disabled; disposal compliance required |
| `eco.appliances` | 30% | Disabled |
| `handyman.hourly` | 30% | Eligible only after worker/compliance and scenario approval |
| `handyman.assembly` | 30% | Eligible only after worker/compliance and scenario approval |
| `tow.emergency` | 40% | Excluded/high-risk; not authorized by this package |
| `personal-task.errand` | 25% | Recommended first closed-pilot corridor after approval |
| `personal-task.concierge` | 35% | Disabled for first pilot |
| `classifieds.delivery-request` | N/A | No user payments and no Rewards |
| `classifieds.delivery` | N/A | No user payments and no Rewards |

Automatic margin-floor enforcement is not yet a policy key/runtime gate. Until separately implemented, dispatcher/owner must whitelist only approved scenarios whose latest verified margin meets the table. This is a **rollout blocker**, not a soft recommendation.

## 6. Pilot limits and controls

| Control | Conservative pilot decision | Current enforcement truth |
|---|---:|---|
| Monthly programme budget | **415,800 øre / 4,158 NOK** | Hard atomic issuance-liability ceiling from the immutable policy; enforced in the same transaction as the grant write. |
| Per-user total earning cap | **5,000 points/month = 25 NOK face value** | Versioned monthly cap enforced atomically for completed-order earning. New earning types must use the same gate before wiring. |
| Per-order redemption cap | **0 during pilot** | Enforced by disabled redemption flags, no customer mutation route and `customerRedemption=false`. Future ceiling is 10% after separate approval; no absolute-points cap exists yet. |
| Pilot participant limit | **100 owner-approved customers** | Versioned audited allowlist with atomic N+1 protection; enrolment still requires separate owner approval. |
| Referral referrer cap | **5,000 points/month** | Present in policy schema; live referral wiring remains disabled. |

Because 100 participants × 5,000 points equals 500,000 points = 2,500 NOK face value, the proposed total-user cap fits below the 4,158 NOK programme budget. Referral and manual adjustments must count toward the same user cap to prevent cap bypass.

## 7. Emergency kill switch

### Current pre-rollout kill state

All of the following are already OFF:

1. no production policy row is active;
2. all Conservative enable flags are false;
3. live order/refund events are not wired;
4. customer redemption mutation routes are absent;
5. customer UI hard-gates redemption false;
6. no Rewards scheduler entry is enabled.

### Required live-pilot kill sequence

The unified audited runtime kill gate is implemented but starts engaged and remains production-disabled. Before any live wiring, verify the engaged state, policy checksum and operation-specific semantics in the approved production change window. Emergency sequence must be:

1. stop Rewards earning/referral event consumers without stopping order/payment/refund processing;
2. leave customer redemption route absent;
3. activate a separately approved disabled policy version with all enable flags false—never mutate an active policy in place;
4. drain/quarantine Rewards jobs only; do not delete ledger/grants;
5. run reconciliation read-only report;
6. preserve immutable audit evidence and notify owner.

The runtime kill gate is implemented and covered by SQLite/PostgreSQL contention tests, but it has not been migrated, initialized or operated in production. Live event wiring therefore remains blocked pending separate rollout approvals.

Retiring an active policy is not the emergency mechanism. The versioned kill contract explicitly blocks pending maturity while permitting reversal and expiry accounting for the Conservative proposal; these semantics must be reverified against the exact approved policy before rollout.

## 8. Exact-path production migration order

Verified production prerequisites already show `Ran`: loyalty balances, point ledger, point redemptions, quote versions, reward admin audits and policy versions. Production status must be re-read at the approved change window. The dependency order below includes the six previously pending accounting migrations plus the safety-gate migration artifact; each path must be executed one at a time only after a separate owner approval:

```bash
php artisan migrate --path=database/migrations/2026_07_19_210000_create_order_price_quote_allocation_snapshots_table.php --force
php artisan migrate --path=database/migrations/2026_07_19_211500_add_append_only_trigger_to_allocation_snapshots.php --force
php artisan migrate --path=database/migrations/2026_07_20_170000_create_reward_completed_order_grants_table.php --force
php artisan migrate --path=database/migrations/2026_07_21_120000_create_reward_point_redemption_allocations.php --force
php artisan migrate --path=database/migrations/2026_07_22_120000_add_reward_grant_reversal_foundation.php --force
php artisan migrate --path=database/migrations/2026_07_22_180000_make_reward_point_ledger_append_only.php --force
php artisan migrate --path=database/migrations/2026_07_22_210000_create_reward_safety_gates.php --force
```

Do not run `php artisan migrate` without `--path`. Do not combine migration approval with policy creation, event wiring, activation or redemption approval.

## 9. Backup plan before migration

Commands below are a future runbook; they were **not executed** by preparing this package.

1. Maintenance decision and owner change window.
2. Record HEAD, branch, migration status, route list and reward table row counts.
3. Create a PostgreSQL custom-format backup on the DB host:

```bash
stamp=$(date -u +%Y%m%dT%H%M%SZ)
sudo -u postgres pg_dump --format=custom --no-owner --no-acl \
  --file="/var/backups/bikube_next-before-rewards-${stamp}.dump" bikube_next
sudo -u postgres pg_restore --list "/var/backups/bikube_next-before-rewards-${stamp}.dump" >/dev/null
sha256sum "/var/backups/bikube_next-before-rewards-${stamp}.dump"
```

4. Copy the backup to the approved encrypted/off-host backup location.
5. Verify non-zero size, checksum and `pg_restore --list` output.
6. Preferred proof: restore into a disposable database and run schema/count checks. Never test restore over production.
7. Record baseline counts for balances, ledger, redemptions, active policies, grants/allocations/reversals (where tables exist), orders, payments, invoices, settlements and payouts.

Backup handling/retention must follow the existing infrastructure policy; this package does not establish GDPR/accounting retention legality.

## 10. Rollback plan

### Before any real Rewards rows or live wiring

Exact reverse dependency order:

```bash
php artisan migrate:rollback --path=database/migrations/2026_07_22_210000_create_reward_safety_gates.php --force
php artisan migrate:rollback --path=database/migrations/2026_07_22_180000_make_reward_point_ledger_append_only.php --force
php artisan migrate:rollback --path=database/migrations/2026_07_22_120000_add_reward_grant_reversal_foundation.php --force
php artisan migrate:rollback --path=database/migrations/2026_07_21_120000_create_reward_point_redemption_allocations.php --force
php artisan migrate:rollback --path=database/migrations/2026_07_20_170000_create_reward_completed_order_grants_table.php --force
php artisan migrate:rollback --path=database/migrations/2026_07_19_211500_add_append_only_trigger_to_allocation_snapshots.php --force
php artisan migrate:rollback --path=database/migrations/2026_07_19_210000_create_order_price_quote_allocation_snapshots_table.php --force
```

Re-run migration status and baseline row counts. Restore code to the recorded commit only if owner explicitly approves code rollback.

This rollback is destructive teardown, not a normal post-launch rollback: allocations/checksums, grant lots and reward debt can be lost, while balances/ledger may diverge. It is permitted only while all new tables are empty and before any live wiring. Policy or snapshot migrations must never be rolled back before their dependent grant/redemption migrations.

### After any real Rewards row exists

Do **not** use destructive migration rollback: it drops grant/allocation/reversal data. Disable runtime/event wiring, keep redemption absent, activate an approved disabled policy, preserve evidence and use a reviewed roll-forward fix. Restore the database only for catastrophic whole-release recovery with explicit owner authorization.

## 11. Smoke-test plan

### After each migration, before the next

- exact migration shows `Ran`;
- expected table/column/constraint/trigger exists;
- all pre-existing reward/order/payment/finance counts unchanged;
- production active-policy count remains zero;
- no Rewards non-GET customer route appears;
- `/account/rewards` still redirects guest to login and authenticated read model remains safe/disabled;
- Admin pages remain permission-gated and read-only.

### After all migrations, still disabled

1. Run schema/migration tests against an isolated clone/test DB—not production.
2. Production read-only checks:
   - grants/allocations/reversals all zero;
   - active policy count zero;
   - `customerRedemption=false`;
   - no Rewards scheduler/event consumer;
   - no customer Rewards POST route;
   - reconciliation zero-state report has no mutation.
3. Verify PostgreSQL append-only triggers reject UPDATE/DELETE using only the isolated test DB. Do not attempt destructive probes on production.
4. Verify order, payment, invoice, settlement and payout counts are unchanged.
5. Browser smoke: customer login redirect, authenticated read-only screen with approved disposable fixture, Admin read-only pages, EN/NB/RU/UK copy, mobile viewport, no Redeem/Activate/Repair controls.

## 12. Separate explicit owner approvals required

Each item below is a separate hard gate. Approval of one does not imply another:

1. Execute the seven exact-path production migrations.
2. Create the disabled Conservative draft policy row.
3. Submit the draft for review.
4. Independently approve the policy version.
5. Approve the exact versioned per-user earning cap for the pilot.
6. Approve and enrol the exact 100-participant allowlist/cohort.
7. Implement automatic scenario margin-floor gate or approve documented manual whitelist operation.
8. Authorize disengagement of the verified runtime emergency kill switch.
9. Wire completed-order earning events for explicitly named scenarios.
10. Wire cancellation/full-refund events.
11. Design and approve trusted partial-refund allocation snapshot handling.
12. Enable referrals.
13. Enable earning.
14. Enable customer redemption and add any mutation route/UI.
15. Activate a production policy version.
16. Enable scheduler/queue consumers.
17. Run an authenticated production pilot UAT with approved disposable fixtures.
18. Enrol real pilot participants.
19. Increase participant cap, monthly budget, per-user cap or eligible scenarios.
20. Push commits or deploy through the release pipeline.

## 13. Current decision / stop point

- Economics selected: **Conservative**.
- Production migration approval: **NO**.
- Policy-row creation approval: **NO**.
- Production activation approval: **NO**.
- Live event wiring approval: **NO**.
- Customer redemption approval: **NO**.
- Push approval: **NO**.

**BLOCKED — OWNER DECISION REQUIRED.** The next possible decision is migration-only approval, but migration must not start until the owner has reviewed the blockers in Sections 5–7 and the backup/change window is ready.
