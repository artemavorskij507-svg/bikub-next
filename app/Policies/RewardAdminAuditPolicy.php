<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\RewardAdminAudit;
use App\Models\User;

final class RewardAdminAuditPolicy
{
    public function viewAny(User $user): bool { return $user->can('rewards.view'); }
    public function view(User $user, RewardAdminAudit $audit): bool { return $user->can('rewards.view'); }
    public function create(User $user): bool { return false; }
    public function update(User $user, RewardAdminAudit $audit): bool { return false; }
    public function delete(User $user, RewardAdminAudit $audit): bool { return false; }
}
