<?php

declare(strict_types=1);

namespace App\Services\Rewards;

use App\Models\RewardProgramPolicyVersion;

final class RewardProgramPolicyResolver
{
    /** Observe-only: callers may display this source but must not alter earning, redemption, quote or order behavior. */
    public function resolve(): array
    {
        $policy = RewardProgramPolicyVersion::where('state', 'active')->orderByDesc('effective_from')->first();
        return $policy ? ['source' => 'database_policy', 'policy' => $policy] : ['source' => 'legacy_config', 'policy' => null];
    }
}
