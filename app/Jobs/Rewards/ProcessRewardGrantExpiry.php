<?php

declare(strict_types=1);

namespace App\Jobs\Rewards;

use App\Services\Rewards\RewardGrantLifecycleService;
use App\Services\Rewards\RewardQueueExecutionGate;

final class ProcessRewardGrantExpiry extends RewardGrantLifecycleJob
{
    public function handle(RewardQueueExecutionGate $gate, RewardGrantLifecycleService $lifecycle): void
    {
        if (! $gate->allows($this->grantId, 'expiry_accounting')) {
            return;
        }

        // Exceptions intentionally escape so Laravel retries and ultimately
        // persists the payload in failed_jobs using the configured provider.
        $lifecycle->expire($this->grantId);
    }

    protected function transition(): string
    {
        return 'expiry';
    }
}
