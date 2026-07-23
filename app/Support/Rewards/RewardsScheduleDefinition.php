<?php

declare(strict_types=1);

namespace App\Support\Rewards;

use App\Jobs\Rewards\ProcessRewardGrantExpiry;
use App\Jobs\Rewards\ProcessRewardGrantMaturity;

/**
 * Documentation-only schedule descriptor.
 *
 * Nothing consumes this class by default. Activation requires a separately
 * approved scheduler/dispatcher registration and a dedicated rewards worker.
 */
final class RewardsScheduleDefinition
{
    /** @return list<array{transition:string,cadence:string,queue:string,job:class-string}> */
    public static function entries(): array
    {
        return [
            ['transition' => 'maturity', 'cadence' => '* * * * *', 'queue' => 'rewards', 'job' => ProcessRewardGrantMaturity::class],
            ['transition' => 'expiry', 'cadence' => '* * * * *', 'queue' => 'rewards', 'job' => ProcessRewardGrantExpiry::class],
        ];
    }
}
