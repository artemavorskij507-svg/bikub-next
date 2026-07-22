# Rewards policy economics options

**Status:** owner decision support only. These are disabled, illustrative policy-version payloads—not runtime presets. Nothing in this document activates rewards, and application code must not select or hardcode any option.

## Owner controls and verification gates

- `program_budget_monthly_ore` is a **versioned hard issuance-liability ceiling**. Runtime enforcement must atomically reserve integer øre using the same policy version; it is not proof of available cash or activation permission.
- **Balanced is a recommendation only**, subject to owner approval; it is not an approved or active policy.
- Before any activation, the **owner and accountant must verify** tax treatment, bookkeeping presentation, points/referral liability recognition, expiry/breakage assumptions, refund/reversal handling, and the monthly budget against current Norwegian requirements and actual margins.
- The model below assumes every modeled point is eventually redeemed. It excludes tax effects, fraud, rounding differences per transaction, operational costs, expiry/breakage, delayed redemption, refund timing, and incremental revenue. Those omissions make this a planning comparison, not an accounting forecast.

## Shared model assumptions

| Input | Monthly assumption |
|---|---:|
| Gross merchandise value (GMV) | 1,000,000 NOK |
| Rewards-eligible BiKuBe-owned amount | 700,000 NOK |
| Completed eligible orders | 4,000 |
| Qualified referrals | 80 |

For each option:

```text
earning_cost_nok = eligible_amount_nok × points_per_nok ÷ points_per_nok_redemption
order_bonus_cost_nok = completed_orders × points_per_completed_order ÷ points_per_nok_redemption
referral_cost_nok = qualified_referrals × (referrer_points + referred_customer_points) ÷ points_per_nok_redemption
modeled_total_nok = earning_cost_nok + order_bonus_cost_nok + referral_cost_nok
```

`points_per_nok_redemption` means the number of points required for 1 NOK of redemption value.

## Conservative — disabled example

```json
{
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
```

- Earning: `700,000 × 1 ÷ 200 = 3,500 NOK`
- Order bonuses: `4,000 × 20 ÷ 200 = 400 NOK`
- Referrals: `80 × (500 + 145) ÷ 200 = 258 NOK`
- **Modeled total: 3,500 + 400 + 258 = 4,158 NOK**

## Balanced — disabled recommendation only

```json
{
  "program_enabled": false,
  "earning_enabled": false,
  "redemption_enabled": false,
  "referrals_enabled": false,
  "points_per_nok": 1,
  "points_per_completed_order": 50,
  "minimum_order_ore": 10000,
  "pending_days": 14,
  "expiry_days": 365,
  "expiring_window_days": 30,
  "points_per_nok_redemption": 100,
  "maximum_redemption_percent": 20,
  "earning_reversal_mode": "debt",
  "max_reward_debt_points": 10000,
  "block_redemption_while_in_debt": true,
  "program_budget_monthly_ore": 1106000,
  "safety": {
    "budget_timezone": "Europe/Oslo",
    "budget_liability_rounding": "ceil",
    "per_user_monthly_earning_cap_points": 10000,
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
    "referrer_points": 2000,
    "referred_customer_points": 575,
    "qualification_order_count": 1,
    "minimum_qualifying_order_ore": 20000,
    "monthly_referrer_reward_cap_points": 20000,
    "reward_delay_days": 30,
    "reverse_rewards_on_refund": true
  }
}
```

- Earning: `700,000 × 1 ÷ 100 = 7,000 NOK`
- Order bonuses: `4,000 × 50 ÷ 100 = 2,000 NOK`
- Referrals: `80 × (2,000 + 575) ÷ 100 = 2,060 NOK`
- **Modeled total: 7,000 + 2,000 + 2,060 = 11,060 NOK**

Balanced is the **recommended option for owner/accountant evaluation only** because it offers a clearer customer value than Conservative while keeping the modeled advisory budget materially below Aggressive. It remains disabled and unapproved.

## Aggressive — disabled example

```json
{
  "program_enabled": false,
  "earning_enabled": false,
  "redemption_enabled": false,
  "referrals_enabled": false,
  "points_per_nok": 2,
  "points_per_completed_order": 100,
  "minimum_order_ore": 5000,
  "pending_days": 7,
  "expiry_days": 365,
  "expiring_window_days": 30,
  "points_per_nok_redemption": 100,
  "maximum_redemption_percent": 30,
  "earning_reversal_mode": "debt",
  "max_reward_debt_points": 25000,
  "block_redemption_while_in_debt": true,
  "program_budget_monthly_ore": 1984400,
  "safety": {
    "budget_timezone": "Europe/Oslo",
    "budget_liability_rounding": "ceil",
    "per_user_monthly_earning_cap_points": 25000,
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
    "referrer_points": 1800,
    "referred_customer_points": 505,
    "qualification_order_count": 1,
    "minimum_qualifying_order_ore": 10000,
    "monthly_referrer_reward_cap_points": 36000,
    "reward_delay_days": 14,
    "reverse_rewards_on_refund": true
  }
}
```

- Earning: `700,000 × 2 ÷ 100 = 14,000 NOK`
- Order bonuses: `4,000 × 100 ÷ 100 = 4,000 NOK`
- Referrals: `80 × (1,800 + 505) ÷ 100 = 1,844 NOK`
- **Modeled total: 14,000 + 4,000 + 1,844 = 19,844 NOK**

## Cost and risk comparison

| Option | Modeled gross monthly cost | Share of modeled GMV | Primary risks |
|---|---:|---:|---|
| Conservative | 4,158 NOK | 0.416% | Weak customer salience and slower adoption; `block` reversal mode can require manual investigation when earned points were already spent. Lowest modeled margin and liability exposure. |
| Balanced | 11,060 NOK | 1.106% | Medium outstanding-points liability, refund/debt administration, referral abuse and cash-flow timing. Requires actual contribution-margin validation and a monitored pilot budget. |
| Aggressive | 19,844 NOK | 1.984% | Highest margin compression, fraud/referral farming, refund-driven debt, customer-support burden and outstanding liability. A 30% redemption cap can concentrate discount cost into low-margin orders. Not recommended for the initial pilot. |

The percentage is `modeled_total_nok / 1,000,000 NOK × 100`. These are gross face-cost comparisons under the deliberately conservative assumption that all modeled points are redeemed. Breakage may reduce realized expense, but must not be relied on until actual cohort data and accountant-approved liability treatment exist. The redemption percentage cap protects individual orders but does not replace a monthly enforced budget or service-scenario margin floor.

## Activation decision checklist

1. Copy an owner-approved payload into a **new draft policy version**; do not modify an approved/active version.
2. Keep all four enable flags false through review.
3. Re-run the model with actual eligible revenue, order mix, referral distribution, refund rate, and margin data.
4. Obtain documented owner and accountant verification of tax/accounting/liability treatment.
5. Confirm refund reversal, debt cap, debt redemption block, referral order threshold, per-referrer monthly cap, expiry warning window, atomic monthly budget, per-user earning cap, pilot cohort and kill-switch semantics.
6. Use the existing submit → independent approval → owner activation lifecycle. Documentation alone never authorizes activation.
