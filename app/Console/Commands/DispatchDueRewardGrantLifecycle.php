<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Jobs\Rewards\ProcessRewardGrantExpiry;
use App\Jobs\Rewards\ProcessRewardGrantMaturity;
use App\Models\RewardCompletedOrderGrant;
use App\Services\Rewards\CustomerRewardCapabilityResolver;
use Illuminate\Console\Command;

final class DispatchDueRewardGrantLifecycle extends Command
{
    protected $signature = 'rewards:dispatch-due-lifecycle {--limit=500 : Maximum grants per transition}';

    protected $description = 'Dispatch due Rewards grant maturity and expiry jobs through fail-closed gates';

    public function handle(CustomerRewardCapabilityResolver $availability): int
    {
        $resolved = $availability->resolve();
        $earningLive = ($resolved['capabilities']['activation_enabled'] ?? false) === true;
        $limit = max(1, min(5000, (int) $this->option('limit')));

        $maturityIds = collect();
        if ($earningLive) {
            $maturityIds = RewardCompletedOrderGrant::query()
                ->where('state', RewardCompletedOrderGrant::STATE_PENDING)
                ->whereNotNull('matures_at')
                ->where('matures_at', '<=', now())
                ->orderBy('id')
                ->limit($limit)
                ->pluck('id');
        }

        foreach ($maturityIds as $grantId) {
            ProcessRewardGrantMaturity::dispatch((int) $grantId);
        }

        $expiryIds = RewardCompletedOrderGrant::query()
            ->where('state', RewardCompletedOrderGrant::STATE_AVAILABLE)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->orderBy('id')
            ->limit($limit)
            ->pluck('id');

        foreach ($expiryIds as $grantId) {
            ProcessRewardGrantExpiry::dispatch((int) $grantId);
        }

        $this->components->info(sprintf(
            'Rewards lifecycle jobs dispatched: earning_live=%s maturity=%d expiry=%d.',
            $earningLive ? 'yes' : 'no',
            $maturityIds->count(),
            $expiryIds->count(),
        ));

        return self::SUCCESS;
    }
}
