<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\RewardProgramPolicyVersion;
use App\Models\User;

final class RewardProgramPolicyVersionPolicy
{
    public function viewAny(User $user): bool { return $user->can('rewards.view'); }
    public function view(User $user, RewardProgramPolicyVersion $policy): bool { return $user->can('rewards.view'); }
    public function create(User $user): bool { return $user->can('rewards.manage'); }
    public function update(User $user, RewardProgramPolicyVersion $policy): bool { return false; }
    public function delete(User $user, RewardProgramPolicyVersion $policy): bool { return false; }
    public function approve(User $user, RewardProgramPolicyVersion $policy): bool { return $user->can('rewards.approve') && $policy->created_by !== $user->id && $policy->submitted_by !== $user->id; }
    public function activate(User $user, RewardProgramPolicyVersion $policy): bool { return $user->hasRole('owner') && $user->can('rewards.approve'); }
    public function retire(User $user, RewardProgramPolicyVersion $policy): bool { return $user->hasRole('owner') && $user->can('rewards.approve'); }
}
