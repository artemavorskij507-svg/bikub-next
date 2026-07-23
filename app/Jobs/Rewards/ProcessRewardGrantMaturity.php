<?php

declare(strict_types=1);

namespace App\Jobs\Rewards;

use App\Services\Rewards\RewardGrantLifecycleService;
use App\Services\Rewards\RewardQueueExecutionGate;

final class ProcessRewardGrantMaturity extends RewardGrantLifecycleJob
{
    public function handle(RewardQueueExecutionGate $gate, RewardGrantLifecycleService $lifecycle): void
    {
        if (! $gate->allows($this->grantId, 'pending_maturity')) {
            return;
        }

        // Exceptions intentionally escape so Laravel retries and ultimately
        // persists the payload in failed_jobs using the configured provider.
        $lifecycle->mature($this->grantId);
    }

    protected function transition(): string
    {
        return 'maturity';
    }
}
