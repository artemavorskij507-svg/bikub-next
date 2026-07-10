# Rewards R3F-F monitoring and rollback

## Scope
Production loyalty points only. No monetary value is defined. Customer points can be accumulated and viewed; no customer redemption catalog or benefit rule exists yet.

## Pilot values and caps
- `referral_qualified`: 100 points, maximum 100 grants.
- `order_completed`: 25 points, maximum 100 grants.
- `coupon_redeemed`: 10 points, maximum 100 grants.
- Idempotency permits one grant per referral, order, or coupon redemption source.
- The current schema has no campaign-wide per-user limit. Do not claim one. Abuse review must use the ledger/user filters below.

## Daily read-only checks
Run from `/var/www/bikube-next`:

```bash
php artisan tinker --execute='echo json_encode(DB::table("reward_user_bonuses")->selectRaw("metadata->>\'trigger\' as trigger, count(*) grants, sum(points_value) points")->whereDate("created_at",today())->groupByRaw("metadata->>\'trigger\'")->get());'
php artisan tinker --execute='echo json_encode(DB::table("reward_loyalty_balances")->where("points_balance","<",0)->count());'
php artisan tinker --execute='echo json_encode(DB::table("reward_user_bonuses as b")->leftJoin("reward_point_ledger as l","l.source_id","=","b.id")->where("b.status","applied")->whereNull("l.id")->count());'
php artisan tinker --execute='echo json_encode(DB::table("reward_point_ledger as l")->leftJoin("reward_loyalty_balances as b","b.user_id","=","l.user_id")->whereNull("b.id")->count());'
```

Admin views:
- `/admin/reward-user-bonuses`: grants, trigger metadata, user and status.
- `/admin/reward-point-ledger`: immutable earn/revoke/adjust history.
- `/admin/reward-loyalty-balances`: current balances and unexpectedly large balances.
- `/admin/reward-bonus-campaigns`: campaign status, points and cap usage.

Log review:

```bash
grep -nE "R3F (referral|order|coupon) trigger failed" storage/logs/laravel.log | tail -100
grep -n "R3F reward trigger skipped" storage/logs/rewards.log | tail -100
```

Investigate immediately:
- any trigger exception;
- repeated `already_granted` attempts outside an expected retry;
- a grant larger than its active campaign value;
- any grant whose recipient is the coupon operator;
- negative balance;
- applied bonus without matching ledger entry;
- ledger user without a matching balance row;
- sudden daily grant volume or campaign `uses_count` approaching `max_uses`.

## Emergency rollback
1. Set `auto_triggers_enabled=false`.
2. Set `referral_points_enabled=false`.
3. Set `order_points_enabled=false`.
4. Set `coupon_points_enabled=false`.
5. Set all active Rewards campaigns to `paused` through `RewardBonusService::pauseCampaign()`.
6. Keep earned points and ledger history.
7. Investigate before corrections.
8. Never delete production ledger rows. Use `RewardBonusService::revokeBonus()` or `RewardLoyaltyService::adjustPoints()` with a reason.
9. Keep `wallet_enabled=false`.
