<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\WorkerPayoutProfile;
use Illuminate\Auth\Access\HandlesAuthorization;

class WorkerPayoutProfilePolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:WorkerPayoutProfile');
    }

    public function view(AuthUser $authUser, WorkerPayoutProfile $workerPayoutProfile): bool
    {
        return $authUser->can('View:WorkerPayoutProfile');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:WorkerPayoutProfile');
    }

    public function update(AuthUser $authUser, WorkerPayoutProfile $workerPayoutProfile): bool
    {
        return $authUser->can('Update:WorkerPayoutProfile');
    }

    public function delete(AuthUser $authUser, WorkerPayoutProfile $workerPayoutProfile): bool
    {
        return $authUser->can('Delete:WorkerPayoutProfile');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:WorkerPayoutProfile');
    }

    public function restore(AuthUser $authUser, WorkerPayoutProfile $workerPayoutProfile): bool
    {
        return $authUser->can('Restore:WorkerPayoutProfile');
    }

    public function forceDelete(AuthUser $authUser, WorkerPayoutProfile $workerPayoutProfile): bool
    {
        return $authUser->can('ForceDelete:WorkerPayoutProfile');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:WorkerPayoutProfile');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:WorkerPayoutProfile');
    }

    public function replicate(AuthUser $authUser, WorkerPayoutProfile $workerPayoutProfile): bool
    {
        return $authUser->can('Replicate:WorkerPayoutProfile');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:WorkerPayoutProfile');
    }

}