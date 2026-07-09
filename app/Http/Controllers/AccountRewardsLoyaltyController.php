<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\RewardLoyaltyBalance;
use App\Models\RewardPointLedger;
use App\Models\RewardUserBonus;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * Customer LK — Loyalty points page (R3E).
 *
 * No-fake rules:
 *  - Points are BiKuBe loyalty benefit units, NEVER a payment, NEVER transferable.
 *  - This controller is READ-ONLY. It never grants, credits, debits, or
 *    creates a balance. It only reads existing rows for the current user.
 *  - When the feature flag is OFF, it renders a safe disabled state
 *    WITHOUT querying the reward tables, so the app stays bootable.
 *
 * The flag also controls navigation visibility (see account-shell / config).
 */
class AccountRewardsLoyaltyController extends Controller
{
    public function index(Request $request)
    {
        $enabled = (bool) config('rewards.loyalty_enabled', false);

        if (! $enabled) {
            return view('account.rewards.loyalty', [
                'enabled'      => false,
                'disclaimer'   => config('rewards.loyalty_disclaimer'),
                'balance'      => 0,
                'pending'      => 0,
                'lifetime'     => ['earned' => 0, 'spent' => 0, 'expired' => 0],
                'bonuses'      => collect(),
                'ledger'       => collect(),
            ]);
        }

        /** @var User $user */
        $user = $request->user();

        $balanceRow = RewardLoyaltyBalance::where('user_id', $user->id)->first();
        $pointsBalance = $balanceRow?->points_balance ?? 0;

        // Pending = bonuses not yet applied (manual admin workflow).
        $pendingBonuses = RewardUserBonus::where('user_id', $user->id)
            ->whereIn('status', ['pending', 'approved'])
            ->get();
        $pendingPoints = $pendingBonuses->sum('points_value');

        // Ledger history (most recent first).
        $ledger = RewardPointLedger::where('user_id', $user->id)
            ->latest()
            ->limit(25)
            ->get();

        // Lifetime totals derived from ledger (read-only aggregation).
        $lifetimeEarned = (int) RewardPointLedger::where('user_id', $user->id)
            ->where('entry_type', 'earn')->sum('points_delta');
        $lifetimeSpent = (int) RewardPointLedger::where('user_id', $user->id)
            ->whereIn('entry_type', ['debit', 'spend'])->sum('points_delta');
        $lifetimeExpired = (int) RewardPointLedger::where('user_id', $user->id)
            ->where('entry_type', 'expire')->sum('points_delta');

        $bonuses = RewardUserBonus::where('user_id', $user->id)
            ->latest()
            ->limit(25)
            ->get();

        return view('account.rewards.loyalty', [
            'enabled'      => true,
            'disclaimer'   => config('rewards.loyalty_disclaimer'),
            'balance'      => $pointsBalance,
            'pending'      => $pendingPoints,
            'lifetime'     => [
                'earned'  => $lifetimeEarned,
                'spent'   => abs($lifetimeSpent),
                'expired' => abs($lifetimeExpired),
            ],
            'bonuses'      => $bonuses,
            'ledger'       => $ledger,
        ]);
    }
}
